# Laravel Migration Specifications — Part 0.3.3

Translates the physical specification into concrete **Laravel `13.45` (`Illuminate\Database\Schema\Blueprint`)** implementation patterns, explicitly separating **MySQL `9.1.0` engine enforcement** from **Laravel application/service-layer validation**.

---

## 1. Laravel Blueprint Column Type Mapping

| Approved Physical Type | Laravel Blueprint Method | MySQL `9.1` Native Type | Usage & Consistency Rules |
|---|---|---|---|
| `BIGINT UNSIGNED AUTO_INCREMENT` (`PK`) | `$table->id();` | `bigint unsigned auto_increment primary key` | Mandatory PK on all `18` tables; compatible with existing `users.id`. |
| `BIGINT UNSIGNED` (`FK`) | `$table->foreignId('col')` or `$table->unsignedBigInteger('col')` | `bigint unsigned` | Use `$table->unsignedBigInteger(...)` when building multi-column composite FKs (`booking_seats`), or `$table->foreignId(...)->constrained(...)->restrictOnDelete()->cascadeOnUpdate()` for single FKs. |
| `VARCHAR(N)` | `$table->string('col', N)` | `varchar(N)` | Explicit lengths (`20`, `32`, `50`, `80`, `100`, `120`, `150`, `255`) preserve compact `utf8mb4` indexes. |
| `TEXT` | `$table->text('col')` | `text` | Used for `notes` and `routes_summary_snapshot` (`passenger_notes` excluded per `PDR-06`). Do not index `TEXT` columns directly without prefix lengths. |
| `DECIMAL(12,2)` / `(10,2)` / `(5,2)` | `$table->decimal('col', 12, 2)` etc. | `decimal(p, s)` | Fixed-point precision for currency (`12,2`), unit rates/fares (`10,2`), and `%` commission rates (`5,2`). Never `float`/`double`. |
| `SMALLINT UNSIGNED` / `INT UNSIGNED` / `TINYINT UNSIGNED` | `unsignedSmallInteger` / `unsignedInteger` / `unsignedTinyInteger` | Matching unsigned integers | Used for `number_of_seats`, `total_trips_count`, `total_seats_count`, `bedsheet_qty`, `daily_limit`, `quantity`. |
| `TINYINT(1)` | `$table->boolean('col')` | `tinyint(1)` | Used for `is_active`, `is_settled`, `is_negative_payable_flagged`. Default `true`/`false` (`1`/`0`). |
| `DATE` | `$table->date('col')` | `date` | Anchors `travel_date`, `issue_date`, `payment_date`, `expense_date`, `period_start_date`, `period_end_date` immune to timezone shifts. |
| `TIMESTAMP` | `$table->timestamps()` / `$table->timestamp('col')` | `timestamp` | Audit columns (`created_at`, `updated_at`, `settled_at`, `finalized_at`, `reopened_at`, `deleted_at`, `admin_confirmed_at`). |
| `ENUM(...)` | `$table->enum('col', [...])` | `enum(...)` | Approved closed sets (`booking_type`, `entry_type`, `payment_mode`, `upi_provider`, `collection_channel`, `status`, `period_type`, `workflow_status`, `settlement_status`). *Note: Altering ENUM values later requires a careful table modify statement in MySQL; keep application validation aligned with exact case-sensitive lowercase slugs.* |

---

## 2. Nullable, Default & Index Naming Standards

- **Defaults:** Explicit scalar defaults matching Part 0.3.2 (`->default(true)` on `is_active`, `->default(false)` on `is_settled`/`is_negative_payable_flagged`, `->default(0)` / `->default('0.00')` on voucher numeric counters before finalization, `->default('draft')`, `->default('not_settled')`, `->default('payment')`, `->default('unallocated')`, `->default(1)` on `quantity` and `daily_limit`).
- **Naming Convention:** Explicit deterministic index/constraint names prevent MySQL 64-character identifier truncation bugs on composite indexes:
  - Unique constraints: `uq_<table_short>_<scope>` (e.g., `uq_booking_seats_slot`, `uq_bookings_identity_scope`)
  - Foreign keys: `fk_<table_short>_<scope>` (e.g., `fk_booking_seats_parent_scope`)
  - Lookup/composite indexes: `idx_<table_short>_<columns>` (e.g., `idx_bookings_bus_date`, `idx_expenses_date_category`)

---

## 3. Critical Table Migration Implementation Rules

### 3.1 `bookings` & `booking_seats` — Composite Parent FK (`PDR-05`)
- **In `000110_create_bookings_table.php`:**
  - Define `$table->unique(['id', 'bus_id', 'travel_date', 'route_id'], 'uq_bookings_identity_scope');`
  - Enforce `$table->foreignId('bus_id')->constrained('buses')->restrictOnDelete()->cascadeOnUpdate();` (**`NOT NULL`** for all 3 booking types) and `$table->foreignId('owner_id')->nullable()->constrained('bus_owners')->restrictOnDelete()->cascadeOnUpdate();` (**strictly `NULL` for `other_office`**).
- **In `000112_create_booking_seats_table.php`:**
  - Declare `booking_id`, `bus_id`, `route_id` as `unsignedBigInteger` (NOT `NULL`), `travel_date` as `date` (NOT `NULL`), `seat_number` as `string(..., 20)` (NOT `NULL`).
  - Declare `idx_booking_seats_parent_scope` on `['booking_id', 'bus_id', 'travel_date', 'route_id']` **before** adding the FK so InnoDB has an exact leftmost-prefix index ready.
  - Declare `$table->foreign(['booking_id', 'bus_id', 'travel_date', 'route_id'], 'fk_booking_seats_parent_scope')->references(['id', 'bus_id', 'travel_date', 'route_id'])->on('bookings')->cascadeOnDelete()->cascadeOnUpdate();`
  - Declare `$table->unique(['bus_id', 'travel_date', 'route_id', 'seat_number'], 'uq_booking_seats_slot');`

### 3.2 `booking_payments` — Self-FKs & MySQL `CHECK` Constraints (`PDR-09`)
- **Column & FK Order inside `000113_create_booking_payments_table.php`:**
  1. Create table with `Schema::create('booking_payments', ...)` including `booking_id` (`constrained('bookings')->restrictOnDelete()->cascadeOnUpdate()`), `reversed_payment_id` (`unsignedBigInteger()->nullable()`), `replacement_for_reversal_id` (`unsignedBigInteger()->nullable()`), `root_payment_id` (`unsignedBigInteger()->nullable()`), unique constraints (`uq_booking_payments_ref`, `uq_bp_reversed_payment`, `uq_bp_replacement_for_reversal`), and composite index `idx_bp_root_payment(['root_payment_id', 'created_at'])`.
  2. Attach the `3` self-referencing FKs via `Schema::table('booking_payments', ...)`:
     - All `3` MUST use **`->restrictOnDelete()->restrictOnUpdate()`** (`NO CASCADE` / `NO SET NULL` — required by MySQL `9.1.0` so `CHECK` constraints do not trigger Error `3823`).
  3. Execute `DB::statement(...)` to add **`chk_bp_amount_nonzero`** and **`chk_bp_entry_semantics`** inside `if (DB::getDriverName() === 'mysql')` *(or SQLite-compatible check syntax — to verify against both `phpunit.xml` and `phpunit.mysql.xml` during Phase 1 implementation)*.

### 3.3 `customer_credits`, `owner_voucher_bookings` & `other_office_payments`
- **`customer_credits.source_booking_id`:** `$table->foreignId('source_booking_id')->nullable()->constrained('bookings')->nullOnDelete()->cascadeOnUpdate();` (`ON DELETE SET NULL` preserves unallocated credits independently if source booking deletes).
- **`owner_voucher_bookings.booking_id`:** `$table->foreignId('booking_id')->constrained('bookings')->restrictOnDelete()->cascadeOnUpdate();` (blocks deleting any booking linked to a voucher unless Admin reopens and detaches `draft`/`reopened` rows first).
- **`other_office_payments`:** Links ONLY to `other_offices.id` (`restrictOnDelete()->cascadeOnUpdate()`) and `users.id`; zero `booking_id` or `owner_id` columns, guaranteeing ledger isolation (`DEC-O01`).
- **`other_offices.is_settled`:** `$table->boolean('is_settled')->default(false)` serves purely as manual settlement status metadata, omitted from all monetary sums.

---

## 4. Database Engine vs Laravel Framework Enforcement Matrix

| Concern | Enforced by MySQL `9.1.0` (`InnoDB`) | Enforced by Laravel Application / Service Layer |
|---|---|---|
| **Seat Uniqueness (`DEC-B01`) & Parent Parity** | `uq_booking_seats_slot` + `fk_booking_seats_parent_scope` | Uppercase trimming (`strtoupper(trim($seat))`), friendly pre-check validation errors, multi-seat array count check (`count(seats) === number_of_seats`). |
| **`other_office` Isolation (`owner_id = NULL`)** | `owner_id` nullable FK; zero FKs on `other_office_payments` to `bus_owners` | Enforces `owner_id = null`, `owner_payable_before_supplies = 0`, `other_office_id !== null` when `booking_type === 'other_office'`. |
| **Payment Reversal Chains (`PDR-09`)** | `chk_bp_amount_nonzero`, `chk_bp_entry_semantics` (per-row), `uq_bp_reversed_payment`, `uq_bp_replacement_for_reversal`, `ON DELETE/UPDATE RESTRICT` | Single-`DB::transaction` `FOR UPDATE` cross-row checks (`booking_id` match across chain, `reversal.amount === -(superseded.amount)`, channel match, genuine `payment` root, `reopened` voucher state). |
| **Sequential Period Vouchers (`DEC-V02`)** | `uq_owner_vouchers_bus_period(bus_id, period_start_date, period_end_date)` | `"Already exists"` UI alert & non-blocking custom overlap advisory query (`ADR-DB-12`). |
| **Finalized Voucher Snapshot (`DEC-SP04` A)** | `owner_voucher_bookings.booking_id` `RESTRICT`; frozen columns on `owner_vouchers` | Live Owner Ledger queries live tables; voucher mutation endpoints block edits unless `workflow_status !== 'finalized'`. |
| **Daily Supply Caps (`₹400` / `₹150`)** | `uq_daily_bus_supplies_slot(bus_id, issue_date, supply_item_id)` | Validates `quantity === 1` (`supply_items.daily_limit`), copies `default_rate` at issue, flags negative Owner payable (`is_negative_payable_flagged`). |

---

## 5. Safe Rollback Order (`down()` Rules)

- Every migration `down()` drops self/child FKs cleanly (or calls `Schema::dropIfExists(...)` **strictly in exact reverse sequence `18` → `01`**).
- Never use `Schema::disableForeignKeyConstraints()` inside routine `down()` methods; rely on exact topological ordering (`18..01`). Rollback restrictions for populated production tables are defined in [DATABASE_ROLLBACK_AND_RECOVERY_STRATEGY.md](DATABASE_ROLLBACK_AND_RECOVERY_STRATEGY.md).
