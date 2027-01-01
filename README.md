# JariSign

Gamified Malaysian Sign Language (BIM) learning platform. Laravel 13 + Livewire 4 + Tailwind 4, Supabase Postgres/Storage, client-side ONNX inference.

## Requirements

- PHP 8.3+ (local/tests: `pdo_sqlite`; staging/prod: `pdo_pgsql`, `intl`, `zip`, `gd`, `mbstring`)
- Composer 2
- Node 22+ / npm
- Python 3 (ML pipeline only)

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

Laragon: serve with document root `public/`. SQLite file lives at `database/database.sqlite` (auto-created by `composer create-project`; otherwise create it).

## Features

- **Students:** onboarding and guardian consent, progress map, class join (invite code or teacher-rotated class code), modules with reinforcement drills, sign library, feedback threads, messages, notifications, profile editing, and **My metrics** (attempt stats, attempt list, and expandable gloss transcripts). Camera capture uses MediaPipe HandLandmarker and ONNX Runtime Web in the browser; only attempt results are sent to the server for scoring/SRS.
- **Teachers:** staff dashboard, classes and members, student directory with search and attempt stats, per-student metrics view (students in their own classes only), module cards (create is disabled; edit signs and ordering), assignments, feedback inbox with replies, class metrics (student stats, module mastery, recent attempts with session transcripts), and CSV export with formula-injection escaping. Teachers requiring admin verification can browse until approved.
- **Admins:** everything teachers can access, plus teacher verification and profile editing, admin editing of student/teacher profiles, the debug panel, and access to any student’s metrics.
- **Integration:** Sanctum API (`/api/attempts`, `/api/srs/*`, `/api/metrics/me`, `/api/signs`, `/api/models`), signed asset/model routes, and the Telegram bot (`/webhooks/telegram/{secret}`, throttled, with link-code and ownership checks). Email verification is required for all accounts; teachers additionally need admin verification.

## Demo data

`DemoDataSeeder` (explicit, idempotent, transactional) seeds a demo dataset:

```sh
php artisan db:seed --class=DemoDataSeeder --force
```

- 14 `@example.test` demo accounts: 2 teachers (`demo.teacher.nurul@example.test`, `demo.teacher.weiming@example.test`) and 12 students (`demo.student.*@example.test`). Shared password: `DemoDataSeeder::PASSWORD` in `database/seeders/DemoDataSeeder.php`.
- Demo classes, assignments, attempts, SRS cards, assessments, milestones, check-ins, threads/messages, feedback, invites, sign assets (on the `signs` disk), and a demo API token whose plain value is printed by the seeder.
- Demo sign files are written to the `signs` disk (`SIGNS_DISK_DRIVER=local` in dev; set `SIGNS_DISK_DRIVER=s3` + `SIGNS_BUCKET=signs` in prod, mirroring `MODELS_*`) so they survive Render rebuilds.
- Remove or restrict demo accounts before using a shared environment with real users.

## Environments

| | Local | Staging / Production |
|---|---|---|
| DB | SQLite (`DB_CONNECTION=sqlite`) | Supabase Postgres via pooler: `DB_CONNECTION=pgsql`, `DB_PORT=6543`, `DB_SSLMODE=require`, `DB_EMULATE_PREPARES=true` |
| Cache / session / queue | database | database |
| Secrets | `.env` (gitignored) | host env vars only |

Supabase setup: apply `supabase/buckets.sql` to create the private `models` and `signs` buckets. For staging, set `APP_KEY`, `APP_URL`, `APP_ENV=production`, `APP_DEBUG=false`, and the `DB_*` vars on the host. `.env.example` keeps SQLite as the zero-setup default. Set `MAIL_*` env vars so verification emails work. Supabase free projects pause after ~7 days without DB activity.

## Checks

```sh
./vendor/bin/pint --test
npm run test:js       # 9 tests (client ORT wrapper + capture widget)
npm run build
php artisan test      # 114 tests, sqlite :memory:
python -m unittest discover -s ml/tests -v   # ML pipeline
```

CI runs Pint, JS tests, the asset build, and the PHP test suite on push and pull requests.

## Deploy

**Host: Render** — staging at https://bim-constellation.onrender.com (Docker service from `render.yaml`, free plan; sleeps after 15 min idle). Push the repo, create a **New → Blueprint** from `render.yaml`, and set the `sync: false` vars (`APP_KEY`, `APP_URL`, `DB_*`, `MAIL_*`, plus `SIGNS_DISK_DRIVER`/`SIGNS_BUCKET` and `MODELS_*` for storage). Run `php artisan migrate --force` and, if needed, `php artisan db:seed --class=DemoDataSeeder --force` against the production environment.
