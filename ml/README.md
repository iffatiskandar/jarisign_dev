# JariSign Phase 1 — static BIM landmark models

Phase 1 (model training & comparison) for fingerspelling A–Z + numbers 0–10, using
`Dataset_MSL` (Alphabet_MSL + Number_MSL) and the plan in
`jarisign_doc/edu/bim-constellation-plan.md` (§4, §9 P1).

Read [`../p0-p1-progress.md`](../p0-p1-progress.md) for consolidated P0 + P1 progress,
results, gates, the split/leakage caveat and testing/evaluation actions. Short version:
**MLP int8 is the recommended default**
(test macro-F1 0.9893, ECE 0.0277, 79 KB), but the dataset has no signer IDs, so
the split is time-block grouped and is **not** a true signer-independent gate.

## Pipeline

| Step | Script | Output |
|---|---|---|
| 1. Extract MediaPipe landmarks | `python ml/extract.py --workers 6` | `ml/data/landmarks.npz`, `meta.json`, `assets/hand_landmarker.task` |
| 2. Grouped split | `python ml/prepare.py [--block-size 25] [--seed 42]` | `ml/data/dataset.npz`, `splits.json` |
| 3. Train fp32 (+ calibration + ONNX) | `python ml/train.py --model mlp\|cnn [--epochs 40]` | `ml/artifacts/v1/<model>/model_fp32.onnx`, `model.pt`, `calibration.json`, `train_metrics.json` |
| 4. Quantise int8 (static QDQ, per-channel) | `python ml/quantize.py --model all` | `ml/artifacts/v1/<model>/model_int8.onnx` |
| 5. Evaluate / compare | `python ml/eval.py --split val --model all --quant all`<br>`python ml/eval.py --split test --model all --quant all --publish` | `ml/reports/runs/<split>/*.json`, `comparison_<split>.json/.md`; publish writes `ml/artifacts/registry.json` + `storage/app/models/` |
| 6. Self-checks | `python -m unittest discover -s ml/tests -v` | pass/fail (feature normalisation, mirror, split integrity, ONNX/int8 parity, registry sha256 + gates) |
| 7. Browser compare page | `cd ml/compare && npm install && cd ../.. && python ml/compare/serve.py` | http://127.0.0.1:8765/ |

Install Python deps: `pip install -r ml/requirements.txt`. The reference environment
had CPU-only `torch` (training these tiny models on CPU takes ~1–2 min).

## Feature contract (shared by Python and `compare/app.js`)

- Input: up to 2 hands × 21 landmarks × (x, y, z) = **126 floats**.
- Per hand: subtract wrist (`landmark[0]`), divide by mean wrist→MCP distance
  (joints 5, 9, 13, 17).
- Order hands left-to-right by mean x (wrist x is zero after centring).
- Missing hand slot = zeros. MediaPipe model: `ml/assets/hand_landmarker.task`
  (copied from the `signlandmarks` reference, Apache-2.0 MediaPipe asset).
- Mirror augmentation: negate x and swap hand slots. Training also adds Gaussian
  jitter σ=0.02 and per-joint dropout p=0.05.

## Comparison options

**CLI** — evaluate or filter any combination:

```powershell
python ml/eval.py --split test --model mlp --quant int8
python ml/eval.py --split val  --model cnn --quant fp32
python ml/eval.py --split test --model all --quant all --publish   # rebuild report + registry + storage
```

**Browser** (`ml/compare/serve.py`) — loads all four ONNX files (`MLP/1D-CNN ×
fp32/int8`) into ONNX Runtime Web WASM, runs MediaPipe HandLandmarker in-browser,
and lets you:

- compare all models/quantisations side by side on **test-split sample**, **uploaded
  image**, or **webcam frame** (with skeleton overlay),
- toggle any subset of model+quant combos,
- see calibrated top-3, confidence, temperature, latency, test metrics, and
  whether the prediction matches the test truth (for samples).

Port 8765, bound to 127.0.0.1. No frames leave the browser; test samples are read
from `ml/data/dataset.npz` (run `extract.py` + `prepare.py` first). `serve.py` uses
no-store for ONNX and `app.js` appends the model sha to the URL, so rebuilt artifacts
are never hidden by browser cache.

## Expanding the vocabulary

- Classes live in `ml/common.py` (`CLASSES`, `SOURCES`). To add words (e.g.
  `SingleWord_MSL`), add the folder to `SOURCES` (label = folder name) and add the
  labels to `CLASSES`, then re-run extract → prepare → train → quantize → eval.
- `Dataset_MSL` has no signer metadata. When signer IDs / session IDs become
  available, change `prepare.py` to group by signer instead of 25-frame blocks and
  update the caveat in the registry.
- `Dataset_MSL_Version 2` and `fami2` were intentionally not used (user chose
  `Dataset_MSL`); they can be added as external-session stress tests later.
- Continuous phrases (GRU+CTC) are deferred: this dataset only has isolated frames.
