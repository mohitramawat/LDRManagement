# Database Setup — Part 0.1

## 1. MySQL Configuration

- **Engine:** MySQL `9.1.0` (WAMPServer `C:\wamp64\bin\mysql\mysql9.1.0`)
- **Database:** `ldr_travels` (`CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci`)
- **Host / Port:** `127.0.0.1:3308`
  - *Note:* On this WAMPServer installation, MariaDB `11.5.2` listens on port `3306` while MySQL `9.1.0` listens on port `3308`. `.env` is configured with `DB_PORT=3308` to target MySQL `9.1.0`.
- **Storage Engine:** `config/database.php` explicitly sets `'engine' => 'InnoDB'` for `mysql` and `mariadb` connections so foreign keys, transactions, and standard 255-character `utf8mb4` unique indexes work even when WAMP's server default engine is `MyISAM`.

## 2. Active Migrations (`database/migrations/`)

| Migration | Status in MySQL | Purpose |
|---|---|---|
| `0001_01_01_000000_create_users_table` | Ran | `users`, `password_reset_tokens`, `sessions` |
| `0001_01_01_000001_create_cache_table` | Ran | `cache`, `cache_locks` |
| `0001_01_01_000002_create_jobs_table` | Ran | `jobs`, `job_batches`, `failed_jobs` |
| `2026_12_08_064642_add_two_factor_columns_to_users_table` | Ran | Fortify scaffold columns |
| `2026_12_08_064643_create_passkeys_table` | Ran | Fortify scaffold table |
| `2026_12_08_064720_create_permission_tables` | Ran | Spatie roles & permissions tables |

## 3. Unused Database Artifacts (Safety Hold)

Following removal of Email OTP by user decision:
- Migration file `database/migrations/2026_12_08_070000_create_email_otps_table.php` was removed from the codebase so future fresh installations will not create the table.
- Because the migration had already executed against `ldr_travels`, the existing **`email_otps` table** and its **`2026_12_08_070000_create_email_otps_table` record in `migrations`** were **not** dropped automatically.
- No destructive schema changes or database resets were performed. Explicit user approval is required before dropping `email_otps` and deleting its migration record.

## 4. Seeders Executed

- `Database\Seeders\RoleSeeder` — Seeded `Admin`, `Booking Staff`, and `Accounts Staff` roles into `roles` (`guard_name = 'web'`).
- No business module tables were created in Part 0.1.
