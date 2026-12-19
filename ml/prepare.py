"""Build leakage-aware time-block split from extracted landmarks.

Dataset_MSL has no signer IDs: each class is a near-continuous capture. We group
consecutive frames into blocks of BLOCK_SIZE within each class and assign whole
blocks to train/val/test (stratified per class), so adjacent frames never straddle
a split. This is a temporal-block holdout, NOT true signer-independent evaluation.

Usage: python ml/prepare.py [--block-size 25] [--seed 42]
Writes ml/data/dataset.npz (X, y, split, paths) + ml/data/splits.json.
"""
from __future__ import annotations

import argparse
from collections import Counter

import numpy as np

from common import CLASSES, DATA_DIR, read_json, write_json

SPLIT_NAMES = ["train", "val", "test"]


def assign_blocks(y: np.ndarray, paths: np.ndarray, block_size: int, seed: int):
    rng = np.random.default_rng(seed)
    groups = np.empty(len(y), dtype=object)
    split = np.full(len(y), -1, dtype=np.int64)
    per_class = {}
    for ci, cls in enumerate(CLASSES):
        idx = np.where(y == ci)[0]
        if len(idx) == 0:
            continue
        # extraction preserved capture order per class, so index within class == time order
        n_blocks = int(np.ceil(len(idx) / block_size))
        block_of_frame = np.arange(len(idx)) // block_size
        order = rng.permutation(n_blocks)
        # ~70/15/15, at least 1 block each for val/test when possible
        n_val = max(1, int(round(n_blocks * 0.15)))
        n_test = max(1, int(round(n_blocks * 0.15)))
        if n_val + n_test >= n_blocks:
            n_val = n_test = 1 if n_blocks >= 3 else 0
        n_train = n_blocks - n_val - n_test
        block_split = np.zeros(n_blocks, dtype=np.int64)
        block_split[order[n_train : n_train + n_val]] = 1
        block_split[order[n_train + n_val :]] = 2
        for local_i, global_i in enumerate(idx):
            b = int(block_of_frame[local_i])
            groups[global_i] = f"{cls}_b{b:02d}"
            split[global_i] = int(block_split[b])
        per_class[cls] = {
            "frames": int(len(idx)),
            "blocks": n_blocks,
            "train_blocks": int((block_split == 0).sum()),
            "val_blocks": int((block_split == 1).sum()),
            "test_blocks": int((block_split == 2).sum()),
        }
    return groups, split, per_class


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--block-size", type=int, default=25)
    ap.add_argument("--seed", type=int, default=42)
    args = ap.parse_args()

    z = np.load(DATA_DIR / "landmarks.npz", allow_pickle=False)
    X, y, paths = z["X"], z["y"].astype(np.int64), z["paths"]
    groups, split, per_class = assign_blocks(y, paths, args.block_size, args.seed)

    # safety: every group must live in exactly one split, and each split must contain all classes
    for g in np.unique(groups):
        assert len(np.unique(split[groups == g])) == 1, f"group {g} spans splits"
    present = {int(c) for c in np.unique(y)}
    for s in range(3):
        missing = present - {int(c) for c in np.unique(y[split == s])}
        assert not missing, f"split {SPLIT_NAMES[s]} missing classes {missing}"

    np.savez_compressed(DATA_DIR / "dataset.npz", X=X, y=y, split=split, paths=paths, groups=groups.astype(str))
    summary = {
        "seed": args.seed,
        "block_size": args.block_size,
        "split_method": "time-block grouped per class (NOT signer-independent; dataset has no signer IDs)",
        "classes": CLASSES,
        "splits": {
            name: {
                "frames": int((split == si).sum()),
                "groups": int(len(np.unique(groups[split == si]))),
                "per_class": {CLASSES[ci]: int(((y == ci) & (split == si)).sum()) for ci in range(len(CLASSES))},
            }
            for si, name in enumerate(SPLIT_NAMES)
        },
        "per_class_blocks": per_class,
    }
    write_json(DATA_DIR / "splits.json", summary)
    print({k: v["frames"] for k, v in summary["splits"].items()})
    print("groups:", len(np.unique(groups)), "block size:", args.block_size)


if __name__ == "__main__":
    main()
