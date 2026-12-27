# JariSign — Progress (P0–P4, single source of truth)

Last updated: 2026-12-28
Plan: `C:\Users\ahmad\Desktop\2_work\2_degree\jarisign_doc\edu\bim-constellation-plan.md` (§9 phases + §10 risks)
Repo: `C:\laragon\www\jarisign_dev`

This is the **only progress record** for phases P0–P4. It merges the former
`p0-p1-progress.md`, `p2-progress.md` and `p3-progress.md` (deleted; do not recreate separate
phase files). Update this file at the end of every work session and keep the plan checkboxes in
sync.

---

## 1. Status at a glance

| Phase | Scope | Status | Exit criterion |
|---|---|---|---|
| **P0** Foundations | Laravel/Livewire shell, tokens, envs, CI, Supabase project/buckets, deploy artifacts | **7/7 done** — **Render** chosen; staging live at https://bim-constellation.onrender.com (Dockerfile built by Render); A4 HTTPS scheme fixed + live-verified 2026-12-28; open live defect: demo sign-asset files (B3) | **Met:** CI green, Render staging reachable (`/up` 200); auth/API/Telegram verified live (see baseline) |
| **P1** Model training & comparison | Static fingerspelling A–Z + numbers 0–10 (MLP + 1D-CNN, fp32/int8), eval harness, registry, browser compare | **Static pipeline delivered**; GRU+CTC phrases blocked (no sequence data); signer-independent gate blocked (no signer IDs) | Partial: time-block split passes F1/ECE; signer-independent gate + mobile latency unverified |
| **P2** DB & CRUD | Migrations, policies/roles, Livewire CRUD, audit logging, soft deletes, seeders | **Done** — Live Supabase migrated (batch 2) + seeded; L1 modules only | **Met:** full CRUD via UI, policy tests pass (36 tests / 201 assertions at P2 close) |
| **P3** API & integration | Attempts/SRS/metrics API, browser-only ORT-web inference, Telegram bot, notifications, signed asset URLs | **Done offline** — Telegram bot live: token/secret set, webhook registered to Render, onboarding + `/link` verified in live DB (1 verified account, 1 used link code); S3 signed redirects still pending | **Met:** attempt → score → SRS update → metric visible (tests); PHP 80 tests / 709 assertions, JS 9; Telegram live link verified 2026-12-21 |
| **P4** Interface & flow | Landing art, student flow, teacher metrics/exports, sign library, debug panel, model switcher, gloss transcript | **Done offline (E1–E7)** + system/UI audit fixes (2026-12-21) + staff dashboard/Admin menu/role landing (2026-12-28) + chunked L1 modules and reinforcement loop (2026-12-28) + client-only inference (2026-12-28) + 22-finding security audit implemented (2026-12-28, `audit.md` all fixed) — live camera/MediaPipe/ORT browser E2E pending; manual SRS review UI not built; E8 deferred | **Met by tests only:** PHP 106 tests / 787 assertions, JS 9; all roles' routes/flows covered without DB edits; real browser camera unverified; only 3 demo SVG assets (404 on staging until seeder re-run) |
| **P5–P6** | Testing & hardening, pilot | **Not started** | See §4F–G and plan §9 |

### Verified baseline (2026-12-28)

- `php artisan test`: **106 passed, 787 assertions** (SQLite `:memory:`; re-run 2026-12-28 after the
  security-audit fixes). The jump from 80→106 covers the 26-case `AuditFixTest` plus updated
  assertions for the new behavior (SRS review no longer creates cards, debug panel admin-only).
- `vendor\bin\pint --test`: clean (re-run 2026-12-28).
- `npm run test:js`: **9 passed** (7 ORT client-only tests + 2 capture, including `captureDecision`;
  re-run 2026-12-28); `npm run build`: green on 2026-12-28 (copies runtime assets into gitignored
  `public/ort`, `public/mediapipe/wasm`, `public/models`).
- Python ML tests: **7 passed** (re-run 2026-12-28). Rust sidecar and its tests were removed with
  server-side inference on 2026-12-28.
- **Git:** HEAD `eac3056` (`inference fix`) with earlier dashboard/brand commits below it.
  **Uncommitted working tree (2026-12-28):** practice-result/reinforcement/chunked-module work plus
  client-only inference cleanup (removed `InferController`, `/learn/infer`, `/api/infer/*`, sidecar
  source, and widget mode selector). GitHub Actions not re-checked for this working tree.
  Live Supabase below still reflects the pre-chunked seed state (2 modules); run `ModuleSeeder`
  to apply the 7 chunks.
- **Live Supabase** (project pointed to by local `.env`): all 14 migrations ran (batches 1–4); counts
  on 2026-12-22, re-verified 2026-12-28: **37 signs, 2 modules, 4 model_registry, 3 demo
  `sign_assets`** (local-disk SVG fixtures from `DemoDataSeeder`), **18 users** (1 admin, 3 teachers,
  13 students, 1 parent; 14 `@example.test` demo accounts), 1 `telegram_accounts`, 2
  `guardian_links`, 3 classes (2 demo + `Class 01`), **4 assessments, 37 milestones, 36 checkins,
  1 personal_access_tokens**, 33 attempts, 418 srs_cards, 618 srs_reviews, 618 attempt_frames, 6
  feedback, 4 threads, 9 messages, 4 announcements, 2 notifications, 197 audit_logs. Private buckets
  `models` + `signs` exist; **`storage.objects` has 0 rows** (no uploaded objects yet).
- **Live staging (Render):** https://bim-constellation.onrender.com — `/up` and `/library` return
  **200** on 2026-12-28; after `47fce5a` deployed, `/library` asset URLs are `https://` (A4
  live-verified) and `/teach/students` is deployed (unauthenticated request lands on login).
  Built from `render.yaml` (`runtime: docker`) → Dockerfile build/run proven via Render.
- **Live Telegram:** `@jarisignbot`; `TELEGRAM_BOT_TOKEN` + `TELEGRAM_WEBHOOK_SECRET` set in
  local `.env`; `getWebhookInfo` (2026-12-22) shows webhook
  `https://bim-constellation.onrender.com/webhooks/telegram/<secret>`, `pending_update_count: 0`;
  live DB has 1 verified `telegram_accounts` row (parent user created 2026-12-21 20:47) and 1 used
  `guardian_link_codes` row → `/start` → contact share → `/link` verified live (not re-checked
  2026-12-28).
- **Live defects found 2026-12-22 (A4 closed 2026-12-28; open: A5/B3):**
  1. Every URL generated on staging was `http://` (CSS/JS/fonts, `/login` form action, signed
     `/assets/signs/{id}` links) on the HTTPS site — Laravel didn't trust Render's proxy scheme
     and/or `APP_URL` was not `https://` → mixed-content blocking + redirects on POST. **Fixed in
     `47fce5a` (trustProxies + forced HTTPS in production) and live-verified 2026-12-28:** `/library`
     now emits `https://` asset URLs.
  2. The 3 demo `sign_assets` files exist only in this machine's local `storage/app/private/signs/`
     (generated by `DemoDataSeeder`, untracked); on Render `/assets/signs/1` returns **404**
     (signed URL valid for http scheme, file missing).

---

## 2. Links & file map

### Requirements & repo docs

- Plan (requirements, §9 checkboxes, §4.6 gates): `C:\Users\ahmad\Desktop\2_work\2_degree\jarisign_doc\edu\bim-constellation-plan.md`
- [README.md](README.md) — overview/status, local setup, demo data, Supabase env notes, checks, deploy commands.
- [.env.example](.env.example) — all env vars (Supabase pooler block, Telegram, models disk).
- [supabase/buckets.sql](supabase/buckets.sql) — private `signs` + `models` buckets.
- [Dockerfile](Dockerfile), [render.yaml](render.yaml), [.github/workflows/ci.yml](.github/workflows/ci.yml).

### Application code

| Area | Files |
|---|---|
| Routes | [routes/api.php](routes/api.php), [routes/web.php](routes/web.php), [bootstrap/app.php](bootstrap/app.php) |
| API controllers | [app/Http/Controllers/Api/](app/Http/Controllers/Api/) (`AttemptController`, `SrsController`, `MetricsController`, `SignController`, `ModelController`) |
| API request validation | [app/Http/Requests/StoreAttemptRequest.php](app/Http/Requests/StoreAttemptRequest.php) |
| Signed asset controllers | [app/Http/Controllers/Assets/](app/Http/Controllers/Assets/) (`SignAssetController`, `ModelFileController`) |
| Telegram webhook | [app/Http/Controllers/Telegram/TelegramWebhookController.php](app/Http/Controllers/Telegram/TelegramWebhookController.php) |
| Services | [app/Services/Attempts/AttemptService.php](app/Services/Attempts/AttemptService.php), [app/Services/Srs/SrsScheduler.php](app/Services/Srs/SrsScheduler.php), [app/Services/Assets/AssetUrl.php](app/Services/Assets/AssetUrl.php), [app/Services/Telegram/TelegramBot.php](app/Services/Telegram/TelegramBot.php), [app/Services/Telegram/TelegramClient.php](app/Services/Telegram/TelegramClient.php), [app/Services/Transcript/GlossTranscript.php](app/Services/Transcript/GlossTranscript.php) |
| Policies | [app/Policies/](app/Policies/) (6 policies + `manage-users` gate) |
| Livewire UI | [app/Livewire/](app/Livewire/) + [resources/views/livewire/](resources/views/livewire/); P3: `Notifications/Index`, `Teach/ClassShow` link codes, `Teach/FeedbackIndex` inbox/reply; P4: `Student/Onboarding`, `Student/Metrics`, `Learn/ModulePlayer`, `Learn/SignLibrary`, `Messages/Index`, `Teach/ClassMetrics`, `Teach/StudentIndex` (all-students directory + search), `Debug/Panel`, `Http/Controllers/Teach/ClassExportController` |
| Notifications | [app/Notifications/FeedbackReplied.php](app/Notifications/FeedbackReplied.php), [app/Models/Feedback.php](app/Models/Feedback.php), [app/Models/GuardianLinkCode.php](app/Models/GuardianLinkCode.php) |
| ORT-web wrapper (client-only) | [resources/js/infer/ort-client.js](resources/js/infer/ort-client.js), [resources/js/infer/features.js](resources/js/infer/features.js), [resources/js/infer/capture.js](resources/js/infer/capture.js) (MediaPipe + ORT camera widget), [resources/views/components/capture-widget.blade.php](resources/views/components/capture-widget.blade.php), [scripts/copy-runtime-assets.mjs](scripts/copy-runtime-assets.mjs), [tests/js/ort-client.test.mjs](tests/js/ort-client.test.mjs), [tests/js/capture.test.mjs](tests/js/capture.test.mjs) |
| Config | [config/services.php](config/services.php) (`telegram`), [config/filesystems.php](config/filesystems.php) (`models` disk) |
| Migrations | [database/migrations/](database/migrations/) — P2 8 grouped files + P3 3 files |
| Seeders | [database/seeders/](database/seeders/) — `DatabaseSeeder`, `SignSeeder`, `ModuleSeeder`, `ModelRegistrySeeder` |
| Model pipeline | [ml/README.md](ml/README.md), [ml/artifacts/registry.json](ml/artifacts/registry.json), [ml/reports/](ml/reports/), [ml/compare/](ml/compare/) |
| Model artifacts | [storage/app/models/registry.json](storage/app/models/registry.json), `storage/app/models/v1/<model>/` (fp32 + int8 ONNX) |
| Feature tests | [tests/Feature/](tests/Feature/) — `ApiTest`, `AssetsTest`, `TelegramTest`, `NotificationsAndLinkCodeTest`, `P4InterfaceTest`, plus P0–P2 suites |

### Routes added in P3

- Web signed: `GET /assets/signs/{signAsset}` (`assets.show`), `GET /models/{modelRegistry}/file` (`models.file`).
- Webhook: `POST /webhooks/telegram/{secret}` (CSRF excluded).
- Web auth: `GET /notifications` (`notifications.index`).
- API: see §6.4 route table.

### Routes added in P4

- Public: `GET /library` (`library.index`, `Learn\SignLibrary`).
- Auth: `GET /messages` (`messages.index`), `GET /learn/onboarding` (`learn.onboarding`),
  `GET /learn/metrics` (`learn.metrics`), `GET /learn/modules/{module}/play` (`learn.modules.play`).
- Teacher/admin (guarded in component/controller): `GET /teach/students` (`teach.students`,
  `Teach\StudentIndex` — all students, search by name/email, class + attempt stats),
  `GET /teach/classes/{class}/metrics` (`teach.classes.metrics`),
  `GET /teach/classes/{class}/export/{format}` (`teach.classes.export`, format `csv|json`),
  `GET /teach/debug` (`teach.debug`).

### External documentation links

- Telegram Bot API (`setWebhook`/`getWebhookInfo`/`sendMessage`): https://core.telegram.org/bots/api
- Supabase Storage (S3-compatible access + signed URLs): https://supabase.com/docs/guides/storage
- ONNX Runtime Web: https://onnxruntime.ai/docs/tutorials/web/
- MediaPipe HandLandmarker: https://ai.google.dev/edge/mediapipe/solutions/vision/hand_landmarker
- Render Blueprint: https://render.com/docs/blueprint-spec
- Cloud Run deploy: https://cloud.google.com/run/docs/deploying

---

## 3. Progress updates

### 2026-12-18 — P1 static model pipeline complete
- Trained MLP + 1D-CNN on `Dataset_MSL` (A–Z + numbers 0–10, 37 classes); exported fp32 and
  QDQ per-channel int8 ONNX; selected **MLP int8** (`static-mlp-int8-v1`, test macro-F1 0.9893)
  as default. Registry published to `ml/artifacts/registry.json` + `storage/app/models/`.
- 7 Python unit tests pass; browser compare page loaded 4/4 models on WASM in Chromium.
- Blocked/deferred on data: signer-independent split (no signer IDs), GRU+CTC phrases (no
  continuous sequence data), rejection threshold, mid-Android latency.

### 2026-12-19 — P0 foundations verified up to external hosting
- Supabase project live via transaction pooler (`pgsql`, port 6543, `DB_SSLMODE=require`,
  `DB_EMULATE_PREPARES=true`); base migrations ran; `storage.buckets` query confirmed private
  `models` + `signs` buckets.
- Repo shell/design tokens/theme toggle/CI (`Pint` + tests + asset build) and deploy artifacts
  (`Dockerfile`, `render.yaml`) in place. Docker image not built (no Docker daemon on this machine).
- Still open: record host decision and deploy staging (needs host credentials).

### 2026-12-19 — P2 DB & CRUD complete and seeded on Supabase
- Fortify auth (registration student/teacher, login, logout, password reset; 2FA/passkeys trimmed).
- 8 grouped migrations applied to Supabase (batch 2); seeders ran (Signs 37, Modules 2 L1 with
  26 + 11 items, ModelRegistry 4, admin bootstrap). 36 tests / 201 assertions passed; Pint + Vite build green.
- Policies/roles/CRUD/audit/soft deletes delivered as minimal functional Livewire UI (P4 is the real UI).

### 2026-12-19 — P3 API & integration complete offline
- Added Sanctum + `personal_access_tokens`; attempts/SRS/metrics API; server-authoritative scoring
  and FSRS-lite SRS; signed asset/model URLs; ORT-web wrapper (Node tests); Rust sidecar
  (`axum` + `ort`, 5 tests + release build); Telegram onboarding/link codes/commands/feedback;
  in-app notifications + Telegram reply push; signed asset routes.
- P3 migrations applied to live Supabase (batches 3–4): `personal_access_tokens`,
  `guardian_link_codes`, feedback reply columns, later `feedback.student_id`.
- Tests: PHP 51 / 469 assertions, JS 7, Rust 5; Pint clean; Vite build green.
- Parent feedback routing tightened during testing: `feedback.student_id` added so only the
  child's class teacher can view/reply (even when one parent has children in different classes);
  student attempts on unpublished modules now return 403.

### 2026-12-19 — Progress docs consolidated
- `p0-p1-progress.md`, `p2-progress.md`, `p3-progress.md` merged into this `progress.md` as the
  single source of truth; README + plan status references updated. Next phases/actionables below.

### 2026-12-20 — P4 interface & flow delivered offline (E1–E7)
- E1–E7 implemented as minimal functional UI, no new DB migrations: final ASCII hand-of-god landing
  art + horizon/halftone; student onboarding/consent, constellation map, class join, module player
  with real MediaPipe HandLandmarker + `OrtStaticClient` client/server inference and auto-record,
  metrics + gloss transcripts, `/messages` chat; teacher class metrics + CSV/JSON exports + debug
  panel; sign library with filters/ASCII diagram/media slots/variants; model (fp32/int8) + mode
  (client/server) switcher persisted per session; assignment model pin; timestamped
  `x-gloss-transcript`; `POST /learn/infer` web-session fallback.
- Added `@mediapipe/tasks-vision@1.5.0`; `scripts/copy-runtime-assets.mjs` copies ORT wasm,
  MediaPipe wasm and `hand_landmarker.task` into gitignored `public/` dirs. npm here has
  `ignore-scripts=true`, so `dev`/`build` invoke the copy explicitly (not lifecycle hooks).
- Tests: PHP 64 / 617 assertions (`P4InterfaceTest` 13 cases), JS 10, Pint clean, Vite build green.
- Details, caveats and verification scope: §6.5.

### 2026-12-21 — System + interface audit fixes (theme retained)
- **Security/flow:** `ModulePlayer` state locked (`#[Locked]`, tampering throws) and transcript
  attempt lookup scoped to `auth()->id()`; `/api/signs` + `/api/models` moved behind
  `auth:sanctum`; whole API group throttled `60/min` (infer endpoints `30/min`); module unlocking
  enforced in `ModulePolicy` via `Module::isUnlockedFor()` (earlier published modules mastered at
  their `unlock_threshold`, or explicit student/class assignment); student dashboard shows
  published class announcements and teacher feedback replies (reply box + "Next up" card + due
  SRS count); `ClassShow::addMember` accepts student accounts only; `removeMember` deletes via
  model so audit logging fires.
- **UI (BIM Constellation theme untouched):** home page redesigned off the double 3-column card
  grids into an asymmetric panel + definition-list role register, and unbuilt claims removed
  (no "speed blitz", "plain Malay or English", deadlines/next review, skeleton clips);
  header nav grouped into a "Teach" menu with `aria-current`; 13 views reuse `<x-auth-status />`;
  messages get a mobile back action and `aria-pressed`; styled `errors/minimal.blade.php`;
  CSS gains `overflow-x: clip`, input `--line-strong` contrast, button active/disabled states,
  dead `.scanlines`/`.horizon-glow`/`.btn-danger` removed; capture mode selector hidden outside
  debug; sign library no longer leaks `model_class`; debug-only raw capture selector.
- **CI:** `npm run test:js` added after Pint.
- **Tests:** PHP **67 passed / 630 assertions** (new: locked-module 403 → unlocked/assigned,
  `ModulePlayer` locked-property tamper, student announcements + outsider isolation;
  `AssetsTest` now sends authenticated requests and asserts 401 unauthenticated); JS 10, Pint
  clean, Vite build green.
- **Still open:** predicted label still client-supplied to `AttemptService` (server-side
  re-inference from landmarks not done; `shortcut:` comment in `ModulePlayer`); JS/ML tests still
  not in CI beyond `test:js`; sidecar Rust tests (5) exist but are not in CI; webhook still
  unthrottled.

### 2026-12-22 — Progress audit + sync (Render staging, live Telegram, doc drift)
- Re-verified repo baseline: PHP 67/630, Pint clean, JS 10, Python 7; tree clean, pushed through
  `a0f7b39`, GitHub Actions green on `a0f7b39` → **A2 closed** (docs previously said uncommitted).
- Verified **Render staging live**: https://bim-constellation.onrender.com (`/up`, `/`, `/login`,
  `/library` 200; `/api/signs` 401 unauth). Dockerfile built and run by Render → **A3 closed**,
  **B5 closed** (local Docker daemon still absent).
- Verified **Telegram live**: bot token/webhook secret set in local `.env` (previously blank),
  webhook registered to Render, `pending_update_count: 0`; live DB has 1 verified
  `telegram_accounts` + 1 used `guardian_link_codes` (parent created 2026-12-21 20:47) → B1
  onboarding/link verified live; full command set + teacher reply push still unverified.
- Live DB now also has demo data from `DemoDataSeeder` (committed `f6f6bda`): 14 `@example.test`
  demo accounts (shared password in seeder), 2 demo classes, attempts/SRS/threads/feedback, 3
  demo SVG `sign_assets`. Documented under A5/B3.
- **New open defects:** staging emits `http://` URLs on HTTPS (mixed content; A4); demo sign asset
  files only on local disk → `/assets/signs/1` 404 on Render (B3); `storage.objects` still empty
  (B2). Local `.env` still lacks `INFER_SIDECAR_*` (B4).
- Updated this file, README Phase 0/Deploy, and plan §9 P0/P3/P4 status to match.

### 2026-12-22 — Demo seeding completed + teacher student directory
- **`DemoDataSeeder` now fills the remaining domain tables:** `assessments` (4: drill +
  assessment per L1 module, attempts linked via `assessment_id`), `milestones` (37: first
  attempt, module mastered, 3-attempt streak), `checkins` (36: 3 weeks × 12 students), and one
  `personal_access_tokens` demo token for `demo.teacher.nurul@example.test` (name `demo-seed`;
  plain token printed by the seeder only). Runtime tables (`jobs`, `failed_jobs`, `cache_locks`,
  `password_reset_tokens`, `sessions`) stay unseeded by design. Re-ran on live Supabase:
  assessments 4, checkins 36, milestones 37, personal_access_tokens 1; attempts/frames/SRS
  unchanged (33/618/418/618).
- **New teacher feature:** `/teach/students` (`Teach\StudentIndex`) lists **all** students
  platform-wide (not just the teacher's classes), search by name/email, level, class memberships,
  completed attempt count, average score, last attempt; paginated 20; teacher/admin only
  (student/parent 403); "Students" added to the Teach nav. `User::attempts()` relation added.
- Tests: `TeacherStudentDirectoryTest` 4 cases (cross-class visibility, name/email search, stats,
  role gating) → PHP **71 passed / 646 assertions**; Pint clean.
- Live DB seeded via `php artisan db:seed --class=DemoDataSeeder --force` (idempotent; transaction).

### 2026-12-28 — Progress audit: uncommitted directory verified, README synced
- **Re-verified checks (before A4 edits):** `php artisan test` **71 passed / 646 assertions**; Pint
  clean; JS **10 passed**; Python ML **7 passed**. `npm run build`, Rust `cargo test`, GitHub
  Actions, and Docker were not re-run.
- **A4 code fix (uncommitted, awaiting push/deploy):** `bootstrap/app.php` now calls
  `trustProxies(at: '*')` so Render's `X-Forwarded-*` headers are honoured; `AppServiceProvider`
  forces `https` URLs when `APP_ENV=production` (self-sufficient even if host `APP_URL` is stale).
  Added 2 `HomeTest` cases (production URL scheme; forwarded `https` produces `https://` asset
  URLs) → full suite **73 passed / 650 assertions**, Pint clean. (Later same day `47fce5a` was
  committed/pushed and A4 was live-verified on Render — see A4.)
- **Working tree:** still the 8 uncommitted files from 2026-12-22 (teacher student directory,
  `DemoDataSeeder` expansion, nav/route additions, progress.md); HEAD `b90f4b4` = `origin/main`.
  Nothing new since 2026-12-22.
- **Live Supabase confirmed:** demo seeding persisted — 18 users (14 demo `@example.test`), 4
  assessments, 37 milestones, 36 checkins, 1 personal_access_tokens, 33 attempts, 418 srs_cards, 3
  sign_assets. `storage.objects` still empty; local `.env` `INFER_SIDECAR_URL/TOKEN`,
  `AWS_ACCESS_KEY_ID/SECRET`, `MODELS_DISK_DRIVER` still blank (B2/B4 open).
- **Live staging confirmed:** `/up` 200, `/library` 200; at that moment still `http://` and
  `/teach/students` 404 (superseded after `47fce5a` deployed: A4 live-verified, `/teach/students`
  deployed).
- **Docs:** updated [README.md](README.md) with current P0–P4 status, feature summary, demo data
  credentials/scope, checks, and open staging defects; recorded A5 demo-account scope there.

### 2026-12-28 — Staff dashboard, admin menu, role-based landing
- **Staff dashboard:** `/dashboard` is no longer a stub for teachers/admins. `Student\Dashboard`
  now renders `livewire/teach/staff-dashboard` with stat cards (Classes, Students, Modules, Open
  feedback), recent completed attempts (teacher: own class students only; admin: all), quick links,
  admin pending-teacher-verification count, and unverified-teacher notice. Feedback count uses the
  existing `view` policy so teachers only count feedback they can see.
- **Navigation:** admins now get an **Admin** dropdown (Teachers, Classes, Students, Modules,
  Assignments, Announcements, Feedback, Debug) instead of Teach; teachers keep the Teach dropdown
  without Teachers. Students/parents unchanged.
- **Role landing:** `app/Http/Responses/{LoginResponse,RegisterResponse}.php` (bound to Fortify
  contracts in `FortifyServiceProvider`) redirect teacher → `/teach/classes`, admin →
  `/admin/teachers`, student/parent → `/dashboard`, still respecting `intended`.
- **Tests:** new `StaffDashboardTest` (5: scoped teacher stats/attempts, admin global stats +
  pending teachers, menu visibility, unverified notice, student dashboard unchanged) and 3
  `AuthTest` login-redirect cases → PHP **81 passed / 693 assertions**, Pint clean.
- **A4 verified live after `47fce5a` deployed:** `/library` now emits `https://` asset URLs;
  `/teach/students` is deployed (unauthenticated request lands on login).

### 2026-12-28 — Practice result evaluation, chunked L1 modules, reinforcement loop
- **Result evaluation fix:** browser capture now waits for 3 stable confident frames and only
  advances when the read matches the prompt's expected label (`data-expected`). Wrong confident
  reads dispatch `capture-miss`; the sign stays open, the student sees what was read, and retries
  the same sign. First-try misses and attempt counts are stored per frame; skipped signs remain
  misses. Server scoring stays authoritative and mastery-based, while the result and gloss
  transcript report first-try accuracy, retries, and the first misread label. Retried correct
  signs grade `hard` in SRS.
- **Smaller L1 modules:** `ModuleSeeder` now seeds 7 short chunks — Alphabet A–E, F–J, K–O, P–T,
  U–Z and Numbers 0–4, 5–10 — and soft-deletes legacy whole-set modules. `DemoDataSeeder` maps
  its legacy demo references onto the chunks; assignments cover all 7.
- **Reinforcement wording/flow:** module player, module show, student dashboard/metrics, and
  result actions now use reinforcement language; the player retries misreads instead of locking
  them in.
- **Checks:** `php artisan test` **83 passed / 730 assertions**, `npm run test:js` **12 passed**,
  `vendor\bin\pint --test` clean, `npm run build` green (2026-12-28). Real browser/camera E2E
  and live Supabase re-seeding remain unverified.

### 2026-12-28 — Server-side inference removed (client-only evaluation)
- **Why:** server inference latency was too high; inference should happen only in the browser and
  be sent as evaluation results.
- **Removed:** `Api\InferController`, `POST /api/infer/static`, `POST /api/infer/sequence`,
  `POST /learn/infer`, `services.infer`, `INFER_SIDECAR_*` env vars, `sidecar/` source, widget
  mode selector/`data-server-url`, and `OrtStaticClient` server fallback/`useServer()`/
  `serverUrl`/`extraHeaders`.
- **Now:** `OrtStaticClient` runs ONNX Runtime Web in-browser only and surfaces load/inference
  failures; `capture.js` builds a client-only model from `/learn/models` (or `/api/models` for
  API clients), sends `capture-result`/`capture-miss` events for evaluation, and `AttemptService`
  remains authoritative for scoring/SRS from the submitted predictions.
- **Checks:** `php artisan test` **80 passed / 709 assertions**, `npm run test:js` **9 passed**,
  `vendor\bin\pint --test` clean, `npm run build` green (2026-12-28); no `/infer` routes remain.
  `sidecar/target` build artifact remains locally gitignored.

### 2026-12-28 — Security/correctness audit (22 findings) implemented end-to-end
- **Audit pass:** a read-only audit (`audit.md`, 22 findings across Must/Should/Nice-to-have) was
  produced from a per-user-type flow review (student, teacher, admin, parent/Telegram), then all
  findings were fixed in code. Four product decisions were taken: remove scoring labels from
  client APIs (accepted browser-trust risk documented), keep the all-student directory for
  verified teachers, allow teacher-initiated message threads visible to class members, and make
  the class join code rotatable.
- **Must fixes:** `ClassShow::mount` now requires admin or owning teacher (was: any class member
  could read parent link + invite codes); `/api/signs` no longer returns `gloss`/`model_class`
  (answer-key leak; player's per-item `data-expected` and ONNX class list retained); email
  verification enabled (Fortify `emailVerification`, `MustVerifyEmail`, verify-email view;
  `isVerifiedTeacher()` requires confirmed email); `StudentIndex` gated to admin/verified teacher;
  `AttemptService` rejects duplicate sign IDs and requires the full module sign set (one-response
  100% scoring fixed).
- **Should fixes:** CSV export escapes formula-prefixed cells; API attempts now validate/keep
  `attempts`/`first_predicted` (retries grade `hard`); teacher threads visible/replyable to their
  class members; onboarding consent is `accepted` (required checkbox) and Telegram redemption no
  longer stamps `consent_at`; demo sign media moved to a new env-switchable `signs` disk
  (`SIGNS_DISK_DRIVER`/`SIGNS_BUCKET`, Supabase-backed in prod — B3 path); class join code
  rotatable via `ClassIndex::rotateCode`; feedback restricted to viewable published modules,
  module-less feedback routed to the student's class teacher, author delete blocked after reply;
  messaging requires verified-teacher status.
- **Nice-to-have fixes:** webhook `handle()` wrapped in try/catch releasing the dedupe key
  (window raised to 24h); expired Telegram sessions discarded + contact cards must belong to the
  sender; draft modules private to their author in `ModulePolicy`; seeder "mode server" copy
  replaced; SRS API no longer creates cards (re-grades existing only, student/admin); webhook
  throttled `120/min` + 5-failures/15-min link-code guard; `trustProxies` restricted to Render's
  private ranges + loopback; debug panel admin-only; `/api/signs` paginated (default 50, max 100).
- **Tests:** new `AuditFixTest` (26 cases covering every fix); 3 existing tests updated to the
  new intended behavior (SRS review no longer creates cards, debug panel admin-only, old
  assertions asserted the flawed behavior). `php artisan test` **106 passed / 787 assertions**;
  `vendor\bin\pint --test` clean (2026-12-28). JS/Python suites not affected.
- **Deploy notes:** new env vars `SIGNS_DISK_DRIVER`/`SIGNS_BUCKET` on Render (mirror
  `MODELS_*`); re-run `DemoDataSeeder` to move demo assets onto the `signs` disk; email
  verification now requires a working mailer (`MAIL_*`) in production.



Status legend: `[ ]` open. Each item states acceptance so it can be closed with evidence appended
to §3 (date + test/command output).

### A. Immediate — security, git, staging

- [ ] **A1. Rotate the admin bootstrap password.** Local `.env` has `ADMIN_PASSWORD` set and
  `admin@jarisign.dev` exists on Supabase; shared environments should not keep it. Rotate via
  admin UI/tinker or re-run database seeding with a new `ADMIN_EMAIL`/`ADMIN_PASSWORD`; note Laravel
  config caching hides `env()` from seeders, so seed before `config:cache` or pass env explicitly.
  *Done when:* old password fails, new one works, `.env`/host secret updated (never committed).
- [x] **A2. Review and commit the P3 + P4 + audit-fix working tree.** *(Closed 2026-12-22)*
  Committed through `a0f7b39` (P4 progress/fixes `03d0e60`, `f6f6bda`, `cbb2de9`, Render build
  fixes `8676325`, `3bd12c1`, `a0f7b39`), pushed to `origin/main`, tree clean, GitHub Actions green
  on `a0f7b39`. *Evidence:* `git log`, GitHub Actions API run on `a0f7b39` (success); local PHP
  67/630, Pint clean, JS 10, Python 7 re-run 2026-12-22.
- [x] **A3. Record host decision + deploy staging (closes P0 exit).** *(Closed 2026-12-22)*
  Host decision: **Render** (Docker service from `render.yaml`, free plan, Singapore) — live at
  https://bim-constellation.onrender.com. Dockerfile built/run by Render (closes B5); migrations
  already applied to shared Supabase (batches 1–4); `/up`, `/`, `/login`, `/library` 200;
  `/api/signs` 401 unauth; CI green on `a0f7b39`. *Caveat:* staging HTTPS URL-scheme defect (A4)
  and demo asset files (B3) are open.
- [x] **A4. Fix staging HTTPS URL scheme.** *(Closed 2026-12-28)* On Render every generated URL
  was `http://` (CSS/JS/fonts, login form action, signed asset links) → browsers block mixed
  content and POSTs redirect. Fix committed/pushed in `47fce5a`: `bootstrap/app.php`
  `trustProxies(at: '*')` + `AppServiceProvider` `URL::forceScheme('https')` in production (works
  even if host `APP_URL` is stale); `HomeTest` +2 cases (production URL scheme; forwarded `https`
  produces `https://` asset URLs). *Evidence:* live `/library` returns 200 and emits `https://`
  asset URLs with no `http://` URLs (verified 2026-12-28 after Render redeploy); `/up` 200. *Note:*
  full browser login click-through not re-run; user chose not to change Render `APP_URL`.
- [ ] **A5. Audit demo accounts on live DB / rotate admin password (A1).** `DemoDataSeeder`
  (committed `f6f6bda`) seeded 14 `@example.test` users with a hardcoded shared password on the
  live Supabase (plus demo classes, attempts, SRS, feedback, threads). Decide: keep for demo/pilot
  (document credentials + scope in README/progress, restrict) or delete before pilot. Combine with
  A1 admin password rotation. *Done when:* demo-account disposition documented + old admin password
  fails / new one works. *2026-12-28:* credentials/scope now documented in README (§Demo data);
  disposition decision (keep restricted vs delete before pilot) and admin rotation still open.

### B. Credential-gated live verification (P3)

- [ ] **B1. Live Telegram bot + webhook.** **Partially verified 2026-12-22:** token +
  webhook secret set (local `.env`; Render env presumed), webhook registered to
  `https://bim-constellation.onrender.com/webhooks/telegram/<secret>` (`getWebhookInfo` ok,
  `pending_update_count: 0`), bot `@jarisignbot`; live DB has 1 verified `telegram_accounts` row
  and 1 used `guardian_link_codes` (parent created 2026-12-21 20:47) → `/start` → share contact →
  `/link <code>` worked live. *Remaining:* `/children`, `/switch`, `/progress`, `/attendance`,
  `/schedule`, `/report`, `/feedback` live; teacher reply from `/teach/feedback` → Telegram push +
  in-app notification live; document these runs. *Done when:* full round-trip evidenced.
- [ ] **B2. Live Supabase Storage/S3 signed URLs.** `storage.objects` has **0 rows** (checked
  2026-12-22); local `.env` AWS keys blank, `FILESYSTEM_DISK=local`. Set `AWS_ACCESS_KEY_ID`,
  `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_ENDPOINT` (Supabase S3 endpoint),
  `AWS_USE_PATH_STYLE_ENDPOINT=true`, `FILESYSTEM_DISK=s3` (or the chosen disk),
  `MODELS_DISK_DRIVER=s3`, `MODELS_BUCKET=models`. Upload an object to private `models`/`signs`
  buckets, then hit `/api/models` and verify the signed `/models/{id}/file` URL redirects to a
  working temporary S3 URL; test expired/tampered signatures return 403. Note: no app routes were
  changed; non-local disk branch (`Storage::temporaryUrl`) is untested live.
  *Done when:* assets load from Supabase Storage over signed URLs and direct unsigned access fails.
- [ ] **B3. Seed sign assets.** *Progress 2026-12-22:* `DemoDataSeeder` seeds 3 local-disk SVG
  fixtures (A diagram, B skeleton, 1 skeleton; `meta.variant = Demo MSL`) — demo-only, no videos,
  and the files exist only on this dev machine (untracked `storage/app/private/signs/demo/`), so
  `/assets/signs/1` returns **404 on Render** (verified). Add real video/skeleton/diagram/ascii
  assets to the private `signs` bucket (needs B2) or committed fixtures + local disk; rows with
  `kind`, `disk`, `path`, `mime`, `sign_id`; consider variants. *Done when:* `/api/signs` returns
  signed asset URLs and each streams/redirects on staging (covered on fake local disk in
  `AssetsTest`; not proven live).
- [x] **B4. Inference deployment.** *(Closed 2026-12-28 — removed, not deployed.)* Server-side
  inference and the Rust sidecar were removed to eliminate added latency; inference is browser-only
  (`OrtStaticClient`). No sidecar/`INFER_SIDECAR_*` configuration is needed.
- [x] **B5. Build and run the Docker image locally/CI.** *(Closed 2026-12-22)* Render
  (`render.yaml` `runtime: docker`) built the [Dockerfile](Dockerfile) and runs it at
  https://bim-constellation.onrender.com (`/up` 200). *Note:* local `docker build` still not run
  (no Docker daemon on this machine).

### C. Model validation & evaluation (P1 follow-ups)

Priority order: C1–C4 affect whether the model can be called shippable.

- [ ] **C1. Signer-independent evaluation (highest priority).** Obtain signer/session IDs in
  `Dataset_MSL` (ask dataset owner or annotate/cluster sessions), or collect ≥3–5 signers per class
  for letters + numbers. Change `ml/prepare.py` to group by signer instead of 25-frame blocks,
  freeze split IDs in `splits.json`, rerun train → quantize → eval → `--publish`.
  *Acceptance:* no signer appears in >1 split; report per-signer + per-class macro-F1 and confusion
  matrix; gate macro-F1 ≥ 0.90, ECE ≤ 0.05. Until then label all reported metrics **"time-block
  split, upper bound"** everywhere.
- [ ] **C2. External-session stress test (cheap, available now).** Extract
  `Dataset_MSL_Version 2` (`AlphabetsV2` + `NumberV2`) and/or `fami2` as a **test-only** set (do not
  tune on it); evaluate frozen `v1` artifacts. *Acceptance:* record accuracy/F1/ECE drop vs
  in-split test and top confusions per source; classify domain shift vs class confusion.
- [ ] **C3. Rejection / "not sure" policy.** Implement confidence/margin/entropy threshold tuned on
  validation (or explicit background/unknown class); test on clean held-out, no-hand,
  background-only, wrong-sign, and motion J/Z frames. *Acceptance:* clean rejection ≤ 8%,
  false-accept ≤ 2% (plan §4.6); per-threshold curve saved to reports. Current pipeline has no
  rejection path.
- [ ] **C4. Motion letters J/Z and hard confusions.** Evaluate J and Z separately; static holds
  cannot capture motion. Decide to exclude J/Z from static L1 (teach in a sequence module) or add a
  small temporal model; recheck J→I, G↔H, P→J, O↔0 with targeted extra frames/signers.
  *Acceptance:* no motion letter is scored by a purely static classifier, or its accuracy is
  explicitly reported unreliable.
- [ ] **C5. Mid-range Android device latency + int8 validation.** On a 2020+ mid-range Android in
  Chrome measure camera → MediaPipe HandLandmarker → 126-dim normalisation → ORT Web → UI (p50/p95
  over ≥100 frames; fp32 vs int8; load/cache time; try WebGL/WebGPU). *Acceptance:* p95 ≤ 150 ms
  end-to-end; QDQ int8 runs on device; if int8 is not faster or fails, keep MLP fp32 as default and
  update `registry.json` `recommended_default`. Desktop measured 0.02–0.06 ms model-only.
- [ ] **C6. Browser compare page upload/webcam paths.** Manually/automated test image upload,
  webcam live frame, model subset toggles, no-hand frame, keyboard reachability and labels.
  *Acceptance:* all 4 models load on cold start; upload and webcam each predict with skeleton
  overlay; toggles change cards; no console errors. (Keyboard/toggle already visible in DOM;
  upload/webcam not yet exercised.)
- [ ] **C7. CI model regression job.** Extend [.github/workflows/ci.yml](.github/workflows/ci.yml)
  with a Python job: install `ml/requirements.txt`, run `python -m unittest discover -s ml/tests -v`
  and a fixed-holdout evaluation of published ONNX artifacts. *Acceptance:* CI fails on macro-F1
  below baseline/gate, ECE > 0.05, registry SHA-256 mismatch, or int8/fp32 agreement < 0.97.
- [ ] **C8. Reproducibility record.** Store in `registry.json`/report: dataset path + hashes,
  split seed/block size, training seed, torch/onnxruntime/mediapipe versions, exact commands.
  Re-run seed 42 and confirm identical test metrics. *Acceptance:* fresh checkout regenerates same
  metrics/artifact hashes (or documented tolerance).

### D. Content & model expansion

- [ ] **D1. L2 daily words + `SingleWord_MSL` (v2).** Add word classes (e.g. AWAK, MAAF, MAKAN,
  MINUM, SALAH, SAYA, TOLONG, …) via `CLASSES`/`SOURCES` in `ml/common.py`; rerun extract → prepare
  → train → quantize → eval under a new `version` (`v2`) keeping `v1`; collect signer-diverse frames;
  report per-class F1. Then seed L2 modules (~100 daily words per plan) and sign assets.
  *Acceptance:* coverage + per-class F1 reported, no regression on letters/numbers, registry
  versioned separately, L2 modules seeded/published once data/assets exist.
- [ ] **D2. GRU+CTC phrase model (v1.5).** Only after continuous sequence data exists: define
  frame-window + gloss format, split by signer/session, train/eval GRU+CTC with macro-F1 ≥ 0.80 and
  WER ≤ 0.25 on held-out signers; register under `task: sequence`, separate from static default;
  implement sequence inference in the browser (no server inference endpoint).
  *Acceptance:* sequence dataset documented + model registered separately.

### E. P4 — Interface & flow (E1–E7 done offline; E8 open)

- [x] **E1. Landing page final art:** ASCII "hand of god" hero (final art), horizon/halftone gradient.
- [x] **E2. Student flow:** onboarding (profile + guardian consent), constellation map, module
  player (camera + drill/assessment), metrics view, chat/feedback. Wire `OrtStaticClient` from
  [resources/js/infer/ort-client.js](resources/js/infer/ort-client.js) into the player (currently
  Node-tested only).
- [x] **E3. Teacher flow:** class setup/invite (minimal CRUD exists), module builder (exists minimal),
  class metrics, CSV/JSON exports, inbox (P3 parent feedback inbox exists; polish it).
- [x] **E4. Sign library:** search/filter (API exists), video + skeleton overlay + ASCII diagram, variants
  (needs `sign_assets` data — see B3). *UI slots render when rows exist; no fake assets seeded.*
- [x] **E5. Debug panel (teacher/admin):** top-k, landmarks overlay, fps, latency, model version.
- [x] **E6. Model switcher:** fp32/int8, version pin, per-session; use
  `OrtStaticClient.pinnedModelKey`.
- [x] **E7. Gloss transcript component** with timestamps.
- [ ] **E8. Telegram summary polish:** `/progress` and `/report` are text-only; plan asks for summary
  image/PDF. Add render/export when content/pipeline allows.
- *Exit:* all three roles complete their flow without DB edits. **Met by PHP/Node tests only;
  live browser + camera E2E and real sign media remain unverified — see §6.5.**

### F. P5 — Testing & hardening

- [ ] **F1.** Broaden feature tests per role/policy/validation (currently 106 PHPUnit tests;
  plan asks Pest).
- [ ] **F2.** Playwright E2E: register → learn → assess → teacher review → parent report.
- [ ] **F3.** Accessibility audit: axe, keyboard, screen reader, contrast (both themes AA).
- [ ] **F4.** Load test attempts + Telegram webhook. API routes are throttled (`60/min`) since
  2026-12-21; the webhook got `throttle:120,1` plus a 5-failures/15-min link-code guard in the
  2026-12-28 audit fixes — load-test under those limits.
- [ ] **F5.** PDPA: guardian consent, data export, delete, retention job. `attempt_frames` has a
  30-day purge note in schema only; no job yet.
- [ ] **F6.** Model eval regression in CI (covered by C7) and full green pipeline.
- [ ] **F7.** Soft-delete edge: unique `users.email` does not ignore soft-deleted rows, so
  re-registration with the same email after soft delete fails — revisit in PDPA/delete flow
  (custom unique rule/partial index).
- *Exit:* zero P1 bugs, WCAG AA, p95 API < 300 ms.

### G. P6 — Pilot

- [ ] **G1.** 1 class, 1 teacher, 5 parents, 2 weeks; instrument completion, rejection rate, SRS
  retention, teacher time saved; fix top 3 friction points → v1.1 backlog.

---

## 5. Commands

All commands run from `C:\laragon\www\jarisign_dev` unless noted. Tests use SQLite `:memory:`
(`phpunit.xml`); local `.env` points at Supabase — **never run `migrate:fresh` / `db:wipe` against
it**.

### 5.1 App checks

```powershell
composer install
npm install
php artisan test
php artisan test --filter=ApiTest
vendor\bin\pint --test
npm run test:js
npm run build
# build/dev run scripts/copy-runtime-assets.mjs explicitly (copies ORT wasm, MediaPipe wasm,
# hand_landmarker.task into gitignored public/ort, public/mediapipe/wasm, public/models)
```

### 5.2 Database / Supabase

```powershell
php artisan migrate:status
php artisan migrate --force
php artisan db:seed --force
php artisan db:seed --class=SignSeeder --force
php artisan db:seed --class=ModuleSeeder --force
php artisan db:seed --class=ModelRegistrySeeder --force
# full demo dataset (classes, students, attempts, SRS, assessments, milestones, checkins,
# threads, feedback, announcements, invites, demo sign media, demo API token); idempotent
php artisan db:seed --class=DemoDataSeeder --force

# verify P3 objects + counts on live DB
php artisan tinker --execute="dump(Schema::hasTable('personal_access_tokens'), Schema::hasTable('guardian_link_codes'), Schema::hasColumn('feedback','reply'), Schema::hasColumn('feedback','student_id')); dump(App\Models\Sign::count(), App\Models\Module::count(), App\Models\ModelRegistry::count());"
```

### 5.3 Server-side inference (removed)

Removed on 2026-12-28: there is no Rust sidecar, no `INFER_SIDECAR_*` env vars, and no
`/learn/infer` or `/api/infer/*` routes. Inference runs only in the browser via ONNX Runtime Web;
the local gitignored `sidecar/target/` build directory is obsolete and can be deleted.

### 5.4 Telegram webhook registration (after public HTTPS staging exists)

```powershell
$env:TELEGRAM_BOT_TOKEN = "<from BotFather>"
$env:TELEGRAM_WEBHOOK_SECRET = "<long random string>"
$url = "https://<host>/webhooks/telegram/$($env:TELEGRAM_WEBHOOK_SECRET)"
Invoke-RestMethod "https://api.telegram.org/bot$($env:TELEGRAM_BOT_TOKEN)/setWebhook?url=$([uri]::EscapeDataString($url))"
Invoke-RestMethod "https://api.telegram.org/bot$($env:TELEGRAM_BOT_TOKEN)/getWebhookInfo"
```

Set the same `TELEGRAM_BOT_TOKEN` + `TELEGRAM_WEBHOOK_SECRET` in the Laravel environment. The
webhook path secret is checked by the app; a blank configured secret or wrong path returns 404.

### 5.5 ML pipeline

```powershell
cd C:\laragon\www\jarisign_dev
python -m unittest discover -s ml\tests -v
python ml\extract.py --workers 6
python ml\prepare.py
python ml\train.py --model mlp --epochs 40    # or --model cnn
python ml\quantize.py --model all
python ml\eval.py --split test --model all --quant all --publish

# browser compare page
cd ml\compare; npm install
cd ..\..
python ml\compare\serve.py                     # http://127.0.0.1:8765/
```

### 5.6 Deploy

- Cloud Run / Render commands and env checklist: [README.md](README.md) §Deploy.
- Docker build/run (requires Docker daemon, not present on this dev machine): `docker build -t bim-constellation .` then run with `PORT`, `APP_KEY`, `APP_URL`, DB env vars.

---

## 6. Detailed phase records

### 6.1 P0 — Foundations

| Item | Status | Evidence / note |
|---|---|---|
| Repo, CI (Pint + tests + asset build), envs | Done | [.github/workflows/ci.yml](.github/workflows/ci.yml); `.env.example` SQLite default + commented Supabase pooler block (6543, `DB_SSLMODE=require`, `DB_EMULATE_PREPARES=true`) |
| Laravel 13 + Livewire 4 scaffold; `supabase/buckets.sql` | Done | Laravel 13.48, Livewire 4.4, Tailwind 4, Vite 8; SQL creates private `signs` + `models` buckets |
| Supabase project created + `buckets.sql` applied | Done (verified 2026-12-19) | `.env` uses pooler; base migrations ran; live `storage.buckets` returns `models` + `signs`, both private |
| Design tokens, dark/light toggle, layout shell, placeholder landing | Done | `resources/css/app.css`, `resources/views/components/layouts/app.blade.php` (pre-paint theme script, reduced-motion), `home.blade.php`; `HomeTest` asserts toggle/skip link/theme/placeholder |
| Deploy artifacts (`Dockerfile`, `render.yaml`) | Done | `Dockerfile` `php:8.3-apache` with `$PORT`; `render.yaml` free Docker service, `healthCheckPath: /up`; not built locally (no Docker daemon) |
| Host decision recorded + staging reachable | **Done (2026-12-22)** | **Render** chosen (`render.yaml`, Docker, free plan, Singapore); staging live at https://bim-constellation.onrender.com — `/up`, `/`, `/login`, `/library` 200; `/api/signs` 401 unauth; Dockerfile built/run by Render. *Open:* HTTPS URL scheme (A4), demo sign-asset files (B3) |

P0 exit met 2026-12-22: deploy pipeline green (GitHub Actions on `a0f7b39`) + staging reachable.
Supabase free tier pauses after ~7 days idle; Render free service sleeps after 15 min idle (Telegram
webhook latency risk; keep-warm ping not configured).

### 6.2 P1 — Model training & comparison

**Scope delivered:** BIM fingerspelling A–Z + numbers 0–10 (37 classes), `Dataset_MSL`
(`Alphabet_MSL` + `Number_MSL`).

**Pipeline and files**

| Step | Script | Output |
|---|---|---|
| Extract landmarks | `python ml/extract.py --workers 6` | `ml/data/landmarks.npz`, `meta.json`, `ml/assets/hand_landmarker.task` |
| Grouped split | `python ml/prepare.py` | `ml/data/dataset.npz`, `splits.json` |
| Train + calibrate + ONNX fp32 | `python ml/train.py --model mlp\|cnn --epochs 40` | `ml/artifacts/v1/<model>/model_fp32.onnx`, `model.pt`, `calibration.json`, `train_metrics.json` |
| int8 quantise | `python ml/quantize.py --model all` | `ml/artifacts/v1/<model>/model_int8.onnx` |
| Eval / compare / publish | `python ml/eval.py --split test --model all --quant all --publish` | `ml/reports/runs/<split>/*.json`, `comparison_<split>.json/.md`, registry + `storage/app/models/` |
| Self-checks | `python -m unittest discover -s ml/tests -v` | 7/7 pass |
| Browser compare | `cd ml/compare && npm install`, `python ml/compare/serve.py` | `http://127.0.0.1:8765/` |

**Data & features**
- 12,150 input images → **12,047** frames with MediaPipe hand landmarks (99.15%); 103 (0.85%) no
  detectable hand. MediaPipe HandLandmarker Tasks API, up to 2 hands.
- 126-dim feature contract: up to 2 hands × 21 landmarks × (x, y, z); per hand subtract wrist,
  divide by mean wrist→MCP distance (joints 5/9/13/17); hands ordered left-to-right by mean x;
  missing hand = zeros. Shared by Python (`ml/common.py`) and browser compare (`ml/compare/app.js`).
- Augmentation: horizontal mirror (negate x + swap hand slots), Gaussian jitter σ=0.02, whole-joint
  dropout p=0.05, label smoothing 0.05.
- Split: `Dataset_MSL` has **no signer IDs**; each class looks like one near-continuous capture.
  Split is **time-block grouped** per class (25-frame blocks, 484 groups, seed 42): 8,347 train /
  1,850 val / 1,850 test. Adjacent frames never straddle splits, but same signer/session appears
  in all three.
- Models: MLP (70,949 params, best epoch 14), 1D-CNN (76,453 params, best epoch 7); fp32 ONNX +
  static QDQ per-channel int8 ONNX each (4 artifacts).
- Calibration: temperature scaling on val logits; plain NLL collapsed T to lower bound because val
  is perfectly separable, so fit uses 2%-smoothed targets. T = 0.9338 (MLP), 0.8416 (1D-CNN);
  held-out ECE ≤ 0.05 for all four.

**Held-out test results (time-block split, 1,850 frames)**

| Model | Quant | Size | Accuracy | Macro-F1 | ECE cal | ECE raw | p95 (desktop CPU) | int8 ΔF1 | F1 gate | Ship default |
|---|---|---:|---:|---:|---:|---:|---:|---|---|---|
| 1D-CNN | fp32 | 314.7 KB | 0.9805 | 0.9802 | 0.0364 | 0.0756 | 0.06 ms | n/a | PASS* | |
| 1D-CNN | int8 | 100.6 KB | 0.9789 | 0.9786 | 0.0369 | 0.0749 | 0.07 ms | +0.16 pts | PASS* | |
| MLP | fp32 | 275.3 KB | 0.9892 | 0.9887 | 0.0278 | 0.0405 | 0.02 ms | n/a | PASS* | |
| MLP | int8 | 79.1 KB | 0.9897 | 0.9893 | 0.0277 | 0.0396 | 0.02 ms | -0.06 pts | PASS* | **YES** |

\* Passes ≥ 0.90 on this time-block split; **not signer-independent**. Validation split: all four
models macro-F1 1.0000, accuracy 1.0000.

- **Default chosen:** **MLP int8** (`static-mlp-int8-v1`, test macro-F1 0.9893, ECE 0.0277,
  79.1 KB) — int8 default rule satisfied (F1 drop ≤ 1 pt).
- **Main error mode:** J↔I (motion letter J looks like I in a static hold). MLP errors essentially
  only J→I; 1D-CNN also confuses G↔H, P↔J, O↔0.
- Per-class failures (test): MLP J→I 20/19 of 50 (J F1 0.750/0.765, I 0.833/0.840; other 35
  classes 1.0). 1D-CNN fp32 J→I 17, G→H 13, P→J 4, O→0 2; int8 P→J 6, O→0 3. int8/fp32 top-1
  agreement ≥ 0.97 for both models (asserted in `ml/tests/test_pipeline.py`).
- **Gates vs plan §4.6:** ECE ≤ 0.05 passes; static macro-F1 on held-out **signers** not verified
  (missing signer IDs); p95 ≤ 150 ms mid-Android not verified; rejection ≤ 8% / false-accept ≤ 2%
  not measured (no rejection path).
- **Compare page:** verified in desktop Chromium: `ready · 4/4 models loaded`; samples `5` and `J`
  predicted correctly; CNN less confident on J (62–63%) than MLP (96.5%). Webcam/upload paths not
  manually exercised.
- **Registry & storage:** `ml/artifacts/registry.json` + `storage/app/models/registry.json` and
  `storage/app/models/v1/<model>/model_<quant>.onnx`, `calibration.json`; SHA-256 checked by tests.
  Laravel `model_registry` DB table is P2 (seeded).
- **Reference use:** used `signlandmarks` repo's MediaPipe HandLandmarker Tasks API pattern and
  `hand_landmarker.task`; did not reuse its 64-dim handedness feature. SignDETR not used.
- **Blocked:** GRU+CTC phrase model (only isolated frames/no gloss alignments) → v1.5 candidate;
  signer-aware split blocked on missing metadata. See §4C/D.

### 6.3 P2 — DB & CRUD

**Decisions**
- Auth: `laravel/fortify` (generated 2FA/passkey features/migrations trimmed). Registration allows
  `student`/`teacher` only; `admin` from env bootstrap; `parent` via Telegram linking (P3).
- Sign seed scope: only model-covered signs (A–Z + 0–10, 37); L1 modules only; no placeholder daily
  words/L2 modules.
- UI depth: minimal functional CRUD screens (plain accessible tables/forms, design tokens reused);
  full interface is P4.
- DB target: migrations + seed applied to Supabase (approved), not just local SQLite.

**Schema (all plan §7 tables; 8 grouped migrations applied to Supabase batch 2)**

| Migration | Tables / change |
|---|---|
| `2026_12_19_090000_add_role_and_profile_fields_to_users_table` | alter `users`: `role`, `phone`, `deleted_at` |
| `2026_12_19_090100_create_profile_tables` | `student_profiles`, `teacher_profiles`, `guardian_profiles`, `guardian_links` |
| `2026_12_19_090200_create_signs_and_model_registry_tables` | `signs`, `sign_assets`, `model_registry` |
| `2026_12_19_090300_create_classes_tables` | `classes` (model `ClassRoom`), `class_members`, `invites` |
| `2026_12_19_090400_create_modules_tables` | `modules`, `module_items`, `module_assignments`, `assessments` |
| `2026_12_19_090500_create_learning_tables` | `attempts`, `attempt_frames`, `srs_cards`, `srs_reviews`, `milestones`, `checkins` |
| `2026_12_19_090600_create_communication_tables` | `announcements`, `threads`, `messages`, `feedback`, `telegram_accounts`, `telegram_sessions`, `notifications` |
| `2026_12_19_090700_create_audit_logs_table` | `audit_logs` |

Schema rules honored:
- `model_version` on `attempts` and `attempt_frames` (model-scored rows).
- `attempt_frames` has `created_at` only, indexed, comment noting 30-day purge (job lands P5).
- Pivot tables (`class_members`, `module_items`, `module_assignments`) carry an **`id` primary key**
  because audit/soft-delete design needs a single identifier.
- `audit_logs` has no `updated_at`; model blocks updates/deletes (`LogicException`).

**Roles & policies** (`App\Enums\Role`: student, teacher, parent, admin)

| Policy / Gate | Summary |
|---|---|
| `ClassRoomPolicy` | Verified teacher + admin create; owner/admin update/delete; student views only member classes; index teacher/admin |
| `ModulePolicy` | Verified teacher + admin create; creator (verified)/admin update/delete; students see published only; index teacher/admin |
| `ModuleAssignmentPolicy` | Verified teacher + admin create; assigner/class owner (verified)/admin update/delete; assigned student or class member view |
| `AnnouncementPolicy` | Class owner (verified)/admin create/update/delete; class members + owner + admin view |
| `FeedbackPolicy` | Student/teacher/parent create; author/module-owner teacher/parent-feedback child's class teacher/admin view; resolver rules; P3 added parent-feedback scoping by `feedback.student_id` |
| `SignPolicy` | Read all; admin-only write |
| Gate `manage-users` | Admin only (teacher verification screen) |

Admin allowed everything; unverified teacher can sign in and browse `/teach/*` but every
create/update/delete is blocked by policy (`TeacherProfile::verified_at`).

**CRUD UI (Livewire 4 class components)**

| Route | Component | Capability |
|---|---|---|
| `/dashboard` | `Student\Dashboard` | Student: assigned modules, published library, submit/delete own feedback; teacher/admin shortcuts |
| `/learn/modules/{module}` | `Learn\ModuleShow` | Published module + sign list (placeholder until P4 player) |
| `/teach/classes` | `Teach\ClassIndex` | List/create/edit/soft-delete classes |
| `/teach/classes/{class}` | `Teach\ClassShow` | Add/remove member by email, create/revoke invite codes; P3 adds parent link-code generation |
| `/teach/modules` | `Teach\ModuleIndex` | List/create/soft-delete modules |
| `/teach/modules/{module}/edit` | `Teach\ModuleEdit` | Edit details + add/remove signs from library |
| `/teach/assignments` | `Teach\AssignmentIndex` | Assign module to own class (due date, threshold, required model version), delete |
| `/teach/announcements` | `Teach\AnnouncementIndex` | List/create/edit/publish toggle/soft-delete announcements |
| `/teach/feedback` | `Teach\FeedbackIndex` | Instructor inbox scoped to own modules + P3 parent feedback; reply/resolve/reopen; admin delete |
| `/admin/teachers` | `Admin\Teachers` | Admin verify/revoke teacher verification |

Auth pages: `resources/views/auth/{login,register,forgot-password,reset-password}.blade.php`
(Fortify names `login`, `login.store`, `logout`, `register`, `register.store`,
`password.request`, `password.email`, `password.reset`, `password.update`). Nav in layout shows
role links + logout. CSS helpers `.label`, `.input`, `.btn-danger`, `.table`.

**Audit logging & soft deletes**
- `Auditable` trait writes `audit_logs` on `created`, `updated`, `deleted`, `restored`; top-level
  attribute diff in `old`/`new` JSON, actor `user_id`, `ip`; strips `password`/`remember_token`.
  Console/seed operations have `user_id = null`; `DatabaseSeeder` uses `WithoutModelEvents` (no
  audit rows).
- Applied to `User`, `StudentProfile`, `TeacherProfile`, `GuardianProfile`, `GuardianLink`,
  `ClassRoom`, `ClassMember`, `Invite`, `Sign`, `SignAsset`, `ModelRegistry`, `Module`,
  `ModuleAssignment`, `Announcement`, `Thread`, `Message`, `Feedback`. Not on high-volume/derived
  `ModuleItem`, `Attempt*`, `Srs*`, `Milestone`, `Checkin`, `Telegram*`.
- Soft deletes on `User`, `ClassRoom`, `Module`, `ModuleAssignment`, `Announcement`, `Thread`,
  `Message`, `Feedback`, `Sign`, `Attempt`.

**Seeders**
- `SignSeeder`: 37 signs — A–Z (`alphabet`, `model_class = code`) + 0–10 (`number`), L1, active.
- `ModuleSeeder`: `l1-fingerspelling-az` (26 items, A→Z) and `l1-numbers-0-10` (11 items), both L1
  published, unlock threshold 80; idempotent (`updateOrCreate` + replace items).
- `ModelRegistrySeeder`: imports `storage/app/models/registry.json` (4 entries; default
  `static-mlp-int8-v1` with SHA-256, size, temperature, metrics, `published_at`).
- Admin bootstrap: `DatabaseSeeder` creates admin only when `ADMIN_EMAIL` + `ADMIN_PASSWORD` set;
  local `.env` has them and `admin@jarisign.dev` exists on Supabase (password only in local `.env`).

**Verification at P2 close**
- `php artisan test`: 36 tests / 201 assertions pass (SQLite `:memory:`): `AuthTest` 6, `PolicyTest`
  10, `CrudTest` 12, `AuditAndSeederTest` 5, pre-existing `HomeTest` + `ExampleTest`.
- Pint clean, `npm run build` green.
- Live Supabase: `migrate --force` batch 2; `db:seed --force`; counts: 37 signs, 2 modules, 37
  module_items, 4 model_registry, 1 admin.
- Not manually clicked in browser; UI flows covered by Livewire tests only.

**Deferred / caveats (status at merge)**
- **L2 modules not seeded** — daily-word signs (~100) need model coverage + sign assets; no
  placeholder modules. Open as §4D1.
- Sanctum not installed at P2 — **resolved in P3**.
- `ClassRoom` model name instead of `Class` (PHP reserved word); table is `classes`.
- Secret in local `.env`: rotate admin password (§4A1); config caching hides `env()` in seeders —
  seed before config cache or pass env explicitly.
- `ClassRoom`/`Module` unique code/slug generation loops with `withTrashed()`; `users.email`
  unique constraint doesn't ignore soft-deleted users (re-registration after soft delete fails) —
  acceptable for now, revisit in P5 PDPA delete flow (§4F7).
- Threads/messages remain schema + models/policies only (no UI); assessments/attempts/SRS/Telegram
  have APIs/UI from P3 (P4 is the full interface); guardian profiles/links are now used by P3
  Telegram linking.

### 6.4 P3 — API & integration

**Status summary**

| Item | Status | Evidence |
|---|---|---|
| Attempts/SRS/metrics endpoints + validation | Done | `routes/api.php`, `Api\AttemptController`, `Api\SrsController`, `Api\MetricsController`, `StoreAttemptRequest`, `AttemptService`, `SrsScheduler` |
| ORT-web client wrapper | Done (browser-only; wired into player/debug panel) | `resources/js/infer/{features,ort-client}.js`, `resources/js/infer/capture.js`, `tests/js/ort-client.test.mjs` (7 tests), `onnxruntime-web` installed |
| Server-side inference | Removed 2026-12-28 (latency) | No `InferController`, sidecar, or `/infer` routes; browser predictions are submitted for evaluation |
| Telegram bot | Done offline with fakes; **live onboarding/link verified 2026-12-22** (webhook registered to Render, 1 verified account + 1 used link code in live DB); pull commands + reply push live still pending | `TelegramWebhookController`, `TelegramClient`, `TelegramBot`; onboarding, pull commands, parent feedback → teacher inbox, teacher reply → Telegram push |
| Notifications (in-app + Telegram) + signed asset URLs | Done | `FeedbackReplied` database notification, `/notifications` Livewire page, signed `assets.show` / `models.file` routes |
| Migrations on live Supabase | Done (approved) | `personal_access_tokens`, feedback reply columns, `guardian_link_codes`, `feedback.student_id` migrated (batches 3–4); seed counts preserved |
| **Exit: attempt → score → SRS update → metric visible** | **Met** | `ApiTest::test_attempt_endpoint_scores_srs_and_exposes_metrics_end_to_end` + full suite |

**Decisions taken**
- **Offline-first P3:** no Telegram, Wasmer, Supabase Storage or S3 credentials exist yet, so
  external calls are faked in tests and config keys are placeholders in `.env.example`.
- **Parent linking flow (user decision):** Telegram `/start` → share contact (phone saved) → enter
  teacher-issued one-time code (`/link CODE` or bare code). Valid unused/unexpired
  `guardian_link_codes` row creates/reuses the `parent` user (synthetic `tg_<chatId>@telegram.local`),
  guardian profile/link to the child, verified `telegram_accounts` row. Already-linked parents can
  `/link CODE` to add another child (needed for `/children` + `/switch`).
- **SRS:** FSRS-lite four grades (`again`, `hard`, `good`, `easy`); new-card stability 0.4–4.5
  days, subsequent stability multiplied by grade, `again` due in 10 minutes, others after
  ceil(interval) days. Attempt responses auto-review each unique sign once (`good` if all responses
  for that sign correct, else `again`).
- **Attempt scoring is server-authoritative:** expected class is `sign.model_class ?? sign.code`;
  `predicted` compared case-insensitively; client `score` ignored. Threshold precedence:
  `assessment.pass_threshold` (if supplied) → student/class `module_assignments.unlock_threshold`
  (student-specific preferred) → `modules.unlock_threshold` (DB default 80). Students may only
  attempt modules they can view (published; hidden 403); every response sign must belong to the
  module.
- **Parent feedback routing:** `feedback.student_id` records which child a Telegram parent message
  is about; only teachers of a class that child belongs to can view/reply. One reply column per
  feedback (`reply`, `replied_by`, `replied_at`) rather than an unbounded thread; replying sets
  status `resolved`, sends database notification to parent and pushes reply via Telegram.
- **Signed assets:** `/api/signs` asset URLs and `/api/models` model URLs are app-signed
  `URL::temporarySignedRoute` URLs (15-minute expiry). `assets.show` / `models.file` require valid
  signature; local disk streams `response()->file`; non-local disks redirect to a 2-minute
  temporary disk URL (`Storage::temporaryUrl`). Sign asset disk from `sign_assets.disk`; models use
  `models` disk (`MODELS_DISK_DRIVER=local|s3`, bucket `MODELS_BUCKET`, default `models`).
- **Client-only inference (2026-12-28):** browser ONNX Runtime Web performs all prediction and
  sends predicted labels/confidences as evaluation input; there is no server-side inference
  route, proxy, or sidecar. `AttemptService` still computes scores and SRS on the server.
- **Telegram webhook:** `POST /webhooks/telegram/{secret}` (CSRF excluded). Missing/blank
  configured secret or mismatched path returns 404 (fail closed). Updates deduplicated by
  `update_id` with `Cache::add('telegram:update:'.$id, true, 3600)` so Telegram retries do not
  double-send. Blank bot token makes `TelegramClient` log and skip sends.

**Schema added**

| Migration | Change |
|---|---|
| `2026_12_19_090800_create_personal_access_tokens_table.php` | Sanctum `personal_access_tokens` (API bearer tokens) |
| `2026_12_19_090900_add_p3_tables_and_columns.php` | `feedback.reply`, `replied_by`, `replied_at`; `guardian_link_codes` (`student_id`, unique `code`, `created_by`, `expires_at`, `used_at`) |
| `2026_12_19_091000_add_student_id_to_feedback_table.php` | `feedback.student_id` nullable FK + index (per-child parent feedback routing) |

Models added/updated: `GuardianLinkCode`, `Feedback` (reply/student fields + relations), `User`
(`HasApiTokens`, `telegramAccount`), `FeedbackReplied` notification.

**API routes**

| Method | Route | Auth | Handler |
|---|---|---|---|
| GET | `/api/signs` | public | `Api\SignController@index` (filters `category`, `level`, `q`; signed asset URLs) |
| GET | `/api/models` | public | `Api\ModelController@index` (registry + classes + signed model URLs) |
| GET | `/api/attempts` | Sanctum | own attempts |
| POST | `/api/attempts` | Sanctum + student/admin | record attempt → frames → score → SRS |
| GET | `/api/attempts/{attempt}` | Sanctum | own or admin; includes frames |
| POST | `/api/srs/review` | Sanctum | manual grade `again\|hard\|good\|easy` |
| GET | `/api/srs/due` | Sanctum | due cards with sign |
| GET | `/api/metrics/me` | Sanctum | attempts count/avg/best/passed, latest attempt, SRS card/due counts |
| GET | `/assets/signs/{signAsset}` | signed URL | stream/redirect sign asset |
| GET | `/models/{modelRegistry}/file` | signed URL | stream/redirect model artifact |
| POST | `/webhooks/telegram/{secret}` | path secret | Telegram update handler |

Test note: Sanctum's `RequestGuard` caches its user across requests in Laravel feature tests;
`ApiTest` calls `$this->app['auth']->forgetGuards()` when switching bearer tokens. Normal
PHP-FPM requests are unaffected.

**Client wrapper (ORT Web, client-only)** — [resources/js/infer/ort-client.js](resources/js/infer/ort-client.js)
- `load(entry?)`: fetches `/api/models` (or the widget's `/learn/models` registry URL) if no
  registry/entry, selects pinned or default model, creates WASM session, warms up with zero
  126-vector; returns `{key, sha256, size_bytes, warmup_ms}`.
- `predict(handLandmarks)` / `predictFeatures(Float32Array(126))`: local ORT Web inference with
  temperature-scaled softmax and top-3; failures surface as errors with no server fallback.
- Version pin: `pinnedModelKey` refuses any other registry entry (no silent substitution); missing
  key throws.
- `features.js`: 126-dim normalization matching `ml/common.py` (2 hands × 21 × xyz, wrist origin,
  mean wrist→MCP scale, leftmost hand first, missing hand zeros).
- `onnxruntime-web` added to `package.json`; covered by Node tests and wired into
  `resources/js/infer/capture.js` — see §6.5.

**Telegram & notifications UI**
- `/teach/classes/{class}` (`ClassShow`): teachers/admins can generate a parent link code per
  member; active unused/unexpired codes shown (`Parent code: XXXXXXXX`), 8 chars, 7-day expiry.
- `/teach/feedback` (`FeedbackIndex`): lists own-module feedback plus parent feedback about linked
  students in the teacher's classes; reply textarea (max 2000, non-empty) saves reply, resolves,
  notifies parent in-app (`FeedbackReplied`) and pushes via Telegram.
- `/notifications` (`Notifications\Index`): latest 50 notifications, mark one/all read; nav link
  shows unread count. Auth required.
- Bot commands: `/start`, `/help`, `/children`, `/switch <name>`, `/link <code>`, `/progress`,
  `/attendance`, `/schedule`, `/report [week|month]` (text summary), `/feedback [child] <message>`.

**Verification performed**
- `php artisan test`: **51 tests, 469 assertions** (SQLite `:memory:`):
  - P0–P2: 36 tests / 201 assertions.
  - `ApiTest` (5): attempt → score → SRS → metrics end-to-end, frames ownership, assessment
    threshold, validation/401/403/unpublished module, SRS review/due, infer proxy (auth header/
    model key/default/422/502/503/501), no-default 503.
  - `AssetsTest` (3): signed sign asset URLs (serve/unsigned/tampered/expired/missing), sign
    filters, signed model URLs + 37 classes (serve/unsigned/expired/missing).
  - `TelegramTest` (5): webhook secret fail-closed + duplicate update, contact-share + link-code
    onboarding, expired/reused/unverified-code rejection, multi-child linking + pull commands +
    feedback creation, teacher inbox isolation (same-parent different-teacher child) + reply push +
    database notification.
  - `NotificationsAndLinkCodeTest` (2): class page parent link code (+ forbidden other/unverified
    teacher), notifications list/read/ownership scoping and nav unread count.
- `npm run test:js`: **7 pass** (normalize, softmax, load/warmup/infer, pin enforcement,
  client-error fallback, forced server/default resolution, capability detection).
- `npm run build`: green (Vite 8.4.4; fontaine optional warning only).
- `vendor/bin/pint --test`: clean.
- Rust: `cargo test` 5/5, `cargo build --release` green (requires ONNX Runtime ≥1.31 + MinGW gcc on
  PATH as in §5.3).
- Live Supabase: `migrate --force` batches 3–4; verified `personal_access_tokens`,
  `guardian_link_codes`, `feedback.reply`/`replied_by`/`replied_at`/`student_id` exist; counts 37
  signs / 4 model_registry preserved.

**Deferred / caveats**
- **Live Telegram partially verified (2026-12-22):** token/secret set, webhook registered to
  Render, `/start` → contact → `/link` created a verified parent account + link on live DB; other
  commands and teacher reply push remain covered only by `Http::fake` tests → §4B1.
- **Live Supabase Storage / S3 redirect branch untested:** `FILESYSTEM_DISK=local`, keys blank;
  signed route streaming tested on local/fake disks; non-local `temporaryUrl` redirect needs bucket
  credentials + `MODELS_DISK_DRIVER=s3` → §4B2. `sign_assets` rows/seeding absent, so `/api/signs`
  returns `assets: []` for seeded signs until assets exist → §4B3.
- **Server-side inference removed (2026-12-28):** no sidecar deployment is needed; inference is
  browser-only (`OrtStaticClient`). §4B4 closed as removed.
- **Text-only Telegram summaries:** `/progress` and `/report` do not generate image/PDF summaries
  or charts (plan mentions summary image/PDF) → §4E8.
- **Single reply per feedback** rather than threaded messages (`threads`/`messages` were unused at
  P3 close; P4 adds `/messages` over them — see §6.5).
- **Attempts trust submitted browser predictions:** `attempt_frames` are stored from submitted
  responses (retention purge P5) and are not re-verified server-side by design; browser E2E still
  unverified; API group throttled `60/min` since 2026-12-21; the Telegram webhook was throttled
  `120/min` in the 2026-12-28 audit fixes, and duplicate/partial responses are now rejected by
  `AttemptService`.
- **Other P2 caveats still apply:** L2 modules/daily-word signs not seeded; L1-only model coverage;
  admin password in local `.env` unrotated; `admin@jarisign.dev` exists on Supabase.

### 6.5 P4 - Interface & flow (E1-E7, offline)

**Delivered UI / flows (no new DB migrations; live Supabase untouched)**
- **E1 Landing:** `resources/views/home.blade.php` final ASCII hand-of-god hero with
  `horizon-band` + halftone backdrop; `HomeTest` assertions preserved, new landing test in
  `P4InterfaceTest`.
- **E2 Student:** `/learn/onboarding` (`Student\Onboarding`) sets `student_profiles.level` and
  `baseline.onboarded_at`; optional guardian name/phone/relation creates/updates `guardian_profiles`
  + `guardian_links`, consent toggles `guardian_consent_at` on profile/link (unchecking clears).
  Dashboard (`Student\Dashboard`) shows onboarding prompt until done, constellation map
  (`x-constellation-map`: SVG with role/title/desc + text list states mastered/available/locked,
  no colour-only state), and "Join a class" by class code or unused/unexpired invite code (creates
  `class_members`, marks invite used). `/learn/modules/{module}/play` (`Learn\ModulePlayer`) does
  intro -> drill -> result: camera capture via `<x-capture-widget>` records expected-sign matches
  through Livewire (`capture-result`) and shows `capture-miss` feedback for retry; `AttemptService`
  scores the finished attempt with the same logic as the API; `Skip this sign` records label `-`;
  result shows score/threshold and gloss transcript.
  `/learn/metrics` (`Student\Metrics`) shows attempt/SRS stats, due cards (read-only list), attempt
  history and per-attempt gloss transcripts. `/messages` (`Messages\Index`) allows student/teacher/
  admin threads over existing `threads`/`messages` (create thread only for admin/class teacher/
  active class member; view/reply only admin, creator, or class teacher; parent forbidden).
  Student feedback form already existed on dashboard.
- **E3 Teacher:** existing class setup/invite and module builder kept; `/teach/students`
  (`Teach\StudentIndex`, added 2026-12-22) lists all students platform-wide with name/email search
  and class/attempt stats; `Teach\ClassMetrics`
  (`/teach/classes/{class}/metrics`) adds student attempt/avg/best/passed/last, per-module
  attempts/avg/pass count, recent attempts with expandable gloss transcripts; `Teach\ClassExportController`
  (`/teach/classes/{class}/export/{csv|json}`) exports attempt rows (`student_name, student_email,
  module, score, passed, model_version, started_at, completed_at`) to owner teacher/admin only;
  class show links to metrics; `/messages` + existing `/teach/feedback` cover inbox/chat.
- **E4 Sign library:** `/library` (`Learn\SignLibrary`) filters active signs by `q` (code/name),
  `category`, `level`; cards render `x-sign-diagram` (ASCII hand + figcaption text alternative) and
  media/variants when `sign_assets` rows exist (video with controls + text caption, other kinds as
  signed links, `meta.variant` shown). No fake assets seeded: with current empty `sign_assets`,
  cards show "No video or skeleton media yet."
- **E5 Debug panel:** `/teach/debug` (`Debug\Panel`, teacher/admin only; students 403) renders
  capture widget in debug mode with top-k list, canvas landmarks overlay (21 MediaPipe connections),
  fps (inference loop rate, ~5 Hz throttle), latency, source and model version.
- **E6 Switcher:** every capture widget has a model select (all registry models incl. fp32/int8)
  persisted in `sessionStorage` (`bim:model`). Assignment `required_model_version` pins the model:
  select disabled + server-side `ModulePlayer::captureModel` ignores switches. Inference always
  runs in the browser; load/inference errors are shown to the student with no server fallback.
- **E7 Gloss transcript:** `App\Services\Transcript\GlossTranscript::forAttempt()` builds
  timestamped lines (`mm:ss`) from stored frames, with `x-gloss-transcript`; shown in player result,
  student metrics and teacher class metrics. `AttemptService`/`StoreAttemptRequest` accept optional
  `responses.*.at` and store `sign_id` + `at` in frame `prediction` JSON (no schema change; legacy
  frames fall back to `frame_index * 2` seconds and label only).

**Camera / inference wiring**
- `@mediapipe/tasks-vision@1.5.0` installed; `resources/js/infer/capture.js` loads MediaPipe
  `HandLandmarker` (`/mediapipe/wasm`, `/models/hand_landmarker.task`), runs ~180 ms throttled
  frames, normalizes 21 landmarks/hand to 126 features, and calls `OrtStaticClient` (`wasmPaths='/ort/'`).
  Auto-record waits for 3 stable frames with top confidence >= 0.8; a match with the current
  prompt's expected label dispatches `capture-result`, while a confident wrong label dispatches
  `capture-miss` and keeps the sign open for retry. The widget is client-only (no mode selector or
  server fallback).
- `scripts/copy-runtime-assets.mjs` copies ORT wasm/mjs (all simd-threaded variants), MediaPipe
  vision wasm (4 files, skips mask tracker), and `hand_landmarker.task` into `public/ort`,
  `public/mediapipe/wasm`, `public/models` (all gitignored). npm config here has
  `ignore-scripts=true`, so `dev`/`build` call the script explicitly (`node scripts/... && vite`).
- `resources/js/app.js` initializes capture widgets on load/navigation and via a `MutationObserver`
  so Livewire-rendered widgets (after Start practice / phase swap) bind correctly.

**Files (new)**
- PHP: `app/Livewire/{Student/Onboarding,Student/Metrics,Learn/ModulePlayer,Learn/SignLibrary,Messages/Index,Teach/ClassMetrics,Debug/Panel}.php`,
  `app/Http/Controllers/Teach/ClassExportController.php`, `app/Services/Transcript/GlossTranscript.php`.
- Views/components: `capture-widget`, `constellation-map`, `gloss-transcript`, `sign-diagram`; Livewire views
  `student/{onboarding,metrics}`, `learn/{module-player,sign-library}`, `messages/index`,
  `teach/class-metrics`, `debug/panel`.
- JS/tests/scripts: `resources/js/infer/capture.js`, `scripts/copy-runtime-assets.mjs`,
  `tests/js/capture.test.mjs`, `tests/Feature/P4InterfaceTest.php`.

**Verification performed (2026-12-20)**
- `php artisan test`: **64 passed, 617 assertions** (includes 13 `P4InterfaceTest` cases covering
  landing hero, onboarding/consent + role guard, map + join class + unlocked/mastered state,
  player scoring/transcript/frames/SRS + token check, skip + missing model handling, pinned model,
  metrics + due cards, library filters/media/diagram, teacher metrics + CSV/JSON + auth isolation,
  debug role gating, chat scoping/read marks, `/learn/infer` sidecar proxy, API `at` timestamp).
- `npm run test:js`: **10 passed** (8 ORT incl. custom `serverUrl`/`extraHeaders`; 2 capture).
- `vendor\bin\pint --test`: clean. `npm run build`: green; confirmed build regenerates all
  runtime asset dirs from scratch.
- No new migrations; test DB SQLite `:memory:` only.

**Deferred / caveats (P4)**
- **No live browser/device verification:** MediaPipe model load, webcam capture, WASM inference,
  real hand-landmarker prediction and auto-record events are wired but untested in a real
  browser/camera; PHP/Node tests use fake ORT, manual Livewire event calls and stub DOM. Needs
  Playwright/webcam smoke test (P5/F2).
- **Sign media mostly absent (updated 2026-12-22):** only 3 demo SVG rows from `DemoDataSeeder`
  (A diagram, B skeleton, 1 skeleton; local-disk only → **404 on Render**); no videos; real
  seeding/upload remains §4B3. No video overlays are synthesized; skeletons are external signed
  assets shown as links.
- **SRS review UI not built:** `/learn/metrics` lists due cards but there is no manual review flow;
  SRS is still updated by attempts and reviewed via API.
- **Model switcher scope:** all registry models are selectable (currently 4 static CNN/MLP
  fp32/int8); sequence models are not present. FPS is inference-loop rate, not hardware camera FPS.
- **Chat model limits:** threads/messages have no policy classes or schema changes; authorization
  is manual in `Messages\Index`, read state is one `read_at` per message, no polling/websocket
  realtime refresh, no unread badge in nav.
- **Onboarding consent:** single guardian link per latest link (minimal), no OTP verification;
  Telegram guardian linking flow remains separate (P3).
- **E8 not started:** Telegram `/progress` + `/report` summaries remain text-only.

---

## 7. Known risks / cross-phase caveats

- **Model claims:** all high F1 scores are on a time-block split with the same signer in every
  split; they are an upper bound, not proof of the §4.6 signer-independent gate. J/Z motion signs
  are a known static-model weakness (J→I).
- **Live integration gap (updated 2026-12-28):** Render staging + Telegram onboarding/link
  verified live; still pending: S3/Storage signed redirects (B2, 0 objects), Telegram command set +
  teacher reply push (B1), local Docker daemon build (B5 proven via Render only). Server-side
  inference/sidecar was removed (B4 closed); no inference endpoint deployment is needed.
- **Data/content gap:** L2 daily words and real sign assets don't exist yet; only 3 demo SVG rows
  (files missing on staging); sequence inference remains unimplemented until v1.5 data/model exists.
- **Security/housekeeping:** rotate local admin password (A1) and decide disposition of 14
  `@example.test` demo accounts + shared password seeded on live DB by `DemoDataSeeder` (A5);
  PDPA retention/export/delete and soft-deleted email uniqueness remain for P5. The 2026-12-28
  audit fixes closed the code-level gaps (see §3 entry + `audit.md` all `[FIXED]`): webhook is
  throttled, drafts are author-private, email verification is enforced, and student-facing
  authorization surfaces were tightened.
- **Client-asserted scores:** `/api/attempts` and `ModulePlayer` receive `predicted` from the
  browser; inference is client-only by design (2026-12-28), so a student can still forge a
  passing label. The bulk answer key (`gloss`/`model_class` per sign) was removed from
  `/api/signs` in the audit fixes; the accepted residual risk and `shortcut:` note in
  `ModulePlayer::recordCapture` remain — tamper-proofing would need a different verification
  design without adding server inference latency.

