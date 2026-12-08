# Database Rollback & Recovery Strategy — Part 0.3.3

---

## 1. Safe Migration Rollback Order (`18` → `01`)

Because child tables hold `ON DELETE RESTRICT` and `InnoDB` foreign keys referencing parent tables, rollbacks on an empty/pre-production schema **must drop tables strictly in reverse dependency order (`18` down to `01`)**:

| Rollback Step | Table Dropped (`down()`) | Cleared Dependent Children First? |
|---:|---|---|
| 1 | `booking_deletion_logs` (`000118`) | Leaf table (depends on `users`) |
| 2 | `other_office_payments` (`000117`) | Leaf table (depends on `other_offices`, `users`) |
| 3 | `owner_payments` (`000116`) | Leaf table (depends on `bus_owners`, `buses`, `owner_vouchers`, `users`) |
| 4 | `owner_voucher_bookings` (`000115`) | Cleared before `owner_vouchers` & `bookings` |
| 5 | `customer_credits` (`000114`) | Cleared before `bookings` |
| 6 | `booking_payments` (`000113`) | Drop self-FKs (`reversed_payment_id`, `replacement_for_reversal_id`, `root_payment_id`) before dropping table (or drop table cleanly after parent FKs drop); cleared before `bookings` |
| 7 | `booking_seats` (`000112`) | Drop composite FK `fk_booking_seats_parent_scope` & table before `bookings` |
| 8 | `owner_vouchers` (`000111`) | Cleared after `owner_voucher_bookings` & `owner_payments` |
| 9 | `bookings` (`000110`) | Cleared after `booking_seats`, `booking_payments`, `customer_credits`, `owner_voucher_bookings` |
| 10 | `daily_bus_supplies` (`000109`) | Cleared before `buses`, `bus_owners`, `supply_items` |
| 11 | `office_expenses` (`000108`) | Cleared before `office_expense_categories` |
| 12 | `buses` (`000107`) | Cleared after `bookings`, `owner_vouchers`, `owner_payments`, `daily_bus_supplies` |
| 13–18 | `office_expense_categories` (`000106`), `supply_items` (`000105`), `other_offices` (`000104`), `travel_agents` (`000103`), `routes` (`000102`), `bus_owners` (`000101`) | Leaf master tables cleared last *(existing `users`, `roles`, `permissions`, `email_otps` safety hold remain untouched)* |

---

## 2. CRITICAL Production Rollback Prohibitions

1. **NEVER Execute Destructive Rollbacks on Populated Financial Databases:**
   - Commands such as `php artisan migrate:rollback`, `php artisan migrate:reset`, `php artisan migrate:refresh`, `php artisan migrate:fresh`, or `php artisan db:wipe` are **STRICTLY PROHIBITED** against any database containing real operational/financial records (`bookings`, `booking_payments`, `customer_credits`, `owner_vouchers`, `owner_payments`, `other_office_payments`, `daily_bus_supplies`, `office_expenses`) without explicit business-owner written authorization and a verified pre-change backup.
   - Any post-launch schema fix **must** use forward additive migrations (`Schema::table(...)`), never rolling back populated financial tables.
2. **Legacy `email_otps` Preservation (`PDR-02`):** Rollbacks must never touch `email_otps` or pre-existing Part 0.1 auth/Spatie tables.

---

## 3. MySQL `9.1.0` Non-Transactional DDL & Partial Deployment Recovery

Unlike PostgreSQL, **MySQL `9.1.0` DDL statements (`CREATE TABLE`, `ALTER TABLE`, `DROP TABLE`) cause an implicit commit** and cannot roll back atomically inside a failed batch:
- **Failure Scenario:** If migration `#13` (`booking_payments`) fails mid-execution (for instance on a `CHECK` statement) after `#01`–`#12` succeeded:
  - Tables `#01`–`#12` exist in MySQL AND are recorded in `migrations`; table `#13` may exist partially without its `ALTER TABLE ... CHECK` if separated into a second statement!
- **Architectural Prevention & Recovery Protocol:**
  1. **Pre-Migration Mandatory Backup:** Before running any new migration batch against `ldr_travels` (port `3308`), take a full logical snapshot via `mysqldump --single-transaction --routines --triggers ldr_travels > backup_pre_phase1.sql` and verify dump readability.
  2. **Test Dry-Run on `ldr_travels_test` / Staging First:** Always validate the entire `01`–`18` up/down/seed pipeline against `ldr_travels_test` (`phpunit.mysql.xml`) before touching `ldr_travels`.
  3. **Partial Failure Recovery:**
     - On **empty fresh staging/pre-go-live DB:** Restore from pre-migration `mysqldump`, inspect the exact failed statement/migration (`migrations` table vs `SHOW TABLES`), fix the migration file, and re-run cleanly. (In `#13` `booking_payments`, prefer putting clean column/FK failures fixable by dropping partial table cleanly if unpopulated.)
     - On **populated production DB:** NEVER drop existing tables to "clean up" — restore from the verified pre-deployment `mysqldump` snapshot into a clean recovery state before retrying forward migrations.

---

## 4. Seeder Rerun Safety

- Initial catalog seeders (`RoleSeeder`, `SupplyItemSeeder`, `OfficeExpenseCategorySeeder`) use idempotent `firstOrCreate` keyed by `name`/`guard_name`, `code`, and `slug`.
- Re-running `php artisan db:seed` after partial failure or routine deployment safely inserts only missing catalog items and leaves existing business masters, rates (`₹400`/`₹150` if customized later), and Admin user rows completely intact.
