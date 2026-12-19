"""Extract MediaPipe hand landmarks from Dataset_MSL (fingerspelling + numbers).

Usage:
    python ml/extract.py [--dataset PATH] [--workers 6]
Writes ml/data/landmarks.npz (X, y, paths) + ml/data/meta.json + copies hand_landmarker.task.
"""
from __future__ import annotations

import argparse
import os
import re
import shutil
import time
from multiprocessing import Pool
from pathlib import Path

os.environ.setdefault("GLOG_minloglevel", "2")

import numpy as np

from common import (
    ASSETS_DIR,
    CLASS_TO_IDX,
    CLASSES,
    DATA_DIR,
    DEFAULT_DATASET,
    FEATURE_DIM,
    SOURCES,
    normalize_hands,
    write_json,
)

REFERENCE_MODEL = Path(r"C:\Users\ahmad\Downloads\signlandmarks\hand_landmarker.task")

_landmarker = None


def _init_worker(model_path: str):
    global _landmarker
    import mediapipe as mp
    from mediapipe.tasks import python as mp_python
    from mediapipe.tasks.python import vision

    opts = vision.HandLandmarkerOptions(
        base_options=mp_python.BaseOptions(model_asset_path=model_path),
        running_mode=vision.RunningMode.IMAGE,
        num_hands=2,
        min_hand_detection_confidence=0.3,
    )
    _landmarker = vision.HandLandmarker.create_from_options(opts)


def _extract_one(path: str):
    import cv2
    import mediapipe as mp

    img = cv2.imread(path)
    if img is None:
        return None
    rgb = cv2.cvtColor(img, cv2.COLOR_BGR2RGB)
    result = _landmarker.detect(mp.Image(image_format=mp.ImageFormat.SRGB, data=rgb))
    if not result.hand_landmarks:
        return None
    return normalize_hands(result.hand_landmarks)


def natural_key(p: Path):
    """Sort numbered frame files in capture order, tolerating '220(1).jpg' duplicates."""
    stem = p.stem
    m = re.match(r"(\d+)(?:\((\d+)\))?$", stem)
    if m:
        return (int(m.group(1)), int(m.group(2) or 0))
    return (10**9, stem)


def collect(dataset: Path):
    items = []  # (path, label)
    skipped_classes = []
    for folder, _ in SOURCES:
        root = dataset / folder
        if not root.is_dir():
            continue
        for cdir in sorted(root.iterdir()):
            if not cdir.is_dir():
                continue
            label = cdir.name.upper() if cdir.name.isalpha() else cdir.name
            if label not in CLASS_TO_IDX:
                skipped_classes.append(label)
                continue
            for f in sorted(cdir.glob("*.jpg"), key=natural_key):
                items.append((str(f), label))
    return items, skipped_classes


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--dataset", default=str(DEFAULT_DATASET))
    ap.add_argument("--workers", type=int, default=6)
    args = ap.parse_args()

    dataset = Path(args.dataset)
    ASSETS_DIR.mkdir(parents=True, exist_ok=True)
    DATA_DIR.mkdir(parents=True, exist_ok=True)
    model_path = ASSETS_DIR / "hand_landmarker.task"
    if not model_path.exists():
        if not REFERENCE_MODEL.exists():
            raise SystemExit(f"Missing hand_landmarker.task at {REFERENCE_MODEL}; copy one to {model_path}")
        shutil.copy2(REFERENCE_MODEL, model_path)

    items, skipped_classes = collect(dataset)
    print(f"{len(items)} images across {dataset} (skipped classes: {skipped_classes})", flush=True)

    t0 = time.time()
    feats, ys, paths, missing = [], [], [], []
    with Pool(args.workers, initializer=_init_worker, initargs=(str(model_path),)) as pool:
        for i, (res, (path, label)) in enumerate(
            zip(pool.imap(_extract_one, [p for p, _ in items], chunksize=32), items)
        ):
            if res is None:
                missing.append(path)
            else:
                feats.append(res)
                ys.append(CLASS_TO_IDX[label])
                paths.append(path)
            if i and i % 1000 == 0:
                print(f"[{i}/{len(items)}] kept={len(feats)} missing={len(missing)} ({time.time()-t0:.0f}s)", flush=True)

    X = np.stack(feats).astype(np.float32) if feats else np.zeros((0, FEATURE_DIM), np.float32)
    y = np.array(ys, dtype=np.int64)
    np.savez_compressed(DATA_DIR / "landmarks.npz", X=X, y=y, paths=np.array(paths))

    per_class = {c: int((y == i).sum()) for i, c in enumerate(CLASSES)}
    meta = {
        "dataset": str(dataset),
        "sources": [s for s, _ in SOURCES],
        "classes": CLASSES,
        "feature_dim": FEATURE_DIM,
        "images_seen": len(items),
        "extracted": int(len(y)),
        "no_hand_detected": len(missing),
        "per_class_extracted": per_class,
        "skipped_classes": skipped_classes,
    }
    write_json(DATA_DIR / "meta.json", meta)
    print(f"done: extracted={len(y)} missing={len(missing)} in {time.time()-t0:.0f}s")
    print("min per-class:", min(per_class.items(), key=lambda kv: kv[1]))


if __name__ == "__main__":
    main()
