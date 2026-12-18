# School ERP — Architecture

This document describes how the system is built and how new modules plug into it. Phase 1 (foundation) is implemented; later phases are specified here so every module follows the same patterns.

## 1. System overview

```
┌──────────────────────────┐      Inertia (session + CSRF)      ┌────────────────────────────┐
│ React 19 + TypeScript    │ ◄────────────────────────────────► │ Laravel 13 (PHP 8.4)       │
│ Tailwind 4, Inertia v3   │                                    │ • auth, RBAC, tenancy      │
│ pages / components /     │                                    │ • all business logic       │
│ hooks / Wayfinder routes │                                    │ • the only writer to MySQL │
└──────────────────────────┘                                    └─────┬──────────────┬───────┘
                                                                      │              │ signed HTTP (HMAC)
                                                         read/write   │              ▼
                                                                      ▼      ┌──────────────────────┐
                                                               ┌──────────┐  │ Python analytics     │
                                                               │  MySQL   │  │ FastAPI, Pandas,     │
                                                               │ (primary)│  │ NumPy, Plotly        │
                                                               └──────────┘  │ stateless, no DB     │
                                                                             └──────────────────────┘
```

**Responsibilities are strictly split:**

| Layer   | Owns                                                                                             | Never does                                                              |
| ------- | ------------------------------------------------------------------------------------------------ | ----------------------------------------------------------------------- |
| Laravel | Authentication, authorization, validation, business rules, transactions, all writes, audit trail | Heavy statistics or forecasting                                         |
| React   | Presentation, interaction, client-side UX checks                                                 | Authorization decisions (UI hiding is a convenience only)               |
| Python  | Statistics, forecasting, interactive HTML reports over datasets Laravel sends                    | Touches the database, authenticates end users, is called by the browser |

### Why Inertia rather than a separate SPA + REST API

The project was scaffolded with the Laravel React starter kit (Inertia v3, Fortify, Wayfinder). Inertia keeps **session authentication with CSRF protection**, server-side routing and authorization, and typed route helpers, without maintaining a parallel token-auth API for the web app. Controllers are still resource-oriented (`index/create/store/edit/update/destroy`) and return API Resources, so exposing them as JSON later is mechanical.

A versioned public API (`/api/v1`, for mobile apps and third-party integrations) uses Laravel Sanctum bearer tokens (see the phase 8 notes).

## 2. Implemented foundation (phase 1)

| Area                 | What exists                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        |
| -------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Authentication       | Fortify login, password reset, email verification, TOTP 2FA with recovery codes, passkeys. Public registration is off: administrators create accounts. Login and 2FA use Fortify's limiters; `ThrottleAuthEndpoints` limits forgot-password, reset-password, confirm-password (and registration, if re-enabled) to 5/min per account and 20/min per IP. Deactivated accounts are rejected at login.                                                                                                                                                                                                                                |
| Account security     | Mandatory-2FA policy, idle-session timeout, sign-out when the account or its school is deactivated or deleted, a settings-driven password policy (production enforces a minimum of 12 characters with mixed case, numbers, symbols and a breached-password check). `SessionTerminator` ends other database sessions, rotates the remember token and revokes API tokens when a password is changed or reset, when an admin sets a password or deactivates an account, and when an admin turns off a user's 2FA (`DELETE /admin/users/{user}/two-factor`, `users.edit`, never your own account, audited as `user.two_factor_reset`). |
| Browser hardening    | `AddSecurityHeaders` (global): `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, COOP, and HSTS over HTTPS. `AddContentSecurityPolicy` (web): nonce-based `script-src` (shared with Vite and the inline theme script), `object-src 'none'`, `frame-ancestors 'self'`, `form-action 'self'`. Configured in `config/security.php`: `CSP_ENABLED` (off when `APP_ENV=local` and while the Vite dev server runs), `CSP_REPORT_ONLY`, `CSP_IMG_SOURCES`. The unencrypted `appearance` cookie is whitelisted before it reaches the page.                                                                            |
| Multi-school tenancy | `schools` with one level of branches; users are school-bound or platform-level; platform users switch the active school context.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                   |
| RBAC (custom)        | Permission registry, system and school roles, role inheritance, per-user cached resolution, gate integration, privilege-escalation guards.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                         |
| Settings             | Registry-driven settings resolved user → school → global → default, with generic UI and validation.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                |
| Audit log            | Model changes, role and permission changes, settings changes and authentication events, with sensitive values masked. Every entry is also written via `Log::channel('audit')` to `storage/logs/audit-YYYY-MM-DD.log` (kept `LOG_AUDIT_DAYS`, default 90). Every controller action (web and API) is logged by the `LogActivity` middleware via `Log::channel('activity')` to `storage/logs/activity-YYYY-MM-DD.log` (user, action, record IDs, submitted field names but never values, status, duration; kept `LOG_ACTIVITY_DAYS`, default 30). Operational failures (webhooks, analytics) go to the default log channel.           |
| Field encryption     | Laravel `encrypted` cast plus HMAC blind indexes for exact-match search (`users.phone`).                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                           |
| Dashboard            | Permission-aware widget registry with deferred loading.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            |
| Admin UI             | Users (incl. 2FA reset), roles (permission matrix), schools (logo upload), settings, audit log, activity log viewer (`ActivityLogReader`), personal preferences, and a role-aware Help & guide page (`/help`) with a setup checklist.                                                                                                                                                                                                                                                                                                                                                                                              |

## 3. Code organisation

```
app/
  Concerns/            Model traits: Auditable, BelongsToSchool, HasBlindIndexes, HasRoles (+ validation rule traits)
  Console/Commands/    rbac:sync
  Enums/               SettingScope …
  Http/
    Controllers/       Thin controllers; Admin/ for administration, one folder per module later
    Middleware/        ResolveCurrentSchool, EnforceAccountSecurity, HandleInertiaRequests, HandleAppearance
    Requests/          Form Requests: authorize() via policies, then validation, then typed payload()
    Resources/         API Resources: the only shape sent to the frontend
  Listeners/           RecordAuthenticationActivity (auto-discovered)
  Models/
  Policies/            Permission check + tenant boundary + business invariants
  Services/
    Audit/  Dashboard/  Rbac/  Security/  Settings/  Tenancy/  Users/
config/
  rbac.php             Modules, actions, default roles  ← add a module's permissions here
  settings.php         Settings registry                ← add a setting here
  security.php         Blind-index key

resources/js/
  components/          Reusable app components (data/, charts/, admin/, settings/), ui/ primitives
  hooks/               use-permissions, use-format, use-branding, use-table-filters …
  layouts/
  pages/               One folder per module: pages/admin/users/{index,create,edit}.tsx
  routes/, actions/    Wayfinder-generated typed routes (do not edit)
  types/               Shared prop and model types
analytics/             (phase 6) Python FastAPI service, deployed separately
```

**Conventions:** controllers authorize, delegate to a service and redirect with a flash toast. Services own transactions, invariants and audit entries. Use repositories only where a query is reused across services; Eloquent is the data-access layer.

## 4. Multi-tenancy

**Tenancy mode** (`TENANCY_MODE` in `.env`, read through `App\Services\Tenancy\Tenancy`):

- `single` (default): one institute, created on first use from `INSTITUTE_NAME` / `INSTITUTE_CODE`. Everyone works in it automatically. The school switcher, school creation and deletion are disabled, "Schools" becomes "Institute profile", and the settings screens edit the institute-wide (global) values, including security.
- `multi`: several schools or branches, as described below.

The data model is multi-tenant in both modes, so moving to multi later only means changing this value. The automated tests run in `multi` mode (set in `phpunit.xml`) to keep cross-school isolation covered, and `SingleInstituteModeTest` covers single mode.

- **Scope decides platform access.** `users.scope` is `platform` (super admins; every school) or `school` (`App\Enums\UserScope`). `users.school_id` alone never does: an account that lost its school has access to nothing. An active `school` user must have a school; the `User` model enforces this everywhere, and a CHECK constraint enforces it on MySQL. Deactivated accounts without a school are allowed, because the migration leaves such orphans deactivated until someone assigns a school.
- `ResolveCurrentSchool` sets the active school on every request. School users work in their home school, or in an additional school they belong to once it is in their session (no switcher for this yet); platform users choose a school with the sidebar switcher (`session.current_school_id`) or work across all schools.
- **School-owned models use the `BelongsToSchool` trait.** It adds a global scope (`where school_id = current`) and stamps `school_id` on create. Every module table (students, invoices, attendance, …) must have an indexed `school_id` foreign key and use this trait.
- Policies also check the tenant boundary explicitly, as defence in depth for route-model binding.
- If a school-bound user's school is missing or inactive, the user is signed out rather than falling back to the unscoped global context.

### People in several schools

- `school_user` lists the schools a user works in. The primary row mirrors `users.school_id` (kept in sync by `User`), and the user's own roles (`role_user`) apply there. In any other school only that row's `role_id` applies, and a super admin role held that way gives nothing. Use `$user->mayActIn($schoolId)` in policies, never `$user->school_id === …`.
- **Guardians are shared.** A guardian belongs to the school that created them but is visible in every school where they have a child (`Guardian::applySchoolScope`). Trade-off: each of those schools sees and can correct the same contact details, which is what keeps one parent from becoming several records. Only the creating school can delete them.
- `php artisan guardians:merge {keep} {duplicate} --tenant=<slug>` moves student links and the portal account to one guardian, soft-deletes the other and writes an audit entry. If both have an account, the duplicate's is deactivated. Kept contact details are not changed. `tenants:db-audit` lists candidates.

### Deleting

- **Schools are archived, never deleted.** `School::forceDelete()` throws and the foreign keys refuse. Archiving is a soft delete: its users are signed out and cannot sign in while the school is archived. Deactivate their accounts as well when the school closes for good.
- Records restrict the deletion of their school, student, employee, year and class. Still cascading from `schools`, because they are configuration or disposable: `roles`, `terms`, `periods`, `grade_scales`, `leave_types`, `webhook_endpoints`, `webhook_deliveries`, `lesson_bookmarks`, `organization_members`.
- Deleting an assignment, quiz or online exam still removes its submissions and attempts.

### Central database

`tenants`, `domains`, `platform_admins`, `platform_audit_logs`, the queue, and the billing tables. Their models are in `app/Models/Central` and always use the `central` connection. **Central amounts are whole cents with a `currency`**, like tenant finance.

- **Tenant without a database:** `tenants.database` is null until an application is approved. `TenantManager` throws `TenantHasNoDatabase` before changing any state, hosts resolve to 404, and the tenant commands skip it.
- **`tenants.db_host`:** set it to move a tenant to another MySQL server; null means the central server. Move the data yourself first; creating a tenant always uses the central server. Port and options still come from the `tenant` connection. It is not mass assignable. `db_connection_template` is reserved and unused.
- **Domains:** only rows with `verified_at` lead to a tenant. Names below the base domain verify themselves, and a custom domain added by a platform admin counts as verified. `DomainService::makePrimary()` keeps exactly one primary.
- **Platform admins** have a `role` (`super_admin`, `support`, `billing`; not enforced yet) and `is_active`. Deactivating one also ends open sessions.
- **`platform_audit_logs`** also stores the user agent and what was acted on (`target_type`, `target_id`). `tenant_id` has no foreign key, so entries outlive the tenant.

| Table                      | Columns                                                                                                                                                                                                                                                                        |
| -------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `tenants` (added)          | `plan_id`, `approved_at`, `approved_by`, `rejected_reason`, `trial_ends_at`, `country`, `timezone`, `locale`, `currency`, `data_region`, `db_host`, `db_connection_template`, `signup_ip`, `signup_meta` (not encrypted: no contact details), `last_activity_at`, soft deletes |
| `plans`                    | `name`, `slug`, `description`, `price_per_student_year`, `minimum_monthly_price`, `currency`, `billing_intervals` (JSON), `trial_days`, `is_public`, `sort_order`                                                                                                              |
| `plan_features`            | `plan_id`, `feature`, `is_enabled`, `limit_value` (null = unlimited); unique per plan and feature                                                                                                                                                                              |
| `tenant_feature_overrides` | `tenant_id`, `feature`, `is_enabled` and `limit_value` (null = follow the plan), `reason`, `created_by`, `expires_at`                                                                                                                                                          |
| `subscriptions`            | `tenant_id`, `plan_id`, `status`, `billing_interval`, `quantity`, `unit_price`, `minimum_price`, `currency`, period, trial and cancel dates, `gateway` and its ids. Prices are copied from the plan when agreed                                                                |
| `billing_invoices`         | `tenant_id` (null once the tenant is deleted), `tenant_name`, `subscription_id`, `number`, `status`, `currency`, `subtotal`, `discount`, `tax`, `total`, `amount_paid`, period and status dates, `gateway`, `gateway_invoice_id`                                               |
| `billing_payments`         | `tenant_id`, `billing_invoice_id`, `amount`, `currency`, `method`, `status`, `reference`, `notes`, `recorded_by`, `gateway`, `gateway_payment_id`, `paid_at`                                                                                                                   |
| `tenant_usage_snapshots`   | `tenant_id`, `captured_on` (unique together), `schools`, `students`, `staff`, `users`, `storage_bytes`, `database_bytes`                                                                                                                                                       |

Plans, billing and usage have tables, models and factories only; nothing reads them yet.

## 5. RBAC

### Model

```
permissions (name = "module.action", module, action)   ← synced from config/rbac.php
roles (school_id NULL = platform-wide, parent_id → roles, is_system)
permission_role, role_user
```

- **System roles** (`school_id` null, `is_system`) are shared templates; only super admins edit them. `rbac:sync` creates missing ones but never overwrites changes unless `--reset-roles` is passed.
- **School roles** belong to one school and may **inherit** from a parent role (system or same-school). Inheritance is resolved recursively with cycle and depth guards.
- **Super Admin** bypasses permission checks (`PermissionResolver::isSuperAdmin`) but not business invariants (for example, a user can't delete their own account).
- Effective permissions are cached per user and invalidated globally by bumping `rbac:version` whenever roles or assignments change.

### Enforcement

| Where                       | How                                                                                                |
| --------------------------- | -------------------------------------------------------------------------------------------------- |
| Routes                      | `->middleware('can:audit_logs.view')`: dotted abilities resolve through `Gate::before`             |
| Controllers / Form Requests | `Gate::authorize('update', $user)` → policies                                                      |
| Policies                    | permission + tenant boundary + "the actor's permissions cover the target's permissions"            |
| Escalation                  | `RoleService` and `UserService` refuse to grant permissions or assign roles the actor doesn't hold |
| Frontend                    | `usePermissions().can('users.view')` hides UI only                                                 |

### Permission matrix (default system roles)

Actions: **V**iew, **C**reate, **E**dit, **D**elete, **A**pprove, e**X**port. The source of truth is `config/rbac.php`.

| Module group                                   | School Admin | Principal             | Teacher                   | Student    | Parent                    | Accountant                        | HR        | Librarian  | Receptionist |
| ---------------------------------------------- | ------------ | --------------------- | ------------------------- | ---------- | ------------------------- | --------------------------------- | --------- | ---------- | ------------ |
| Schools                                        | V E X        | V                     | –                         | –          | –                         | –                                 | –         | –          | –            |
| Users / Roles / Settings                       | all          | V (no settings)       | –                         | –          | –                         | –                                 | –         | –          | –            |
| Audit log                                      | V X          | V X                   | –                         | –          | –                         | –                                 | –         | –          | –            |
| Academic years, classes, subjects              | all          | V X                   | V                         | –          | –                         | –                                 | –         | –          | –            |
| Timetables                                     | all          | V X                   | V                         | V          | V                         | –                                 | –         | –          | –            |
| Attendance                                     | all          | V X A                 | V C E                     | V          | V                         | –                                 | –         | –          | –            |
| Exams / Grades                                 | all          | V X A                 | V; grades C E             | V          | grades V                  | –                                 | –         | –          | –            |
| Assignments & homework                         | all          | V X                   | all                       | V          | V                         | –                                 | –         | –          | –            |
| Admissions                                     | all          | V X A                 | –                         | –          | –                         | –                                 | –         | –          | V C E        |
| Students / Guardians                           | all          | V X                   | V                         | –          | –                         | V                                 | –         | students V | V            |
| Teachers / Employees                           | all          | V X                   | –                         | –          | –                         | –                                 | all       | teachers V | –            |
| Fees, invoices, payments, expenses, accounting | all          | V X A                 | –                         | invoices V | invoices V, payments V C  | all (no invoice/expense approval) | –         | –          | –            |
| Payroll / Leave                                | all          | V X A                 | leave V C                 | –          | leave C                   | –                                 | all       | –          | –            |
| Library                                        | all          | V X                   | V                         | V          | –                         | –                                 | –         | all        | –            |
| Transport / Inventory                          | all          | V X                   | –                         | –          | –                         | –                                 | –         | –          | –            |
| Announcements / Events                         | all          | all                   | V                         | V          | V                         | –                                 | –         | –          | V            |
| Messages / Documents / Certificates            | all          | V X; certificates all | messages all, documents V | V          | messages V C, documents V | –                                 | –         | –          | messages all |
| Reports / Analytics                            | all          | V X                   | –                         | –          | –                         | reports all                       | reports V | –          | –            |

Super Admin: everything, in every school.

## 6. Database

### Implemented tables

| Table             | Key columns                                                                                                                                              | Notes                       |
| ----------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------- |
| `schools`         | `parent_id → schools`, `code` unique, `is_active` idx, soft deletes                                                                                      | Branches are one level deep |
| `users`           | `school_id → schools` (home school), `scope`, `phone` (encrypted), `phone_index` (HMAC, idx), `is_active`, `last_login_at`, `(school_id, is_active)` idx |                             |
| `permissions`     | `name` unique, `module` idx                                                                                                                              |                             |
| `roles`           | `school_id`, `parent_id → roles`, `(school_id, slug)` unique                                                                                             |                             |
| `permission_role` | PK `(role_id, permission_id)`                                                                                                                            |                             |
| `role_user`       | PK `(user_id, role_id)`, idx `role_id`                                                                                                                   |                             |
| `settings`        | `(scope, scope_id, key)` unique, `value` JSON                                                                                                            | `scope_id = 0` for global   |
| `audit_logs`      | `school_id`, `user_id`, `event`, morphs `auditable`, `old_values`/`new_values` JSON, idx `(school_id, created_at)`, `(event, created_at)`                | Append-only                 |

Also worth knowing:

- **Currency:** `invoices`, `payments`, `expenses`, `payroll_runs`, `payslips` and `journal_entries` store the `currency` they were made in (`HasCurrency` fills it). It comes from the school's setting, then the institute's, then `tenants.currency`, then the app default. A school's currency is locked once it has money records (`CurrencyLock`), because balances add up. In React pass the record's currency to `useMoney(currency)` or `money.format(cents, currency)`.
- **Attendance** is unique per student, day and period. `period_id` is null for daily attendance, and since SQL treats nulls as different, the index uses `coalesce(period_id, 0)`. MySQL 8.0.13+ and SQLite 3.9+ both support this, so tests and production behave the same. Nothing records per-period attendance yet.
- **`invoice_lines` and `journal_lines`** carry the `school_id` of their parent, filled on create.
- **Queue tables** exist only in the central database. Tenants keep `cache`, `cache_locks` and `sessions`, which are in use: the database cache and session stores follow the tenant connection.

### Planned core relationships (later phases)

```
schools 1─* academic_years 1─* terms
schools 1─* classes 1─* sections *─* subjects (class_subject, with teacher_id)
sections 1─* timetable_slots (day, period, subject_id, teacher_id, room)
students (user_id?, school_id, admission_no unique per school, national_id enc + index)
students *─* guardians (guardian_student: relationship, is_primary)
enrollments (student_id, section_id, academic_year_id, roll_no)      ← history of placement
attendance_records (enrollment_id, date, period?, status, marked_by) unique(enrollment_id, date, period)
exams 1─* exam_subjects 1─* marks (enrollment_id, score) → grade via grading_scales
assignments 1─* submissions
fee_structures 1─* fee_items; invoices 1─* invoice_lines; payments *─1 invoices (+ ledger_entries)
employees (user_id, school_id, salary data enc) 1─* payroll_items; leave_requests (approver_id)
library_items 1─* loans; vehicles/routes/stops 1─* transport_assignments
inventory_items 1─* stock_movements; expenses (approved_by)
announcements/events/messages (audience polymorphic); documents/certificates (file paths, verify hash)
```

**Rules for every new table:** an indexed `school_id` FK (via `BelongsToSchool`), FKs with explicit delete behaviour, composite indexes matching list filters, money as whole cents with a `currency`, and encrypted PII (national IDs, medical notes, bank details) in `text` columns with a blind index only when exact lookup is required. Never encrypt columns used in joins, sorting or ranges.

## 7. Routes / API structure

| Prefix                  | Purpose                                                                       | Example                                                                                                                                           |
| ----------------------- | ----------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------- |
| `/dashboard`            | Role-aware dashboard                                                          | `GET /dashboard`                                                                                                                                  |
| `/settings/*`           | The signed-in user's own account (profile, security, appearance, preferences) | `PUT /settings/preferences/{group}`                                                                                                               |
| `/admin/*`              | Administration (resource controllers)                                         | `GET/POST /admin/users`, `PUT /admin/roles/{role}`, `POST /admin/schools/{school}/switch`, `PUT /admin/settings/{group}`, `GET /admin/audit-logs` |
| `/{module}/*`           | Domain modules (phase 2 onward)                                               | `/academics/classes`, `/finance/invoices`                                                                                                         |
| `/api/v1/*`             | Public token API (Sanctum)                                                    | `GET /api/v1/students`                                                                                                                            |
| `/insights`, `/reports` | Analytics (deferred, cached Python results) and CSV exports                   | `GET /insights`, `GET /insights/report`, `GET /reports/{report}.csv?from=&to=`                                                                    |

The frontend never hardcodes URLs: import from `@/routes/...` or `@/actions/...` (Wayfinder).

## 8. Python analytics service (phase 6)

- **Location:** `analytics/` (FastAPI, Pandas, NumPy, Plotly; pinned in `analytics/requirements.txt`). It is stateless and listens on localhost or a private network only.
- **No database access.** Laravel stays the only component that talks to MySQL. `AnalyticsDatasets` builds small, pre-aggregated datasets through Eloquent, so the current-school scope always applies. They contain internal IDs and counts or percentages only: no names, no encrypted fields. `InsightsService` attaches student names to the results after they come back. This replaces the earlier plan of a read-only DB user: it is simpler to secure, and tenancy cannot be bypassed.
- **Auth between services:** `AnalyticsClient` signs each request with `X-Timestamp` and `X-Signature = HMAC-SHA256(ANALYTICS_SHARED_SECRET, "{ts}.{METHOD}.{path}.{sha256(body)}")`. Python (`app/security.py`) rejects a bad signature, a clock skew over 60 seconds, or a body over 5 MB, and compares in constant time. The secret must be at least 32 characters. Docs and OpenAPI endpoints are disabled; only `/health` is unauthenticated.
- **Flow:** React → `GET /insights` (`analytics.view`, plus each section's module permission: `attendance.view`, `exams.view`, `accounting.view`) → Inertia deferred props → `InsightsService` → Python → JSON. Successful results are cached for 10 minutes per school (`ANALYTICS_CACHE_MINUTES`). Failures are never cached. If the service is down, each section shows an "unavailable" state and the rest of the app is unaffected.
- **Endpoints (all `POST`):**
    - `/v1/attendance/trends`: daily rate, 7-day moving average, weekday pattern, weekly trend slope (NumPy polyfit).
    - `/v1/attendance/at-risk`: rate below the `academic.attendance_alert_threshold` setting, 3+ absences in 14 days, or frequent lateness, ranked by a risk score with z-scores.
    - `/v1/performance/summary`: the latest published exam's subject mean, median, std and pass rate, the score distribution, the attendance–score correlation, and improvers and decliners versus the previous exam.
    - `/v1/finance/forecast`: 12-month billed, collected and expense history; a Holt linear-trend forecast with an 80% band; receivables ageing (not due, 1–30, 31–60, 61–90, 90+).
    - `/v1/reports/html`: a self-contained interactive Plotly report (downloaded via `GET /insights/report`, needs `analytics.export`, audited).
- **CSV exports** are generated in Laravel (`ReportCatalog` and `CsvExporter`). They need `reports.export` plus view access to the module, and cover the student roll, attendance register, invoices, payments and expenses. Rows are streamed with a UTF-8 BOM, limited to one year per file, and audited (`report.exported`). Cells beginning with `= + - @` are prefixed with `'` to stop formula injection. Encrypted personal fields and salaries are not exportable.
- **Running it:**

```bash
cd analytics
python -m venv .venv && .venv/Scripts/pip install -r requirements.txt   # .venv/bin/pip on Linux/macOS
export ANALYTICS_SHARED_SECRET=...   # same value as in Laravel's .env (PowerShell: $env:ANALYTICS_SHARED_SECRET="...")
.venv/Scripts/python -m uvicorn app.main:create_app --factory --host 127.0.0.1 --port 8100
.venv/Scripts/python -m pytest        # service tests
```

In production, run it under a process manager (systemd or Supervisor) bound to `127.0.0.1`, or on a private network, with several workers (`--workers 2`).

## 9. Security checklist

- Passwords are hashed with bcrypt (`hashed` cast). They are never stored with reversible encryption.
- Sensitive fields use Laravel's `encrypted` cast (AES-256-CBC with MAC, keyed by `APP_KEY`). Decrypted values are only sent to users authorized to edit the record; others see masked values (see `UserResource`).
- Blind indexes use a **separate key** (`BLIND_INDEX_KEY`; otherwise one derived from `APP_KEY` with a domain separator). Rotating it requires recomputing indexes.
- Key management: keep `APP_KEY` and `BLIND_INDEX_KEY` in a secrets manager. For `APP_KEY` rotation, use `APP_PREVIOUS_KEYS` so existing ciphertext stays readable. Back up the keys separately from database backups.
- CSRF is built into Inertia (XSRF cookie). Login, 2FA and password routes are rate limited.
- The audit trail redacts hidden attributes, masks encrypted ones and never records attempted passwords.
- Uploads: logos are restricted to PNG/JPG/WebP (no SVG, which can carry script), with size and dimension limits, stored with generated names.
- Production: HTTPS only (`SESSION_SECURE_COOKIE=true`, HSTS at the proxy), `APP_DEBUG=false`, encrypted off-site backups, and `composer audit` in CI.

## 10. Setup and integration

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
# set DB_* for MySQL (central database), optionally BLIND_INDEX_KEY (php -r "echo bin2hex(random_bytes(32));")
php artisan central:migrate    # platform database: tenants, admins, queue
php artisan platform:admin you@example.com
php artisan tenants:create demo "Demo School" --owner-email=owner@example.com --demo
composer run dev
# optional: the analytics service (section 8); set ANALYTICS_SHARED_SECRET in .env
```

Demo accounts (all with the password `password`, local only): `admin@example.com` (Super Admin), `school.admin@example.com`, `principal@example.com`, `teacher@example.com`, `accountant@example.com`, `hr@example.com`, `librarian@example.com`, `reception@example.com`, `student@example.com`, `parent@example.com`, `north.admin@example.com` (branch admin).

On every deploy run `php artisan central:migrate`, then `php artisan tenants:migrate --sync-permissions` (migrations and `rbac:sync` in every tenant). Plain `migrate` and `rbac:sync` do not reach the tenants.

`php artisan tenants:db-audit` only reads. It reports users without a school, records pointing at another school's, guardians that look the same across schools, and forgotten tenant queue rows, and exits with an error if it finds any. It also runs on the schema from before phase 0.5, so run it before migrating. Dump with `mysqldump --single-transaction --set-gtid-purged=OFF`; without that flag a dump from a GTID server will not restore onto the same server.

### Running with Octane

The app runs under [Laravel Octane](https://laravel.com/docs/octane) with the FrankenPHP server (binary in the project root, git-ignored; `php artisan octane:install --server=frankenphp` downloads it on a new machine).

```bash
php artisan octane:start                 # http://127.0.0.1:8000
php artisan octane:start --watch         # reload on code changes (needs `npm i -D chokidar`)
php artisan octane:reload                # after every deploy, so workers pick up new code
```

- **Workers:** `OCTANE_WORKERS` (default `auto`) and `OCTANE_MAX_REQUESTS` (default 500, then the worker is replaced) set the defaults; the command options win.
- **Uploads:** FrankenPHP's own PHP allows only 2 MB files and 8 MB requests, less than imports and lesson materials need. Put `upload_max_filesize`, `post_max_size` and `memory_limit` in an `.ini` file and start Octane with `PHP_INI_SCAN_DIR=/path/to/its/folder`.
- **Reverse proxy:** list its exact addresses in `TRUSTED_PROXIES`, and have it pass the original `Host`.
- **Redis:** use it for `CACHE_STORE` and `QUEUE_CONNECTION`. Keep `SESSION_DRIVER=database`, or changing a password no longer signs out other devices.
- **Health check:** `GET /up` on the central domain touches no database. Any other host, including a bare IP, is looked up as a tenant and gets a 404.
- **Caching:** `config:cache`, `route:cache` and `event:cache` all work. Route names must stay unique, so the extra central domains (`www.`) use the `alternateN.` name prefix.
- **Troubleshooting:** old code still running → `octane:reload`; memory growing → lower `OCTANE_MAX_REQUESTS`; server not responding → `octane:status`, then `octane:stop` and start again.

A worker keeps the application in memory between requests, so request state must never live longer than one request:

- Bind per-request services as `scoped` (CurrentSchool, Tenancy, PermissionResolver are), never `singleton`, and keep no request data in static properties.
- Class-based event listeners are built from the worker's base application: resolve `Request`, `AuditLogger` and other request-bound services with `app()` inside the handler, never through the constructor (see `RecordAuthenticationActivity`).
- In service providers, resolve services inside callbacks with `app()`, not `$this->app` (the base application).
- Tenancy: `InitializeTenancyByDomain` re-enters the tenant on every request and rebuilds the session manager when the cookie differs (`TenantManager::refreshSessionDriver`); every tenant switch also drops the cached default cache store. `config/octane.php` flushes `TenantManager`/`TenantResolver` from the base application after each request and disconnects from databases, so no tenant's connection stays open in a worker.

## 11. Localization

Phase 0.6: the foundation below, all PHP and React texts, right to left, fonts per script, dates/numbers/money/phones per language, PDFs, translation tools and browser tests per script.

**One set of files.** PHP (`__()`) and React (`t()`) both read `lang/{locale}.json`. The English text is the key, so `lang/en.json` only lists which texts exist. PHP needs the `intl` extension.

| Piece                                    | Where                                                                              |
| ---------------------------------------- | ---------------------------------------------------------------------------------- |
| The languages                            | `config/locales.php`, read through `App\Services\Localization\Locales`             |
| Choosing one per request                 | `SetLocale` middleware and `LocaleResolver` (web, API and platform console)        |
| Looking up and formatting texts in PHP   | `App\Services\Localization\Translator` (replaces Laravel's, same `__()`)           |
| Looking up and formatting texts in React | `@/hooks/use-translation`, `@/lib/i18n`, `LocaleProvider` (react-i18next with ICU) |
| Language menu                            | `@/components/locale/language-menu`, saved by `LocaleController`                   |
| Checking the files                       | `php artisan lang:check`, part of `composer ci:check`                              |

**Which language a request gets:** the user's own setting → the school's → the institute's (settings, then the tenant record) → the browser's → English. Visitors can choose with `?lang=ar` or the menu, kept in the `locale` cookie; the cookie never decides for a signed-in user.

**Where a missing text comes from:** the language → its base language (`fr-CA` → `fr`) → the school's language → English. `pt-BR`/`pt-PT` and `zh-Hans`/`zh-Hant` never borrow from each other, so each needs a complete file.

### Adding a language

1. Add an entry to `config/locales.php`: name, native name, direction, script, font, plural rules, status, tier.
2. Add `lang/{code}.json`. Until it exists, the language is not offered to anyone.
3. Run `php artisan lang:check --locale={code}` to see what is missing, and `npm run build`.

### Writing texts

- Whole sentences with placeholders, never joined pieces: `t('Welcome to {school}', { school })`.
- Plurals: `{count, plural, one {# book} other {# books}}`. Do not use `trans_choice()` or `count === 1 ? …`.
- Placeholders are `{name}`, not Laravel's `:name` (which only Laravel's own messages use).
- One English word with several meanings gets a context: `t('Mark|verb')`, `t('Mark|grade')`. The part after the bar is never shown.
- Texts must be literals, or `lang:check` cannot find them. In React, mark texts defined outside a component with `msg('…')` and pass them to `t()` where they are shown.
- After adding or changing a text run `php artisan lang:check --write` and commit `lang/en.json`.
- Never translate what people typed (names, subjects, announcements).
- Do not build sentences from labels (`'Leave '.strtolower($status->label())`). Write each sentence out.

### PHP texts

- **Constants and config** cannot translate, because they are read before the language is known. Mark the text with `Text::mark('…')` and call `__()` where it is shown (`config/settings.php`, `config/rbac.php`), or use a method instead of a constant.
- **Notifications** are written out per recipient: `User` and `Guardian` implement `HasLocalePreference`. Pass `LearningUpdate` marked texts and values, never translated ones.
- **Texts stored for a whole school** (default leave types, ledger accounts, invoice titles, certificates) use `LocaleResolver::schoolLocale()`, not the language of whoever is signed in. Never use a stored text to recognise a record.
- **Validation:** Laravel's messages are translated by their English text, in the same JSON files. Name every new form field in `lang/en/validation.php`; a test checks this.
- **Cached data** is shared by people with different languages: cache codes, translate after reading (`AnalyticsTexts`). The Python service returns codes for the same reason.
- **Built-in roles** are translated with `Role::displayName()`; a school's own roles are shown as written.
- **Stay in English:** logs, audit entries, console commands, webhook payloads and exceptions meant for developers.

### React texts

- **In a component:** `const { t } = useTranslation()`. A helper function outside a component is given `t` as its first argument (type `Translate` from `@/lib/i18n`).
- **Constants, breadcrumbs and layout titles** are defined outside a component: mark them with `msg('…')`. `Breadcrumbs` and `AuthLayout` translate what they are given; elsewhere pass the constant to `t()`.
- **A link or bold word inside a sentence** stays in the sentence: `<RichText text={t('Read the <link>guide</link> first.')} tags={{ link: (words) => <Link …>{words}</Link> }} />`.
- **Lists of facts** (`Exam · 3 papers · Term 1`) are separate texts joined with `' · '`, so only each fact needs translating.
- **Codes** from the server (`present`, `pending`) are never shown. Send a label, or map the code to a marked text.
- **A default text for a prop** goes where it is shown (`label ?? t('Delete')`), not in the parameter list.

### Right to left

- `<html dir>` comes from the language's `direction` in the config. Never test for a language code.
- Use logical classes: `ms-`/`me-`, `ps-`/`pe-`, `start-`/`end-`, `text-start`/`text-end`, `border-s`/`border-e`, `rounded-s`/`rounded-e`, `slide-in-from-start`. `tests/Feature/Localization/RightToLeftTest.php` fails on a physical one (`ml-`, `left-`, `text-right`…); its list says which few are allowed (centring with `left-1/2`, Radix's `data-[side=left]`).
- For what has no logical class, add an `rtl:` variant: a coloured edge drawn with a shadow, a hover nudge with `translate-x`.
- Arrows and chevrons that point the way text reads are mirrored in `app.css` by their Lucide class (`lucide-chevron-right`, `lucide-arrow-left`, `lucide-send`…). `ArrowRightLeft` (swap) and up/down arrows are not. Add a new directional icon to that list.
- The sidebar's and sheets' `side` means start or end, so the menu opens from the right in Arabic. Charts keep their time axis as the browser lays it out.

### Fonts

- Instrument Sans/Serif stay first for Latin text. Each language's `font` key in `config/locales.php` names a stylesheet in `resources/css/fonts/` that loads a self-hosted Noto font (`@fontsource-variable/…`) and sets `--font-script`, the second font in the stack.
- A page loads only its own script's stylesheet: the server adds it (`app.blade.php`, `<html data-font>`), and `LocaleProvider` loads another when someone changes language. Chinese, Japanese and Korean fonts are split by unicode-range, so a browser downloads only the characters on screen.
- After `--font-script`, the stack lists fonts that are often installed for other scripts, so a name in another script still shows.
- `app.css` sets line breaking per script: strict for Chinese and Japanese, whole words for Korean, the browser's dictionary for Thai, and taller lines for Urdu's Nastaliq.
- To add a script: add `resources/css/fonts/{key}.css` like the others and use the key in the config. A test checks every language's font file exists.

### Dates, numbers, money and phones

Settings in the localization group (global → school, some also per user): time zone, date format (`Y-m-d`, `d/m/Y`, `m/d/Y`, `d M Y`, or `locale` = as the language writes it), 12/24-hour clock, digits (`latn` 0123, `arab` ٠١٢٣, `arabext` ۰۱۲۳), calendar (`gregory`, `islamic-umalqura`, `persian`, `buddhist`, `japanese`), week start, name order, currency and country. Time zone and country start as the tenant's own, like currency and language.

| In                   | Use                                                                                                                                                                                                                                                                                                                             |
| -------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| React                | `useFormat()`: `date`, `dateTime`, `time`, `month`, `number`, `percent`, `phone`, `compare` (for `sort`), `today()`, `thisMonth()`, `weekStartsOn`, `locale` (for another `Intl` formatter). `useMoney()` for amounts. Never `toLocaleString()` without a locale, `toISOString().slice(0, 10)` for "today", or `localeCompare`. |
| PHP (emails, PDFs)   | `App\Services\Localization\Formatter`: `date`, `dateTime`, `number`, `money`, with the school's id when there is no request (queued mail).                                                                                                                                                                                      |
| Numbers inside texts | ICU (`{count, plural, …}`) uses the school's digits too (`locale.digits` page prop).                                                                                                                                                                                                                                            |

- **Dates are stored Gregorian.** A date without a time (`2026-01-31`) is a day on the calendar and is never shifted by a time zone. Date fields default to today in the school's time zone. Other calendars change only what is shown; with one, dates use the language's own style whatever the date format.
- **Money** is stored in whole minor units: cents, or whole yen/won (`Money::decimals()`: 0 for ISO currencies without minor units, else 2). Convert typed amounts with `Money::toMinor($amount, $currency)` and back with `toMajor`/`toMajorString` (files), passing the record's currency. Currencies with three decimals (KWD, BHD, OMR…) are refused by `SupportedCurrency` until they are supported. A school with yen or won records from before this change would need its amounts divided by 100.
- **Phones** are stored in E.164 (`+923001234567`) by the `StoresPhoneNumbers` trait: a local number is read as one of the school's country. What cannot be read as a number is kept as typed. Blind indexes use the E.164 digits, so a search with or without the country code finds the record. Show them with `<PhoneNumber value>` (national form for the school's own country, international otherwise, always left to right). `php artisan phones:normalize [--dry-run]` converts numbers saved earlier.
- **Names** are built by `full_name` (`HasFullName`), in the school's order (`NameOrder`, scoped). Do not join `first_name` and `last_name` yourself.
- **Typing in Chinese, Japanese or Korean:** `SearchInput` waits until the input method has finished a word before searching.
- **Sorting:** in React with `useFormat().compare` (`Intl.Collator`). In MySQL by the column collation: `php artisan db:collation` reports tables that are not on `utf8mb4_0900_ai_ci`; `--convert` rewrites them (backup and maintenance window first), then set `DB_COLLATION=utf8mb4_0900_ai_ci` so new tables and tenant databases match.

### PDFs

- `App\Services\Pdf\Contracts\PdfRenderer` turns an HTML document into a PDF. Drivers (`PDF_DRIVER`): `browsershot` (headless Chromium through Puppeteer, the default), `fake` (tests). A Gotenberg driver can be added behind the same interface. Render only in queued jobs.
- Templates are Blade views in `resources/views/pdf/` extending `pdf.layout`, which sets `lang`/`dir` and embeds the script fonts: `PdfFonts` reads the built `resources/css/fonts/*.css` from the Vite manifest and points them at the files on disk, so run `npm run build` before rendering. Give each text that may be in another language `dir="auto"`.
- **Certificates** are written in the school's language (`certificates.locale`, set when drafted). Issuing one queues `GenerateCertificatePdf`, which renders it in that language and stores it on the private `local` disk (`certificates.pdf_path`); revoking deletes it. The print page shows the title and text in the certificate's language, direction and font, and the rest of the page in the viewer's. `GET records/certificates/{id}/pdf` downloads it, or asks for it again if it is not ready.
- Other printable pages (payslips, receipts, report cards, ID cards, exam papers) are still printed from the browser.
- `php artisan pdf:sample` renders one line in every supported language to `storage/app/private/pdf-sample.pdf`: open it after setting up a server; every line must show letters, not boxes.
- Server setup: Node, `npm install puppeteer` (or set `PDF_NODE_MODULES` to where it is installed), and either Puppeteer's Chromium or `PDF_CHROME_PATH`. In a container without user namespaces set `PDF_NO_SANDBOX=true`. Also `PDF_NODE_BINARY`, `PDF_TIMEOUT` (seconds, default 60).

### Translation tools

**An institute's own wording.** Administration → Wording (`admin/translations`, permissions `translations.view` and `translations.edit`) replaces any text in any language for the whole institute: "Pupils" instead of "Students". The new wording must keep the original's placeholders.

- Stored in the tenant table `translation_overrides`, one row per language and text (`key_hash` is the SHA-256 of the English key, so long keys can be unique).
- `App\Services\Localization\TranslationOverrides` (scoped) loads them per language from the tenant's cache (`translation-overrides:{locale}`, prefixed per tenant) and returns nothing outside a tenant. `Translator` checks it before the files.
- The browser gets them in the `locale.overrides` page prop, keyed by language, and lays them over the files.
- Saving or resetting a wording forgets that language's cache. `tests/Tenancy/TranslationToolsTest.php` proves one institute's wording never shows in another on one worker.
- New permissions: run `php artisan rbac:sync` (or `tenants:run rbac:sync`). School admins get them through `*`; edit other roles in Roles.

**Suggestions.** A language with `tier` `machine` shows "Beta translation — suggest a fix" in the sidebar. Anyone signed in can send a better wording for a text they see (`POST translation-suggestions`, 10 an hour per person).

- Suggestions go to the central table `translation_suggestions`, with the tenant, language, the text as shown, its key when it matches one, and the page's path (never the query string).
- They never reach the screen directly. The platform console's Translations page shows each language's completion (texts its file has) and review (100% for `reviewed` languages; for machine ones, the share of texts with an approved fix), and approves or rejects suggestions (logged in the platform audit log).
- `php artisan lang:apply-suggestions [--dry-run]` writes approved suggestions into `lang/{locale}.json` and marks them applied. Commit the files to ship them.

**Machine translation**, once, never while serving a page: `php artisan lang:translate es fr ar [--limit=] [--budget=] [--dry-run]` fills only the texts a language's file is missing.

- `App\Services\Localization\Contracts\MachineTranslator` has two drivers (`TRANSLATION_DRIVER`): `deepl` (`DEEPL_API_KEY`, `DEEPL_API_URL`, free or pro endpoint) and `fake` (tests, CI). Another service can be added behind the same interface.
- Only the words of a message are sent; ICU syntax stays as it is. `:placeholders` and HTML entities travel as `<x>` tags that the service leaves alone. A result that drops a placeholder or breaks the message is not written.
- `TRANSLATION_BUDGET` (characters per run, default 200,000) or `--budget` stops a run before the limit; run again to continue. `--dry-run` shows how many characters a language would need. Machine-translated languages keep `tier` `machine` until a native speaker has reviewed them.
- The fake writes English in the target script's letters, a third longer. It is meaningless, but it shows missing fonts and layouts too narrow for a script.

**A translation platform.** For human translators, use a self-hosted [Weblate](https://weblate.org) connected to the GitHub repository:

1. Create a project with one component: file format "JSON nested structure file" off, "JSON file" on; file mask `lang/*.json`; monolingual base file `lang/en.json`; source language English; exclude `en-XA` and `ar-XB`.
2. Give Weblate a deploy key with write access, or push to a `translations` branch and merge it by pull request. Add the repository's webhook to Weblate so new texts arrive after every push to `main`.
3. Add Weblate's checks "Placeholders" (`\{[^}]+\}` and `:\w+`) and "ICU MessageFormat". `lang:check` in CI still rejects a file whose placeholders differ.
4. When a language has been reviewed, set its `tier` to `reviewed` in `config/locales.php`.

### Test languages

`lang:check --write` also generates `en-XA` (accented, a third longer, the extra length in word-sized pieces) and `ar-XB` (the same, right to left). They show texts that are not translatable yet and layouts that break. They are git-ignored, and offered only when `LOCALES_PSEUDO` is true (by default only with `APP_ENV=local`).

### Browser tests

`tests/Browser/smoke.spec.ts` (Playwright, `playwright.config.ts`) opens the main pages in `en`, `ar`, `hi`, `zh-Hans`, `th`, `de`, `en-XA` and `ar-XB`, at 375 px and 1280 px. A page fails on a script error, the wrong `dir` or font, being wider than the screen, or a visible text still in English. Every page's screenshot is attached to the report.

- Languages without a real translation get fake ones first: `TRANSLATION_DRIVER=fake php artisan lang:translate ar hi zh-Hans th de`, then `npm run build` (the build bundles `lang/*.json`). Never commit them.
- CI's `browser` job does this on a fresh SQLite demo institute (`tenants:create demo --demo`, `*.localhost`) and keeps `test-results/` (report with screenshots, traces of failures) as the `browser-report` artifact for 14 days.
- Run locally: `tests/Browser/README.md`. Add a page to `PAGES` when a module gets a new main screen. `NOT_TEXTS` lists demo data that happens to match a text of the app.

### Octane

`SetLocale` sets the language on every request, also when it is English, and the school's fallback language lives in the scoped `LocaleContext`. Never call PHP's `setlocale()`, and never keep a language in a static property or singleton. `tests/Tenancy/LocalizationTest.php` proves one request's language does not reach the next, and `tests/Tenancy/TranslationToolsTest.php` that an institute's wording does not either. Overrides are cached per tenant, never in worker memory past the request (`TranslationOverrides` is scoped).

## 12. Adding a module (checklist)

1. Declare the module and its actions in `config/rbac.php`, add defaults for the system roles, and run `rbac:sync`.
2. Create the migration with `school_id` and indexes, and a model using `BelongsToSchool` (plus `Auditable`, and `HasBlindIndexes` if needed), with a factory. `SchoolScopeTest` fails if the trait is missing. Validate ids with `existsInSchool()` and add them to `CrossSchoolReferenceTest`.
3. Write the policy (permission + tenant boundary), the Form Requests (`authorize()` + rules + typed `payload()`), and a service for multi-step writes inside a transaction.
4. Add a resource controller and API Resource, and routes in the module's route file.
5. Add pages under `resources/js/pages/{module}/` built from `DataTable`, `Pagination`, `SearchInput`, `FormField` and `ConfirmDelete`, plus a nav item with `permissions` in `app-sidebar.tsx`.
6. Add dashboard widgets by implementing `DashboardWidget` and registering them in `DashboardService::WIDGETS`.
7. Write feature tests covering access per role, cross-school isolation, validation, and the happy path.

## 13. Roadmap

| Phase | Modules                                                                                                                                  |
| ----- | ---------------------------------------------------------------------------------------------------------------------------------------- |
| 1 ✅  | Auth, RBAC, tenancy, settings, audit, dashboard, admin UI                                                                                |
| 2 ✅  | Academic years and terms, classes and sections, subjects, bell schedule, timetable with clash detection                                  |
| 3 ✅  | Admissions workflow, students, guardians, staff (teaching and non-teaching), enrollment, portal accounts                                 |
| 4 ✅  | Attendance, examinations, grading scales, results and report cards, assignments and homework, "My progress"                              |
| 5 ✅  | Fees, invoices, payments, expenses, double-entry accounting, payroll, leave                                                              |
| 6 ✅  | Python analytics service, reports and exports, forecasting                                                                               |
| 7 ✅  | Library, transport, inventory, communication (announcements, events, messages, notifications), documents and certificates                |
| 8 ✅  | Webhooks, public API (`/api/v1`) with Sanctum tokens, mobile sign-in, API tokens settings page                                           |
| 9 ✅  | Learning management: courses, lessons, secure materials, live classes, quizzes & tests, assignment upgrades, learning analytics (Python) |

### Phase 2 notes

- Academic modules live under `/academics/*` behind `RequireSchoolContext`; platform users pick a school first.
- `ResolveCurrentSchool` is registered ahead of `SubstituteBindings` in the middleware priority list, so route-model binding is tenant-scoped: another school's record returns 404.
- `TeacherDirectory` defines who can be scheduled: active users linked to an active teaching staff record, or holding the system `teacher` role (or a role inheriting from it).

### Phase 3 notes

- People modules live under `/people/*` (students, guardians, staff, admissions).
- **Reference numbers** (`ReferenceNumberGenerator`): admission numbers (`GHS260001`), employee numbers (`GHS-E0001`) and application numbers (`APP-2026-00001`) are generated under an atomic cache lock while the record is created. The unique indexes are the backstop. Staff may type a number instead.
- **Enrollment:** one enrollment per student per academic year. Enrolling again in the same year transfers the student. Section capacity and roll-number uniqueness are enforced, and sections or classes with enrolled students cannot be removed.
- **Guardians** are shared between siblings. Each student has exactly one primary guardian, maintained by `GuardianService`. Admissions reuse an existing guardian matched by exact phone (via its blind index) or email.
- **Admissions:** pending → approved | rejected (requires `admissions.approve`); approved → enrolled (also requires `students.create`). Enrolling creates the student, the guardian link and the enrollment in one transaction.
- **Staff:** `employees.*` covers all staff, while `teachers.*` covers teaching staff only. The list, the forms and the policy all enforce this.
- **Portal accounts:** staff never choose passwords for students or parents. "Invite to portal" creates the user with the `student` or `parent` role, is subject to the same no-escalation check as user management, and emails a password-reset link.
- **Confidential fields:** national IDs, medical notes, addresses, phones and bank details are encrypted. They are decrypted in API resources only for users who may edit the record; everyone else gets masked values (`MasksSensitiveValues`).
- **Portal scoping** (`PortalScope`): users linked to a student or guardian record, and not to a staff record, see only their own or their children's sections on the timetable and the dashboard. This closes the phase 2 limitation.

### Phase 4 notes

- **Teaching scope** (`TeachingScope`): holding `{module}.approve` (attendance, grades, assignments) makes a user a supervisor across the school. Everyone else works only with sections they are class teacher of or teach on the timetable. Mark entry is subject-level: the subject's timetable teacher or the section's class teacher.
- **Attendance** is recorded daily, one record per student per day; late counts as present and excused days are not counted. Non-supervisors can record today and the previous seven days; nobody can record future dates. Newly absent students trigger a queued email (`StudentAbsentNotification`) to emergency-contact guardians when the notification settings allow it. Period-wise attendance (the `academic.attendance_mode = period` setting) is not implemented yet.
- **Grading scales:** bands run from each minimum percentage up to the next band, and the lowest band must start at 0%. A "Standard" A+–F scale is created on first use.
- **Exams → papers → marks.** `ResultService` computes totals, percentages, grades, pass/fail (a student must pass every paper) and competition ranks ("1, 2, 2, 4") per section; only students with every mark entered are ranked. Publishing requires `exams.approve` and at least one mark; published exams are read-only until unpublished.
- **Report cards** are printable and include attendance. Staff can see them any time within their teaching scope; students and guardians only for published exams and only for their own children.
- **Assignments:** students submit text answers and can resubmit until the work is graded; late submissions are flagged; teachers grade within the assignment's maximum. File attachments are not implemented yet.
- **My progress** (`/academics/progress`) gives students and guardians attendance, published results and work due soon for each child.

### Phase 5 notes

- **Money** is stored as integer minor units (cents) everywhere (`App\Services\Finance\Money` converts typed amounts), so arithmetic never uses floats. The UI formats amounts in the `localization.currency` setting. Two-decimal currencies are assumed.
- **Double-entry ledger** (`LedgerService`): system chart of accounts (1000 Cash, 1010 Bank, 1100 Fees receivable, 2100 Payroll deductions payable, 3000 Retained earnings, 4000 Fee income, 4900 Other income, 5000 Operating expenses, 5100 Salaries). Every posting balances or is refused. Entries are never edited: voids and reversals post reversing entries linked through `reverses_id`.
    - Invoice issued: Dr Fees receivable / Cr Fee income.
    - Payment: Dr Cash (cash) or Bank (all other methods) / Cr Fees receivable.
    - Approved expense: Dr Operating expenses / Cr Cash or Bank.
    - Payroll paid: Dr Salaries (earned pay) / Cr Bank (net) / Cr Payroll deductions payable (deductions other than unpaid leave).
- **Billing:** fee items per academic year and class (or every class) → invoice batches per student, with each student's standing concession applied per line. Re-running a batch with the same title skips students who are already billed. Payments never exceed the balance; invoice status (unpaid → partly paid → paid) is derived. Invoices with payments must have those payments reversed (`payments.approve`) before they can be voided (`invoices.delete`). Guardians and students see only their own children's invoices and receipts, and cannot record payments. There is no online payment gateway yet.
- **Expenses** are pending until approved by someone other than the submitter (segregation of duties; super admins excepted). Only approved expenses reach the ledger.
- **Leave:** default types are created on first use. Days are counted on school days per the school-week setting. Overlapping requests and requests beyond the remaining yearly allowance are refused. Nobody reviews their own request.
- **Payroll:** salary profiles, payslip amounts and breakdowns are encrypted at rest. A draft run can be recalculated; approve → pay. Approved unpaid leave in the month is deducted at basic ÷ school days × days. Staff see their own payslips once a run is approved.

### Phase 7 notes

- **Audiences** (`App\Enums\Audience`, `TargetsAudience`, `AudienceResolver`): announcements and events go to everyone, staff, students or guardians, and student or guardian audiences can be narrowed to one class. Readers see only live items addressed to them (a guardian sees their children's classes); managers (`announcements.create`/`approve`, `events.create`) see everything.
- **Announcements** are drafts until someone with `announcements.approve` publishes them. Publishing sends an in-app `AnnouncementPublished` notification (database channel, queued) to every active account in the audience except the publisher. Unpublishing returns an announcement to drafts; editing a published one does not notify again.
- **Messages:** private conversations with bodies encrypted at rest. Notifications never copy message text. Staff can write to staff and guardians, guardians can write to staff, and students can read but not write (safeguarding). Non-participants get a 404. "Leave" removes the thread only for that person.
- **Notifications:** the bell in the header shows `auth.unreadNotifications`. `/notifications/{id}` marks a notification read and follows its link (relative URLs only).
- **Library:** catalogue (`library_books`, with copies owned and available) and loans to a student (admission number) or an employee (staff number). The book row is locked while a copy is issued or returned. Loans are refused when no copy is left, the borrower has an overdue book or has reached `library.max_loans`, or already holds that title. The due date is `library.loan_days` from issue. Late returns record a fine of days late × `library.fine_per_day` (cents). When `library.bill_fines` is on (default), the fine is also invoiced to a student borrower against Other income (due in 14 days, linked via `library_loans.invoice_id`, never billed twice). Students and guardians see only their own or their children's loans.
- **Transport:** routes with ordered stops (pick-up and drop-off times), a vehicle, a driver and a seat capacity. Each student has at most one seat. Assigning locks the route row so capacity can never be exceeded, and the stop must belong to the route. Capacity cannot be lowered below the current riders, and a route with riders cannot be deleted. Editing stops keeps their ids so students' chosen stops survive. Students and guardians see only their own seat: route, stop, times and driver contact.
- **Inventory:** items with a unit, location and reorder level. Quantity changes only through append-only movements (`in`, `out`, or `adjust` = stock count), each storing the balance afterwards, under a row lock. Stock never goes negative. Items still holding stock cannot be deleted.
- **Documents:** uploads (PDF, Office, text, CSV, PNG/JPG, at most 10 MB, checked by both extension and detected MIME type) are stored on the private `local` disk under random names. They are always served through `DocumentController@download` as an `application/octet-stream` attachment with `nosniff`, and only to people in the document's audience. Other people get a 404.
- **Certificates:** a draft is prefilled from the student's record (bonafide, character, transfer, achievement) and numbered `CRT-YYYY-NNNNN`. Its wording is editable until someone with `certificates.approve` issues it. Issued certificates can be revoked with a reason but never edited or deleted. The printable A4 page (`standalone/certificate`) watermarks drafts and revoked certificates and carries a public verification link, `/verify/{32-char code}` (rate limited). That link shows only what is printed on the certificate: title, serial number, name, school and date. Students and guardians see and print only their own issued certificates.
- **Portal permissions:** the student and parent roles gained `transport.view` and `certificates.view`, and parents also gained `library.view`. Run `php artisan rbac:sync` after deploying.

### Phase 8 notes

- **Webhooks** (Administration → Webhooks, `integrations.*` permissions): each school registers HTTPS endpoints subscribed to `student.created`, `payment.recorded`, `announcement.published` and `certificate.issued`, plus a manual `ping` test.
- **Signing secret:** `whsec_…`, encrypted at rest. It is shown once, on creation or rotation.
- **Delivery:** a `WebhookDelivery` row is created and a queued `DeliverWebhook` job is dispatched `afterCommit`, so a rolled-back change is never announced.
- **Signature:** `X-Webhook-Signature: sha256=HMAC(secret, "{X-Webhook-Timestamp}.{raw body}")`, plus `X-Webhook-Id` (unique, for de-duplication) and `X-Webhook-Event`.
- **Payloads:** IDs, numbers and dates only; no names or encrypted fields.
- **SSRF protection** (`WebhookUrlGuard`): HTTPS only, no credentials in the URL, and every resolved address must be public. The connection is pinned to the checked address (curl `--resolve`), so DNS rebinding cannot redirect it, and redirects are not followed. `WEBHOOKS_ALLOW_PRIVATE_TARGETS=true` relaxes this for local testing only.
- **Retries:** the backoff is 30 s, 2 min, 10 min, then 1 h. An endpoint is disabled after 20 consecutive failed deliveries and the event is reported. The last 30 deliveries are listed with their status codes. Webhooks need a queue worker (`php artisan queue:work`).
- **Public API** (`/api/v1`, Laravel Sanctum bearer tokens):
    - **Mobile sign-in:** `POST /api/v1/auth/token` (`email`, `password`, `device_name`, `code`) returns a 30-day token with all scopes. Accounts with 2FA must send a TOTP or recovery code (recovery codes are single use); deactivated, unverified, or 2FA-required-but-not-enrolled accounts are refused. Limited to 5 attempts per minute per email and address. `DELETE /api/v1/auth/token` revokes the token in use.
    - **Personal tokens:** Settings → API tokens (password confirmation required). Scopes: `people:read`, `academics:read`, `finance:read`, `communication:read`; expiry 30/90/365 days or never. The plain token is shown once; only its hash is stored. Issuing and revoking are audited.
    - **Authorization:** a request needs the token scope for the endpoint group **and** the owner's RBAC permission. Students and guardians only reach their own (or their children's) records through `PortalScope`; other students return 404. Tokens of deactivated accounts or schools are refused (`EnsureApiAccountActive`). 120 requests per minute per user.
    - **Endpoints:** `GET me`, `students`, `students/{id}`, `students/{id}/attendance` (with yearly summary), `timetable`, `invoices`, `invoices/{id}`, `announcements` (live and addressed to the viewer), `events` (`from`/`to`, default next 30 days), `notifications`; `POST notifications/{id}/read`, `notifications/read-all`. Encrypted personal fields (national ID, medical notes, address) are never returned. Amounts are integer cents.
    5. Before going live, set these on the server:

APP_ENV=production, APP_DEBUG=false, SESSION_SECURE_COOKIE=true, SESSION_ENCRYPT=true
A queue worker running all the time (php artisan queue:work), or webhooks and notifications won't be sent
The scheduler (php artisan schedule:run every minute)
Hosting for the Python analytics service, with its shared secret set
npm run build, then php artisan migrate --force, php artisan rbac:sync and the config, route and view cache commands
Database backups, and a mail service for password resets and invites 6. Admin account: if your account still has no roles, run php artisan rbac:grant-super-admin admin@gmail.com.

### Phase 9 notes (Learning management)

- **Model:** `Course` (year + class + optional section + subject, optional chosen students via `course_student`) → `CourseChapter` → `Lesson` → `LessonMaterial` (file or link). `LessonProgress` (views, completion), `LessonBookmark`. `LiveClass` (encrypted meeting URL). `Quiz` → `QuizQuestion` (options + hidden answer key) → `QuizAttempt` → `QuizAnswer`. Assignments gained `AssignmentFile` (teacher attachments and student hand-ins) and `assignment_student`. Every table carries `school_id` with `BelongsToSchool`.
- **Permissions:** `courses.*`, `live_classes.*`, `quizzes.*` (approve = whole-school oversight). Teachers get create/edit/delete; students and parents get view. Run `php artisan rbac:sync` after deploying.
- **Scope (`LearningScope`):** staff may target a class/section/subject when `TeachingScope::canTeachSubject` allows it for that section (or any section of the class for class-wide content); authors and supervisors may always manage their records. Students see published content for their current enrollment: class-wide or their section, and only courses without chosen students or that include them. Parents see their children's learning read-only (`?student=`).
- **Files (`LearningFiles`):** private disk `config('lms.disk')`, path `lms/{school}/…/{uuid}.{ext}`, extension + MIME validation, per-school quota (`lms.storage_quota_mb`) across lesson materials and assignment files. Served only via `URL::temporarySignedRoute` + an access re-check in `LearningFileController`; local files use `BinaryFileResponse` (HTTP ranges for video seeking), S3-style disks redirect to a temporary URL. Office files are download-only; PDFs/audio/video/images render inline.
- **Notifications (`LearningNotifier`, `LearningUpdate`):** course/lesson published (once, `notified_at`), quiz published, live class scheduled/changed/cancelled/reminder (`reminded_at`), quiz and assignment marked. `lms:dispatch` (every 5 min, per school in its own tenant context) announces items whose publish time arrives and sends reminders.
- **Quizzes (`QuizService`):** one open attempt at a time, `max_attempts`, deadline = earlier of time limit and `closes_at` with 90 s grace; late hand-ins score nothing. Objective and keyed short answers are auto-marked; essays leave the attempt `submitted` until `grade()`.
- **Analytics:** `LearningInsights` computes course completion and quiz averages in MySQL and sends per-student counts (ids only) to Python `POST /v1/learning/engagement`, which scores completion 40 %, quizzes 25 %, homework 20 %, recency 15 % (rescaled when a signal does not apply) and bands students low/medium/high with reasons. Results are cached hourly; the dashboard loads them as deferred props and degrades gracefully if the service is down.
- **Feature switch:** `lms.enabled` per school (`EnsureLearningEnabled`, shared prop `features.learning` hides the sidebar group).
