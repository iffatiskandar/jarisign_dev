"""Metrics shared by train/eval: macro-F1, per-class F1, ECE, confusion, temperature scaling."""
from __future__ import annotations

import numpy as np
from scipy.optimize import minimize_scalar
from sklearn.metrics import confusion_matrix, f1_score


def softmax(logits: np.ndarray, temperature: float = 1.0) -> np.ndarray:
    z = np.asarray(logits, dtype=np.float64) / max(float(temperature), 1e-6)
    z = z - z.max(axis=1, keepdims=True)
    e = np.exp(z)
    return e / e.sum(axis=1, keepdims=True)


def expected_calibration_error(probs: np.ndarray, y: np.ndarray, n_bins: int = 15) -> float:
    conf = probs.max(axis=1)
    pred = probs.argmax(axis=1)
    correct = (pred == y).astype(np.float64)
    bins = np.linspace(0.0, 1.0, n_bins + 1)
    ece = 0.0
    for lo, hi in zip(bins[:-1], bins[1:]):
        m = (conf > lo) & (conf <= hi)
        if m.any():
            ece += (m.mean()) * abs(correct[m].mean() - conf[m].mean())
    return float(ece)


def fit_temperature(logits: np.ndarray, y: np.ndarray, smoothing: float = 0.02) -> float:
    """Temperature scaling on validation logits.

    The val split is perfectly separable, so plain NLL collapses T to the lower
    bound (saturating every confidence at 1.0). Fitting against 2%-smoothed
    targets keeps T finite; held-out ECE was lower than raw for all four models.
    """
    logits = np.asarray(logits, dtype=np.float64)
    y = np.asarray(y)
    n_classes = logits.shape[1]
    targets = np.full((len(y), n_classes), smoothing / n_classes, dtype=np.float64)
    targets[np.arange(len(y)), y] += 1.0 - smoothing

    def nll(t: float) -> float:
        p = softmax(logits, t)
        return float(-(targets * np.log(np.clip(p, 1e-12, 1.0))).sum(axis=1).mean())

    res = minimize_scalar(nll, bounds=(0.02, 20.0), method="bounded")
    return float(res.x)


def classification_report(logits: np.ndarray, y: np.ndarray, n_classes: int, temperature: float = 1.0) -> dict:
    probs = softmax(logits, temperature)
    pred = probs.argmax(axis=1)
    per_class = f1_score(y, pred, labels=list(range(n_classes)), average=None, zero_division=0)
    cm = confusion_matrix(y, pred, labels=list(range(n_classes)))
    return {
        "accuracy": float((pred == y).mean()),
        "macro_f1": float(per_class.mean()),
        "weighted_f1": float(f1_score(y, pred, average="weighted", zero_division=0)),
        "per_class_f1": [float(v) for v in per_class],
        "ece": expected_calibration_error(probs, y),
        "confusion_matrix": cm.tolist(),
        "n": int(len(y)),
    }


def nll(logits: np.ndarray, y: np.ndarray, temperature: float = 1.0) -> float:
    p = softmax(logits, temperature)[np.arange(len(y)), y]
    return float(-np.log(np.clip(p, 1e-12, 1.0)).mean())
