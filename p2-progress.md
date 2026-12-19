# BIM Constellation — P2 Progress (DB & CRUD)

Last updated: 2026-12-19
Plan: `C:\Users\ahmad\Desktop\2_work\2_degree\jarisign_doc\edu\bim-constellation-plan.md` (§9 P2)
Repo: `C:\laragon\www\jarisign_dev`

## 1. Status summary

| Item | Status | Evidence |
|---|---|---|
| Migrations for all tables | Done | 8 grouped migrations covering all 29 tables in plan §7 (incl. `users` and `notifications`); applied to Supabase (batch 2) and verified |
| Seed sign library + L1/L2 modules | Done (L1 only) | 37 signs (A–Z, 0–10), 2 published L1 modules (26 + 11 items), 4 P1 model registry rows; L2 daily-word modules deferred (no word data yet) |
| Policies/roles: student, teacher, parent, admin | Done | `App\Enums\Role`, 6 policies (`ClassRoom`, `Module`, `ModuleAssignment`, `Announcement`, `Feedback`, `Sign`) + `manage-users` gate |
| CRUD: classes, modules, assignments, announcements, feedback | Done | Livewire 4 class components under `app/Livewire/` + `resources/views/livewire/`; minimal functional UI (P4 is the full interface) |
| Audit logging + soft deletes | Done | `App\Models\Concerns\Auditable` → append-only `audit_logs`; `SoftDeletes` on user content |
| Auth prerequisite | Done | Laravel Fortify 1.45 (registration with student/teacher role, login, logout, password reset); no 2FA/passkeys |
| **Exit: full CRUD via UI, policy tests pass** | **Met** | `php artisan test`: 36 tests, 201 assertions, all pass |

## 2. Decisions taken (with the user before starting)

- **Auth:** installed `laravel/fortify`, trimmed the generated 2FA + passkeys features/migrations.
  Sanctum (API tokens) remains for P3. Registration allows `student` / `teacher` only; `admin`
  comes from env bootstrap, `parent` via Telegram linking (P3).
- **Sign library seed scope:** only model-covered signs — A–Z + 0–10 (37). L1 modules only.
  No placeholder daily words and no L2 modules yet (no model coverage, no assets).
- **UI depth:** minimal functional CRUD screens, plain accessible tables/forms, design tokens
  reused; no constellation map, skeleton overlay, player or polish (P4).
- **DB target:** migrations + seed applied to Supabase now (approved), not just local SQLite.

## 3. Schema (all 29 tables in plan §7)

| Migration | Tables |
|---|---|
| `2026_12_19_090000_add_role_and_profile_fields_to_users_table` | alter `users`: `role`, `phone`, `deleted_at` |
| `2026_12_19_090100_create_profile_tables` | `student_profiles`, `teacher_profiles`, `guardian_profiles`, `guardian_links` |
| `2026_12_19_090200_create_signs_and_model_registry_tables` | `signs`, `sign_assets`, `model_registry` |
| `2026_12_19_090300_create_classes_tables` | `classes` (model `ClassRoom`), `class_members`, `invites` |
| `2026_12_19_090400_create_modules_tables` | `modules`, `module_items`, `module_assignments`, `assessments` |
| `2026_12_19_090500_create_learning_tables` | `attempts`, `attempt_frames`, `srs_cards`, `srs_reviews`, `milestones`, `checkins` |
| `2026_12_19_090600_create_communication_tables` | `announcements`, `threads`, `messages`, `feedback`, `telegram_accounts`, `telegram_sessions`, `notifications` |
| `2026_12_19_090700_create_audit_logs_table` | `audit_logs` |

Rules honored in schema:
- `model_version` column on `attempts` and `attempt_frames` (model-scored rows).
- `attempt_frames` has `created_at` only, indexed, comment noting 30-day purge (job lands in P5).
- Pivot tables (`class_members`, `module_items`, `module_assignments`) carry an **`id` primary
  key** because the audit/soft-delete design needs a single identifier; plan did not forbid it.
- `audit_logs` has no `updated_at`; the model blocks updates and deletes (`LogicException`).

## 4. Roles & policies

Roles: `student`, `teacher`, `parent`, `admin` (`App\Enums\Role`).

| Policy / Gate | Summary |
|---|---|
| `ClassRoomPolicy` | Verified teacher + admin can create; owner or admin can update/delete; student can view only classes they are a member of; index visible to teachers/admin |
| `ModulePolicy` | Verified teacher + admin can create; creator (verified) or admin can update/delete; students see published only; index is a teacher/admin area |
| `ModuleAssignmentPolicy` | Verified teacher + admin create; assigner, class owner (verified) or admin update/delete; assigned student or class member can view |
| `AnnouncementPolicy` | Class owner (verified) or admin create/update/delete; class members + owner + admin view |
| `FeedbackPolicy` | Student/teacher/parent can create; author, module owner teacher, or admin can view; module owner teacher or admin resolves; author or admin deletes |
| `SignPolicy` | Read for all; admin-only write |
| Gate `manage-users` | Admin only (teacher verification screen) |

Admin is allowed everything; an unverified teacher can sign in and browse `/teach/*` but every
create/update/delete is blocked by the policy (`TeacherProfile::verified_at`).

## 5. CRUD UI (Livewire 4, class components)

| Route | Component | Capability |
|---|---|---|
| `/dashboard` | `Student\Dashboard` | Student: assigned modules, published library, submit + delete own feedback. Teacher/admin: shortcuts |
| `/learn/modules/{module}` | `Learn\ModuleShow` | Published module + sign list (placeholder until P4 player) |
| `/teach/classes` | `Teach\ClassIndex` | List / create / edit / soft-delete classes |
| `/teach/classes/{class}` | `Teach\ClassShow` | Add member by email, remove member, create/revoke invite codes |
| `/teach/modules` | `Teach\ModuleIndex` | List / create / soft-delete modules |
| `/teach/modules/{module}/edit` | `Teach\ModuleEdit` | Edit details + add/remove signs from library |
| `/teach/assignments` | `Teach\AssignmentIndex` | Assign module to own class (due date, threshold, required model version), delete |
| `/teach/announcements` | `Teach\AnnouncementIndex` | List / create / edit / publish toggle / soft-delete announcements |
| `/teach/feedback` | `Teach\FeedbackIndex` | Instructor inbox scoped to own modules; resolve / reopen; admin delete |
| `/admin/teachers` | `Admin\Teachers` | Admin verify / revoke teacher verification |

Auth pages: `resources/views/auth/{login,register,forgot-password,reset-password}.blade.php`
(Fortify route names: `login`, `login.store`, `logout`, `register`, `register.store`,
`password.request`, `password.email`, `password.reset`, `password.update`).

Nav in `resources/views/components/layouts/app.blade.php` shows role-appropriate links and
logout. New CSS helpers in `resources/css/app.css`: `.label`, `.input`, `.btn-danger`, `.table`.

## 6. Audit logging & soft deletes

- `Auditable` trait writes `audit_logs` on `created`, `updated`, `deleted`, `restored`; stores
  top-level attribute diff in `old`/`new` JSON, actor `user_id`, and `ip`; strips `password` and
  `remember_token`. Console/seed operations have `user_id = null`; `DatabaseSeeder` uses
  `WithoutModelEvents` so seeding writes no audit rows.
- Applied to: `User`, `StudentProfile`, `TeacherProfile`, `GuardianProfile`, `GuardianLink`,
  `ClassRoom`, `ClassMember`, `Invite`, `Sign`, `SignAsset`, `ModelRegistry`, `Module`,
  `ModuleAssignment`, `Announcement`, `Thread`, `Message`, `Feedback`. Not applied to
  high-volume/derived tables (`ModuleItem`, `Attempt*`, `Srs*`, `Milestone`, `Checkin`,
  `Telegram*`).
- Soft deletes on: `User`, `ClassRoom`, `Module`, `ModuleAssignment`, `Announcement`, `Thread`,
  `Message`, `Feedback`, `Sign`, `Attempt`. Messages/threads exist in schema + policies but
  have no UI yet (P4 chat).

## 7. Seeders

- `SignSeeder`: 37 signs — letters A–Z (`alphabet`, model_class = code) and numbers 0–10
  (`number`, model_class = code), level L1, active.
- `ModuleSeeder`: `l1-fingerspelling-az` (26 items, ordered A→Z) and `l1-numbers-0-10`
  (11 items), both L1, published, unlock threshold 80. Idempotent (`updateOrCreate` + replace items).
- `ModelRegistrySeeder`: imports `storage/app/models/registry.json` (4 P1 entries; default
  `static-mlp-int8-v1` with SHA-256, size, temperature, metrics, `published_at`).
- Admin bootstrap: `DatabaseSeeder` creates an admin only when both `ADMIN_EMAIL` and
  `ADMIN_PASSWORD` are set (documented in `.env.example`). Local `.env` has them set and the
  admin was created on Supabase (`admin@jarisign.dev`; password is in local `.env` only).

## 8. Verification performed

- `php artisan test` → **36 tests, 201 assertions, all pass** (Sqlite `:memory:`):
  - `AuthTest` (6): guest redirect, auth views render, student registration + profile,
    teacher registration (unverified profile), admin self-registration rejected, logout.
  - `PolicyTest` (10): verify/unverified teacher, class ownership & membership, module
    visibility/ownership, assignment scoping, announcements, feedback, sign library, admin gate.
  - `CrudTest` (12): Livewire create/edit/delete for classes, members + invites, forbidden
    paths for unverified teacher / student / other teacher, modules + sign items, assignments
    (incl. validation of model version, own-class check, student dashboard visibility),
    announcements, feedback submit → resolve → delete, admin teacher verify/unverify, module view.
  - `AuditAndSeederTest` (5): audit created/updated/deleted + append-only `LogicException`,
    password redaction, soft deletes, seeder counts/registry SHA-256, idempotent reseed.
  - Pre-existing `HomeTest` + `ExampleTest` still pass.
- `./vendor/bin/pint` clean (applied fixes), `npm run build` green.
- Supabase (live, 2026-12-19): `php artisan migrate --force` ran 8 migrations (batch 2);
  `php artisan db:seed --force` ran Sign/Module/ModelRegistry seeders + admin bootstrap.
  Live counts: signs 37, modules 2 (`l1-fingerspelling-az` 26, `l1-numbers-0-10` 11, both
  published L1), module_items 37, model_registry 4 (default `static-mlp-int8-v1`), admins 1.
- Not manually clicked in a browser; UI flows are covered by Livewire feature tests only.

## 9. Deferred / caveats

- **L2 modules not seeded** — daily-word signs (~100 per plan) need model coverage and sign
  assets; adding placeholder modules was declined.
- **Sanctum not installed yet** (P3 API tokens). Fortify is headless with hand-written Blade
  views, no 2FA/passkeys, email verification disabled (plan doesn't require it in v1).
- **`ClassRoom` model name** used instead of `Class` (PHP reserved word); table is `classes`.
- **Secret in `.env`:** `ADMIN_PASSWORD` and DB credentials live in local `.env` (gitignored).
  The `admin@jarisign.dev` account exists on Supabase; rotate the password if this project is
  shared. Laravel config caching in production will hide `env()` in seeders — run seeding with
  env vars present and config not cached, or create the admin manually.
- `ClassRoom`/`Module` unique `code`/`slug` generation loops with `withTrashed()`; user email
  unique constraint does not ignore soft-deleted users (re-registration with the same email
  after soft delete will fail) — acceptable for now, revisit in P5 PDPA delete flow.
- Threads/messages, assessments, attempts, SRS, milestones, checkins, Telegram and
  notifications are schema + models/policies only, no UI or write endpoints (P3/P4/P5).
- `guardian_profiles`/`guardian_links` are schema + models only; no UI (Telegram P3).
