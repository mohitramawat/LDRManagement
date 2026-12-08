# MySQL Version, Compatibility & Structure Report — Part 0.1.2

## 1. Compatibility Matrix

| Layer | Version / Config | Status | Notes |
|---|---|---|---|
| PHP CLI | `8.4.11` (`pdo`, `pdo_mysql`) | **PASS** | Native `mysqlnd` / PDO MySQL drivers loaded |
| Laravel Framework | `13.45.0` | **PASS** | Requires PHP `^8.3`; MySQL 9.1 queries, migrations, and transactions work cleanly |
| MySQL Server | `9.1.0` (`127.0.0.1:3308`) | **PASS** | Port `3308` avoids conflict with WAMP's MariaDB `11.5.2` on port `3306` |
| Spatie Permission | `8.6.0` | **PASS** | Supports Laravel `^12.0\|^13.0` and PHP `^8.3`; pivot FKs and composite PKs verified |
| Storage Engine | `InnoDB` (`config/database.php`) | **PASS** | Explicit `'engine' => 'InnoDB'` prevents WAMP's `MyISAM` 1000-byte index limit |
| Charset / Collation | `utf8mb4` / `utf8mb4_unicode_ci` | **PASS** | Full 4-byte UTF-8 support with `varchar(255)` unique keys (`3072` byte InnoDB limit) |
| `json` Column Type | `passkeys.credential` (`json`) | **PASS** | Verified insert and JSON decoding on MySQL `9.1.0` |
| Foreign Keys & Cascade | 6 FK constraints (`ON DELETE CASCADE`) | **PASS** | Verified FK rejection and cascade deletion on `ldr_travels_test` |
| Transactions | `DB::transaction` commit & rollback | **PASS** | Verified ACID commit and exception rollback on `InnoDB` |
| Artisan `db:show` / `db:table` | Formatting (`Number::format`) | **PARTIAL / BLOCKED** | Connects to MySQL `9.1.0`, but formatting fails because PHP `ext-intl` is disabled |

## 2. Schema & Index Quality Review (Read-Only Recommendations)

- **Primary Keys:** Every table has a primary key (`id` or composite key on pivots).
- **Foreign Keys:** All Spatie pivots (`model_has_roles`, `model_has_permissions`, `role_has_permissions`), `passkeys`, and legacy `email_otps` have `ON DELETE CASCADE` foreign keys.
- **Indexes:**
  - `users.email` (Unique), `roles(name, guard_name)` (Unique), `permissions(name, guard_name)` (Unique)
  - `sessions(user_id)` and `sessions(last_activity)` indexed
  - `model_has_roles(model_id, model_type)` and `model_has_permissions(model_id, model_type)` indexed
- **Recommendations (for future approved cleanup / Phase 1+):**
  1. Drop the unused `email_otps` table and remove its `migrations` row when approved.
  2. Enable `extension=intl` in `C:\php\php.ini` if you want `php artisan db:show`, `php artisan db:table`, and Laravel `Number::format()` / `Number::currency()` helpers to work.
  3. Notice `users.two_factor_*` columns and `passkeys` table remain from Fortify's default installation scaffold — harmless and unused; leave as-is unless explicitly removed later.
