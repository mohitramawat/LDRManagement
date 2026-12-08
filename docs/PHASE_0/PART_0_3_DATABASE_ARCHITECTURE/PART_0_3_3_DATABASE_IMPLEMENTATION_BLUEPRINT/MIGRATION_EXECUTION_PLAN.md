# Laravel Migration Execution Plan — Part 0.3.3

Defines the exact InnoDB topological execution order for all **`18` proposed new tables** building on the existing migrated **`users` / Fortify / Spatie Permission foundation** (`7` existing migration records in `ldr_travels`, preserving unused `email_otps` on safety hold).

> **Circular Dependency Verification:** Confirmed **zero multi-table circular FK dependencies** across all `18` proposed tables. The only same-table loop (`booking_payments` self-FKs `reversed_payment_id`, `replacement_for_reversal_id`, `root_payment_id`) resolves cleanly inside its own migration (`Order #13`) after columns exist.

---

## 1. Existing Prerequisite Foundation (Already Migrated in `ldr_travels`)

All `18` proposed migrations run **strictly after** existing `database/migrations/`:
- `0001_01_01_000000_create_users_table` (`users`, `password_reset_tokens`, `sessions`)
- `0001_01_01_000001_create_cache_table`, `0001_01_01_000002_create_jobs_table`
- `2026_12_08_064642_add_two_factor_columns_to_users_table`, `2026_12_08_064643_create_passkeys_table`
- `2026_12_08_064720_create_permission_tables` (`roles`, `permissions`, pivots — seeded with `Admin`, `Booking Staff`, `Accounts Staff`)
- *(Existing `email_otps` table & migration record retained untouched per Business-Owner final `PDR-02` confirmation — do not delete, clean up, or modify.)*

---

## 2. Topological Execution Sequence (`Order 01` – `18`)

Recommended filename pattern uses sequential sortable timestamps (`YYYY_MM_DD_000101`–`YYYY_MM_DD_000118`) so `php artisan migrate` always runs in exact parent-before-child InnoDB dependency order:

| Order | Recommended Migration Filename *(Prefix `YYYY_MM_DD_`)* | Table | Parent Dependencies | PK | Foreign Keys (`ON DELETE` / `ON UPDATE`) | Unique & Key Indexes | `CHECK` Constraints |
|---:|---|---|---|---|---|---|---|
| **01** | `000101_create_bus_owners_table.php` | `bus_owners` | None | `id` (`BIGINT UNSIGNED`) | None | `idx_bus_owners_active_name(is_active, name)` | None |
| **02** | `000102_create_routes_table.php` | `routes` | None | `id` (`BIGINT UNSIGNED`) | None | `uq_routes_route_name(route_name)`, `uq_routes_origin_dest(origin_city, destination_city)`, `idx_routes_active_name(is_active, route_name)` | None |
| **03** | `000103_create_travel_agents_table.php` | `travel_agents` | None | `id` (`BIGINT UNSIGNED`) | None | `idx_travel_agents_active_name(is_active, name)` | None |
| **04** | `000104_create_other_offices_table.php` | `other_offices` | None | `id` (`BIGINT UNSIGNED`) | None | `uq_other_offices_name(office_name)`, `idx_other_offices_settled_active(is_settled, is_active)` | None |
| **05** | `000105_create_supply_items_table.php` | `supply_items` | None | `id` (`BIGINT UNSIGNED`) | None | `uq_supply_items_code(code)` | None |
| **06** | `000106_create_office_expense_categories_table.php` | `office_expense_categories` | None | `id` (`BIGINT UNSIGNED`) | None | `uq_expense_categories_name(name)`, `uq_expense_categories_slug(slug)` | None |
| **07** | `000107_create_buses_table.php` | `buses` | `bus_owners` | `id` (`BIGINT UNSIGNED`) | `owner_id -> bus_owners.id` (`RESTRICT` / `CASCADE`) | `uq_buses_bus_number(bus_number)`, `idx_buses_owner_active(owner_id, is_active)` | None |
| **08** | `000108_create_office_expenses_table.php` | `office_expenses` | `office_expense_categories`, existing `users` | `id` (`BIGINT UNSIGNED`) | `category_id -> office_expense_categories.id` (`RESTRICT`/`CASCADE`); `created_by`, `updated_by -> users.id` (`RESTRICT`/`CASCADE`) | `idx_expenses_date_category(expense_date, category_id)` | None |
| **09** | `000109_create_daily_bus_supplies_table.php` | `daily_bus_supplies` | `buses`, `bus_owners`, `supply_items`, existing `users` | `id` (`BIGINT UNSIGNED`) | `bus_id -> buses.id`; `owner_id -> bus_owners.id`; `supply_item_id -> supply_items.id`; `issued_by`, `updated_by -> users.id` (all `RESTRICT`/`CASCADE`) | `uq_daily_bus_supplies_slot(bus_id, issue_date, supply_item_id)`, `idx_supplies_date_bus(issue_date, bus_id)`, `idx_supplies_owner_date(owner_id, issue_date)` | None |
| **10** | `000110_create_bookings_table.php` | `bookings` | `buses`, `routes`, `bus_owners` (null), `travel_agents` (null), `other_offices` (null), existing `users` | `id` (`BIGINT UNSIGNED`) | `bus_id -> buses.id`; `route_id -> routes.id`; `owner_id -> bus_owners.id`; `travel_agent_id -> travel_agents.id`; `other_office_id -> other_offices.id`; `created_by`, `updated_by -> users.id` (all `RESTRICT`/`CASCADE`) | `uq_bookings_reference(booking_reference)`, **`uq_bookings_identity_scope(id, bus_id, travel_date, route_id)`**, `idx_bookings_bus_date`, `idx_bookings_owner_date`, `idx_bookings_other_office_date`, `idx_bookings_type_date`, `idx_bookings_agent_date`, `idx_bookings_date_route`, `idx_bookings_customer_mobile` | None |
| **11** | `000111_create_owner_vouchers_table.php` | `owner_vouchers` | `buses`, `bus_owners`, existing `users` | `id` (`BIGINT UNSIGNED`) | `bus_id -> buses.id`; `owner_id -> bus_owners.id`; `finalized_by`, `reopened_by`, `created_by -> users.id` (all `RESTRICT`/`CASCADE`) | `uq_owner_vouchers_number(voucher_number)`, `uq_owner_vouchers_bus_period(bus_id, period_start_date, period_end_date)`, `idx_ov_owner_period`, `idx_ov_status_issue` | None |
| **12** | `000112_create_booking_seats_table.php` | `booking_seats` | `bookings` (requires `uq_bookings_identity_scope` from Order `10`) | `id` (`BIGINT UNSIGNED`) | **Composite FK `fk_booking_seats_parent_scope`:** `(booking_id, bus_id, travel_date, route_id) -> bookings(id, bus_id, travel_date, route_id)` (`CASCADE` / `CASCADE`) | `uq_booking_seats_slot(bus_id, travel_date, route_id, seat_number)`, `idx_booking_seats_parent_scope(booking_id, bus_id, travel_date, route_id)` | None |
| **13** | `000113_create_booking_payments_table.php` | `booking_payments` | `bookings`, self (`booking_payments`), existing `users` | `id` (`BIGINT UNSIGNED`) | `booking_id -> bookings.id` (`RESTRICT`/`CASCADE`); `reversed_payment_id`, `replacement_for_reversal_id`, `root_payment_id -> booking_payments.id` (**`RESTRICT` / `RESTRICT`**); `recorded_by`, `updated_by -> users.id` (`RESTRICT`/`CASCADE`) | `uq_booking_payments_ref(payment_reference)`, `uq_bp_reversed_payment(reversed_payment_id)`, `uq_bp_replacement_for_reversal(replacement_for_reversal_id)`, `idx_bp_booking_date`, `idx_bp_channel_date`, `idx_bp_root_payment` | **`chk_bp_amount_nonzero`**, **`chk_bp_entry_semantics`** |
| **14** | `000114_create_customer_credits_table.php` | `customer_credits` | `bookings`, existing `users` | `id` (`BIGINT UNSIGNED`) | `source_booking_id -> bookings.id` (**`SET NULL`** / `CASCADE`); `admin_confirmed_by -> users.id` (`RESTRICT`/`CASCADE`) | `uq_customer_credits_ref(credit_reference)`, `idx_credits_mobile_status(customer_mobile, status)`, `idx_credits_source_booking(source_booking_id)` | None |
| **15** | `000115_create_owner_voucher_bookings_table.php` | `owner_voucher_bookings` | `owner_vouchers`, `bookings` | `id` (`BIGINT UNSIGNED`) | `owner_voucher_id -> owner_vouchers.id` (`RESTRICT`/`CASCADE`); `booking_id -> bookings.id` (**`RESTRICT` / `CASCADE`**) | `uq_ovb_voucher_booking(owner_voucher_id, booking_id)`, `idx_ovb_booking(booking_id, owner_voucher_id)` | None |
| **16** | `000116_create_owner_payments_table.php` | `owner_payments` | `bus_owners`, `buses`, `owner_vouchers` (null), existing `users` | `id` (`BIGINT UNSIGNED`) | `owner_id -> bus_owners.id`; `bus_id -> buses.id`; `owner_voucher_id -> owner_vouchers.id`; `recorded_by -> users.id` (all `RESTRICT`/`CASCADE`) | `uq_owner_payments_ref(payment_reference)`, `idx_op_owner_bus_date(owner_id, bus_id, payment_date)`, `idx_op_voucher(owner_voucher_id, payment_date)` | None |
| **17** | `000117_create_other_office_payments_table.php` | `other_office_payments` | `other_offices`, existing `users` | `id` (`BIGINT UNSIGNED`) | `other_office_id -> other_offices.id`; `recorded_by -> users.id` (both `RESTRICT`/`CASCADE`) | `uq_other_office_payments_ref(payment_reference)`, `idx_oop_office_date(other_office_id, payment_date)` | None |
| **18** | `000118_create_booking_deletion_logs_table.php` | `booking_deletion_logs` | Existing `users` | `id` (`BIGINT UNSIGNED`) | `deleted_by -> users.id` (`RESTRICT`/`CASCADE`) | `idx_deletion_logs_date(deleted_at, deleted_by)`, `idx_deletion_logs_ref(booking_reference)` | None |

---

## 3. Exact Column Lists & Required Fields Per Order

All column definitions match [TABLE_SPECIFICATIONS.md](../PART_0_3_2_PHYSICAL_DATABASE_DESIGN/TABLE_SPECIFICATIONS.md) verbatim (summary verification below — zero added or altered fields):
- **Order `01` `bus_owners`:** `id`, `name`, `phone`, `alternate_phone`, `email`, `address`, `notes`, `is_active`, `created_at`, `updated_at`.
- **Order `02` `routes`:** `id`, `route_name`, `origin_city`, `destination_city`, `is_active`, `created_at`, `updated_at`.
- **Order `03` `travel_agents`:** `id`, `name`, `phone`, `email`, `notes`, `is_active`, `created_at`, `updated_at`.
- **Order `04` `other_offices`:** `id`, `office_name`, `contact_person`, `phone`, `notes`, `is_settled` (non-computational status indicator only), `settled_at`, `is_active`, `created_at`, `updated_at`.
- **Order `05` `supply_items`:** `id`, `code`, `name`, `default_rate` (`DECIMAL(10,2)`), `daily_limit` (`TINYINT UNSIGNED` default `1`), `is_active`, `created_at`, `updated_at`.
- **Order `06` `office_expense_categories`:** `id`, `name`, `slug`, `is_active`, `created_at`, `updated_at`.
- **Order `07` `buses`:** `id`, `owner_id`, `bus_number`, `is_active`, `notes`, `created_at`, `updated_at`. *(No `route_id`.)*
- **Order `08` `office_expenses`:** `id`, `expense_date`, `category_id`, `category_name_snapshot`, `description`, `amount`, `payment_mode`, `paid_to`, `receipt_path`, `notes`, `created_by`, `updated_by`, `created_at`, `updated_at`.
- **Order `09` `daily_bus_supplies`:** `id`, `issue_date`, `bus_id`, `owner_id`, `supply_item_id`, `bus_number_snapshot`, `owner_name_snapshot`, `supply_item_name_snapshot`, `quantity`, `applied_rate`, `total_amount`, `notes`, `issued_by`, `updated_by`, `created_at`, `updated_at`.
- **Order `10` `bookings`:** `id`, `booking_reference`, `booking_type`, `travel_date`, `bus_id` (`NOT NULL`), `route_id`, `owner_id` (`NULL` for `other_office`), `travel_agent_id`, `other_office_id`, `customer_name`, `customer_mobile`, `number_of_seats`, `seat_numbers_summary`, `fare_per_seat`, `total_fare`, `bus_number_snapshot`, `owner_name_snapshot`, `route_name_snapshot`, `agent_name_snapshot`, `other_office_name_snapshot`, `ldr_commission_rate/amount`, `agent_commission_rate/amount`, `other_office_share_rate/amount`, `owner_payable_before_supplies`, `created_by`, `updated_by`, `created_at`, `updated_at`. *(Excludes `passenger_notes` per final `PDR-06` decision.)*
- **Order `11` `owner_vouchers`:** `id`, `voucher_number`, `bus_id`, `owner_id`, `period_type`, `period_start_date`, `period_end_date`, `workflow_status`, `settlement_status`, `bus_number_snapshot`, `owner_name_snapshot`, `routes_summary_snapshot`, `total_trips_count`, `total_seats_count`, `gross_fare_total`, `ldr_commission_total`, `agent_commission_total`, `net_owner_payable`, `bedsheet_qty/deduction_total`, `water_bottle_qty/deduction_total`, `final_owner_payable`, `direct_owner_receipts_total`, `earlier_owner_payments_total`, `remaining_payable`, `is_negative_payable_flagged`, `issue_date`, `finalized_at`, `finalized_by`, `reopened_at`, `reopened_by`, `reopen_reason`, `created_by`, `notes`, `created_at`, `updated_at`.
- **Order `12` `booking_seats`:** `id`, `booking_id`, `bus_id`, `travel_date`, `route_id`, `seat_number`, `created_at`, `updated_at`.
- **Order `13` `booking_payments`:** `id`, `payment_reference`, `booking_id`, `entry_type`, `reversed_payment_id`, `replacement_for_reversal_id`, `root_payment_id`, `original_payment_reference_snapshot`, `payment_date`, `amount`, `payment_mode`, `upi_provider`, `collection_channel`, `transaction_reference`, `correction_reason`, `notes`, `recorded_by`, `updated_by`, `created_at`, `updated_at`.
- **Order `14` `customer_credits`:** `id`, `credit_reference`, `source_booking_id`, `source_booking_reference_snapshot`, `customer_name`, `customer_mobile`, `credit_date`, `credit_amount`, `payment_mode`, `upi_provider`, `collection_channel`, `transaction_reference`, `status`, `admin_confirmed_by`, `admin_confirmed_at`, `notes`, `created_at`, `updated_at`.
- **Order `15` `owner_voucher_bookings`:** `id`, `owner_voucher_id`, `booking_id`, `booking_reference_snapshot`, `travel_date_snapshot`, `route_id_snapshot`, `number_of_seats_snapshot`, `gross_fare_snapshot`, `ldr_commission_snapshot`, `agent_commission_snapshot`, `net_owner_payable_snapshot`, `created_at`, `updated_at`.
- **Order `16` `owner_payments`:** `id`, `payment_reference`, `owner_id`, `bus_id`, `owner_voucher_id`, `payment_date`, `amount`, `payment_mode`, `upi_provider`, `transaction_reference`, `bus_number_snapshot`, `owner_name_snapshot`, `notes`, `recorded_by`, `created_at`, `updated_at`.
- **Order `17` `other_office_payments`:** `id`, `payment_reference`, `other_office_id`, `payment_date`, `amount`, `payment_mode`, `upi_provider`, `transaction_reference`, `other_office_name_snapshot`, `notes`, `recorded_by`, `created_at`, `updated_at`.
- **Order `18` `booking_deletion_logs`:** `id`, `booking_reference`, `deleted_by`, `deleted_at`.

---

## 4. MySQL `9.1.0` Compatibility Considerations

1. **InnoDB `3072`-Byte Index Limit (`utf8mb4_unicode_ci`):** Every `VARCHAR` column takes `4 bytes/char` max index weight. Widest composite unique index is `uq_booking_seats_slot` (`bus_id` 8B + `travel_date` 3B + `route_id` 8B + `seat_number(20)` 80B = `99 bytes`), and `uq_routes_origin_dest` (`80 + 80 = 160 chars = 640 bytes`) — well under the `3072`-byte InnoDB cap.
2. **MySQL Error `3823` (`CHECK` Constraint + Referential Actions):** In MySQL `8.0.16+` and `9.1.0`, `CHECK` constraints fail DDL creation if any column inside the `CHECK` has `ON DELETE/UPDATE CASCADE` or `SET NULL`. Because all `3` self-FKs on `booking_payments` use `ON DELETE RESTRICT ON UPDATE RESTRICT`, both `chk_bp_amount_nonzero` and `chk_bp_entry_semantics` execute cleanly in MySQL `9.1.0`.
3. **Self-Referencing FK Ordering Inside `000113_create_booking_payments_table.php`:** Declare columns and indexes first inside `Schema::create('booking_payments', ...)`, then either append self-FKs at the end of `Schema::create` or inside an immediate `Schema::table('booking_payments', ...)` + `DB::statement` block in the same `up()` so InnoDB resolves the table header cleanly before adding self-FKs and `CHECK`s.
4. **Laravel Test Suite Compatibility (`phpunit.xml` SQLite vs `phpunit.mysql.xml` MySQL `9.1`):** Keep MySQL-raw `CHECK` DDL statements guarded by driver check (`if (DB::getDriverName() === 'mysql')`) or standard SQL `CHECK` syntax tested explicitly against `phpunit.mysql.xml` during implementation verification.
