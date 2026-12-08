# Physical Table Specifications & Column Mapping — Part 0.3.2

**Target RDBMS:** MySQL `9.1.0` | **Engine:** `InnoDB` | **Charset / Collation:** `utf8mb4` / `utf8mb4_unicode_ci`

### Global Column & Type Standards
- **Primary Keys (`id`):** `BIGINT UNSIGNED NOT NULL AUTO_INCREMENT` (immutable internal surrogate IDs).
- **Monetary Currency Columns (`₹`):** `DECIMAL(12,2)` (supports up to `9,999,999,999.99` with exact decimal precision; `DECIMAL(10,2)` for unit rates/fares per seat). Never `FLOAT`/`DOUBLE`.
- **Commission Rates (`%`):** `DECIMAL(5,2)` (exact `0.00` to `100.00`).
- **Operational Dates vs Audit Timestamps:** `DATE` for `travel_date`, `issue_date`, `payment_date`, `expense_date`, `period_start_date`, `period_end_date`; `TIMESTAMP` for `created_at`, `updated_at`, `deleted_at`, `finalized_at`, `reopened_at`.

---

## 1. Existing Authentication & Governance Foundation (Untouched)

- **`users`** *(existing migrated table — referenced via `FK` by operational tables below)*: `id` (`BIGINT UNSIGNED` PK), `name`, `email` (UNIQUE), `password`, `two_factor_*`, `remember_token`, `created_at`, `updated_at`.
- **Spatie Permission Tables (`roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`)**: Existing in MySQL; seeded with `Admin`, `Booking Staff`, `Accounts Staff`. Active runtime scope uses single **`Admin`** (`DEC-U01`).
- **Retained Legacy Table (`PDR-02` Final Decision):** `email_otps` and its migration record remain **explicitly retained untouched** per Business-Owner final decision (do not delete, clean up, or modify).

---

## 2. Master Data Tables (`5` Proposed Tables)

### 2.1 `bus_owners`
Stores Bus Owner master profiles (`DEC-S03`: all Owner ledgers start at `₹0` at initial go-live).

| Column Name | Data Type | Nullable | Default | Key | Description | Snapshot | Validation |
|---|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PK` | Stable internal owner ID | No | System-generated |
| `name` | `VARCHAR(120)` | NO | — | `INDEX` | Bus Owner full/company name | No | Required, non-empty |
| `phone` | `VARCHAR(20)` | YES | `NULL` | — | Primary contact number | No | Valid phone format when provided |
| `alternate_phone` | `VARCHAR(20)` | YES | `NULL` | — | Secondary contact number | No | Optional |
| `email` | `VARCHAR(150)` | YES | `NULL` | — | Owner email address | No | Valid email format when provided |
| `address` | `VARCHAR(255)` | YES | `NULL` | — | Owner correspondence address | No | Optional |
| `notes` | `TEXT` | YES | `NULL` | — | Internal notes | No | Optional |
| `is_active` | `TINYINT(1)` | NO | `1` | `INDEX` | Active/inactive master status | No | Boolean (`0`/`1`) |
| `created_at` | `TIMESTAMP` | YES | `NULL` | — | Record creation timestamp | No | Laravel timestamp |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | — | Record update timestamp | No | Laravel timestamp |

### 2.2 `buses`
Central vehicle master anchored by editable `bus_number` and stable `id` (`DEC-R01`, `DEC-R02`, `DEC-R03`). No permanently fixed route FK.

| Column Name | Data Type | Nullable | Default | Key | Description | Snapshot | Validation |
|---|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PK` | Immutable internal bus ID | No | System-generated |
| `owner_id` | `BIGINT UNSIGNED` | NO | — | `FK`, `INDEX` | Current Bus Owner (`bus_owners.id`) | No | Must exist in `bus_owners`; editable on ownership transfer |
| `bus_number` | `VARCHAR(50)` | NO | — | `UNIQUE` | Primary registration/bus identifier | No | Required, unique; Admin editable (`DEC-R03`) |
| `is_active` | `TINYINT(1)` | NO | `1` | `INDEX` | Active/inactive operational status | No | Boolean (`0`/`1`) |
| `notes` | `TEXT` | YES | `NULL` | — | Vehicle operational notes | No | Optional |
| `created_at` | `TIMESTAMP` | YES | `NULL` | — | Record creation timestamp | No | Laravel timestamp |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | — | Record update timestamp | No | Laravel timestamp |

### 2.3 `routes`
Directional route master (opposite directions stored as distinct rows, e.g., `Jodhpur – Jaipur` vs `Jaipur – Jodhpur`). Under `utf8mb4_unicode_ci`, both `UNIQUE(route_name)` and `UNIQUE(origin_city, destination_city)` are case-insensitive (`'Jodhpur'` collides with `'jodhpur'`), while opposite pairs (`origin_city <-> destination_city`) remain allowed; application normalization should trim whitespace and standardize separator dashes before persistence.

| Column Name | Data Type | Nullable | Default | Key | Description | Snapshot | Validation |
|---|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PK` | Stable internal route ID | No | System-generated |
| `route_name` | `VARCHAR(150)` | NO | — | `UNIQUE` | Display directional route label | No | Required, unique |
| `origin_city` | `VARCHAR(80)` | NO | — | `UNIQUE(origin_city, destination_city)` | Departure city | No | Required; `origin_city != destination_city` |
| `destination_city` | `VARCHAR(80)` | NO | — | `UNIQUE(origin_city, destination_city)` | Arrival city | No | Required; directional pair unique |
| `is_active` | `TINYINT(1)` | NO | `1` | `INDEX` | Active/inactive route status | No | Boolean (`0`/`1`) |
| `created_at` | `TIMESTAMP` | YES | `NULL` | — | Record creation timestamp | No | Laravel timestamp |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | — | Record update timestamp | No | Laravel timestamp |

### 2.4 `travel_agents`
Travel Agent master for `Agent` booking dropdown + quick add. Standard `5% LDR + 10% Agent` applies initially (`DEC-C01`).

| Column Name | Data Type | Nullable | Default | Key | Description | Snapshot | Validation |
|---|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PK` | Stable internal agent ID | No | System-generated |
| `name` | `VARCHAR(120)` | NO | — | `INDEX` | Agent / agency name | No | Required, non-empty |
| `phone` | `VARCHAR(20)` | YES | `NULL` | — | Agent contact phone | No | Optional |
| `email` | `VARCHAR(150)` | YES | `NULL` | — | Agent email address | No | Optional valid email |
| `notes` | `TEXT` | YES | `NULL` | — | Internal agent notes | No | Optional |
| `is_active` | `TINYINT(1)` | NO | `1` | `INDEX` | Active/inactive agent status | No | Boolean (`0`/`1`) |
| `created_at` | `TIMESTAMP` | YES | `NULL` | — | Record creation timestamp | No | Laravel timestamp |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | — | Record update timestamp | No | Laravel timestamp |

### 2.5 `other_offices`
External travel office master (e.g., Jain Travels) with manual `Settled / Cleared` toggle (`DEC-O01` isolated ledger).

| Column Name | Data Type | Nullable | Default | Key | Description | Snapshot | Validation |
|---|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PK` | Stable internal external office ID | No | System-generated |
| `office_name` | `VARCHAR(150)` | NO | — | `UNIQUE` | External travel office name | No | Required, unique |
| `contact_person` | `VARCHAR(120)` | YES | `NULL` | — | Partner contact name | No | Optional |
| `phone` | `VARCHAR(20)` | YES | `NULL` | — | Partner contact number | No | Optional |
| `notes` | `TEXT` | YES | `NULL` | — | Office ledger notes | No | Optional |
| `is_settled` | `TINYINT(1)` | NO | `0` | `INDEX` | Independent manual `Settled / Cleared` status indicator only | No | Toggled manually by Admin; **never affects payable, paid, remaining, or credit calculations** |
| `settled_at` | `TIMESTAMP` | YES | `NULL` | — | Timestamp when status indicator was marked settled | No | Populated when `is_settled = 1` (status indicator only) |
| `is_active` | `TINYINT(1)` | NO | `1` | `INDEX` | Active/inactive office status | No | Boolean (`0`/`1`) |
| `created_at` | `TIMESTAMP` | YES | `NULL` | — | Record creation timestamp | No | Laravel timestamp |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | — | Record update timestamp | No | Laravel timestamp |

---

## 3. Booking, Seats & Financial Snapshot Tables (`2` Proposed Tables)

### 3.1 `bookings`
Unified booking record supporting `direct_office`, `agent`, and `other_office`, inline mandatory customer fields (`DEC-B02`, `DEC-B03`), multi-seat totals, and transaction-time snapshots. Includes composite candidate key **`UNIQUE(id, bus_id, travel_date, route_id)`** (`uq_bookings_identity_scope`) to support InnoDB composite FK enforcement from `booking_seats`. Admin-only edits and physical permanent deletion (`DEC-B04`–`DEC-B06`).

| Column Name | Data Type | Nullable | Default | Key | Description | Snapshot | Validation |
|---|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PK` | Internal booking ID | No | System-generated |
| `booking_reference` | `VARCHAR(32)` | NO | — | `UNIQUE` | Human-readable booking code (retained in `DEC-B05-log`) | **Yes** | Server-generated unique reference |
| `booking_type` | `ENUM('direct_office','agent','other_office')` | NO | — | `INDEX` | Booking classification | **Yes** | Determines commission & ledger routing |
| `travel_date` | `DATE` | NO | — | `INDEX` | Scheduled date of journey | No | Required valid calendar date |
| `bus_id` | `BIGINT UNSIGNED` | NO | — | `FK`, `INDEX` | Selected bus from LDR Bus Master (`buses.id`) | No | **Mandatory (`NOT NULL`) across ALL booking types (`direct_office`, `agent`, `other_office`)**; independent of route (`DEC-R01`) |
| `route_id` | `BIGINT UNSIGNED` | NO | — | `FK`, `INDEX` | Selected directional route (`routes.id`) | No | Required across all booking types; independent of bus |
| `owner_id` | `BIGINT UNSIGNED` | YES | `NULL` | `FK`, `INDEX` | Bus Owner at booking time (`direct_office`/`agent` ONLY; **strictly `NULL` for `other_office`**) | **Yes** | `NOT NULL` iff `booking_type != 'other_office'`; MUST remain `NULL` when `booking_type = 'other_office'` |
| `travel_agent_id` | `BIGINT UNSIGNED` | YES | `NULL` | `FK`, `INDEX` | Travel Agent (`travel_agents.id`, `agent` ONLY) | No | `NOT NULL` iff `booking_type = 'agent'` |
| `other_office_id` | `BIGINT UNSIGNED` | YES | `NULL` | `FK`, `INDEX` | External office (`other_offices.id`, `other_office` ONLY) | No | `NOT NULL` iff `booking_type = 'other_office'` |
| `customer_name` | `VARCHAR(120)` | NO | — | `INDEX` | Mandatory passenger/customer name | **Yes** | Required (`DEC-B02`, `DEC-B03`) |
| `customer_mobile` | `VARCHAR(20)` | NO | — | `INDEX` | Mandatory customer phone number | **Yes** | Required (`DEC-B02`, `DEC-B03`) |
| `number_of_seats` | `SMALLINT UNSIGNED` | NO | — | — | Count of seats (`>= 1`, equals child `booking_seats` count) | **Yes** | Integer `>= 1` *(Note: `passenger_notes` excluded per final `PDR-06` decision)* |
| `seat_numbers_summary` | `VARCHAR(255)` | NO | — | — | Comma-separated display of seats (e.g., `S1, S2`) | **Yes** | Synced with `booking_seats` inside transaction |
| `fare_per_seat` | `DECIMAL(10,2)` | NO | — | — | Price per seat (`₹`) | **Yes** | Numeric `> 0` |
| `total_fare` | `DECIMAL(12,2)` | NO | — | — | Total booking fare (`number_of_seats * fare_per_seat`) | **Yes** | Server-verified exact product |
| `bus_number_snapshot` | `VARCHAR(50)` | NO | — | — | `Bus Number` at booking time (`DEC-R03`) across all booking types | **Yes** | Copied from `buses.bus_number` |
| `owner_name_snapshot` | `VARCHAR(120)` | YES | `NULL` | — | `Owner Name` at booking time (**`NULL` for `other_office`**) | **Yes** | Copied from `bus_owners.name` (`direct_office`/`agent` ONLY) |
| `route_name_snapshot` | `VARCHAR(150)` | NO | — | — | `Route Name` at booking time | **Yes** | Copied from `routes.route_name` |
| `agent_name_snapshot` | `VARCHAR(120)` | YES | `NULL` | — | `Agent Name` at booking time (`agent` only) | **Yes** | Copied from `travel_agents.name` |
| `other_office_name_snapshot` | `VARCHAR(150)` | YES | `NULL` | — | `Other Office Name` at booking time (`other_office` only) | **Yes** | Copied from `other_offices.office_name` |
| `ldr_commission_rate` | `DECIMAL(5,2)` | NO | — | — | LDR % (`10.00` direct/other_office, `5.00` agent) | **Yes** | Standard active rate (`DEC-C01`) |
| `ldr_commission_amount` | `DECIMAL(12,2)` | NO | — | — | `total_fare * ldr_commission_rate / 100` | **Yes** | Calculated on full `total_fare` |
| `agent_commission_rate` | `DECIMAL(5,2)` | NO | `0.00` | — | Agent % (`10.00` agent, `0.00` others) | **Yes** | Standard active rate |
| `agent_commission_amount` | `DECIMAL(12,2)` | NO | `0.00` | — | `total_fare * agent_commission_rate / 100` | **Yes** | Excluded from LDR Office income |
| `other_office_share_rate` | `DECIMAL(5,2)` | NO | `0.00` | — | Other Office % (`90.00` other_office, `0.00` others) | **Yes** | Standard active rate |
| `other_office_share_amount` | `DECIMAL(12,2)` | NO | `0.00` | — | `total_fare * other_office_share_rate / 100` | **Yes** | Enters Other Office Ledger ONLY |
| `owner_payable_before_supplies` | `DECIMAL(12,2)` | NO | `0.00` | — | `total_fare - ldr_commission_amount - agent_commission_amount` (`0.00` if `other_office`) | **Yes** | Bus Owner entitlement pre-supplies |
| `created_by` | `BIGINT UNSIGNED` | NO | — | `FK` | Admin user who entered booking (`users.id`) | No | Authenticated Admin ID |
| `updated_by` | `BIGINT UNSIGNED` | YES | `NULL` | `FK` | Admin user who last edited (`users.id`) | No | Null until edited |
| `created_at` | `TIMESTAMP` | YES | `NULL` | `INDEX` | Booking creation timestamp | No | Laravel timestamp |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | — | Booking update timestamp | No | Laravel timestamp |

### 3.2 `booking_seats`
Per-seat child records guaranteeing BOTH parent Booking consistency via 4-column InnoDB composite FK **`(booking_id, bus_id, travel_date, route_id) -> bookings(id, bus_id, travel_date, route_id)`** (`ON DELETE CASCADE`, `ON UPDATE CASCADE`) AND seat uniqueness via **`UNIQUE(bus_id, travel_date, route_id, seat_number)`** (`DEC-B01`). Removed physically on permanent booking deletion (`DEC-B05`).

| Column Name | Data Type | Nullable | Default | Key | Description | Snapshot | Validation |
|---|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PK` | Seat allocation row ID | No | System-generated |
| `booking_id` | `BIGINT UNSIGNED` | NO | — | `COMPOSITE_FK`, `INDEX` | Parent booking (`bookings.id`) | No | Part 1 of `fk_booking_seats_parent_scope` |
| `bus_id` | `BIGINT UNSIGNED` | NO | — | `COMPOSITE_FK`, `UNIQUE_PART` | Matches `bookings.bus_id` via composite FK | No | Part 2 of `fk_booking_seats_parent_scope` & `uq_booking_seats_slot` |
| `travel_date` | `DATE` | NO | — | `COMPOSITE_FK`, `UNIQUE_PART` | Matches `bookings.travel_date` via composite FK | No | Part 3 of `fk_booking_seats_parent_scope` & `uq_booking_seats_slot` |
| `route_id` | `BIGINT UNSIGNED` | NO | — | `COMPOSITE_FK`, `UNIQUE_PART` | Matches `bookings.route_id` via composite FK | No | Part 4 of `fk_booking_seats_parent_scope` & `uq_booking_seats_slot` |
| `seat_number` | `VARCHAR(20)` | NO | — | `UNIQUE_PART` | Normalized uppercase seat identifier (e.g., `S1`, `12`) | No | Required; `UNIQUE(bus_id, travel_date, route_id, seat_number)` across all booking types |
| `created_at` | `TIMESTAMP` | YES | `NULL` | — | Creation timestamp | No | Laravel timestamp |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | — | Update timestamp | No | Laravel timestamp |

---

## 4. Customer Payment & Customer Credit Tables (`2` Proposed Tables)

### 4.1 `booking_payments`
Installment payment transactions (`1 payment = 1 booking` only per `DEC-P04`). Supports direct edits pre-finalization (`DEC-P02`) and traceable contra reversals/replacements post-finalization (`DEC-P06`).

| Column Name | Data Type | Nullable | Default | Key | Description | Snapshot | Validation |
|---|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PK` | Payment transaction ID | No | System-generated |
| `payment_reference` | `VARCHAR(32)` | NO | — | `UNIQUE` | Unique payment code (e.g., `PAY-20261208-0001`) | **Yes** | Server-generated unique |
| `booking_id` | `BIGINT UNSIGNED` | NO | — | `FK`, `INDEX` | Single parent booking (`bookings.id`) | No | Strict 1-booking link (`DEC-P04`) |
| `entry_type` | `ENUM('payment','reversal','replacement')` | NO | `'payment'` | `INDEX` | Distinguishes original receipts from post-finalization contra reversal & replacement entries | No | `DEC-P06`: governed by MySQL `CHECK` (`chk_bp_entry_semantics`) |
| `reversed_payment_id` | `BIGINT UNSIGNED` | YES | `NULL` | `FK`, `UNIQUE` | Self-FK populated **ONLY on `reversal`** rows, pointing to the exact superseded positive entry (`payment` or `replacement`) | No | `NOT NULL` iff `entry_type = 'reversal'`; `UNIQUE` prevents reversing same entry twice |
| `replacement_for_reversal_id` | `BIGINT UNSIGNED` | YES | `NULL` | `FK`, `UNIQUE` | Self-FK populated **ONLY on `replacement`** rows, pointing to its paired `reversal` row (`1:1` pairing) | No | `NOT NULL` iff `entry_type = 'replacement'`; multi-replacement split beyond `DEC-P06` is `PENDING BUSINESS-OWNER APPROVAL` |
| `root_payment_id` | `BIGINT UNSIGNED` | YES | `NULL` | `FK`, `INDEX` | Self-FK populated on every `reversal` & `replacement`, pointing directly to the root original `entry_type = 'payment'` row | No | `NOT NULL` iff `entry_type != 'payment'`; enables O(1) full-chain queries |
| `original_payment_reference_snapshot` | `VARCHAR(32)` | YES | `NULL` | — | Preserved root original `payment_reference` string (`NULL` on initial `payment`) | **Yes** | `NOT NULL` iff `entry_type != 'payment'` |
| `payment_date` | `DATE` | NO | — | `INDEX` | Accounting receipt date | No | Required |
| `amount` | `DECIMAL(12,2)` | NO | — | — | Amount (`> 0` for `payment`/`replacement`; `< 0` contra `-(superseded.amount)` for `reversal`) | **Yes** | Non-zero; sign enforced by MySQL `CHECK` |
| `payment_mode` | `ENUM('cash','upi','bank_transfer','card','other')` | NO | — | `INDEX` | Supported payment instrument | No | Required enum value |
| `upi_provider` | `ENUM('gpay','phonepe','paytm','other')` | YES | `NULL` | — | UPI app subtype metadata | No | Allowed only when `payment_mode = 'upi'` |
| `collection_channel` | `ENUM('office_agency','direct_owner_driver')` | NO | — | `INDEX` | Separates Office Cash from Direct Owner receipts (`reversal` matches superseded channel) | No | Mandatory; prevents double-counting |
| `transaction_reference` | `VARCHAR(100)` | YES | `NULL` | — | External UPI/bank/cheque reference | No | Optional |
| `correction_reason` | `VARCHAR(255)` | YES | `NULL` | — | Mandatory Admin reason on `reversal` and `replacement` | No | `NOT NULL` iff `entry_type != 'payment'` |
| `notes` | `TEXT` | YES | `NULL` | — | Payment notes | No | Optional |
| `recorded_by` | `BIGINT UNSIGNED` | NO | — | `FK` | Admin user who recorded entry (`users.id`) | No | Required |
| `updated_by` | `BIGINT UNSIGNED` | YES | `NULL` | `FK` | Admin user on pre-finalization edit (`users.id`) | No | Nullable |
| `created_at` | `TIMESTAMP` | YES | `NULL` | — | Creation timestamp | No | Laravel timestamp |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | — | Update timestamp | No | Laravel timestamp |

**MySQL `9.1.0` `CHECK` Constraints on `booking_payments`** *(compatible ONLY because all `3` self-FKs use `ON DELETE RESTRICT ON UPDATE RESTRICT`, avoiding MySQL Error `3823`)*:
```sql
CONSTRAINT chk_bp_amount_nonzero CHECK (amount <> 0.00),
CONSTRAINT chk_bp_entry_semantics CHECK (
  (entry_type = 'payment'
    AND amount > 0.00
    AND reversed_payment_id IS NULL
    AND replacement_for_reversal_id IS NULL
    AND root_payment_id IS NULL
    AND original_payment_reference_snapshot IS NULL)
  OR
  (entry_type = 'reversal'
    AND amount < 0.00
    AND reversed_payment_id IS NOT NULL
    AND replacement_for_reversal_id IS NULL
    AND root_payment_id IS NOT NULL
    AND original_payment_reference_snapshot IS NOT NULL
    AND correction_reason IS NOT NULL)
  OR
  (entry_type = 'replacement'
    AND amount > 0.00
    AND reversed_payment_id IS NULL
    AND replacement_for_reversal_id IS NOT NULL
    AND root_payment_id IS NOT NULL
    AND original_payment_reference_snapshot IS NOT NULL
    AND correction_reason IS NOT NULL)
)
```
*(Note: Because SQL `CHECK` expressions operate per-row, cross-row invariants—matching `booking_id` across the chain, `reversal.amount = -(superseded.amount)`, matching `collection_channel`, `root_payment_id` referencing `entry_type = 'payment'`, and `replacement` referencing its paired `reversal`—are enforced atomically by application/service-layer validation inside a single `DB::transaction(...)` per [FINANCIAL_SNAPSHOT_AND_SOURCE_OF_TRUTH.md](FINANCIAL_SNAPSHOT_AND_SOURCE_OF_TRUTH.md) §3.2.)*

### 4.2 `customer_credits`
Separate unallocated Customer Credit records created only after Admin confirms an overpayment (`DEC-P05`). Never auto-allocated to other bookings and requires no reusable Customer Master (`DEC-B02`).

| Column Name | Data Type | Nullable | Default | Key | Description | Snapshot | Validation |
|---|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PK` | Customer credit record ID | No | System-generated |
| `credit_reference` | `VARCHAR(32)` | NO | — | `UNIQUE` | Unique credit tracking code | **Yes** | Server-generated unique |
| `source_booking_id` | `BIGINT UNSIGNED` | YES | `NULL` | `FK`, `INDEX` | Originating booking (`bookings.id`; `SET NULL` if deleted) | No | Present at creation |
| `source_booking_reference_snapshot` | `VARCHAR(32)` | NO | — | `INDEX` | Preserved originating `booking_reference` | **Yes** | Required even if booking is deleted |
| `customer_name` | `VARCHAR(120)` | NO | — | `INDEX` | Customer name snapshot | **Yes** | Copied from source booking |
| `customer_mobile` | `VARCHAR(20)` | NO | — | `INDEX` | Customer mobile snapshot | **Yes** | Copied from source booking |
| `credit_date` | `DATE` | NO | — | `INDEX` | Date excess recorded | No | Required |
| `credit_amount` | `DECIMAL(12,2)` | NO | — | — | Excess over Remaining Outstanding | **Yes** | Strictly `> 0` |
| `payment_mode` | `ENUM('cash','upi','bank_transfer','card','other')` | NO | — | — | Mode of excess collection | No | Required |
| `upi_provider` | `ENUM('gpay','phonepe','paytm','other')` | YES | `NULL` | — | UPI app metadata when `upi` | No | Optional |
| `collection_channel` | `ENUM('office_agency','direct_owner_driver')` | NO | — | — | Channel receiving excess | No | Required |
| `transaction_reference` | `VARCHAR(100)` | YES | `NULL` | — | Bank/UPI reference | No | Optional |
| `status` | `ENUM('unallocated','resolved')` | NO | `'unallocated'` | `INDEX` | Remains unallocated until Admin resolves manually | No | Never auto-allocated (`DEC-P05`) |
| `admin_confirmed_by` | `BIGINT UNSIGNED` | NO | — | `FK` | Admin confirming excess credit (`users.id`) | No | Mandatory Admin confirmation |
| `admin_confirmed_at` | `TIMESTAMP` | NO | — | — | Timestamp of Admin confirmation | No | Required |
| `notes` | `TEXT` | YES | `NULL` | — | Credit notes | No | Optional |
| `created_at` | `TIMESTAMP` | YES | `NULL` | — | Creation timestamp | No | Laravel timestamp |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | — | Update timestamp | No | Laravel timestamp |

---

## 5. Bus Owner Accounting & Voucher Tables (`3` Proposed Tables)

### 5.1 `owner_vouchers`
Per-bus settlement voucher (`DEC-V01` single bus initially) storing frozen period snapshots when **`finalized`** (`DEC-SP04` Option A) and excluding LDR commissions from Owner PDF projections.

| Column Name | Data Type | Nullable | Default | Key | Description | Snapshot | Validation |
|---|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PK` | Owner voucher ID | No | System-generated |
| `voucher_number` | `VARCHAR(32)` | NO | — | `UNIQUE` | Printed Owner PDF voucher number | **Yes** | Server-generated unique |
| `bus_id` | `BIGINT UNSIGNED` | NO | — | `FK`, `UNIQUE_PART` | Single target Bus (`buses.id`) | No | Per-bus initially (`DEC-V01`) |
| `owner_id` | `BIGINT UNSIGNED` | NO | — | `FK`, `INDEX` | Target Owner at voucher time (`bus_owners.id`) | **Yes** | Resolved from `buses.owner_id` |
| `period_type` | `ENUM('last_7_days','last_10_days','one_month','custom')` | NO | — | — | Period selector option | No | Required enum |
| `period_start_date` | `DATE` | NO | — | `UNIQUE_PART` | Voucher period start (inclusive) | No | `<= period_end_date` |
| `period_end_date` | `DATE` | NO | — | `UNIQUE_PART` | Voucher period end (inclusive) | No | `UNIQUE(bus_id, period_start_date, period_end_date)` (`DEC-V02`) |
| `workflow_status` | `ENUM('draft','finalized','reopened')` | NO | `'draft'` | `INDEX` | Lock & snapshot state machine (`DEC-S05`, `DEC-SP04`) | No | Only Admin transitions `finalized -> reopened` |
| `settlement_status` | `ENUM('not_settled','settled')` | NO | `'not_settled'` | `INDEX` | Financial settlement state | No | Independent of `workflow_status` |
| `bus_number_snapshot` | `VARCHAR(50)` | NO | — | — | Frozen Bus Number (`DEC-R03`) | **Yes** | Shown on PDF |
| `owner_name_snapshot` | `VARCHAR(120)` | NO | — | — | Frozen Owner Name (`DEC-R02`) | **Yes** | Shown on PDF |
| `routes_summary_snapshot` | `TEXT` | YES | `NULL` | — | Distinct operated routes from included bookings | **Yes** | Supporting PDF metadata |
| `total_trips_count` | `INT UNSIGNED` | NO | `0` | — | Distinct `(bus_id + travel_date + route_id)` count (`DEC-V03`) | **Yes** | Exact integer aggregate |
| `total_seats_count` | `INT UNSIGNED` | NO | `0` | — | `SUM(number_of_seats)` (`DEC-V03`) | **Yes** | Exact integer aggregate |
| `gross_fare_total` | `DECIMAL(12,2)` | NO | `0.00` | — | Internal gross fare sum *(hidden from Owner PDF)* | **Yes** | Internal Admin view only |
| `ldr_commission_total` | `DECIMAL(12,2)` | NO | `0.00` | — | Internal LDR commission sum *(STRICTLY excluded from Owner PDF)* | **Yes** | Never exposed to external PDF DTO |
| `agent_commission_total` | `DECIMAL(12,2)` | NO | `0.00` | — | Internal Agent 10% sum *(hidden from Owner PDF)* | **Yes** | Internal Admin view only |
| `net_owner_payable` | `DECIMAL(12,2)` | NO | `0.00` | — | Net Owner Payable before supplies | **Yes** | Shown on Owner PDF |
| `bedsheet_qty` | `INT UNSIGNED` | NO | `0` | — | Actual Bedsheet Sets included | **Yes** | Frozen at finalization (`DEC-SP04`) |
| `bedsheet_deduction_total` | `DECIMAL(12,2)` | NO | `0.00` | — | Actual Bedsheet deductions (`₹`) | **Yes** | Frozen at finalization (`DEC-SP04`) |
| `water_bottle_qty` | `INT UNSIGNED` | NO | `0` | — | Actual Water Bottle Kits included | **Yes** | Frozen at finalization (`DEC-SP04`) |
| `water_bottle_deduction_total` | `DECIMAL(12,2)` | NO | `0.00` | — | Actual Water Bottle deductions (`₹`) | **Yes** | Frozen at finalization (`DEC-SP04`) |
| `final_owner_payable` | `DECIMAL(12,2)` | NO | `0.00` | — | `net_owner_payable - bedsheet - water_bottle` | **Yes** | Frozen at finalization |
| `direct_owner_receipts_total` | `DECIMAL(12,2)` | NO | `0.00` | — | Sum of `direct_owner_driver` payments on voucher bookings | **Yes** | Reduces transfer due |
| `earlier_owner_payments_total` | `DECIMAL(12,2)` | NO | `0.00` | — | Snapshot sum of linked/prior `owner_payments` | **Yes** | Cached from `owner_payments` (never duplicated on reopen) |
| `remaining_payable` | `DECIMAL(12,2)` | NO | `0.00` | — | `final_owner_payable - direct_owner_receipts_total - earlier_owner_payments_total` | **Yes** | Prior unpaid vouchers NOT auto-added (`DEC-S04`) |
| `is_negative_payable_flagged` | `TINYINT(1)` | NO | `0` | `INDEX` | Set `1` if `supplies > net_owner_payable` | No | Triggers Admin review alert |
| `issue_date` | `DATE` | NO | — | `INDEX` | Voucher issue date on PDF | No | Required |
| `finalized_at` | `TIMESTAMP` | YES | `NULL` | — | Finalization timestamp | No | Set on `finalized` |
| `finalized_by` | `BIGINT UNSIGNED` | YES | `NULL` | `FK` | Admin finalizing (`users.id`) | No | Nullable until finalized |
| `reopened_at` | `TIMESTAMP` | YES | `NULL` | — | Last Admin reopen timestamp | No | Set on `reopened` (`DEC-S05`) |
| `reopened_by` | `BIGINT UNSIGNED` | YES | `NULL` | `FK` | Admin reopening (`users.id`) | No | Admin-only (`DEC-S05`) |
| `reopen_reason` | `VARCHAR(255)` | YES | `NULL` | — | Optional Admin note on reopen | No | Preserves audit context |
| `created_by` | `BIGINT UNSIGNED` | NO | — | `FK` | Admin creating voucher (`users.id`) | No | Required |
| `notes` | `TEXT` | YES | `NULL` | — | Voucher notes | No | Optional |
| `created_at` | `TIMESTAMP` | YES | `NULL` | — | Creation timestamp | No | Laravel timestamp |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | — | Update timestamp | No | Laravel timestamp |

### 5.2 `owner_voucher_bookings`
Explicit bridge linking an `owner_vouchers` row to its included Direct/Agent `bookings` rows. Enforces the Finalized Voucher deletion/reversal guard (`DEC-B05`, `DEC-P06`) via `ON DELETE RESTRICT` on `booking_id`.

| Column Name | Data Type | Nullable | Default | Key | Description | Snapshot | Validation |
|---|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PK` | Bridge detail ID | No | System-generated |
| `owner_voucher_id` | `BIGINT UNSIGNED` | NO | — | `FK`, `UNIQUE_PART` | Parent voucher (`owner_vouchers.id`) | No | Required |
| `booking_id` | `BIGINT UNSIGNED` | NO | — | `FK`, `UNIQUE_PART`, `INDEX` | Included Direct/Agent booking (`bookings.id`) | No | `UNIQUE(owner_voucher_id, booking_id)`; `ON DELETE RESTRICT` |
| `booking_reference_snapshot` | `VARCHAR(32)` | NO | — | — | Booking ref snapshot | **Yes** | Copied at snapshot |
| `travel_date_snapshot` | `DATE` | NO | — | — | Travel date snapshot | **Yes** | Copied at snapshot |
| `route_id_snapshot` | `BIGINT UNSIGNED` | NO | — | — | Route ID snapshot for `DEC-V03` trip count | **Yes** | Copied at snapshot |
| `number_of_seats_snapshot` | `SMALLINT UNSIGNED` | NO | — | — | Seats snapshot | **Yes** | Copied at snapshot |
| `gross_fare_snapshot` | `DECIMAL(12,2)` | NO | — | — | Booking gross fare snapshot | **Yes** | Copied at snapshot |
| `ldr_commission_snapshot` | `DECIMAL(12,2)` | NO | — | — | Internal LDR commission snapshot | **Yes** | Copied at snapshot |
| `agent_commission_snapshot` | `DECIMAL(12,2)` | NO | — | — | Internal Agent commission snapshot | **Yes** | Copied at snapshot |
| `net_owner_payable_snapshot` | `DECIMAL(12,2)` | NO | — | — | Net owner share before supplies | **Yes** | Copied at snapshot |
| `created_at` | `TIMESTAMP` | YES | `NULL` | — | Creation timestamp | No | Laravel timestamp |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | — | Update timestamp | No | Laravel timestamp |

### 5.3 `owner_payments`
Canonical Owner settlement payments (`DEC-S01`, `DEC-S02`). Pre-voucher partial payouts have `owner_voucher_id = NULL` and survive voucher reopening without ever duplicating.

| Column Name | Data Type | Nullable | Default | Key | Description | Snapshot | Validation |
|---|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PK` | Owner payout ID | No | System-generated |
| `payment_reference` | `VARCHAR(32)` | NO | — | `UNIQUE` | Unique Owner payout reference | **Yes** | Server-generated unique |
| `owner_id` | `BIGINT UNSIGNED` | NO | — | `FK`, `INDEX` | Recipient Owner (`bus_owners.id`) | No | Required |
| `bus_id` | `BIGINT UNSIGNED` | NO | — | `FK`, `INDEX` | Associated Bus (`buses.id`) | No | Required |
| `owner_voucher_id` | `BIGINT UNSIGNED` | YES | `NULL` | `FK`, `INDEX` | Optional Voucher link (`owner_vouchers.id`) | No | `NULL` for pre-voucher partial payouts (`DEC-S02`) |
| `payment_date` | `DATE` | NO | — | `INDEX` | Actual payout date (printed on voucher PDF) | No | Required |
| `amount` | `DECIMAL(12,2)` | NO | — | — | Payout amount (`₹`) | **Yes** | Strictly `> 0` |
| `payment_mode` | `ENUM('cash','upi','bank_transfer','card','other')` | NO | — | — | Payment mode | No | Required |
| `upi_provider` | `ENUM('gpay','phonepe','paytm','other')` | YES | `NULL` | — | UPI provider when `upi` | No | Optional |
| `transaction_reference` | `VARCHAR(100)` | YES | `NULL` | — | UTR/cheque reference | No | Optional |
| `bus_number_snapshot` | `VARCHAR(50)` | NO | — | — | `Bus Number` at payout time | **Yes** | Copied from `buses` |
| `owner_name_snapshot` | `VARCHAR(120)` | NO | — | — | `Owner Name` at payout time | **Yes** | Copied from `bus_owners` |
| `notes` | `TEXT` | YES | `NULL` | — | Payout notes | No | Optional |
| `recorded_by` | `BIGINT UNSIGNED` | NO | — | `FK` | Admin recording payout (`users.id`) | No | Required |
| `created_at` | `TIMESTAMP` | YES | `NULL` | — | Creation timestamp | No | Laravel timestamp |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | — | Update timestamp | No | Laravel timestamp |

---

## 6. Other Office Accounting Table (`1` Proposed Table + `other_offices`)

### 6.1 `other_office_payments`
Settlement payments to external travel offices (`90%` share). Completely isolated from Bus Owner tables and **retained permanently** if an `Other Office` booking is deleted (`DEC-O01`), naturally creating an office-isolated Credit Balance.

| Column Name | Data Type | Nullable | Default | Key | Description | Snapshot | Validation |
|---|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PK` | External office payout ID | No | System-generated |
| `payment_reference` | `VARCHAR(32)` | NO | — | `UNIQUE` | Unique payout code | **Yes** | Server-generated unique |
| `other_office_id` | `BIGINT UNSIGNED` | NO | — | `FK`, `INDEX` | Recipient partner office (`other_offices.id`) | No | Required (`DEC-O01` office-level anchor) |
| `payment_date` | `DATE` | NO | — | `INDEX` | Settlement payout date | No | Required |
| `amount` | `DECIMAL(12,2)` | NO | — | — | Amount paid (`₹`) | **Yes** | Strictly `> 0` |
| `payment_mode` | `ENUM('cash','upi','bank_transfer','card','other')` | NO | — | — | Payment mode | No | Required |
| `upi_provider` | `ENUM('gpay','phonepe','paytm','other')` | YES | `NULL` | — | UPI app metadata | No | Optional |
| `transaction_reference` | `VARCHAR(100)` | YES | `NULL` | — | External payment reference | No | Optional |
| `other_office_name_snapshot` | `VARCHAR(150)` | NO | — | — | Partner office name at payout | **Yes** | Copied from `other_offices` |
| `notes` | `TEXT` | YES | `NULL` | — | Settlement notes | No | Optional |
| `recorded_by` | `BIGINT UNSIGNED` | NO | — | `FK` | Admin recording payout (`users.id`) | No | Required |
| `created_at` | `TIMESTAMP` | YES | `NULL` | — | Creation timestamp | No | Laravel timestamp |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | — | Update timestamp | No | Laravel timestamp |

---

## 7. Daily Bus Supplies Tables (`2` Proposed Tables)

### 7.1 `supply_items`
Catalog of approved supply items (`bedsheet_set = ₹400`, `water_bottle_kit = ₹150`, max `1`/bus/day).

| Column Name | Data Type | Nullable | Default | Key | Description | Snapshot | Validation |
|---|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PK` | Supply item ID | No | System-generated |
| `code` | `VARCHAR(50)` | NO | — | `UNIQUE` | Machine code (`bedsheet_set`, `water_bottle_kit`) | No | Unique |
| `name` | `VARCHAR(100)` | NO | — | — | Display label (`Bedsheet Set`, `Water Bottle Kit`) | No | Required |
| `default_rate` | `DECIMAL(10,2)` | NO | — | — | Default unit rate (`400.00`, `150.00`) | No | Strictly `> 0` |
| `daily_limit` | `TINYINT UNSIGNED` | NO | `1` | — | Max allowed issues per bus per day (`1`) | No | Fixed `1` per approved rule |
| `is_active` | `TINYINT(1)` | NO | `1` | — | Active status | No | Boolean (`0`/`1`) |
| `created_at` | `TIMESTAMP` | YES | `NULL` | — | Creation timestamp | No | Laravel timestamp |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | — | Update timestamp | No | Laravel timestamp |

### 7.2 `daily_bus_supplies`
Actual daily supply issues per bus (`Bus Kit Entry`). Enforces `UNIQUE (bus_id, issue_date, supply_item_id)`, preserves historical rates & ownership snapshot, and remains editable/deletable anytime by Admin (`DEC-SP01`–`DEC-SP03`) without mutating frozen Finalized Owner Vouchers (`DEC-SP04` Option A).

| Column Name | Data Type | Nullable | Default | Key | Description | Snapshot | Validation |
|---|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PK` | Daily supply record ID | No | System-generated |
| `issue_date` | `DATE` | NO | — | `UNIQUE_PART`, `INDEX` | Date supply was issued | No | Required |
| `bus_id` | `BIGINT UNSIGNED` | NO | — | `FK`, `UNIQUE_PART`, `INDEX` | Target Bus (`buses.id`) | No | Required |
| `owner_id` | `BIGINT UNSIGNED` | NO | — | `FK`, `INDEX` | Owner snapshot at issue time (`bus_owners.id`) | **Yes** | Copied from `buses.owner_id` |
| `supply_item_id` | `BIGINT UNSIGNED` | NO | — | `FK`, `UNIQUE_PART` | Catalog item (`supply_items.id`) | No | `UNIQUE(bus_id, issue_date, supply_item_id)` |
| `bus_number_snapshot` | `VARCHAR(50)` | NO | — | — | `Bus Number` at issue time | **Yes** | Copied from `buses` |
| `owner_name_snapshot` | `VARCHAR(120)` | NO | — | — | `Owner Name` at issue time | **Yes** | Copied from `bus_owners` |
| `supply_item_name_snapshot` | `VARCHAR(100)` | NO | — | — | Item label at issue time | **Yes** | Copied from `supply_items` |
| `quantity` | `TINYINT UNSIGNED` | NO | `1` | — | Issued quantity (`1` max per bus/day) | **Yes** | Must equal `1` initially |
| `applied_rate` | `DECIMAL(10,2)` | NO | — | — | Historical unit rate (`400.00`/`150.00` or Admin-edited rate) | **Yes** | Strictly `>= 0` |
| `total_amount` | `DECIMAL(12,2)` | NO | — | — | `quantity * applied_rate` (`DEC-SP04` Admin editable) | **Yes** | Strictly `>= 0` |
| `notes` | `TEXT` | YES | `NULL` | — | Optional note | No | Optional |
| `issued_by` | `BIGINT UNSIGNED` | NO | — | `FK` | Admin recording issue (`users.id`) | No | Required |
| `updated_by` | `BIGINT UNSIGNED` | YES | `NULL` | `FK` | Admin editing entry (`users.id`) | No | Null until edited (`DEC-SP03`: no diff table) |
| `created_at` | `TIMESTAMP` | YES | `NULL` | — | Creation timestamp | No | Laravel timestamp |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | — | Update timestamp | No | Laravel timestamp |

---

## 8. Office Expenses Tables (`2` Proposed Tables)

### 8.1 `office_expense_categories`
Seeded lookup table for the `8` approved Office Expense categories (`DEC-E01`: `Office Rent`, `Electricity`, `Tea / Pantry`, `Internet / Phone`, `Stationery`, `Inventory`, `Cleaning Materials`, `Other Office Expenses`).

| Column Name | Data Type | Nullable | Default | Key | Description | Snapshot | Validation |
|---|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PK` | Category ID | No | System-generated |
| `name` | `VARCHAR(100)` | NO | — | `UNIQUE` | Display category name | No | Required, unique |
| `slug` | `VARCHAR(100)` | NO | — | `UNIQUE` | Stable machine key | No | Required, unique |
| `is_active` | `TINYINT(1)` | NO | `1` | — | Active status | No | Boolean (`0`/`1`) |
| `created_at` | `TIMESTAMP` | YES | `NULL` | — | Creation timestamp | No | Laravel timestamp |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | — | Update timestamp | No | Laravel timestamp |

### 8.2 `office_expenses`
Monthly agency expense entries (`DEC-E01`, `DEC-E02`). `expense_date` governs reporting month; Admin can edit/delete directly.

| Column Name | Data Type | Nullable | Default | Key | Description | Snapshot | Validation |
|---|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PK` | Expense entry ID | No | System-generated |
| `expense_date` | `DATE` | NO | — | `INDEX` | Determines accounting month (`DEC-E02`) | No | Required |
| `category_id` | `BIGINT UNSIGNED` | NO | — | `FK`, `INDEX` | Category (`office_expense_categories.id`) | No | Required |
| `category_name_snapshot` | `VARCHAR(100)` | NO | — | — | Category label snapshot | **Yes** | Copied from category |
| `description` | `VARCHAR(255)` | NO | — | — | Expense details | No | Required |
| `amount` | `DECIMAL(12,2)` | NO | — | — | Expense amount (`₹`) | **Yes** | Strictly `> 0` |
| `payment_mode` | `ENUM('cash','upi','bank_transfer','card','other')` | NO | — | — | Payment mode | No | Required |
| `paid_to` | `VARCHAR(120)` | YES | `NULL` | — | Vendor / payee name | No | Optional |
| `receipt_path` | `VARCHAR(255)` | YES | `NULL` | — | Optional Receipt/Bill file path (`DEC-E02`) | No | Optional (`NULL` permitted) |
| `notes` | `TEXT` | YES | `NULL` | — | Additional remarks | No | Optional |
| `created_by` | `BIGINT UNSIGNED` | NO | — | `FK` | Admin entering expense (`users.id`) | No | Required |
| `updated_by` | `BIGINT UNSIGNED` | YES | `NULL` | `FK` | Admin editing expense (`users.id`) | No | Nullable |
| `created_at` | `TIMESTAMP` | YES | `NULL` | — | Creation timestamp | No | Laravel timestamp |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | — | Update timestamp | No | Laravel timestamp |

---

## 9. Non-Financial Activity Record Table (`1` Proposed Table)

### 9.1 `booking_deletion_logs`
Non-financial audit trail required by **`DEC-B05-log`**. Strictly excludes all financial/fare/payment/customer monetary fields.

| Column Name | Data Type | Nullable | Default | Key | Description | Snapshot | Validation |
|---|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PK` | Deletion activity log ID | No | System-generated |
| `booking_reference` | `VARCHAR(32)` | NO | — | `INDEX` | Reference code of permanently deleted booking | **Yes** | Required string reference only |
| `deleted_by` | `BIGINT UNSIGNED` | NO | — | `FK`, `INDEX` | Admin executing permanent delete (`users.id`) | No | Admin-only (`DEC-B04`) |
| `deleted_at` | `TIMESTAMP` | NO | — | `INDEX` | Exact UTC/app deletion timestamp | No | Required |
