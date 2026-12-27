# JariSign

Gamified Malaysian Sign Language (BIM) learning platform. Laravel 13 + Livewire 4 + Tailwind 4, Supabase Postgres/Storage, client-side ONNX inference.

## Requirements

- PHP 8.3+ (local: `pdo_sqlite`; staging/prod: `pdo_pgsql`, `intl`, `zip`, `gd`, `mbstring`)
- Composer 2
- Node 22+ / npm
- Python 3 (ML tests/pipeline only)

## Local setup

```sh
composer install
cp .env.example .env
php artisan key:generate
npm install
npm run build
php artisan migrate
php artisan serve
```

Laragon: serve with document root `public/`. SQLite file lives at `database/database.sqlite` (auto-created by `composer create-project`; otherwise `touch` it).

## Status

Single source of truth for detailed status, evidence and follow-up actionables: [progress.md](progress.md).

| Phase | Status |
|---|---|
| P0 Foundations | Done — Render staging live at https://bim-constellation.onrender.com; A4 HTTPS URL scheme fixed and live-verified 2026-12-28; open defect: demo sign-asset files 404 (B3, seeder re-run needed on staging) |
| P1 Model training & comparison | Static fingerspelling A–Z + 0–10 delivered (`ml/`): MLP + 1D-CNN, fp32/int8 ONNX, default **MLP int8** (`static-mlp-int8-v1`, test macro-F1 0.9893). GRU+CTC sequence model and signer-independent split blocked on missing data |
| P2 DB & CRUD | Done — migrations, policies, Livewire CRUD, audit logging, seeders applied on Supabase |
| P3 API & integration | Done offline — attempts/SRS/metrics API, signed asset URLs, Telegram bot, notifications, browser-only ORT-web inference. Telegram onboarding/link verified live; Storage/S3 pending |
| P4 Interface & flow | Done offline (E1–E7) — landing art, student flow + camera player, teacher metrics/exports, sign library, debug panel, model switcher, gloss transcript, `/teach/students` directory, staff dashboard + Admin menu + role-based login landing; chunked L1 modules + reinforcement loop; **22-finding security audit implemented 2026-12-28** (`audit.md`, all `[FIXED]`) — email verification enforced, answer-key labels removed from APIs, ClassShow/StudentIndex gated, partial/duplicate attempts rejected, webhook hardened. Live browser camera/MediaPipe E2E pending; manual SRS review UI not built; E8 deferred |
| P5–P6 Testing/hardening, pilot | Not started (security hardening largely pre-done by the 2026-12-28 audit fixes) |

Features at a glance:

- **Student:** onboarding/guardian consent (explicit consent required), constellation map, join class (invite code or teacher-rotatable class code), chunked L1 reinforcement modules (MediaPipe HandLandmarker + in-browser ONNX Runtime Web inference only, model switcher, expected-sign auto-record with retry on misread, gloss transcript with first-try/retry detail), metrics, `/messages` (student threads plus teacher-started class threads), sign library `/library`. Evaluations are sent to the server for scoring/SRS; inference never leaves the browser. Attempts must cover every module sign exactly once.
- **Teacher/admin:** staff dashboard (`/dashboard`) with scoped stats (classes, students, modules, open feedback), recent attempts and quick links; teachers land on `/teach/classes` after login, admins land on `/admin/teachers`; classes + invite/parent link codes + join-code rotation, students directory `/teach/students` (verified teachers only; all students, name/email search, class + attempt stats), modules (drafts visible only to their author), assignments, announcements, feedback inbox with reply (reply threads cannot be deleted by the author), class metrics + CSV/JSON export (formula-injection escaped), debug panel (admin-only). Admins navigate via a separate **Admin** menu (Teachers + teaching tools); teachers use **Teach**.
- **Integration:** Sanctum API (`/api/attempts`, `/api/srs/*`, `/api/metrics/me`, `/api/signs` paginated, `/api/models`), signed asset/model routes, Telegram bot (`/webhooks/telegram/{secret}`, throttled, dedupe-key released on handler failure, link-code brute-force guard, contact-ownership + session-expiry checks). Email verification is required for all accounts; teachers additionally need admin verification.

## Demo data

`DemoDataSeeder` (explicit, idempotent, transactional) seeds a small realistic demo dataset:

```sh
php artisan db:seed --class=DemoDataSeeder --force
```

- 14 `@example.test` demo accounts: 2 teachers (`demo.teacher.nurul@example.test`, `demo.teacher.weiming@example.test`) and 12 students (`demo.student.*@example.test`). Shared password: `DemoDataSeeder::PASSWORD` in `database/seeders/DemoDataSeeder.php`.
- 2 demo classes, assignments, attempts, SRS, assessments, milestones, checkins, threads/messages, feedback, announcements, invites, 3 demo SVG `sign_assets` (on the `signs` disk) and a demo API token whose plain value is printed by the seeder.
- Seeded on live Supabase on 2026-12-22; **disposition of demo accounts on shared environments is still open (§4 A5)** — restrict or delete before pilot.
- Demo sign files are written to the `signs` disk (`SIGNS_DISK_DRIVER=local` in dev; set `SIGNS_DISK_DRIVER=s3` + `SIGNS_BUCKET=signs` in prod, mirroring `MODELS_*`, then re-run the seeder) so they survive Render rebuilds — until then `/assets/signs/*` returns 404 on staging (B2/B3).

## Environments

| | Local | Staging / Production |
|---|---|---|
| DB | SQLite (`DB_CONNECTION=sqlite`) | Supabase Postgres via pooler: `DB_CONNECTION=pgsql`, `DB_PORT=6543`, `DB_SSLMODE=require`, `DB_EMULATE_PREPARES=true` |
| Cache / session / queue | database | database |
| Secrets | `.env` (gitignored) | host env vars only |

Supabase status (verified 2026-12-19; data re-verified 2026-12-28):

1. The project exists and `supabase/buckets.sql` has been applied (private `models` + `signs`).
2. The local `.env` currently points at the Supabase transaction pooler (port 6543); `.env.example` keeps SQLite as the zero-setup default. Base migrations have run on Supabase.
3. For staging, copy host, user (`postgres.<project-ref>`), password from **Connect → Transaction pooler (6543)** and set `APP_KEY`, `APP_URL`, `APP_ENV=production`, `APP_DEBUG=false`, plus the `DB_*` vars on the host.
4. Laravel Storage defaults to the local disk (`FILESYSTEM_DISK=local`). P3 added app-signed asset routes plus the optional S3 `models` disk; live Supabase Storage/S3 signed-URL redirects remain unverified until bucket credentials and sign assets exist (see `progress.md` §4 B2–B3).

Supabase free pauses projects after ~7 days without DB activity; pilot traffic keeps it warm.

## Checks

```sh
php artisan test      # 106 passed / 787 assertions, sqlite :memory: (verified 2026-12-28, incl. 26 AuditFixTest cases)
./vendor/bin/pint --test
npm run test:js       # 9 passed (client ORT wrapper + capture widget)
npm run build
python -m unittest discover -s ml\tests -v   # 7 passed (ML pipeline)
```

Note: email verification (Fortify `emailVerification` + `MustVerifyEmail`) is enforced as of
2026-12-28 — production needs a working mailer (`MAIL_*` env vars).

## Deploy

**Chosen host: Render** — live staging at https://bim-constellation.onrender.com (Docker service from `render.yaml`, free plan; sleeps after 15 min idle). Dockerfile is built/run by Render; local Docker build not verified (no Docker daemon on dev machine). The 2026-12-28 audit fixes (email verification, auth gates, attempt validation, Telegram webhook hardening, `trustProxies` restriction, `signs` disk) are not yet pushed/deployed — deploy them together and set `SIGNS_DISK_DRIVER`/`SIGNS_BUCKET` on Render (mirror `MODELS_*`), plus a working `MAIL_*` mailer for verification emails, then re-run `php artisan db:seed --class=DemoDataSeeder --force` to move demo sign assets onto the `signs` disk. Cloud Run remains an alternative (needs card):

```sh
gcloud run deploy bim-constellation --source . --region asia-southeast1 \
  --allow-unauthenticated --min-instances 0 --max-instances 2 \
  --set-env-vars APP_ENV=production,APP_DEBUG=false,LOG_CHANNEL=stderr,APP_TIMEZONE=Asia/Kuala_Lumpur,DB_CONNECTION=pgsql,DB_PORT=6543,DB_DATABASE=postgres,DB_SSLMODE=require,DB_EMULATE_PREPARES=true \
  --set-secrets APP_KEY=app-key:latest,DB_HOST=db-host:latest,DB_USERNAME=db-user:latest,DB_PASSWORD=db-password:latest,APP_URL=app-url:latest
```

Then run migrations once: `php artisan migrate --force` (Cloud Run job or local shell with prod env).

Render (chosen): push repo, **New → Blueprint** → `render.yaml`; fill the `sync: false` vars (`APP_KEY`, `APP_URL=https://bim-constellation.onrender.com`, `DB_*`). Free service sleeps after 15 min; keep a cron ping if Telegram/webhook latency matters.
