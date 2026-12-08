# Pharmex Distribution System (Delivor)

Laravel 13 upgrade of the Delivor distribution management system.
Developed & maintained by **GRK AFRIDI**.

* Requirements, deployment, rollback, relationship map and test report: **UPGRADE-NOTES.md**
* Runs on the existing `gexton_delivor_app` database — no migrations, no schema changes.
* `vendor/` is included; Composer is optional on the server.

Quick start (local):

```bash
cp .env.example .env      # fill in DB_* from the old .env
php artisan key:generate
php artisan serve
php artisan delivor:verify-relationships   # read-only check against your data
```

## Data conversion tool (Phase 3 — GRK AFRIDI, 2026-12-07)

Converts ALL data of the old database into the new schema (`database/legacy/new_schema.sql`).
The old database is only read (SELECT-only user + read-only session + write guard).
No new packages: runs over SSH on cPanel with `php artisan`.

```bash
# .env: DB_* = NEW (empty) database, OLD_DB_* = old database (SELECT-only user)
php artisan legacy:export-sql --dry-run          # convert + report only, writes nothing
php artisan legacy:export-sql [--with-schema]    # one importable .sql file
php artisan legacy:import --fresh                # create schema, load, verify, PASS/FAIL
#   options: --tables=orders,order_details  --chunk=1000  --output=DIR|FILE.sql  --force
```

Output: `storage/app/legacy-export/` → `migration_<timestamp>.sql`, `rejected_<table>.csv`,
`migration_report.md`. Code: `app/Migration/Legacy/` (one migrator per old table).
Go-live / rollback: see `docs/cutover_runbook.md` in the delivery zip.

Test (development machine only — needs a MySQL server and PHPUnit):
`composer require --dev phpunit/phpunit` then
`LEGACY_TEST_DB_USERNAME=root vendor/bin/phpunit --filter LegacyConversionTest`.

No SSH (cPanel only)? Use `legacy_migrate.php` from the delivery zip instead: it runs in the browser in
time-boxed steps (or from a cPanel cron job) and produces the same database. See `docs/cutover_runbook.md`.
