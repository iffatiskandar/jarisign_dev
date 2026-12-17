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
- [ ] Supabase project created + `supabase/buckets.sql` applied *(needs account)*
- [ ] Host decision recorded: Cloud Run (card) vs Render keep-warm / Oracle Always Free
- [ ] Staging deployed and reachable *(needs host credentials)*

## Environments

| | Local | Staging / Production |
|---|---|---|
| DB | SQLite (`DB_CONNECTION=sqlite`) | Supabase Postgres via pooler: `DB_CONNECTION=pgsql`, `DB_PORT=6543`, `DB_SSLMODE=require`, `DB_EMULATE_PREPARES=true` |
| Cache / session / queue | database | database |
| Secrets | `.env` (gitignored) | host env vars only |

Supabase setup:

1. Create the project, then run `supabase/buckets.sql` in the SQL editor (or via Supabase CLI).
2. Copy host, user (`postgres.<project-ref>`), password from **Connect → Transaction pooler (6543)**.
3. Set `APP_KEY`, `APP_URL`, `APP_ENV=production`, `APP_DEBUG=false`, and the `DB_*` vars on the host.

Supabase free pauses projects after ~7 days without DB activity; pilot traffic keeps it warm.

## Checks

```sh
php artisan test      # tests (sqlite :memory:)
./vendor/bin/pint --test
npm run build
```

## Deploy

Cloud Run (recommended, needs card):

```sh
gcloud run deploy bim-constellation --source . --region asia-southeast1 \
  --allow-unauthenticated --min-instances 0 --max-instances 2 \
  --set-env-vars APP_ENV=production,APP_DEBUG=false,LOG_CHANNEL=stderr,APP_TIMEZONE=Asia/Kuala_Lumpur,DB_CONNECTION=pgsql,DB_PORT=6543,DB_DATABASE=postgres,DB_SSLMODE=require,DB_EMULATE_PREPARES=true \
  --set-secrets APP_KEY=app-key:latest,DB_HOST=db-host:latest,DB_USERNAME=db-user:latest,DB_PASSWORD=db-password:latest,APP_URL=app-url:latest
```

Then run migrations once: `php artisan migrate --force` (Cloud Run job or local shell with prod env).

Render alternative: push repo, **New → Blueprint** → `render.yaml`; fill the `sync: false` vars. Free service sleeps after 15 min; keep a cron ping if Telegram/webhook latency matters.

The `Dockerfile` matches the Cloud Run command but has not been built locally (no Docker daemon on the dev machine).
