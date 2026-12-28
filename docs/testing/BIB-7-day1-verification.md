# BIB-7 — Day 1 technical verification

Date: 28 December 2026 · Branch: `BIB-7-gestion-utilisateurs`
Application commits under verification: `c29d0fd`, `ea071a7`

## Scope and evidence

This report records command results observed in the local repository. Runtime tests used SQLite in memory. The original application database was not used. The full application is **not validated** by these results.

## Commands executed

Environment and dependency diagnostics:

```powershell
Get-Command php -All
where.exe php
php -v
php --ini
php -m
composer --version
composer diagnose
composer validate --no-check-publish
```

Additional observed commands, using temporary PHP/Composer binaries and temporary PHP INI files under `%TEMP%`:

```powershell
php $env:TEMP\bookflow-composer.phar diagnose
php $env:TEMP\bookflow-composer.phar install --no-interaction --prefer-dist --no-progress --no-scripts
php $env:TEMP\bookflow-composer.phar check-platform-reqs --lock
php artisan package:discover --ansi
php artisan route:list --path=admin/users
php artisan route:list --path=admin/users -vv
php artisan --version
php artisan test --compact
php artisan test tests/Feature/RuntimeBIB7VerificationTest.php --compact
php artisan test tests/Feature/Auth/AuthenticationTest.php --filter='users_can_authenticate_using_the_login_screen|users_can_not_authenticate_with_invalid_password|users_can_logout' --compact
```

PHP syntax checks previously run:

```powershell
php -l app/Http/Controllers/AdminController.php
php -l routes/web.php
php -l app/Models/User.php
php -l database/migrations/2026_12_27_120000_align_accounts_and_reservations.php
```

## Verified results

- BIB-7 temporary feature test: **4 tests, 27 assertions, exit code 0**. It exercised admin user creation, role assignment through update, user updates, PATCH deactivation, repeated deactivation, legacy DELETE delegation, self-deactivation rejection, last-administrator demotion/deactivation rejection, loan and reservation preservation, and inactive-account login rejection. PHPUnit reported warnings because `.env` is absent; the result was not a warning-free run.
- BIB-6 targeted authentication tests: **3 tests, 7 assertions, exit code 0**. Valid login, invalid password, and logout passed. The login-screen rendering test was intentionally excluded because the built Vite manifest is absent.
- `artisan package:discover --ansi`: completed under temporary PHP 8.4.29.
- `artisan route:list --path=admin/users -vv`: listed seven user-management routes. Each showed `web`, `auth`, and `admin` middleware, including `PATCH admin/users/{user}/deactivate` and the compatible `DELETE admin/users/{user}` route.
- `artisan --version`: Laravel Framework 12.49.0.
- Composer 2.11.4 `diagnose`: Composer security check and HTTP/HTTPS connectivity checks passed under temporary PHP 8.5.14.
- `composer install --no-interaction --prefer-dist --no-progress --no-scripts`: exit code 0 under temporary PHP 8.5.14; lockfile validation passed and Composer reported nothing left to install, update, or remove. Scripts were skipped in this successful invocation. No `composer update` was run.
- `composer check-platform-reqs --lock`: passed under PHP 8.5.14.
- PHP syntax checks listed above passed.

The BIB-7 test source used for the 4-test result is retained in [`RuntimeBIB7VerificationTest.php`](../../tests/Feature/RuntimeBIB7VerificationTest.php) so the targeted behavior checks can be rerun. The temporary process environment used SQLite `:memory:` and a test-only `APP_KEY`; no `.env` was created.

## Full test suite

Command: `php artisan test --compact`, with SQLite `:memory:` and a process-only test `APP_KEY`. The temporary BIB-7 test artifact was present during this suite run.

Observed result: **11 failed, 17 warnings, 1 passed (79 assertions)**. Failures included:

- Missing `public/build/manifest.json` for Blade pages using Vite.
- Existing profile tests attempted to update `users.name`, which is not in the current users migration schema.
- Other missing-`.env` warnings were emitted during tests.

These suite failures are environment/repository baseline issues outside the BIB-7 source changes; the full suite did not pass.

## Environment limitations

- `C:\php85\php.exe` and `C:\xampp\php\php.exe` both reported PHP 8.2.32. The first had no active `php.ini`; XAMPP's PHP configuration did not provide OpenSSL or PDO SQLite.
- The lockfile requires packages with PHP `>=8.4`, while locked `nette/schema` and `nette/utils` constrain PHP to `<=8.5`. Temporary PHP 8.6.1 therefore failed lock platform validation. Temporary PHP 8.5.14 could install the locked packages but does not provide `mb_split`; Composer's normal post-autoload `package:discover` failed on that missing function.
- Temporary PHP 8.4.29 supplied `mb_split` and PDO SQLite, but Windows App Control blocked its `php_openssl.dll`. This protection remained enabled. Composer could not run with this PHP because it requires OpenSSL. No TLS, certificate, security-policy, PATH, or persistent system configuration was changed.
- Composer 2.9.5 system diagnostics reported Composer security advisories. A temporary Composer 2.11.4 copy was used; the system Composer installation was not changed.
- The successful Composer install used `--no-scripts`; Laravel package discovery was then run directly under PHP 8.4.29 and passed.

## Database and concurrency limits

SQLite in-memory tests verified route-level user changes and that loan and reservation records remained present after deactivation. They do not prove production behavior of `lockForUpdate`, because SQLite does not provide the same row-lock semantics as MySQL or PostgreSQL. No MySQL/PostgreSQL concurrency test was run.

## Authentication session limitation

Verified: the BIB-6 login path rejected an inactive account in the BIB-7 SQLite test. Not verified: invalidation of sessions that were already authenticated when an account is deactivated. Code inspection shows the inactive check occurs at login; the current admin middleware checks role and does not recheck `active`. An existing session may therefore continue to access authenticated routes, including admin routes if its role remains `admin`.

## Remaining verification tasks

1. Run Composer scripts with an approved PHP 8.4 environment whose OpenSSL extension is allowed by Windows App Control, or another approved compatible runtime. Do not weaken App Control.
2. Run a clean full test suite after providing the required Vite build manifest and resolving the existing migration/test schema mismatch.
3. Run production-engine concurrency checks against a disposable MySQL or PostgreSQL database; SQLite results are not evidence of row-lock concurrency.
4. Decide whether established sessions should be invalidated or denied after user deactivation, then verify that behavior if authorized.
5. Repeat the final clean status and remote verification before any later merge.
