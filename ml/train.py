"""Train static fingerspelling/number models (MLP, 1D-CNN) on normalized landmarks.

Augmentation (plan §4.3): horizontal mirror, jitter ±2%, landmark dropout.
Calibration: temperature scaling fitted on val logits.
Exports fp32 ONNX to ml/artifacts/v1/<model>/.

Usage: python ml/train.py --model mlp|cnn [--epochs 40] [--seed 42]
"""
from __future__ import annotations

import argparse
import copy
import json
import sys
import time

sys.stdout.reconfigure(encoding="utf-8", errors="replace")

import numpy as np
import torch
import torch.nn as nn

from common import ARTIFACTS_DIR, DATA_DIR, FEATURE_DIM, NUM_CLASSES, mirror_features, write_json
from metrics import fit_temperature, nll, classification_report

VERSION = "v1"


class MLP(nn.Module):
    def __init__(self, n_classes: int = NUM_CLASSES):
        super().__init__()
        self.net = nn.Sequential(
            nn.Linear(FEATURE_DIM, 256),
            nn.BatchNorm1d(256),
            nn.ReLU(),
            nn.Dropout(0.3),
            nn.Linear(256, 128),
            nn.BatchNorm1d(128),
            nn.ReLU(),
            nn.Dropout(0.2),
            nn.Linear(128, n_classes),
        )

    def forward(self, x):
        return self.net(x)


class CNN1D(nn.Module):
    """1D-CNN over 21 joints; channels = 2 hands x 3 coords."""

    def __init__(self, n_classes: int = NUM_CLASSES):
        super().__init__()
        self.features = nn.Sequential(
            nn.Conv1d(6, 64, kernel_size=3, padding=1),
            nn.BatchNorm1d(64),
            nn.ReLU(),
            nn.Conv1d(64, 64, kernel_size=3, padding=1),
            nn.BatchNorm1d(64),
            nn.ReLU(),
            nn.Conv1d(64, 128, kernel_size=3, padding=1),
            nn.BatchNorm1d(128),
            nn.ReLU(),
        )
        self.head = nn.Sequential(
            nn.Linear(256, 128),
            nn.ReLU(),
            nn.Dropout(0.2),
            nn.Linear(128, n_classes),
        )

    def forward(self, x):
        # x: (B, 126) -> (B, 2, 21, 3) -> (B, 6, 21)
        h = x.reshape(-1, 2, 21, 3).permute(0, 1, 3, 2).reshape(x.shape[0], 6, 21)
        h = self.features(h)
        pooled = torch.cat([h.mean(dim=-1), h.amax(dim=-1)], dim=1)
        return self.head(pooled)


MODELS = {"mlp": MLP, "cnn": CNN1D}


def augment(X: np.ndarray, rng: np.random.Generator, jitter: float = 0.02, joint_dropout: float = 0.05):
    X = X.copy()
    # horizontal mirror per sample
    flip = rng.random(len(X)) < 0.5
    if flip.any():
        X[flip] = mirror_features(X[flip])
    # gaussian jitter ~ ±2% of palm-length-normalised units
    X += rng.normal(0.0, jitter, size=X.shape).astype(np.float32)
    # drop whole joints (all xyz of a hand joint) with p=joint_dropout
    joints = X.reshape(-1, 2, 21, 3)
    mask = rng.random((len(X), 2, 21, 1)) >= joint_dropout
    joints *= mask
    return joints.reshape(len(X), FEATURE_DIM)


@torch.no_grad()
def predict_logits(model: nn.Module, X: np.ndarray, batch: int = 1024) -> np.ndarray:
    model.eval()
    out = []
    for i in range(0, len(X), batch):
        xb = torch.from_numpy(X[i : i + batch])
        out.append(model(xb).numpy())
    return np.concatenate(out).astype(np.float64)


def export_onnx(model: nn.Module, path) -> None:
    model.eval()
    dummy = torch.zeros(1, FEATURE_DIM, dtype=torch.float32)
    try:
        torch.onnx.export(
            model,
            (dummy,),
            str(path),
            input_names=["landmarks"],
            output_names=["logits"],
            dynamic_axes={"landmarks": {0: "batch"}, "logits": {0: "batch"}},
            opset_version=17,
            dynamo=True,
            external_data=False,
        )
        for sidecar in (path, path.with_suffix(".onnx.data"), path.with_suffix(".data")):
            if sidecar.exists() and sidecar != path:
                sidecar.unlink()  # single-file ONNX required by browser + registry sha256
    except Exception as e:  # fallback to legacy exporter if dynamo path unavailable
        print("dynamo export failed, trying legacy:", repr(e))
        torch.onnx.export(
            model,
            (dummy,),
            str(path),
            input_names=["landmarks"],
            output_names=["logits"],
            dynamic_axes={"landmarks": {0: "batch"}, "logits": {0: "batch"}},
            opset_version=17,
            dynamo=False,
        )
    # parity check
    import onnxruntime as ort

    sess = ort.InferenceSession(str(path), providers=["CPUExecutionProvider"])
    test = torch.zeros(1, FEATURE_DIM)
    with torch.no_grad():
        torch_out = model(test).numpy()
    onnx_out = sess.run(None, {"landmarks": test.numpy()})[0]
    diff = float(np.abs(torch_out - onnx_out).max())
    assert diff < 1e-3, f"ONNX parity check failed: max diff {diff}"
    print(f"exported {path.name} (max parity diff {diff:.2e})")


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--model", choices=list(MODELS), required=True)
    ap.add_argument("--epochs", type=int, default=40)
    ap.add_argument("--batch", type=int, default=256)
    ap.add_argument("--lr", type=float, default=1e-3)
    ap.add_argument("--patience", type=int, default=8)
    ap.add_argument("--seed", type=int, default=42)
    ap.add_argument("--threads", type=int, default=8)
    args = ap.parse_args()

    torch.manual_seed(args.seed)
    np.random.seed(args.seed)
    torch.set_num_threads(args.threads)

    z = np.load(DATA_DIR / "dataset.npz", allow_pickle=False)
    X, y, split = z["X"].astype(np.float32), z["y"].astype(np.int64), z["split"]
    Xtr, ytr = X[split == 0], y[split == 0]
    Xva, yva = X[split == 1], y[split == 1]
    Xte, yte = X[split == 2], y[split == 2]

    model = MODELS[args.model](NUM_CLASSES)
    n_params = sum(p.numel() for p in model.parameters())
    print(f"{args.model}: {n_params:,} params; train={len(ytr)} val={len(yva)} test={len(yte)}", flush=True)

    opt = torch.optim.AdamW(model.parameters(), lr=args.lr, weight_decay=1e-4)
    sched = torch.optim.lr_scheduler.CosineAnnealingLR(opt, T_max=args.epochs)
    loss_fn = nn.CrossEntropyLoss(label_smoothing=0.05)
    rng = np.random.default_rng(args.seed)

    best_f1, best_state, best_epoch, bad = -1.0, None, 0, 0
    history = []
    t0 = time.time()
    for epoch in range(1, args.epochs + 1):
        model.train()
        perm = rng.permutation(len(ytr))
        total_loss = 0.0
        for i in range(0, len(ytr), args.batch):
            idx = perm[i : i + args.batch]
            if len(idx) < 4:  # BatchNorm needs >1 sample
                continue
            xb = torch.from_numpy(augment(Xtr[idx], rng))
            yb = torch.from_numpy(ytr[idx])
            opt.zero_grad()
            logits = model(xb)
            loss = loss_fn(logits, yb)
            loss.backward()
            opt.step()
            total_loss += float(loss) * len(idx)
        sched.step()
        val_logits = predict_logits(model, Xva)
        val_probs = np.exp(val_logits - val_logits.max(axis=1, keepdims=True))
        val_probs /= val_probs.sum(axis=1, keepdims=True)
        val_acc = float((val_probs.argmax(axis=1) == yva).mean())
        from sklearn.metrics import f1_score

        val_f1 = float(f1_score(yva, val_probs.argmax(axis=1), average="macro", zero_division=0))
        history.append({"epoch": epoch, "train_loss": total_loss / len(ytr), "val_acc": val_acc, "val_macro_f1": val_f1})
        marker = ""
        if val_f1 > best_f1:
            best_f1, best_epoch, bad = val_f1, epoch, 0
            best_state = copy.deepcopy(model.state_dict())
            marker = " *"
        else:
            bad += 1
        if epoch == 1 or epoch % 5 == 0 or marker:
            print(f"ep {epoch:02d} loss={total_loss/len(ytr):.4f} val_acc={val_acc:.4f} val_f1={val_f1:.4f}{marker} ({time.time()-t0:.1f}s)", flush=True)
        if bad >= args.patience:
            print(f"early stop at epoch {epoch} (best {best_epoch})", flush=True)
            break

    assert best_state is not None
    model.load_state_dict(best_state)
    out_dir = ARTIFACTS_DIR / VERSION / args.model
    out_dir.mkdir(parents=True, exist_ok=True)

    val_logits = predict_logits(model, Xva)
    temperature = fit_temperature(val_logits, yva)
    val_rep_raw = classification_report(val_logits, yva, NUM_CLASSES, 1.0)
    val_rep_cal = classification_report(val_logits, yva, NUM_CLASSES, temperature)
    test_logits = predict_logits(model, Xte)
    test_rep = classification_report(test_logits, yte, NUM_CLASSES, temperature)

    torch.save(model.state_dict(), out_dir / "model.pt")
    export_onnx(model, out_dir / "model_fp32.onnx")

    calib = {
        "temperature": temperature,
        "val_ece_before": val_rep_raw["ece"],
        "val_ece_after": val_rep_cal["ece"],
        "val_nll_before": nll(val_logits, yva, 1.0),
        "val_nll_after": nll(val_logits, yva, temperature),
    }
    write_json(out_dir / "calibration.json", calib)
    train_metrics = {
        "model": args.model,
        "version": VERSION,
        "params": int(n_params),
        "seed": args.seed,
        "epochs_run": len(history),
        "best_epoch": best_epoch,
        "best_val_macro_f1_raw": best_f1,
        "temperature": temperature,
        "val_macro_f1_calibrated": val_rep_cal["macro_f1"],
        "val_ece_calibrated": val_rep_cal["ece"],
        "test_macro_f1_calibrated": test_rep["macro_f1"],
        "test_accuracy": test_rep["accuracy"],
        "test_ece_calibrated": test_rep["ece"],
        "history": history,
    }
    write_json(out_dir / "train_metrics.json", train_metrics)
    print(json.dumps({k: v for k, v in train_metrics.items() if k != "history"}, indent=2))
    print(f"test macro-F1 (calibrated)={test_rep['macro_f1']:.4f} acc={test_rep['accuracy']:.4f} ECE={test_rep['ece']:.4f}")


if __name__ == "__main__":
    main()
