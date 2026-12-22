# BIM Constellation

Gamified Malaysian Sign Language (BIM) learning platform. Laravel 13 + Livewire 4 + Tailwind 4, Supabase Postgres/Storage, client-side ONNX inference (later phases).

## Requirements

- PHP 8.3+ (local: `pdo_sqlite`; staging/prod: `pdo_pgsql`, `intl`, `zip`, `gd`, `mbstring`)
- Composer 2
- Node 22+ / npm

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

## Phase 0 status

- [x] Laravel + Livewire scaffold (Laravel 13.48, Livewire 4.4, Tailwind 4, Vite 8)
- [x] CI: `.github/workflows/ci.yml` — Pint, tests, asset build
- [x] Envs: `.env.example` (SQLite local, Supabase pooler block), `APP_TIMEZONE=Asia/Kuala_Lumpur`, `DB_EMULATE_PREPARES` wired into `config/database.php`
- [x] Design tokens, dark/light toggle (pre-paint, persisted, reduced-motion), layout shell, placeholder landing
- [x] Deploy artifacts: `Dockerfile` (php:8.3-apache, `$PORT`), `render.yaml`
- [x] `supabase/buckets.sql` — private `signs` and `models` buckets
- [x] Supabase project created + `supabase/buckets.sql` applied *(verified 2026-12-19: pooler connection, base migrations, private `models` + `signs` buckets; Storage disk wiring is P3)*
- [x] Host decision recorded: **Render** (Docker service from `render.yaml`, free plan, Singapore) — *2026-12-22*
- [x] Staging deployed and reachable: https://bim-constellation.onrender.com (`/up` 200; Telegram webhook registered) — *open: HTTPS URL scheme fix (A4) + demo sign-asset files 404 on staging (B3)*

**Phase 1 (static fingerspelling A–Z + numbers 0–10, MLP/1D-CNN, fp32/int8 ONNX, eval + compare page)** is delivered under `ml/` (default: MLP int8). Single source of truth for P0–P3 status, follow-up actionables, commands, links and progress updates: [progress.md](progress.md).

## Environments

| | Local | Staging / Production |
|---|---|---|
| DB | SQLite (`DB_CONNECTION=sqlite`) | Supabase Postgres via pooler: `DB_CONNECTION=pgsql`, `DB_PORT=6543`, `DB_SSLMODE=require`, `DB_EMULATE_PREPARES=true` |
| Cache / session / queue | database | database |
| Secrets | `.env` (gitignored) | host env vars only |

Supabase status (verified 2026-12-19):

1. The project exists and `supabase/buckets.sql` has been applied (private `models` + `signs`).
2. The local `.env` currently points at the Supabase transaction pooler (port 6543); `.env.example` keeps SQLite as the zero-setup default. Base migrations have run on Supabase.
3. For staging, copy host, user (`postgres.<project-ref>`), password from **Connect → Transaction pooler (6543)** and set `APP_KEY`, `APP_URL`, `APP_ENV=production`, `APP_DEBUG=false`, plus the `DB_*` vars on the host.
4. Laravel Storage defaults to the local disk (`FILESYSTEM_DISK=local`). P3 added app-signed asset routes plus the optional S3 `models` disk; live Supabase Storage/S3 signed-URL redirects remain unverified until bucket credentials and sign assets exist (see `progress.md` §4B2–B3).

Supabase free pauses projects after ~7 days without DB activity; pilot traffic keeps it warm.

## Checks

```sh
php artisan test      # tests (sqlite :memory:)
./vendor/bin/pint --test
npm run build
```

## Deploy

**Chosen host: Render** — live staging at https://bim-constellation.onrender.com (Docker service from `render.yaml`, free plan; sleeps after 15 min idle). Open staging issues and deploy notes: `progress.md` §4 A4/A5/B3. Cloud Run remains an alternative (needs card):

```sh
gcloud run deploy bim-constellation --source . --region asia-southeast1 \
  --allow-unauthenticated --min-instances 0 --max-instances 2 \
  --set-env-vars APP_ENV=production,APP_DEBUG=false,LOG_CHANNEL=stderr,APP_TIMEZONE=Asia/Kuala_Lumpur,DB_CONNECTION=pgsql,DB_PORT=6543,DB_DATABASE=postgres,DB_SSLMODE=require,DB_EMULATE_PREPARES=true \
  --set-secrets APP_KEY=app-key:latest,DB_HOST=db-host:latest,DB_USERNAME=db-user:latest,DB_PASSWORD=db-password:latest,APP_URL=app-url:latest
```

Then run migrations once: `php artisan migrate --force` (Cloud Run job or local shell with prod env).

Render (chosen): push repo, **New → Blueprint** → `render.yaml`; fill the `sync: false` vars (`APP_KEY`, `APP_URL=https://bim-constellation.onrender.com`, `DB_*`). Free service sleeps after 15 min; keep a cron ping if Telegram/webhook latency matters.

The `Dockerfile` is built and run by Render (staging live); it has not been built locally (no Docker daemon on the dev machine).
