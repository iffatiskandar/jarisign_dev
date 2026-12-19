"""Shared constants and landmark feature normalisation for the JariSign ML pipeline.

Feature vector (126-dim): up to 2 hands x 21 MediaPipe landmarks x (x, y, z).
Per hand: wrist at origin, scaled by mean wrist->MCP distance (palm length).
Hands are ordered left-to-right by centroid x; missing hand slot is zeros.
The browser compare page mirrors this exact math in JS.
"""
from __future__ import annotations

import json
from pathlib import Path

import numpy as np

ML_DIR = Path(__file__).resolve().parent
ASSETS_DIR = ML_DIR / "assets"
DATA_DIR = ML_DIR / "data"
ARTIFACTS_DIR = ML_DIR / "artifacts"
REPORTS_DIR = ML_DIR / "reports"
DEFAULT_DATASET = Path(r"C:\Users\ahmad\Downloads\dataset_test\Dataset_MSL")

FEATURE_DIM = 126
NUM_CLASSES = 37
CLASSES = [str(i) for i in range(11)] + [chr(c) for c in range(ord("A"), ord("Z") + 1)]
CLASS_TO_IDX = {c: i for i, c in enumerate(CLASSES)}

# Dataset_MSL source folders -> class label. Vocabulary is configurable; expand here.
SOURCES = [
    ("Alphabet_MSL", None),  # folder name is the letter
    ("Number_MSL", None),  # folder name is the number
]

MCP_JOINTS = (5, 9, 13, 17)


def normalize_hands(hand_landmarks) -> np.ndarray:
    """Convert a MediaPipe HandLandmarker result's hand_landmarks into 126-dim features."""
    hands = []
    for hl in hand_landmarks:
        pts = np.array([[p.x, p.y, p.z] for p in hl], dtype=np.float32)
        if pts.shape != (21, 3):
            continue
        pts = pts - pts[0]
        palm = float(np.linalg.norm(pts[list(MCP_JOINTS)], axis=1).mean())
        pts = pts / max(palm, 1e-6)
        hands.append(pts)
    # leftmost hand first (based on centroid x, since wrist x is zeroed)
    hands.sort(key=lambda h: float(h[:, 0].mean()))
    out = np.zeros((2, 21, 3), dtype=np.float32)
    for i, h in enumerate(hands[:2]):
        out[i] = h
    return out.reshape(FEATURE_DIM)


def mirror_features(x: np.ndarray) -> np.ndarray:
    """Horizontal mirror: negate x and swap hand slots. Works on (126,) or (N,126)."""
    arr = np.asarray(x, dtype=np.float32)
    single = arr.ndim == 1
    if single:
        arr = arr[None]
    hands = arr.reshape(-1, 2, 21, 3).copy()
    hands[..., 0] *= -1.0
    hands = hands[:, ::-1]
    out = hands.reshape(-1, FEATURE_DIM)
    return out[0] if single else out


def write_json(path: Path, obj) -> None:
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_text(json.dumps(obj, indent=2, ensure_ascii=False), encoding="utf-8")


def read_json(path: Path):
    return json.loads(Path(path).read_text(encoding="utf-8"))
