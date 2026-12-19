# BIM Constellation inference sidecar

Small Rust (`axum` + `ort`) HTTP service behind Laravel's `POST /api/infer/static`.

## Routes

| Method | Path | Auth | Purpose |
|---|---|---|---|
| GET | `/health` | public | liveness + loaded static model keys |
| POST | `/infer/static` | `Authorization: Bearer $SIDECAR_TOKEN` | raw 126-dim landmarks -> calibrated top-3 |
| POST | `/infer/sequence` | Bearer | v1.5 stub (returns 501) |

Static models are loaded and warmed up at startup from `$MODELS_DIR/registry.json` (default
`storage/app/models` relative to the repository root). The output matches §4.5 of the plan:
`{model_key, top:{label,p}, top3:[...], latency_ms}`.

## Run locally

Requires Rust 1.85+ and ONNX Runtime 1.31+ (`ort` loads it dynamically via `ORT_DYLIB_PATH`).
On Windows, the GNU toolchain + MinGW `gcc` on `PATH` is what was verified locally; a stale
`C:\Windows\System32\onnxruntime.dll` (1.17) is present on this machine, so `ORT_DYLIB_PATH` must
point at a 1.31+ DLL (for example the `onnxruntime.dll` shipped in Python's `onnxruntime` wheel).

```powershell
$env:ORT_DYLIB_PATH = "C:\path\to\onnxruntime.dll"
$env:SIDECAR_TOKEN = "dev-sidecar-token"   # same value as INFER_SIDECAR_TOKEN in Laravel
$env:MODELS_DIR = "..\storage\app\models"  # or absolute path
cargo run --release
```

Laravel `.env`:

```dotenv
INFER_SIDECAR_URL=http://127.0.0.1:8090
INFER_SIDECAR_TOKEN=dev-sidecar-token
```

## Test

```powershell
$env:ORT_DYLIB_PATH = "C:\path\to\onnxruntime.dll"
cargo test
```

The tests load the real `storage/app/models/registry.json` models and exercise health, bearer
auth, validation, calibrated top-3 output (default + pinned model key), and the sequence stub.
