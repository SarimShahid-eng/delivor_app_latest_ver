# Migrations

The schema of this application is the **existing production database**
(`gexton_delivor_app`). No migration is required to run the upgraded app and
none must be run against production.

* Do **not** run `php artisan migrate:fresh`, `migrate:reset`, `db:wipe` or seeders.
* The original Laravel 6 migration files are kept for reference in
  `database/legacy_migrations/` (they are not loaded by Laravel).
