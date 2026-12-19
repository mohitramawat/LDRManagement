# Phase 1 Master Report — Progress Since Phase 0 Closure

**Project:** Shri L.D. Ramawat Travels Management System (`ldr-travels`)  
**Scope:** Summary of Phase 1 work completed after Phase 0 closure  
**Date:** 2026-12-19  
**Current Milestone Completed:** **Database Foundation & Approved City Master** *(Application code — Models, Services, Controllers, Blade UI — has not started yet)*

---

## 1. Work Completed After Phase 0 Closure

### A. Final Phase 0 Decision Updates Applied (`PDR-02` & `PDR-06`)
- **`PDR-02` (`email_otps`):** Confirmed retaining the existing `email_otps` table and its migration record untouched.
- **`PDR-06` (`passenger_notes`):** Confirmed excluding `passenger_notes` from `bookings` and the application.

### B. Task 01 — `18` Approved Database Migrations + Approved `cities` Migration (`19` New Migrations Total)
Implemented cleanly in `database/migrations/` strictly in InnoDB topological order (`2026_12_19_000101` – `2026_12_19_000119`), keeping all `6` original Phase 0 migrations untouched:
- **Master Tables (`01`–`07`, `19`):** `bus_owners`, `routes` (`uq_routes_origin_dest`, `uq_routes_route_name`), `travel_agents`, `other_offices` (manual `is_settled` flag only), `supply_items`, `office_expense_categories`, `buses` (no fixed `route_id`), and **`cities`** (`uq_cities_name` case-insensitive unique on `utf8mb4_unicode_ci` per Business-Owner `APPROVED CITY MASTER LIST`).
- **Operational & Booking Tables (`08`–`12`):** `office_expenses`, `daily_bus_supplies` (`uq_daily_bus_supplies_slot`), `bookings` (`bus_id NOT NULL` across all `3` types, `owner_id NULL` for `other_office`, `uq_bookings_identity_scope`, **no `passenger_notes`**), `owner_vouchers` (`uq_owner_vouchers_bus_period`), and `booking_seats` (`fk_booking_seats_parent_scope` 4-column composite FK + `uq_booking_seats_slot`).
- **Settlement, Credit & Audit Tables (`13`–`18`):** `booking_payments` (`3` `RESTRICT/RESTRICT` self-FKs + MySQL `9.1.0` `CHECK` constraints `chk_bp_amount_nonzero` & `chk_bp_entry_semantics`), `customer_credits` (`source_booking_id ON DELETE SET NULL`), `owner_voucher_bookings` (`booking_id ON DELETE RESTRICT`), `owner_payments`, `other_office_payments` (isolated from Bus Owner tables), and non-financial `booking_deletion_logs` (`booking_reference`, `deleted_by`, `deleted_at` only).

### C. Idempotent Master / Catalog Seeders (`database/seeders/`)
Updated `DatabaseSeeder.php` to execute safely and idempotently alongside existing `RoleSeeder`:
1. **`SupplyItemSeeder`:** `bedsheet_set` (`₹400.00`), `water_bottle_kit` (`₹150.00`), `daily_limit = 1`.
2. **`OfficeExpenseCategorySeeder`:** Exact `8` approved expense categories.
3. **`CitySeeder`:** Exact **`52`** Business-Owner supplied locations (`PHALODI` … `AHMEDABAD`), deduplicated case-insensitively with trimmed whitespace while preserving original spelling.

### D. Verification & Live MySQL `9.1.0` Database State (`127.0.0.1:3308`)
- **Automated Integration Tests ([tests/MySQL/DatabaseFoundationSchemaTest.php](../../tests/MySQL/DatabaseFoundationSchemaTest.php)):**
  - `phpunit.mysql.xml` (`ldr_travels_test`): **`23 passed / 23 total (138 assertions)`** — verified all new tables, absent `passenger_notes`, idempotent seeders, `fk_booking_seats_parent_scope` composite FK, unique keys, `ON DELETE RESTRICT`/`SET NULL`, MySQL `9.1.0` `CHECK` constraints, and full reverse migration rollback.
  - `phpunit.xml` (SQLite): **`14 passed / 14 total (68 assertions)`**.
- **Main Development Database (`ldr_travels` — Authorized Additive Migrate + Seed, Zero `migrate:fresh`):**
  - **`35` tables total** (`16` original foundation tables + `18` Task 01 tables + `cities`), **`migrations = 26`**.
  - Seeded counts verified: `cities = 52`, `office_expense_categories = 8`, `supply_items = 2`, `roles = 3`.
  - Preserved untouched: `email_otps` (`0` rows), `sessions` (`6` rows), `users` (`0` rows), and `passenger_notes` absent.

---

## 2. Next Remaining Phase 1 Work (Not Started Yet)

- Implement Eloquent Models (`19` new models alongside `User.php`), backed Enums, DTOs (`OwnerVoucherPdfDto`), transactional Services (`BookingService`, `BookingPaymentService`, `DailyBusSupplyService`, `OwnerLedgerService`, `OwnerVoucherService`, `OtherOfficeLedgerService`, `OfficeExpenseService`, `DashboardAnalyticsService`), Policies, Controllers, Form Requests, Admin Blade/Alpine UI (including City Master & `From`/`To` City dropdowns), PDF export, and Admin user provisioning.
