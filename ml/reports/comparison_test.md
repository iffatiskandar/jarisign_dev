# Model comparison - test split

| Model | Quant | Size (KB) | Accuracy | Macro-F1 | ECE (cal) | ECE (raw) | p50 (ms) | p95 (ms) | int8 dF1 | Gate F1>=0.90 | Ship default |
|---|---|---:|---:|---:|---:|---:|---:|---:|---:|---|---|
| 1D-CNN | fp32 | 314.7 | 0.9805 | 0.9802 | 0.0364 | 0.0756 | 0.05 | 0.06 | n/a | PASS |  |
| 1D-CNN | int8 | 100.6 | 0.9789 | 0.9786 | 0.0369 | 0.0749 | 0.06 | 0.07 | +0.16 pts | PASS |  |
| MLP | fp32 | 275.3 | 0.9892 | 0.9887 | 0.0278 | 0.0405 | 0.02 | 0.02 | n/a | PASS |  |
| MLP | int8 | 79.1 | 0.9897 | 0.9893 | 0.0277 | 0.0396 | 0.02 | 0.02 | -0.06 pts | PASS | YES |

Recommended default: **mlp int8** (macro-F1 0.9893)

Latency measured on desktop CPU batch=1 (not the mid-Android target device). int8 becomes default only if held-out F1 drop <= 1 pt.
