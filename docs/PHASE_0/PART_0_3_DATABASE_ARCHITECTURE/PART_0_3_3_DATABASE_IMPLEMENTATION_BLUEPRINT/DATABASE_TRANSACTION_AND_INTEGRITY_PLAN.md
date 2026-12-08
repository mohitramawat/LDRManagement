# Database Transaction & Integrity Plan — Part 0.3.3

Defines exact **transaction boundaries**, **`FOR UPDATE` row locking**, **MySQL `9.1.0` DB-enforced constraints**, and **Laravel service-layer validation** across all `7` critical workflows.

---

## 1. Booking Creation (`Direct Office`, `Agent`, `Other Office`)

- **Transaction Boundary:** Single `DB::transaction(...)` covering booking calculation, `bookings` insert, `booking_seats` batch insert, and optional initial `booking_payments` / `customer_credits` creation.
- **Database-Enforced Rules:**
  - `bookings.bus_id NOT NULL` (`FK -> buses.id`); `bookings.route_id NOT NULL` (`FK -> routes.id`); `customer_name` & `customer_mobile` `NOT NULL`.
  - `booking_seats`: composite FK `fk_booking_seats_parent_scope` guarantees parent parity + `uq_booking_seats_slot (bus_id, travel_date, route_id, seat_number)` rejects concurrent duplicate seats physically.
- **Laravel Service-Layer Validations:**
  - Independently look up active `Bus` (and its current `Owner`) + `Route` + optional `Agent` / `Other Office`.
  - If `booking_type === 'other_office'`: require `other_office_id !== null`, set `owner_id = null`, `owner_name_snapshot = null`, `owner_payable_before_supplies = 0.00`, `ldr_commission_rate = 10.00`, `other_office_share_rate = 90.00` (complete Owner Ledger isolation).
  - If `booking_type === 'direct_office'`: `owner_id = bus.owner_id`, `ldr_commission_rate = 10.00`, `agent_commission_rate = 0.00`, `owner_payable_before_supplies = 90%`.
  - If `booking_type === 'agent'`: require `travel_agent_id !== null`, `owner_id = bus.owner_id`, `ldr_commission_rate = 5.00`, `agent_commission_rate = 10.00`, `owner_payable_before_supplies = 85%` (`DEC-C01`: active custom overrides disabled).
  - Normalize seat array (`strtoupper(trim($seat))`), assert no duplicate seats within request and `count($seats) === $numberOfSeats`, compute exact decimal `total_fare = bcmul($numberOfSeats, $farePerSeat, 2)` and commissions on `total_fare`, copy all snapshots (`bus_number_snapshot`, `owner_name_snapshot`, `route_name_snapshot`, etc.).
- **Concurrency & Locking:** Check seat availability + rely on `uq_booking_seats_slot` inside transaction (`Duplicate entry 1062` cleanly caught and mapped to a user-friendly validation error).

---

## 2. Booking Payments & Unallocated Customer Credit (`DEC-P04`, `DEC-P05`)

- **Transaction Boundary:** Single `DB::transaction(...)` locking parent `bookings` row via `->lockForUpdate()`.
- **Database-Enforced Rules:** `booking_payments.booking_id NOT NULL` (`1 payment = 1 booking` only); `collection_channel` & `payment_mode` mandatory; `customer_credits.admin_confirmed_by NOT NULL`.
- **Laravel Service-Layer Validations:**
  - Compute `received = SUM(booking_payments.amount)` for locked `booking_id` (`payment + replacement + reversal`); `remaining = total_fare - received`.
  - Separate `Office Collection` (`collection_channel = 'office_agency'`) from `Direct Owner Receipts` (`collection_channel = 'direct_owner_driver'`) — direct receipts reduce `remaining` & `Office-to-Owner Transfer Due` without entering Office Cash totals.
  - **Excess Payment (`amount > remaining`, `DEC-P05`):** Halt and require explicit **Admin confirmation flag**. Once confirmed, write `remaining` (if `> 0`) to `booking_payments` (`entry_type = 'payment'`) and write `excess = amount - remaining` to **`customer_credits`** (`status = 'unallocated'`, copying `customer_name`, `customer_mobile`, `source_booking_reference_snapshot`, `admin_confirmed_by`, `admin_confirmed_at`). Never auto-apply credit to other bookings.

---

## 3. Payment Corrections — Direct Edit vs Reversal/Replacement Chain (`PDR-09`, `DEC-P02`, `DEC-P06`)

- **Transaction Boundary:** Single `DB::transaction(...)` with `->lockForUpdate()` on `bookings` row, linked `owner_voucher_bookings`/`owner_vouchers`, superseded `booking_payments` row, and `root_payment` row.
- **Database-Enforced Rules:**
  - `chk_bp_amount_nonzero` & `chk_bp_entry_semantics` enforce sign/null/non-null invariants per `entry_type`.
  - `uq_bp_reversed_payment` physically blocks reversing the same row twice; `uq_bp_replacement_for_reversal` enforces `1:1` reversal-to-replacement pairing.
  - Self-FKs (`reversed_payment_id`, `replacement_for_reversal_id`, `root_payment_id`) enforce `ON DELETE RESTRICT ON UPDATE RESTRICT`.
- **Laravel Service-Layer Cross-Row Validations (`Mandatory Inside Transaction`):**
  1. **Pre-Finalization vs Post-Finalization Gate:** Check `owner_voucher_bookings` joined to `owner_vouchers`:
     - If **no** linked `finalized` voucher exists: Admin direct edit on `entry_type = 'payment'` allowed (`updated_by` recorded).
     - If a linked voucher has `workflow_status = 'finalized'`: **ABORT** direct edit — Admin must transition the voucher to `reopened` first (`DEC-P06`).
  2. **Chain Validation (When `workflow_status = 'reopened'`):**
     - Assert `superseded.entry_type IN ('payment', 'replacement')` and is not already reversed.
     - Determine `root_id = superseded.entry_type === 'payment' ? superseded.id : superseded.root_payment_id`; verify `root` row exists with `entry_type === 'payment'` and identical `booking_id`.
     - Insert `reversal` (`entry_type = 'reversal'`, `booking_id = superseded.booking_id`, `reversed_payment_id = superseded.id`, `root_payment_id = root_id`, `original_payment_reference_snapshot = root.payment_reference`, **`amount = -(superseded.amount)`**, **`collection_channel = superseded.collection_channel`**, `correction_reason`).
     - Insert `replacement` (`entry_type = 'replacement'`, `booking_id = superseded.booking_id`, `replacement_for_reversal_id = reversal.id`, `root_payment_id = root_id`, `original_payment_reference_snapshot = root.payment_reference`, `amount > 0`, `correction_reason`).
  3. **Atomic Failure Handling:** Any mismatch (`cross-booking ID`, wrong negative amount, channel mismatch, non-root `root_payment_id`, duplicate reversal) throws exception and rolls back completely.

---

## 4. Owner Vouchers & Reopening (`DEC-V01`–`DEC-V03`, `DEC-S04`, `DEC-S05`, `DEC-SP04`)

- **Transaction Boundary:** `DB::transaction(...)` with `->lockForUpdate()` on `buses` (or existing `owner_vouchers`), matching `bookings` (`direct_office`/`agent`), `daily_bus_supplies`, `booking_payments`, and eligible `owner_payments`.
- **Database-Enforced Rules:**
  - Single `bus_id NOT NULL` (`DEC-V01`); `uq_owner_vouchers_bus_period(bus_id, period_start_date, period_end_date)` blocks exact duplicate ranges (`DEC-V02`).
  - `owner_voucher_bookings.booking_id` (`ON DELETE RESTRICT`) + `owner_payments.owner_voucher_id` (`ON DELETE RESTRICT`).
- **Laravel Service-Layer Validations & State Machine:**
  - **Advisory Custom Overlap Check (`ADR-DB-12`):** Preview checks overlapping date ranges for `bus_id` across `draft`/`finalized`/`reopened` vouchers and warns Admin without blocking or altering dates.
  - **Finalization (`draft`/`reopened` → `finalized`):** Freeze snapshot columns (`total_trips_count = distinct(bus_id, travel_date, route_id)`, `total_seats_count = SUM(number_of_seats)`, gross/LDR/Agent/net payables, actual supply qty/totals, `direct_owner_receipts_total`, `earlier_owner_payments_total`, `remaining_payable`, `is_negative_payable_flagged`). Attach pre-voucher `owner_payments` (`WHERE bus_id = ? AND owner_voucher_id IS NULL`) by setting `owner_voucher_id = voucher.id` — never inserting duplicate payment rows.
  - **Admin-Only Reopen (`finalized` → `reopened`):** Require `reopened_by` = Admin; transition `workflow_status = 'reopened'` leaving `owner_payments` rows untouched (`never duplicated, never deleted`). Refresh `owner_voucher_bookings` & supplies only when Admin explicitly regenerates/refinalizes.
  - **No Auto Carry-Forward (`DEC-S04`) & Confidential PDF:** Never auto-add prior voucher `remaining_payable`; PDF DTO strictly excludes `gross_fare_total`, `ldr_commission_total`, and `agent_commission_total`.

---

## 5. Other Office Ledger (`DEC-O01`)

- **Transaction Boundary:** Single `DB::transaction(...)` for recording `other_office_payments` or toggling `other_offices.is_settled`.
- **Database-Enforced Rules:** Zero FK links from `other_office_payments` or `other_offices` to `bus_owners`, `owner_vouchers`, or `owner_payments`.
- **Laravel Service-Layer Validations:**
  - Monetary sums **strictly exclude `other_offices.is_settled`**:
    - `Total Payable = SUM(bookings.other_office_share_amount)` (`booking_type = 'other_office'`)
    - `Paid Amount = SUM(other_office_payments.amount)`
    - `Remaining Balance = MAX(Total Payable - Paid Amount, 0)`
    - `Credit Balance = MAX(Paid Amount - Total Payable, 0)` (offsettable solely against future payables of that same `other_office_id`).
  - Updating `is_settled` (`0`/`1`) and `settled_at` never modifies monetary totals.

---

## 6. Daily Bus Supplies (`DEC-SP01`–`DEC-SP04`)

- **Transaction Boundary:** Single `DB::transaction(...)` for daily issue (`Bedhseet` / `Water` / `Both given together`) and Admin edits/deletions.
- **Database-Enforced Rules:** `uq_daily_bus_supplies_slot(bus_id, issue_date, supply_item_id)` enforces max `1` Bedsheet (`₹400`) & max `1` Water Bottle Kit (`₹150`) per bus/day. Zero FK from `daily_bus_supplies` to `owner_vouchers`.
- **Laravel Service-Layer & `DEC-SP04` Option A Behavior:**
  - Admin can edit (`applied_rate` / `total_amount`) or delete any `daily_bus_supplies` row anytime (`DEC-SP01`–`DEC-SP03`: no separate approval workflow or separate diff-history table).
  - Live Owner Ledger immediately recalculates using live `daily_bus_supplies.total_amount`, while already-`finalized` `owner_vouchers` preserve frozen snapshots until Admin explicitly reopens and recalculates them. If editing falls inside a finalized voucher period, surface an informational notice (`NOTIFICATIONS_AND_ALERTS.md` #13).

---

## 7. Permanent Booking Deletion (`DEC-B04`–`DEC-B06`, `DEC-B05-log`, `DEC-O01`)

- **Transaction Boundary:** Single `DB::transaction(...)` with `->lockForUpdate()` on `bookings` and any enclosing `owner_vouchers`.
- **Database-Enforced Rules:**
  - `owner_voucher_bookings.booking_id ON DELETE RESTRICT` + `booking_payments.booking_id ON DELETE RESTRICT` + self-FKs `ON DELETE RESTRICT` prevent partial or unguarded raw deletions.
  - `booking_seats` cascades automatically ONLY at the final `bookings` delete via `fk_booking_seats_parent_scope`.
  - `customer_credits.source_booking_id ON DELETE SET NULL` preserves credit records.
  - `booking_deletion_logs` holds only `booking_reference`, `deleted_by`, `deleted_at`.
- **Exact Transaction Sequence (Admin-Only):**
  1. Authorize Admin role (`DEC-B04`). Lock `bookings` row.
  2. **Finalized Voucher Check (`Direct` / `Agent`):** Query `owner_voucher_bookings` + `owner_vouchers`. If any linked voucher has `workflow_status = 'finalized'`, **ABORT** (`Admin must reopen voucher first`).
  3. **Draft / Reopened Voucher Cleanup:** If linked to `draft` or `reopened` vouchers, delete `owner_voucher_bookings` for `booking_id` and mark/recalculate voucher totals while keeping all `owner_payments` untouched.
  4. **Reverse-Dependency Payment Cleanup (`Direct` / `Agent`, or customer payments on `Other Office`):** Delete `booking_payments` in strict order:
     - First: `WHERE booking_id = ? AND entry_type = 'replacement'`
     - Second: `WHERE booking_id = ? AND entry_type = 'reversal' ORDER BY id DESC`
     - Third: `WHERE booking_id = ? AND entry_type = 'payment'`
  5. **Delete Booking & Free Seats:** Delete `bookings` row (`booking_seats` cascades atomically, immediately freeing `bus_id + travel_date + route_id + seat_number`; `customer_credits.source_booking_id` sets to `NULL`).
  6. **Log Non-Financial Deletion (`DEC-B05-log`):** Insert `{ booking_reference, deleted_by, deleted_at }` into `booking_deletion_logs` (zero financial data).
  7. **Other Office Payment Retention (`DEC-O01`):** For `other_office` bookings, `other_office_payments` remain untouched so excess surfaces as isolated Credit Balance for that `other_office_id`.
