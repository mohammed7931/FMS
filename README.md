# FMS v1.9 — Integrated / Refactored

Complete source tree merged from Implementation 01 (Login UI) and Update 02. The approved requirements remain v1.9. This is a local test candidate, not a production release.

## Windows / VS Code — retain your existing account and data

Extract the ZIP on Desktop so `FMS_v1.9/artisan` exists. Stop all old `php artisan serve`, Vite and queue processes. Do not delete the old folder. Open a **new** PowerShell terminal in VS Code in `FMS_v1.9`.

```powershell
$old = 'C:\Users\Administrator\Desktop\FMS_Implementation'
Copy-Item "$old\.env" .env
Copy-Item "$old\database\database.sqlite" database/database.sqlite
if (Test-Path "$old\database\database.sqlite-wal") { Copy-Item "$old\database\database.sqlite-wal" database/database.sqlite-wal }
Copy-Item "$old\storage\app\private\*" storage/app/private -Recurse -Force
if (Test-Path "$old\composer.lock") { Copy-Item "$old\composer.lock" composer.lock }
if (Test-Path "$old\package-lock.json") { Copy-Item "$old\package-lock.json" package-lock.json }
```

This assumes the old SQLite is in the default location. Check `DB_CONNECTION=sqlite` and remove an old absolute `DB_DATABASE` line or set it to the NEW absolute path in the new `.env`. Do not share `.env`, regenerate the APP_KEY, run migrate:fresh, or copy live DB files while a process is writing. Private files and optional WAL must be copied with the old application stopped. The old folder remains your backup. Only run these copy commands once in the fresh folder.

```powershell
composer install
php artisan optimize:clear
php artisan migrate:status
npm.cmd install
npm.cmd run build
php artisan serve --port=8001
```

Open http://127.0.0.1:8001 and log in with your existing account. If migrations are pending, use `php artisan migrate` after verifying the database path. The schema is unchanged. To test a new empty installation instead, copy `.env.example` to `.env`, generate the key, create database/database.sqlite, run `php artisan migrate --seed` and `php artisan fms:create-admin`. Do not do this over an existing database.

## Verification / testing

In a new terminal, `php artisan route:list` should show dashboard, operations/{mode}, inventory, reports, users, settings, audit. Run `php artisan optimize:clear` then `php artisan test`. Tests are forced to an in-memory SQLite and guarded against a working database. For code style use `vendor/bin/pint --test` (or `php vendor/bin/pint --test` on Windows); apply formatting in a separate step and re-run tests.

## Refactoring

- FuelQuantity: shared exact integer quantity parsing for UI previews and server validation.
- StockTimeline: pure running-balance rule, including historical deficits.
- StockLedgerService: isolated financial availability and balance recomputation; both run inside the existing writer transaction.
- Existing services, gates, revision history, duplicate confirmation and idempotency retained. Schema and UI baseline unchanged.
- Added unit cases and a test database guard. See VALIDATION.txt for actual checks and docs/baseline for requirements. Remaining deeper refactoring is conditional on passing integration tests.

## Scope and production limitations

All Update 02 modules are included. Excel XLSX export, browser print/PDF, local encrypted SQLite backup, circular branding, donor-based ledger, no projects. The PDF is not a server-generated PDF. Local backup excludes logo files; production MySQL backup/restore, concurrent operations, security and performance testing are still required. No default credentials. No cancellation or opening-balance policy has been added. The ZIP excludes vendor, node_modules, .env, DB, and runtime assets. Composer and npm dependencies are installed locally. Do not expose the dev server to the internet. APP_DEBUG=false in production, HTTPS and managed backups required. The implementation is not certified safe for production.
