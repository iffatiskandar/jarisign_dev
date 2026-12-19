# BIM Constellation — P0 & P1 Progress (single consolidated record)

Last updated: 2026-12-18
Plan: `C:\Users\ahmad\Desktop\2_work\2_degree\jarisign_doc\edu\bim-constellation-plan.md` (§9 P0, P1)
Repo: `C:\laragon\www\jarisign_dev`

This file merges the Phase 0 foundations status and the Phase 1 model training & comparison
results, including what is verified, what is blocked, and the concrete testing/evaluation actions
that remain.

---

## 1. Key points (re-elaborated)

### P0 — Foundations (6 of 7 items done; 1 blocked on host credentials)
- Done and present in the repo: Laravel 13 + Livewire 4 + Tailwind 4 shell, SQLite local env +
  Supabase pooler block in `.env.example` (`DB_EMULATE_PREPARES` wired), CI workflow
  (`.github/workflows/ci.yml`: Pint, asset build, `php artisan test`), design tokens
  (void/nebula indigo/horizon amber/star white), pre-paint dark/light toggle persisted in
  `localStorage`, reduced-motion support, skip link, placeholder landing page, `Dockerfile`
  (`php:8.3-apache`, `$PORT`), `render.yaml`, and `supabase/buckets.sql` (private `signs` and
  `models` buckets).
- **Supabase is already set up and verified (2026-12-19):** `.env` points at the Supabase
  Postgres transaction pooler (`pgsql`, port 6543, `DB_SSLMODE=require`,
  `DB_EMULATE_PREPARES=true`), the base migrations have run on it, and a live query of
  `storage.buckets` returns the private `models` and `signs` buckets.
- Remaining P0 work: record the host decision and get staging reachable (needs host
  credentials). Laravel Storage is still `local`; wiring Supabase Storage/signed URLs is P3.
  The Dockerfile has not been built locally (no Docker daemon on the dev machine).

### P1 — Static model pipeline (delivered for fingerspelling + numbers)
- **Scope delivered:** BIM fingerspelling A–Z + numbers 0–10 (37 classes), `Dataset_MSL`
  (`Alphabet_MSL` + `Number_MSL`).
- **Data:** 12,150 input images → **12,047** frames with MediaPipe hand landmarks (99.15%);
  103 (0.85%) had no detectable hand. MediaPipe HandLandmarker Tasks API, up to 2 hands.
- **Feature contract (126-dim):** up to 2 hands × 21 landmarks × (x, y, z); per hand subtract
  wrist, divide by mean wrist→MCP distance (joints 5/9/13/17); hands ordered left-to-right by
  mean x; missing hand slot = zeros. Shared by Python (`ml/common.py`) and the browser compare
  page (`ml/compare/app.js`).
- **Augmentation:** horizontal mirror (negate x + swap hand slots), Gaussian jitter σ=0.02,
  whole-joint dropout p=0.05, plus label smoothing 0.05.
- **Split:** `Dataset_MSL` has **no signer IDs**; each class looks like one near-continuous
  capture session. Split is **time-block grouped** per class (25 consecutive frames per block,
  484 groups, seed 42): 8,347 train / 1,850 val / 1,850 test. Adjacent frames never straddle
  splits, but the same signer/session is represented in all three splits.
- **Models trained:** MLP (70,949 params, best epoch 14) and 1D-CNN (76,453 params, best
  epoch 7); fp32 ONNX + static QDQ per-channel int8 ONNX for each (4 artifacts).
- **Calibration:** temperature scaling on val logits; plain NLL collapsed T to its lower bound
  because val is perfectly separable, so the fit uses 2%-smoothed targets. T = 0.9338 (MLP),
  0.8416 (1D-CNN); held-out ECE improved for all four models and stays ≤ 0.05.
- **Gate caveat:** validation macro-F1 is 1.0000 for all four models and test is near-ceiling;
  these scores are an **upper bound / pipeline sanity result**, not proof of the plan §4.6
  signer-independent gate. A true signer-independent split needs signer metadata or more
  signer-diverse captures.
- **Main error mode:** J↔I (motion letter J looks like I in a static hold). MLP errors are
  essentially only J→I; 1D-CNN also confuses G↔H, P↔J, O↔0.
- **int8:** 3.1–3.6× smaller (MLP 275.3→79.1 KB, CNN 314.7→100.6 KB), F1 delta within
  ±0.16 pt, ECE ≤ 0.05. No measurable latency speedup on this desktop host (tiny models,
  0.02–0.06 ms); mid-Android latency still to be measured.
- **Default chosen:** **MLP int8** (`static-mlp-int8-v1`, macro-F1 0.9893, ECE 0.0277, 79.1 KB)
  — int8 default rule satisfied (F1 drop ≤ 1 pt).
- **Switcher / comparison:** CLI flags on `ml/eval.py` + local browser compare page
  (`ml/compare/serve.py`, ONNX Runtime Web WASM + MediaPipe in-browser, any subset of the 4
  models, test sample / upload / webcam, skeleton overlay, calibrated top-3, latency).
  Verified in Chromium: `ready · 4/4 models loaded`; sample `5` and `J` predicted correctly,
  CNN less confident on J (62–63%) than MLP (96.5%).
- **Registry & storage:** `ml/artifacts/registry.json` and published copy
  `storage/app/models/registry.json` + `storage/app/models/v1/<model>/model_<quant>.onnx` and
  `calibration.json`, SHA-256 checked by tests. Laravel `model_registry` DB table remains P2.
- **Blocked/deferred:** GRU+CTC phrase model (dataset has only isolated frames, no continuous
  sequences or gloss alignments) → documented as v1.5 candidate. Signer-aware split blocked on
  missing signer metadata.
- **Reference use:** used the `signlandmarks` repo's MediaPipe HandLandmarker Tasks API pattern
  and `hand_landmarker.task` asset; did not reuse its 64-dim handedness feature. SignDETR was
  not used.

---

## 2. P0 progress detail

| Item | Status | Evidence / note |
|---|---|---|
| Repo, CI (Pint + tests + asset build), envs | Done | `.github/workflows/ci.yml`; `.env.example` SQLite local + commented Supabase pooler block (port 6543, `DB_SSLMODE=require`, `DB_EMULATE_PREPARES=true`) |
| Laravel 13 + Livewire 4 scaffold; `supabase/buckets.sql` written | Done | `composer.json` (Laravel 13, Livewire 4); `supabase/buckets.sql` creates private `signs`, `models` buckets |
| Supabase project created + `buckets.sql` applied | Done (verified 2026-12-19) | `.env` uses Supabase Postgres pooler (port 6543, SSL require); base migrations ran (`users`, `cache`, `jobs`); live `select id, name, public from storage.buckets` returns `models` + `signs`, both private. Laravel Storage disk still `local` (Supabase Storage integration is P3) |
| Design tokens, dark/light toggle, layout shell, placeholder landing | Done | `resources/css/app.css`, `resources/views/components/layouts/app.blade.php` (pre-paint theme script, `prefers-reduced-motion`), `home.blade.php`; `tests/Feature/HomeTest.php` asserts toggle, skip link, pre-paint theme resolution, placeholder motif |
| Deploy artifacts: `Dockerfile`, `render.yaml` | Done | `Dockerfile` multi-stage `php:8.3-apache` with `$PORT`; `render.yaml` free Docker web service, `healthCheckPath: /up`; not built locally (no Docker daemon) |
| Host decision recorded + staging reachable | Pending | Needs host credentials (Cloud Run card vs Render keep-warm vs Oracle Always Free); README has deploy commands |

P0 exit ("deploy pipeline green, staging reachable") is **not yet satisfied** — blocked on
external accounts/credentials, not code.

---

## 3. P1 progress detail

### 3.1 Pipeline and files

| Step | Script | Output |
|---|---|---|
| Extract landmarks | `python ml/extract.py --workers 6` | `ml/data/landmarks.npz`, `meta.json`, `ml/assets/hand_landmarker.task` |
| Grouped split | `python ml/prepare.py` | `ml/data/dataset.npz`, `splits.json` |
| Train + calibrate + ONNX fp32 | `python ml/train.py --model mlp\|cnn --epochs 40` | `ml/artifacts/v1/<model>/model_fp32.onnx`, `model.pt`, `calibration.json`, `train_metrics.json` |
| int8 quantise | `python ml/quantize.py --model all` | `ml/artifacts/v1/<model>/model_int8.onnx` |
| Eval / compare / publish | `python ml/eval.py --split test --model all --quant all --publish` | `ml/reports/runs/<split>/*.json`, `comparison_<split>.json/.md`, registry + `storage/app/models/` |
| Self-checks | `python -m unittest discover -s ml/tests -v` | 7/7 pass |
| Browser compare page | `cd ml/compare && npm install`, `python ml/compare/serve.py` | `http://127.0.0.1:8765/` |

Feature, extraction, training and export details are in `ml/README.md`; raw metrics and confusion
matrices are in `ml/reports/runs/` and `ml/reports/comparison_test.md`.

### 3.2 Held-out test results (time-block split, 1,850 frames)

| Model | Quant | Size | Accuracy | Macro-F1 | ECE cal | ECE raw | p95 (desktop CPU) | int8 ΔF1 | F1 gate | Ship default |
|---|---|---:|---:|---:|---:|---:|---:|---:|---|---|
| 1D-CNN | fp32 | 314.7 KB | 0.9805 | 0.9802 | 0.0364 | 0.0756 | 0.06 ms | n/a | PASS* | |
| 1D-CNN | int8 | 100.6 KB | 0.9789 | 0.9786 | 0.0369 | 0.0749 | 0.07 ms | +0.16 pts | PASS* | |
| MLP | fp32 | 275.3 KB | 0.9892 | 0.9887 | 0.0278 | 0.0405 | 0.02 ms | n/a | PASS* | |
| MLP | int8 | 79.1 KB | 0.9897 | 0.9893 | 0.0277 | 0.0396 | 0.02 ms | -0.06 pts | PASS* | **YES** |

\* Passes ≥ 0.90 on this time-block split; not signer-independent. Validation split: all four
models macro-F1 1.0000, accuracy 1.0000.

Per-class failures (test):
- **MLP** (fp32/int8): only J wrong — J→I 20/19 of 50; J F1 0.750/0.765, I F1 0.833/0.840;
  other 35 classes F1 1.0.
- **1D-CNN fp32:** J→I 17, G→H 13, P→J 4, O→0 2; lowest F1: J 0.759, G 0.851, I 0.855,
  H 0.885, P 0.958, O 0.980, 0 0.980. int8: P→J 6, O→0 3; P F1 0.936, O 0.969, 0 0.971.

int8/fp32 top-1 agreement on the 1,850 test frames is ≥ 0.97 for both models (asserted in
`ml/tests/test_pipeline.py`).

### 3.3 Gates vs plan §4.6

| Gate | Status |
|---|---|
| Static macro-F1 ≥ 0.90 on held-out signers | **Not truly verified** — time-block split passes (0.9893); signer-independent split blocked by missing signer IDs |
| ECE ≤ 0.05 | Pass — all four models 0.0277–0.0369 |
| p95 ≤ 150 ms end-to-end on mid Android | **Not verified** — desktop CPU 0.02–0.06 ms model-only; browser WASM ~0.1–0.3 ms model-only; no device/camera/MediaPipe end-to-end measurement |
| Rejection rate ≤ 8% clean / false-accept ≤ 2% | **Not measured** — no rejection ("not sure") threshold/class yet |

### 3.4 Verification performed

- `python -m unittest discover -s ml/tests -v`: 7/7 pass — feature normalisation, two-hand
  ordering, mirror involution, ECE/temperature, split group integrity + class stratification,
  registry SHA-256 + gate checks, ONNX output shape + int8/fp32 agreement.
- Browser compare page in Chromium (desktop): 4/4 ONNX models loaded and warmed up on WASM;
  test-split samples `A`, `5`, `J` produced expected top-1 with skeleton overlay; calibrated
  confidences varied sensibly (e.g. J: CNN ~62–63%, MLP 96.5%).
- Not yet exercised: webcam capture and image-upload UI path (no camera input / not manually
  clicked), mobile devices, and real unseen signers.

---

## 4. Testing & evaluation actions

Ordered by what most affects whether the model can be claimed as shippable. Each action has an
acceptance check.

### A. Validate the model honestly (before relying on the gate)

1. **True signer-independent evaluation (highest priority).**
   - Get signer/session IDs for each frame (ask dataset owner, or annotate by clustering
     sessions/signers). If impossible, collect additional signers (target ≥ 3–5 signers per
     class; numbers and letters both).
   - Change `ml/prepare.py` to group by signer ID instead of 25-frame blocks; freeze the split
     (write signer IDs into `splits.json`); re-run `train.py`, `quantize.py`, `eval.py --publish`.
   - Acceptance: no signer appears in more than one split; report per-signer and per-class
     macro-F1 + confusion matrix; gate macro-F1 ≥ 0.90, ECE ≤ 0.05.
   - Until then, label reported metrics "time-block split, upper bound" everywhere.

2. **External-session stress test (cheap, available now).**
   - Extract `Dataset_MSL_Version 2` (`AlphabetsV2` + `NumberV2`) and/or `fami2` as a
     test-only set (do not tune on it); evaluate existing frozen `v1` artifacts.
   - Acceptance: record accuracy/F1/ECE drop vs in-split test and top confusions per source;
     decide whether failures are domain shift (framing/lighting) or class confusion.
   - This does not replace action 1 but exposes how optimistic the current numbers are today.

3. **Rejection / "not sure" behaviour.**
   - Implement a rejection policy (confidence and/or margin/entropy threshold tuned on val, or
     explicit background/unknown class), and return `not_sure` below threshold.
   - Test on: clean held-out sign frames, no-hand frames, background-only frames, wrong-sign
     frames, motion letters J/Z.
   - Acceptance: clean rejection ≤ 8%, false-accept ≤ 2% (plan §4.6); per-threshold curve saved
     in the report. Note the current pipeline has no rejection path at all.

4. **Motion letters and hard classes.**
   - Evaluate J and Z separately: static hold cannot capture motion; decide whether to exclude
     J/Z from static L1 (teach them only in a sequence module) or add a small temporal model.
   - Re-check confusion pairs (J→I, G↔H, P→J, O↔0) with targeted extra frames/signers.
   - Acceptance: no motion letter is scored by a purely static classifier, or its accuracy is
     explicitly reported as unreliable.

5. **End-to-end device latency & runtime.**
   - On a mid-range Android 2020+ device in Chrome: camera frame → MediaPipe HandLandmarker
     (WASM/GPU) → 126-dim normalisation → ONNX Runtime Web (WASM; try WebGL/WebGPU where
     available) → UI. Measure p50/p95 over ≥ 100 frames, fp32 vs int8, and model load/cache time.
   - Verify the QDQ int8 models run correctly in ORT Web on that device (they worked on desktop
     Chromium in this pass).
   - Acceptance: p95 ≤ 150 ms end-to-end; if int8 is not faster or fails on device, keep MLP fp32
     (275 KB) as default instead; update `registry.json` `recommended_default`.

6. **Browser compare page completion.**
   - Manual/automated check of the upload path (image file) and webcam path (live frame),
     toggling model subsets, no-hand frame, and accessibility (keyboard reachable controls,
     labels, reduced motion).
   - Acceptance: all 4 models load on a cold browser start; upload and webcam each produce a
     prediction with skeleton overlay; toggles change the cards; no console errors.

### B. Make evaluation repeatable / gate it in CI

7. **CI model regression job.**
   - Add a Python job (or step) to `.github/workflows/ci.yml`: install `ml/requirements.txt`
     + `ml/compare` npm deps only if needed; run `python -m unittest discover -s ml/tests -v`
     and a fixed-holdout evaluation of the published `v1` ONNX artifacts.
   - Acceptance: CI fails if macro-F1 drops below the recorded baseline/gate, ECE > 0.05, SHA-256
     in `registry.json` differs from artifact, or int8/fp32 agreement drops below 0.97.
   - Also verify existing PHP side still green: `php artisan test` and `./vendor/bin/pint --test`.

8. **Reproducibility record.**
   - Store in `registry.json` / report: dataset path + per-file hash or content hash of
     `landmarks.npz`, split seed/block size, training seed, torch/onnxruntime/mediapipe versions,
     and the exact command lines. Re-run training with seed 42 and confirm identical test metrics.
   - Acceptance: a fresh checkout can regenerate the same registry metrics and artifact hashes
     (or documented tolerance).

### C. Handoff and expansion

9. **P2 registry handoff.**
   - Add the `model_registry` migration/seeder (P2) and import
     `storage/app/models/registry.json`; make `model_version` mandatory on model-scored rows;
     wire the Laravel Storage disk to Supabase Storage (S3-compatible endpoint + keys) and
     serve the existing private `models` bucket via signed URLs; the project and buckets already
     exist.
   - Acceptance: `/api/models` returns the same four entries with default flag and metrics.

10. **Vocabulary and data expansion.**
    - Add `SingleWord_MSL` classes (AWAK, MAAF, MAKAN, MINUM, SALAH, SAYA, TOLONG) by extending
      `CLASSES`/`SOURCES` in `ml/common.py`; re-run extract → prepare → train → quantize → eval
      with new `version` (e.g. `v2`) and keep `v1` artifacts; compare per-class F1 and class
      balance.
    - Collect/curate signer-diverse frames for all added classes before the pilot.
    - Acceptance: per-class F1 reported for every class; no regression beyond agreed threshold
      on numbers/letters; registry versioned separately.

11. **Phrase model unblock (v1.5).**
    - Only after continuous sequence data exists: define frame-window + gloss format, split by
      signer/session, train GRU+CTC baseline, evaluate macro-F1 ≥ 0.80 and WER ≤ 0.25 on
      held-out signers.
    - Acceptance: sequence dataset documented; phrase model registered separately (task:
      sequence) and not mixed into static default.

### Quick command reference for the checks above

```powershell
# Phase 1 self-checks (already passing)
python -m unittest discover -s ml\tests -v

# Re-evaluate any model / quantisation / split
python ml\eval.py --split test --model mlp --quant int8
python ml\eval.py --split test --model all --quant all --publish

# Local comparison page (test sample / upload / webcam)
cd ml\compare; npm install; cd ..\..
python ml\compare\serve.py            # http://127.0.0.1:8765/

# P0 checks
php artisan test
.\vendor\bin\pint --test
npm run build
```

---

## 5. Blocked / open risks

- No signer IDs in `Dataset_MSL` → signer-independent gate cannot be verified yet.
- No continuous sequence data → GRU+CTC phrases deferred (v1.5).
- No rejection/"not sure" path, so rejection and false-accept rates are unmeasured.
- Mid-Android and camera/MediaPipe end-to-end latency unmeasured; int8 showed no desktop speedup
  on these tiny models, so default choice on device may differ.
- Webcam/upload UI paths of the compare page were not exercised in this environment.
- P0 remaining external setup: host choice + staging reachable (Supabase project, DB and
  buckets are already in place).
