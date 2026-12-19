"""Static QDQ int8 quantisation (per-channel) of exported fp32 ONNX models.

Calibration set: ~500 real training frames sampled deterministically.
Usage: python ml/quantize.py --model mlp|cnn|all [--calib-samples 500]
Writes ml/artifacts/v1/<model>/model_int8.onnx.
"""
from __future__ import annotations

import argparse
from pathlib import Path

import numpy as np
from onnxruntime.quantization import (
    CalibrationDataReader,
    CalibrationMethod,
    QuantFormat,
    QuantType,
    quantize_static,
)

from common import ARTIFACTS_DIR, DATA_DIR

VERSION = "v1"


class LandmarkReader(CalibrationDataReader):
    def __init__(self, X: np.ndarray):
        self._iter = iter([{"landmarks": X[i : i + 1]} for i in range(len(X))])

    def get_next(self):
        return next(self._iter, None)


def quantize_model(model: str, calib_samples: int, seed: int = 42) -> Path:
    out_dir = ARTIFACTS_DIR / VERSION / model
    fp32 = out_dir / "model_fp32.onnx"
    int8 = out_dir / "model_int8.onnx"
    if not fp32.exists():
        raise SystemExit(f"missing {fp32}; run train.py --model {model} first")

    z = np.load(DATA_DIR / "dataset.npz", allow_pickle=False)
    Xtr = z["X"][z["split"] == 0].astype(np.float32)
    rng = np.random.default_rng(seed)
    idx = rng.choice(len(Xtr), size=min(calib_samples, len(Xtr)), replace=False)
    reader = LandmarkReader(np.ascontiguousarray(Xtr[np.sort(idx)]))

    quantize_static(
        str(fp32),
        str(int8),
        reader,
        quant_format=QuantFormat.QDQ,
        activation_type=QuantType.QUInt8,
        weight_type=QuantType.QInt8,
        per_channel=True,
        calibrate_method=CalibrationMethod.MinMax,
    )
    print(f"quantized {model}: {fp32.stat().st_size/1024:.1f} KB -> {int8.stat().st_size/1024:.1f} KB")
    return int8


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--model", choices=["mlp", "cnn", "all"], required=True)
    ap.add_argument("--calib-samples", type=int, default=500)
    args = ap.parse_args()
    models = ["mlp", "cnn"] if args.model == "all" else [args.model]
    for m in models:
        quantize_model(m, args.calib_samples)


if __name__ == "__main__":
    main()
