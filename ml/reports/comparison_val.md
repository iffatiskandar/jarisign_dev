# Model comparison — val split

| Model | Quant | Size (KB) | Accuracy | Macro-F1 | ECE (cal) | ECE (raw) | p50 (ms) | p95 (ms) | int8 ΔF1 | Gate F1≥0.90 | Ship default |
|---|---|---:|---:|---:|---:|---:|---:|---:|---:|---|---|
| 1D-CNN | fp32 | 314.7 | 1.0000 | 1.0000 | 0.0460 | 0.0850 | 0.06 | 0.06 | — | PASS |  |
| 1D-CNN | int8 | 100.6 | 1.0000 | 1.0000 | 0.0457 | 0.0844 | 0.05 | 0.06 | +0.00 pts | PASS |  |
| MLP | fp32 | 275.3 | 1.0000 | 1.0000 | 0.0396 | 0.0520 | 0.02 | 0.02 | — | PASS |  |
| MLP | int8 | 79.1 | 1.0000 | 1.0000 | 0.0394 | 0.0518 | 0.02 | 0.02 | +0.00 pts | PASS | YES |

Recommended default: **mlp int8** (macro-F1 1.0000)

Latency measured on desktop CPU batch=1 (not the mid-Android target device). int8 becomes default only if held-out F1 drop ≤ 1 pt.
