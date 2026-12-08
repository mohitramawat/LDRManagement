# MySQL Migration Report — Part 0.1.2

**Original Database:** `ldr_travels` (Read-Only Audit)  
**Test Database:** `ldr_travels_test` (Isolated Migration & Rollback Verification)

## 1. Migration Comparison (`database/migrations/` vs `ldr_travels.migrations`)

| Migration File / Record | In `database/migrations/` | In `ldr_travels.migrations` | `php artisan migrate:status` |
|---|---|---|---|
| `0001_01_01_000000_create_users_table` | Yes | Batch `1` | `[1] Ran` |
| `0001_01_01_000001_create_cache_table` | Yes | Batch `1` | `[1] Ran` |
| `0001_01_01_000002_create_jobs_table` | Yes | Batch `1` | `[1] Ran` |
| `2026_12_08_064642_add_two_factor_columns_to_users_table` | Yes | Batch `1` | `[1] Ran` |
| `2026_12_08_064643_create_passkeys_table` | Yes | Batch `1` | `[1] Ran` |
| `2026_12_08_064720_create_permission_tables` | Yes | Batch `1` | `[1] Ran` |
| `2026_12_08_070000_create_email_otps_table` | Removed (OTP cleanup) | Batch `1` (retained untouched) | N/A (file removed; DB record preserved) |

- **Pending migrations:** `0`
- **Failed migrations:** `0`
- **Schema vs Migration Match:** Active tables in `ldr_travels` match all 6 migration definitions exactly (`InnoDB`, `utf8mb4_unicode_ci`, all expected FKs, unique keys, and indexes present).

## 2. Isolated Migration & Rollback Test (`ldr_travels_test`)

1. **Initial Migration (`php artisan migrate --env=testing`):**
   - All 6 active migrations executed cleanly on empty `ldr_travels_test` (0 SQL errors).
2. **Rollback Test (`php artisan migrate:rollback --step=1 --env=testing`):**
   - Rolled back `2026_12_08_064720_create_permission_tables` (`76.61ms DONE`); `migrate:status --env=testing` showed it `Pending`.
3. **Re-Migration (`php artisan migrate --env=testing`):**
   - Re-applied `2026_12_08_064720_create_permission_tables` (`305.44ms DONE`, Batch `2`).
