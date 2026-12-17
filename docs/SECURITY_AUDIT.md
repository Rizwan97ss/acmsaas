# Security audit — ACM SaaS (multi-tenant school ERP)

**Date:** 2026-12-10 · **Scope:** this repository (tenant app, platform console, API, queue/Octane runtime). The single-tenant `acm` app shares most of this code; fixes to shared code were applied there too.
**Method:** code review of all 425 routes, controllers, policies, models, middleware, config and tenancy code, plus automated tests against local synthetic tenants only. No production system was touched.

> This report does not claim the application is "secure" or legally compliant. It records what was checked, what was fixed and proven by tests, and what is still open.

## Summary

| #   | Finding                                                                    | Severity | Status                     |
| --- | -------------------------------------------------------------------------- | -------- | -------------------------- |
| 1   | Quiz answer keys sent to students who can still (re)take the quiz          | High     | Fixed, tested              |
| 2   | Platform admins sign in with a password only (no MFA)                      | High     | Fixed, tested              |
| 3   | Tenant deletion (drops the whole database) needs no re-authentication      | High     | Fixed, tested              |
| 4   | "Forgot password" reveals which emails have accounts                       | Medium   | Fixed, tested              |
| 5   | Double-submitted payment form can record a payment twice                   | Medium   | Fixed, tested              |
| 6   | Session cookie not `Secure` unless an env var is set                       | Medium   | Fixed (production default) |
| 7   | API tokens can be issued that never expire                                 | Medium   | Fixed, tested              |
| 8   | Audit log rows can be edited/deleted through the ORM                       | Medium   | Fixed, tested              |
| 9   | No CORS config: framework default allows any origin on `api/*`             | Low      | Fixed, tested              |
| 10  | Cross-tenant cache leak in long-running workers (found during Octane work) | High     | Fixed earlier, tested      |
| 11  | Session cookies not encrypted at rest (`SESSION_ENCRYPT=false`)            | Low      | Open — recommendation      |
| 12  | Trusted proxies not configured                                             | Low      | Fixed, tested              |
| 13  | Signed storage URLs are host-relative                                      | Low      | Open — accepted risk       |
| 14  | An account that lost its school became a platform user                     | High     | Fixed, tested              |

No Critical findings: no cross-tenant data access path was found, and tenant isolation tests pass.

---

## Findings

### 1. Quiz answer key leaked during retakes — High

- **File:** `app/Http/Controllers/Learning/QuizTakeController.php:47`
- **Route:** `GET /learn/quizzes/{quiz}` (`learn.quizzes.show`)
- **Insecure implementation:** `answer_key` and `explanation` were sent when the _previous_ attempt was graded and `show_results` was on. Nothing checked whether a new attempt was in progress or still allowed.
- **Impact:** With `max_attempts > 1`, a student finishes attempt 1, then sees every correct answer while doing attempt 2. Assessment integrity is lost.
- **Remediation / secure implementation:** The key is shown only when no attempt is in progress **and** no further attempt can be started (attempts used up or quiz closed).
- **DB changes:** none.
- **Regression test:** `tests/Feature/Learning/LearningTest.php:418` "the answer key stays hidden while the learner can still retake the quiz". A mutation check confirmed it fails without the fix.
- **Verification:** passed (acm + acmsaas).
- **Remaining risk:** Per-question `review` data (the student's own answer and marks) is still shown between attempts by design. Showing which answers were wrong still gives some hint.

### 2. Platform admins had no MFA — High

- **Files:** `app/Http/Controllers/Central/AuthController.php:46`, `TwoFactorChallengeController.php`, `SecurityController.php`, `app/Http/Middleware/EnsurePlatformTwoFactor.php`, `routes/central.php`
- **Routes:** `POST /login`, `GET|POST /two-factor-challenge`, `GET /security`, `POST /security/two-factor`, `/security/two-factor/confirm`, `/security/recovery-codes` (central domain)
- **Insecure implementation:** A password alone gave full control over every tenant: create, suspend, delete.
- **Impact:** One phished or reused password could compromise every institute.
- **Secure implementation:**
    - TOTP is required for every platform admin. The password step leaves only a 5-minute pending marker; the admin is signed in after a valid code or a one-time recovery code.
    - After 5 wrong codes the admin must enter the password again. The code step is throttled at 5/min.
    - Codes cannot be replayed (Fortify provider timestep cache).
    - Secrets and recovery codes are stored encrypted.
    - Until 2FA is set up, only the security page and sign-out work. Setup requires re-entering the password.
    - A lost device is reset only from the server: `php artisan platform:admin {email} --reset-two-factor` (audited).
    - Successful logins, failed codes, recovery-code use and setup are all written to `platform_audit_logs`.
    - This reuses Fortify's TOTP provider; no new dependency.
- **DB changes:** additive, nullable — `database/migrations/central/2026_12_10_000000_add_two_factor_to_platform_admins.php` adds `two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at`.
- **Regression tests:** `tests/Tenancy/PlatformSecurityTest.php` (7 tests: password alone is not enough, expiry, lockout, recovery code is single-use, forced enrollment blocks tenant actions, console reset).
- **Verification:** passed. The local central DB has been migrated.
- **Remaining risk:** Existing admins must enroll at their next sign-in. There are no WebAuthn/passkeys for platform admins yet.

### 3. Tenant deletion without re-authentication — High

- **File:** `app/Http/Controllers/Central/TenantController.php:193`; UI `resources/js/pages/platform/tenants/show.tsx`
- **Route:** `DELETE /tenants/{tenant}`
- **Insecure implementation:** Typing the slug was enough to drop a tenant's database, DB user and files.
- **Impact:** A hijacked console session (or CSRF-adjacent mistake) could destroy a tenant irreversibly.
- **Secure implementation:** Deletion also requires `current_password:platform`. It is still throttled at 5/min and audited.
- **Regression test:** `PlatformSecurityTest` "deleting a tenant needs the admin password as well as the typed address".
- **Verification:** passed.
- **Remaining risk:** There is no soft-delete or grace period. A backup before deletion is an operational control (see Infrastructure).

### 4. Password-reset account enumeration — Medium

- **File:** `app/Http/Responses/PasswordResetLinkRequestResponse.php:16`, bound in `app/Providers/FortifyServiceProvider.php`
- **Route:** `POST /forgot-password` (`password.email`)
- **Insecure implementation:** Fortify returned "We can't find a user with that email address" for unknown emails and a different message for throttled real accounts.
- **Impact:** Attackers could list valid staff, parent and student emails for phishing or credential stuffing.
- **Secure implementation:** Every outcome (sent, unknown, throttled) returns the same generic message.
- **Regression test:** `tests/Feature/Security/CredentialSecurityTest.php` "the forgot-password form gives the same answer for unknown and known addresses".
- **Verification:** passed (both apps).
- **Remaining risk:** Response timing can differ (mail is only built for real accounts). Queueing the notification would narrow this.

### 5. Duplicate payment submissions — Medium

- **File:** `app/Http/Controllers/Finance/PaymentController.php:107`; UI `resources/js/pages/finance/invoices/show.tsx`
- **Route:** `POST /finance/invoices/{invoice}/payments` (`finance.payments.store`)
- **Insecure implementation:** The service locks the invoice and prevents overpayment, but a double click or network retry for a partial amount recorded two payments, two receipts and two ledger postings.
- **Secure implementation:** The form sends a per-dialog `idempotency_key`. The controller reserves it with an atomic `Cache::add` (24 h, tenant-scoped cache). A repeat is answered "already recorded". A key is released if recording fails, so corrected forms still go through. Clients that do not send a key behave as before.
- **DB changes:** none. A cache-based approach was chosen to avoid a migration.
- **Regression test:** `tests/Feature/Finance/BillingTest.php:96`.
- **Verification:** passed (both apps).
- **Remaining risk:** If the cache store is flushed within 24 h, protection for in-flight keys is lost. For a hard guarantee, add a nullable unique `(invoice_id, idempotency_key)` column. That needs your approval because it is a migration.

### 6. Session cookie `Secure` flag off by default — Medium

- **File:** `config/session.php:173`
- **Fix:** It now defaults to `true` when `APP_ENV=production`. `SESSION_SECURE_COOKIE` still overrides it.
- **Impact if unfixed:** A session cookie could be sent over plain HTTP before an HSTS redirect.
- **Verification:** config review. The existing HSTS test still passes.
- **Remaining risk:** Deployments must serve HTTPS only.

### 7. Non-expiring API tokens — Medium

- **Files:** `app/Http/Controllers/Settings/ApiTokenController.php:44`, `config/sanctum.php:55`, UI `resources/js/pages/settings/api-tokens.tsx`
- **Fix:**
    - An expiry of 30, 90 or 365 days is now required; the "Never" option was removed.
    - A global Sanctum cap (`SANCTUM_TOKEN_EXPIRATION`, default 1 year) also limits tokens issued earlier.
- **Regression tests:** `PublicApiTest` (missing expiry is rejected) and `CredentialSecurityTest:219`.
- **Remaining risk:** Existing tokens older than 1 year stop working. That is intended, but tell API users.

### 8. Audit log not tamper-resistant — Medium

- **File:** `app/Models/AuditLog.php:39`
- **Fix:** Model `updating` and `deleting` hooks throw. There are no update or delete routes.
- **Regression test:** `CredentialSecurityTest:209`.
- **Remaining risk:** Anyone with direct database access can still modify rows. For stronger assurance, ship logs to append-only external storage (SIEM / WORM bucket).

### 9. Permissive CORS default — Low

- **File:** `config/cors.php`
- **Fix:** `api/*` only, no origins unless listed in `CORS_ALLOWED_ORIGINS`, no credentials.
- **Regression test:** `CredentialSecurityTest:219` (a foreign origin gets no `Access-Control-Allow-Origin`).

### 10. Cross-tenant cache / session leaks in long-running processes — High (fixed earlier)

- **File:** `app/Multitenancy/TenantManager.php` (`resetServices` forgets `cache.store`; `refreshSessionDriver`)
- **Regression tests:** `tests/Tenancy/TenantIsolationTest.php` "cached settings never leak…" and "each request gets the session of its own host…".

### 11–13. Low-severity items

- **Session encryption:** `SESSION_ENCRYPT=false`. Session data in the DB/Redis is readable by anyone with storage access. Recommendation: set `SESSION_ENCRYPT=true` in production; this is a no-code change.
- **Session driver:** keep `SESSION_DRIVER=database`. `SessionTerminator` can only end other sessions (after a password change or deactivation by an admin) with that driver; Redis is for cache and queue.
- **Trusted proxies (fixed):** `TRUSTED_PROXIES` (`config/trustedproxy.php`) lists exact proxy IPs or CIDR ranges; `*` and other entries are ignored. Only the forwarded address, port and scheme are trusted, never `X-Forwarded-Host`, because the host decides the tenant. `TrustProxies` runs before tenancy. Set it at deploy time: while empty, client IPs (used for throttling and audit) are the proxy's. Tests: `tests/Tenancy/OctaneReadinessTest.php`.
- **Signed storage URLs** are relative, so a signature is not bound to a host. A URL signed on tenant A would validate on tenant B, but resolves against B's own disk and random file names. Accepted as low risk.

### 14. `users.school_id` null meant platform access — High (fixed 2026-12-17)

- **Was:** platform access was "has no school", and the foreign key set `school_id` to null when a school was deleted. Deleting a school could turn its staff into users who pass every school check.
- **Fix:** an explicit `users.scope`; only existing super admins were promoted. The foreign key now restricts, schools cannot be deleted, and an active school user without a school is refused by the model and by a CHECK constraint on MySQL. Existing orphans are deactivated and reported by `tenants:db-audit`.
- **Also:** records can no longer be deleted through their school, student, year or class, and every form that takes a record id is tested against another school's record.
- **Tests:** `tests/Feature/Admin/UserScopeTest.php`, `tests/Feature/Academics/CrossSchoolReferenceTest.php`, `tests/Feature/Architecture/SchoolScopeTest.php`, `tests/Tenancy/CentralSchemaTest.php`.

---

## Controls reviewed and found adequate

- **Tenant isolation:**
    - Database per tenant, resolved by host only. There is no tenant-id parameter anywhere.
    - Sessions are bound to their tenant, with per-tenant cookies.
    - Rate limits are tenant-aware. Queue jobs carry their tenant, and file roots are per tenant.
    - New tests: an API token from tenant A is refused on tenant B even when token ids collide. Tenant accounts cannot use the console, and platform sessions do not authenticate on tenant hosts.
- **Authorization:**
    - All 425 routes were scanned. Every non-public controller action has a Gate, policy, permission middleware or scoped helper.
    - `User`, `Role` and `SchoolUser` (the only school-owned models without the global scope) are filtered manually in `UserController` / `UserPolicy::canManage` / `Role::availableTo`.
    - Role assignment requires the actor to hold every permission being granted.
- **Injection / XSS:** All raw SQL is static or uses bound parameters. `dangerouslySetInnerHTML` is used only for server-generated QR SVG. A CSP with nonces is in place. CSV exports guard against formula injection.
- **Uploads:**
    - Extensions and MIME types are validated; images are re-encoded.
    - Files are stored privately under random names; path traversal was tested.
- **Webhooks:** HTTPS only, private/loopback IPs blocked with DNS pinning, no redirects, HMAC signature with timestamp.
- **Auth:**
    - Fortify throttling, 2FA, passkeys, and logout of deactivated users.
    - Idle timeout; a password reset revokes all sessions and tokens.
    - Security headers: HSTS, nosniff, frame, referrer and permissions policy.
- **Public pages:** `verify/{code}` and `verify/id/{token}` use 32/40-character random codes, are throttled at 30/min, and show the minimum data needed.
- **Dev tooling:** Laravel Boost is in `require-dev`. Inertia DevTools is enabled only when `APP_ENV=local`.
- **Online exams:** Results are shown only once published, and approval requires the exam to have ended.

## Infrastructure and operations (not verifiable from code)

- Use `composer install --no-dev`, `APP_DEBUG=false`, `APP_ENV=production` and HTTPS everywhere.
- Back up the central database and every tenant database on a schedule, and run restore drills. Take a snapshot before any tenant is deleted.
- Use separate MySQL users per tenant (`TENANCY_DATABASE_USERS=true`, already the default), plus least-privilege OS users and encrypted disks and backups.
- Monitor and alert on `platform.login_failed`, `platform.two_factor_failed` and `tenant.deleted` events.
- Patch regularly: `composer audit` currently reports no advisories.

## Compliance gaps (UAE PDPL, GDPR, OWASP ASVS) — not legal advice

Technical controls exist (access control, audit trail, encryption in transit, MFA). The following are **not** implemented or need organisational work:

- **Data subject rights:** There is no self-service export or erasure workflow, and no documented retention schedule or automatic deletion of old records.
- **Records and agreements:** There is no record of processing activities, no DPIA, and no data processing agreement template for institutes (controller–processor).
- **Consent:** Consent and lawful-basis tracking for children's data and for marketing messages is not tracked.
- **Breach response:** There is no breach-notification runbook.
- **Data residency:** Data residency or cross-border transfer settings depend on hosting.

## How this was verified

- acmsaas: 436 tests (434 passed, 2 skipped by Fortify feature flags); PHPStan 0 errors; Pint clean; `tsc`, `vp check` and `vp build` pass.
- acm: 414 tests (412 passed, 2 skipped); same static checks pass.
