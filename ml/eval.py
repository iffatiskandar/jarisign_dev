"""Evaluate exported ONNX models (fp32/int8) and build the comparison report.

Usage:
    python ml/eval.py --split test --model all --quant all --publish
    python ml/eval.py --split val  --model mlp --quant int8
Outputs:
    ml/reports/runs/<split>/<model>_<quant>.json
    ml/reports/comparison_<split>.json / .md
    ml/artifacts/registry.json (+ storage/app/models when --publish on test)
"""
from __future__ import annotations

import argparse
import hashlib
import shutil
import time
from pathlib import Path

import numpy as np
import onnxruntime as ort

from common import ARTIFACTS_DIR, CLASSES, DATA_DIR, ML_DIR, NUM_CLASSES, REPORTS_DIR, read_json, write_json
from metrics import classification_report, fit_temperature, softmax

VERSION = "v1"
MODEL_NAMES = {"mlp": "MLP", "cnn": "1D-CNN"}
LARAVEL_STORAGE = ML_DIR.parent / "storage" / "app" / "models"
GATE_F1 = 0.90
GATE_P95_MS = 150.0
INT8_MAX_F1_DROP = 0.01


def sha256(path: Path) -> str:
    h = hashlib.sha256()
    with open(path, "rb") as f:
        for chunk in iter(lambda: f.read(1 << 20), b""):
            h.update(chunk)
    return h.hexdigest()


def run_session(sess: ort.InferenceSession, X: np.ndarray, batch: int = 1024) -> np.ndarray:
    outs = []
    for i in range(0, len(X), batch):
        outs.append(sess.run(None, {"landmarks": np.ascontiguousarray(X[i : i + batch])})[0])
    return np.concatenate(outs).astype(np.float64)


def measure_latency(sess: ort.InferenceSession, X: np.ndarray, runs: int, seed: int = 0) -> dict:
    rng = np.random.default_rng(seed)
    samples = np.ascontiguousarray(X[rng.choice(len(X), size=min(runs, len(X)), replace=False)])
    for i in range(20):  # warmup
        sess.run(None, {"landmarks": samples[i % len(samples) : i % len(samples) + 1]})
    times = []
    for i in range(len(samples)):
        xb = samples[i : i + 1]
        t0 = time.perf_counter()
        sess.run(None, {"landmarks": xb})
        times.append((time.perf_counter() - t0) * 1000.0)
    t = np.array(times)
    return {
        "p50_ms": float(np.percentile(t, 50)),
        "p95_ms": float(np.percentile(t, 95)),
        "mean_ms": float(t.mean()),
        "runs": int(len(t)),
        "host": "desktop CPU (onnxruntime CPUExecutionProvider), not target mobile",
    }


def eval_one(model: str, quant: str, split: str, latency_runs: int, n_classes: int = NUM_CLASSES):
    out_dir = ARTIFACTS_DIR / VERSION / model
    onnx_path = out_dir / f"model_{quant}.onnx"
    if not onnx_path.exists():
        raise SystemExit(f"missing {onnx_path}")
    calib_path = out_dir / "calibration.json"
    calib = read_json(calib_path) if calib_path.exists() else {"temperature": 1.0}
    temperature = float(calib["temperature"])

    z = np.load(DATA_DIR / "dataset.npz", allow_pickle=False)
    X_all = z["X"].astype(np.float32)
    y_all = z["y"].astype(np.int64)
    split_idx = {"train": 0, "val": 1, "test": 2}[split]
    X, y = X_all[z["split"] == split_idx], y_all[z["split"] == split_idx]

    sess = ort.InferenceSession(str(onnx_path), providers=["CPUExecutionProvider"])
    logits = run_session(sess, X)
    rep_raw = classification_report(logits, y, n_classes, 1.0)
    rep_cal = classification_report(logits, y, n_classes, temperature)
    latency = measure_latency(sess, X_all[z["split"] == 0], latency_runs)

    result = {
        "model": model,
        "model_name": MODEL_NAMES[model],
        "quant": quant,
        "split": split,
        "version": VERSION,
        "file": f"{VERSION}/{model}/model_{quant}.onnx",
        "size_bytes": onnx_path.stat().st_size,
        "sha256": sha256(onnx_path),
        "temperature": temperature,
        "calibrated": {
            "accuracy": rep_cal["accuracy"],
            "macro_f1": rep_cal["macro_f1"],
            "weighted_f1": rep_cal["weighted_f1"],
            "ece": rep_cal["ece"],
            "per_class_f1": rep_cal["per_class_f1"],
            "confusion_matrix": rep_cal["confusion_matrix"],
            "n": rep_cal["n"],
        },
        "uncalibrated": {"macro_f1": rep_raw["macro_f1"], "ece": rep_raw["ece"]},
        "latency": latency,
    }
    write_json(REPORTS_DIR / "runs" / split / f"{model}_{quant}.json", result)
    return result


def build_comparison(split: str, n_classes: int = NUM_CLASSES) -> dict:
    runs_dir = REPORTS_DIR / "runs" / split
    results = []
    for p in sorted(runs_dir.glob("*.json")):
        results.append(read_json(p))
    by_key = {(r["model"], r["quant"]): r for r in results}
    rows = []
    for r in results:
        fp32 = by_key.get((r["model"], "fp32"))
        f1 = r["calibrated"]["macro_f1"]
        drop = (fp32["calibrated"]["macro_f1"] - f1) if (fp32 and r["quant"] == "int8") else 0.0
        rows.append(
            {
                "model": r["model"],
                "model_name": r["model_name"],
                "quant": r["quant"],
                "size_bytes": r["size_bytes"],
                "size_kb": round(r["size_bytes"] / 1024, 1),
                "accuracy": r["calibrated"]["accuracy"],
                "macro_f1": f1,
                "weighted_f1": r["calibrated"]["weighted_f1"],
                "ece": r["calibrated"]["ece"],
                "ece_uncalibrated": r["uncalibrated"]["ece"],
                "p50_ms": r["latency"]["p50_ms"],
                "p95_ms": r["latency"]["p95_ms"],
                "f1_drop_vs_fp32": drop if r["quant"] == "int8" else None,
                "int8_default_eligible": (drop <= INT8_MAX_F1_DROP) if r["quant"] == "int8" else None,
                "gate_f1": bool(f1 >= GATE_F1),
                "gate_p95": bool(r["latency"]["p95_ms"] <= GATE_P95_MS),
            }
        )
    # pick shipping model: highest macro-F1, prefer int8 when drop <= 1pt (plan §4.4)
    candidates = [r for r in rows if r["gate_f1"]]
    recommended = None
    if candidates:
        candidates.sort(key=lambda r: (-r["macro_f1"], r["size_kb"]))
        top = candidates[0]
        if top["quant"] == "int8":
            recommended = top
        else:
            int8_twin = next(
                (
                    r
                    for r in rows
                    if r["model"] == top["model"] and r["quant"] == "int8" and r["int8_default_eligible"]
                ),
                None,
            )
            recommended = int8_twin or top
    for r in rows:
        r["recommended_default"] = bool(
            recommended and r["model"] == recommended["model"] and r["quant"] == recommended["quant"]
        )

    comparison = {
        "split": split,
        "gate": {"macro_f1_min": GATE_F1, "p95_ms_max": GATE_P95_MS, "int8_max_f1_drop": INT8_MAX_F1_DROP},
        "rows": rows,
        "recommended_default": {
            "model": recommended["model"],
            "quant": recommended["quant"],
            "macro_f1": recommended["macro_f1"],
        }
        if recommended
        else None,
    }
    write_json(REPORTS_DIR / f"comparison_{split}.json", comparison)
    (REPORTS_DIR / f"comparison_{split}.md").write_text(render_markdown(comparison), encoding="utf-8")
    return comparison


def render_markdown(comp: dict) -> str:
    lines = [
        f"# Model comparison - {comp['split']} split",
        "",
        "| Model | Quant | Size (KB) | Accuracy | Macro-F1 | ECE (cal) | ECE (raw) | p50 (ms) | p95 (ms) | int8 dF1 | Gate F1>=0.90 | Ship default |",
        "|---|---|---:|---:|---:|---:|---:|---:|---:|---:|---|---|",
    ]
    for r in comp["rows"]:
        drop = "n/a" if r["f1_drop_vs_fp32"] is None else f"{r['f1_drop_vs_fp32']*100:+.2f} pts"
        lines.append(
            f"| {r['model_name']} | {r['quant']} | {r['size_kb']} | {r['accuracy']:.4f} | {r['macro_f1']:.4f} | "
            f"{r['ece']:.4f} | {r['ece_uncalibrated']:.4f} | {r['p50_ms']:.2f} | {r['p95_ms']:.2f} | {drop} | "
            f"{'PASS' if r['gate_f1'] else 'FAIL'} | {'YES' if r['recommended_default'] else ''} |"
        )
    rec = comp.get("recommended_default")
    lines += [
        "",
        f"Recommended default: **{rec['model']} {rec['quant']}** (macro-F1 {rec['macro_f1']:.4f})" if rec else "No model passed the gate.",
        "",
        "Latency measured on desktop CPU batch=1 (not the mid-Android target device). int8 becomes default only if held-out F1 drop <= 1 pt.",
    ]
    return "\n".join(lines) + "\n"


def publish(comparison: dict) -> None:
    """Copy versioned assets into Laravel local storage + write registry manifest."""
    report_test = comparison
    val_path = REPORTS_DIR / "comparison_val.json"
    val = read_json(val_path) if val_path.exists() else None
    val_map = {(r["model"], r["quant"]): r for r in val["rows"]} if val else {}
    entries = []
    for r in report_test["rows"]:
        src = ARTIFACTS_DIR / VERSION / r["model"] / f"model_{r['quant']}.onnx"
        dst_dir = LARAVEL_STORAGE / VERSION / r["model"]
        dst_dir.mkdir(parents=True, exist_ok=True)
        dst = dst_dir / src.name
        shutil.copy2(src, dst)
        cal = ARTIFACTS_DIR / VERSION / r["model"] / "calibration.json"
        shutil.copy2(cal, dst_dir / "calibration.json")
        v = val_map.get((r["model"], r["quant"]))
        entries.append(
            {
                "id": f"static-{r['model']}-{r['quant']}-{VERSION}",
                "task": "static",
                "vocabulary": "fingerspelling_numbers",
                "model": r["model"],
                "model_name": r["model_name"],
                "quant": r["quant"],
                "version": VERSION,
                "file": f"{VERSION}/{r['model']}/{src.name}",
                "sha256": sha256(dst),
                "size_bytes": r["size_bytes"],
                "input": {"name": "landmarks", "shape": [1, 126], "dtype": "float32"},
                "output": {"name": "logits", "shape": [1, len(CLASSES)], "dtype": "float32"},
                "temperature": read_json(cal)["temperature"],
                "recommended_default": r["recommended_default"],
                "metrics": {
                    "test": {
                        "macro_f1": r["macro_f1"],
                        "accuracy": r["accuracy"],
                        "ece": r["ece"],
                        "p95_ms": r["p95_ms"],
                    },
                    **(
                        {"val": {"macro_f1": v["macro_f1"], "accuracy": v["accuracy"], "ece": v["ece"]}}
                        if v
                        else {}
                    ),
                },
            }
        )
    registry = {
        "version": VERSION,
        "task": "static",
        "vocabulary": "fingerspelling_numbers",
        "classes": CLASSES,
        "feature_spec": "126-dim: 2 hands x 21 landmarks x (x,y,z), wrist origin, palm-length scale, leftmost hand first, missing hand zeros",
        "split_note": "Dataset_MSL has no signer IDs; split is time-block grouped per class, not signer-independent.",
        "published_at": time.strftime("%Y-%m-%dT%H:%M:%SZ", time.gmtime()),
        "entries": entries,
    }
    write_json(ARTIFACTS_DIR / "registry.json", registry)
    write_json(LARAVEL_STORAGE / "registry.json", registry)
    print(f"published {len(entries)} entries -> {LARAVEL_STORAGE}")


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--split", choices=["train", "val", "test"], default="test")
    ap.add_argument("--model", choices=["mlp", "cnn", "all"], default="all")
    ap.add_argument("--quant", choices=["fp32", "int8", "all"], default="all")
    ap.add_argument("--latency-runs", type=int, default=300)
    ap.add_argument("--publish", action="store_true", help="rebuild registry and copy assets to storage (test split only)")
    args = ap.parse_args()

    models = ["mlp", "cnn"] if args.model == "all" else [args.model]
    quants = ["fp32", "int8"] if args.quant == "all" else [args.quant]
    for m in models:
        for q in quants:
            if not (ARTIFACTS_DIR / VERSION / m / f"model_{q}.onnx").exists():
                print(f"skip {m} {q}: missing artifact")
                continue
            res = eval_one(m, q, args.split, args.latency_runs)
            print(f"{m:4s} {q:4s} {args.split}: macro_f1={res['calibrated']['macro_f1']:.4f} acc={res['calibrated']['accuracy']:.4f} ece={res['calibrated']['ece']:.4f} p95={res['latency']['p95_ms']:.2f}ms")

    comp = build_comparison(args.split)
    print("\n" + render_markdown(comp))
    if args.publish:
        if args.split != "test":
            raise SystemExit("--publish requires --split test")
        publish(comp)


if __name__ == "__main__":
    main()
