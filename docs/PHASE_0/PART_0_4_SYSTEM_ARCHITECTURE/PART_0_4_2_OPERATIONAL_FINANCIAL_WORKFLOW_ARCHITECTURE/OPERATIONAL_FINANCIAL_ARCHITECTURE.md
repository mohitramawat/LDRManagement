# Operational & Financial Workflow Architecture — Part 0.4.2

**Project:** Shri L.D. Ramawat Travels Management System (`ldr-travels`)  
**Stage:** Phase 0 — Part 0.4.2 *(Stage 2 of 4)*  
**Task Type:** Architecture Planning & Documentation Only *(No workflows below have been implemented or tested)*  
**Status:** **`PROPOSED WORKFLOW ARCHITECTURE — AWAITING BUSINESS-OWNER REVIEW`**

> **Authoritative Separation Legend:**  
> - **`[APPROVED RULE]`**: Locked business policy (`Part 0.2.3`) or approved database schema/constraint (`Part 0.3.1`–`0.3.3`). Must **not** be altered.  
> - **`[PROPOSED WORKFLOW]`**: Technical Laravel `13.45` service/controller/transaction orchestration translating approved rules into runtime execution steps.  
> - **`[UNRESOLVED / PENDING]`**: Explicitly deferred or awaiting Business-Owner decision (zero silent assumptions made).

---

## 1. End-to-End Operational & Financial Workflows (`A` – `K`)

---

### A. Bus, Owner and Route Operations (`Module 3 — Master Data`)

- **Approved Rules (`DEC-R01`, `DEC-R02`, `DEC-R03`, `DEC-S03`, `PDR-03`, `PDR-04`):**
  - Every master uses an immutable internal `BIGINT UNSIGNED id` surrogate primary key (`PDR-03`).
  - `bus_owners` starts every ledger at `₹0` (`DEC-S03`).
  - `buses.bus_number` is `UNIQUE` and editable by Admin (`DEC-R03`); `buses.owner_id` maps the **current** Bus Owner only (`DEC-R02`) — **no `bus_ownership_histories` table** exists initially.
  - Buses have **no permanently fixed route** (`route_id` does not exist on `buses`, `DEC-R01`).
  - `routes` are directional (`origin_city` → `destination_city`; e.g., `Jodhpur – Jaipur` is distinct from `Jaipur – Jodhpur`), enforced under `utf8mb4_unicode_ci` by both `uq_routes_route_name` and `uq_routes_origin_dest` (`PDR-04`).
  - Active/inactive status (`is_active`) governs selector availability without deleting history; `ON DELETE RESTRICT` prevents deleting masters referenced by bookings, supplies, vouchers, or payouts.

- **Proposed Technical Workflows:**
  1. **Bus Owner Create / Edit (`BusOwnerController` → Master persistence):** Validates non-empty `name`, optional phone/email/address/notes, and `is_active`. Editing `bus_owners.name` updates future dropdowns and snapshots without rewriting existing snapshot text (`bookings.owner_name_snapshot`, `daily_bus_supplies.owner_name_snapshot`, `owner_vouchers.owner_name_snapshot`, `owner_payments.owner_name_snapshot`).
  2. **Bus Create / Edit / Ownership Transfer / Bus Number Change:**
     - Creation requires an active `owner_id` (`bus_owners.id`), unique trimmed `bus_number`, and `is_active = 1`.
     - **Ownership Transfer (`owner_id` change):** Updates `buses.owner_id` directly inside `DB::transaction`. Because historical bookings, supplies, vouchers, and payouts store `owner_id` and `owner_name_snapshot` at transaction time, prior entries remain permanently credited to the historical Owner while **subsequent** entries resolve the new `owner_id`.
     - **Bus Number Edit:** Updates `buses.bus_number` (`uq_buses_bus_number`). Historical rows keep `bus_number_snapshot`, while FK joins through `buses.id` stay valid (`DEC-R03`).
  3. **Route Create / Edit:** Normalizes whitespace and separator dashes (standardizing `" - "` / `"–"` before saving `route_name`, `origin_city`, `destination_city`), validates `origin_city != destination_city`, enforces case-insensitive directional uniqueness via `uq_routes_origin_dest` and `uq_routes_route_name`.
  4. **Active/Inactive Master Toggling & Quick-Add:** Toggling `is_active = 0` hides the Owner, Bus, Route, Travel Agent, or Other Office from new Booking / Supply / Voucher creation dropdowns while keeping historical records, ledgers, and reports fully queryable. Booking forms provide lightweight Admin quick-add for `travel_agents` and `other_offices` inside the active workflow.

---

### B. Booking Lifecycle (`Module 4 — Bookings & Seats`, `Module 11 — Non-Financial Deletion Log`)

- **Approved Rules (`DEC-C01`, `DEC-B01`–`DEC-B06`, `DEC-B05-log`, `DEC-P01`, `DEC-R01`, `PDR-05`–`PDR-08`):**
  - Independent selection of Booking Type, Bus (`buses.id NOT NULL` across **all `3` booking types** per Business-Owner confirmation `PDR-07`), Directional Route (`routes.id`), and `travel_date`.
  - No separate Customer Master (`DEC-B02`): `customer_name` and `customer_mobile` are mandatory inline fields (`DEC-B03`); **`passenger_notes` is explicitly excluded per final `PDR-06` decision**.
  - Seat uniqueness is enforced per **`Bus + Travel Date + Route + Seat Number`** (`uq_booking_seats_slot`), with parent-child parity guaranteed by 4-column composite FK `fk_booking_seats_parent_scope` (`PDR-05`). No visual seat map initially (`DEC-B01`).
  - Commissions calculate on **total booking fare (`number_of_seats × fare_per_seat`)** using standard rates (`DEC-C01` active custom overrides disabled):
    - **`direct_office`:** `10%` LDR Commission, `0%` Agent Commission, `90%` Owner Share before supplies (`owner_id` set from Bus Master).
    - **`agent`:** `5%` LDR Commission, `10%` Travel Agent Commission (`15%` total), `85%` Owner Share before supplies (`owner_id` set from Bus Master; `travel_agent_id` required).
    - **`other_office`:** `10%` LDR Share, `90%` Other Office Share, **`₹0` Owner Payable**, **`owner_id = NULL`**, **`owner_name_snapshot = NULL`**, `other_office_id` required, **Other Office Ledger only** (`bus_id` remains `NOT NULL` for Bus Master seat uniqueness).
  - Permanent Booking Deletion (`DEC-B04`–`DEC-B06`): **Admin-only** across all `3` types; blocked if linked to a `finalized` Owner Voucher (`Admin must reopen first`); no Customer Refund workflow (`DEC-P01`); rebooking creates a fresh unlinked booking; writes **non-financial `booking_deletion_logs`** (`booking_reference`, `deleted_by`, `deleted_at` ONLY per `DEC-B05-log`).

- **Proposed End-to-End 12-Step Booking Workflow (`BookingService::create`):**
  1. **Select Booking Type:** Admin chooses `direct_office`, `agent`, or `other_office` (triggering conditional requirement of `travel_agent_id` or `other_office_id`).
  2. **Select Bus from LDR Bus Master:** Admin picks an active Bus (`buses.id`). Server loads `Bus` and its current `BusOwner` (`buses.owner_id`).
  3. **Select Directional Route:** Admin picks an active `Route` (`routes.id`) independently of the Bus.
  4. **Select `travel_date`:** Valid calendar `DATE`.
  5. **Enter Customer Details:** Mandatory `customer_name` and `customer_mobile` (`passenger_notes` excluded per `PDR-06`).
  6. **Enter Seat Count & Seat Numbers:** Mandatory integer `number_of_seats >= 1` and manual seat list (`seat_numbers[]`). Service normalizes each seat token (`strtoupper(trim($seat))`), removes duplicates within input validation, and asserts `count(unique_seats) === number_of_seats`.
  7. **Enter `fare_per_seat`:** Numeric `> 0.00`.
  8. **Calculate `total_fare`:** Backend recomputes authoritative decimal `total_fare = bcmul(number_of_seats, fare_per_seat, 2)` (ignoring client-computed totals as authoritative input).
  9. **Calculate Commissions & Shares (`bcmath`):**
     - `direct_office`: `ldr_commission_rate = 10.00`, `agent_commission_rate = 0.00`, `other_office_share_rate = 0.00`; `ldr_commission_amount = total_fare * 0.10`; `owner_payable_before_supplies = total_fare - ldr_commission_amount`.
     - `agent`: `ldr_commission_rate = 5.00`, `agent_commission_rate = 10.00`, `other_office_share_rate = 0.00`; `ldr_commission_amount = total_fare * 0.05`, `agent_commission_amount = total_fare * 0.10`; `owner_payable_before_supplies = total_fare - ldr_commission_amount - agent_commission_amount`.
     - `other_office`: `ldr_commission_rate = 10.00`, `agent_commission_rate = 0.00`, `other_office_share_rate = 90.00`; `ldr_commission_amount = total_fare * 0.10`, `other_office_share_amount = total_fare - ldr_commission_amount`, `owner_payable_before_supplies = 0.00`, `owner_id = NULL`, `owner_name_snapshot = NULL`.
  10. **Save Booking + Financial Snapshots:** Inside `DB::transaction`, generate unique `booking_reference`, insert `bookings` copying `bus_number_snapshot`, `owner_name_snapshot` (unless `other_office`), `route_name_snapshot`, `agent_name_snapshot`, `other_office_name_snapshot`, `seat_numbers_summary`, and `created_by`.
  11. **Update Seat Availability:** Insert `N` rows into `booking_seats` `(booking_id, bus_id, travel_date, route_id, seat_number)`. `fk_booking_seats_parent_scope` guarantees parent match; `uq_booking_seats_slot` rejects any concurrent duplicate seat (`SQLSTATE 23000 / 1062` caught cleanly and rolled back with a clear conflict message showing occupied seats). UI slot availability reads existing occupied seats via `WHERE bus_id = ? AND travel_date = ? AND route_id = ?`.
  12. **Booking Editing & Permanent Deletion:**
      - **Edit (`BookingService::update`):** Admin-only. Blocked if included in any `finalized` `owner_vouchers` row (`DEC-B05`). Inside `DB::transaction`, locks `bookings` + seats, syncs added/removed `booking_seats` (or cascades `bus_id`/`travel_date`/`route_id` via `ON UPDATE CASCADE` checked against `uq_booking_seats_slot`), recomputes snapshots, updates `updated_by`, and refreshes linked `draft`/`reopened` voucher booking snapshots if present.
      - **Permanent Deletion (`BookingService::permanentDelete`):** Admin-only. Executes strict transaction sequence (Voucher Finalized guard → clear `draft`/`reopened` bridge rows without duplicating `owner_payments` → reverse-order `booking_payments` cleanup → delete `bookings` cascading `booking_seats` & setting `customer_credits.source_booking_id = NULL` → insert `booking_deletion_logs` `{ booking_reference, deleted_by, deleted_at }` → keep `other_office_payments` untouched per `DEC-O01`).
      - **Independent Rebooking:** Admin opens a blank Create Booking form; zero FK link to deleted records.

---

### C. Booking Payment Workflow (`Module 5 — Customer Payments & Credit`)

- **Approved Rules (`DEC-P01`–`DEC-P06`, `DEC-P04` 1:1 cardinality):**
  - **One payment belongs to one booking only (`booking_payments.booking_id NOT NULL`)** — no multi-booking payment allocation pivot.
  - Multiple installment receipts are allowed per booking.
  - Supported `payment_mode`: `cash`, `upi` (optional `upi_provider`: `gpay`, `phonepe`, `paytm`, `other`), `bank_transfer`, `card`, `other`.
  - Supported `collection_channel`:
    - `office_agency`: increases `Office Collection` and `Total Received from Customer`; reduces `Customer Outstanding`.
    - `direct_owner_driver`: reduces `Customer Outstanding` **and** reduces `Office-to-Owner Transfer Due` (`Remaining Owner Payable`), and **MUST NOT** be counted in `Office Collection`.
  - Customer formulas:
    ```text
    Total Received from Customer = SUM(booking_payments.amount WHERE booking_id = ?)
                                 = Office Collections + Direct Owner Receipts
    Customer Remaining Outstanding = bookings.total_fare - Total Received from Customer
    ```

- **Proposed Technical Workflows:**
  1. **Initial or Installment Payment (`BookingPaymentService::recordInstallment`):**
     - Locks parent `bookings` row (`lockForUpdate()`).
     - Computes `received` and `remaining_outstanding` across active `payment + replacement + reversal` rows.
     - Checks if `entered_amount > remaining_outstanding`: if yes, requires **explicit Admin confirmation (`DEC-P05`)** and branches into Section **E** (`Customer Credit`).
     - Generates unique `payment_reference` (e.g., `PAY-YYYYMMDD-XXXX`), inserts `booking_payments` (`entry_type = 'payment'`, `amount > 0`, `recorded_by = Admin`).
     - Note on `other_office` bookings: `booking_payments` only tracks customer ticket collections if recorded against that booking; customer receipts never enter `owner_payments` or `owner_vouchers`.
  2. **Pre-Finalization Payment Edit (`BookingPaymentService::updateDirect`):**
     - **Admin-only (`DEC-P03`).** Locks `booking_payments` row + checks `owner_voucher_bookings` joined to `owner_vouchers`.
     - If **no** linked voucher is `finalized`: updates mutable fields (`amount`, `payment_date`, `payment_mode`, `upi_provider`, `collection_channel`, `transaction_reference`, `notes`, `updated_by`), re-checking against `total_fare` so an upward edit does not silently exceed `Remaining Outstanding` without `DEC-P05` confirmation.
     - If **any** linked voucher has `workflow_status = 'finalized'`: **ABORT** — returns validation guard instructing Admin to reopen the voucher first and use contra reversal/replacement (**Section D**).

---

### D. Payment Reversal and Replacement Workflow (`PDR-09` Exact Specification)

- **Approved Design & Business Basis (`DEC-P02`, `DEC-P03`, `DEC-P06`, `PDR-09`):**
  - Applied **after Owner Voucher finalization** once **Admin has explicitly reopened** the finalized voucher (`workflow_status = 'reopened'`, never while `finalized`).
  - Preserves original `booking_payments` rows immutably and links a traceable **`reversal` + `replacement`** pair back to the original receipt using `3` restricted self-FKs (`reversed_payment_id` `UNIQUE`, `replacement_for_reversal_id` `UNIQUE`, `root_payment_id` `INDEX`) + MySQL `CHECK` constraints (`chk_bp_amount_nonzero`, `chk_bp_entry_semantics`) + mandatory service-layer cross-row checks.
  - Strictly **`1:1` reversal-to-replacement pairing (`uq_bp_replacement_for_reversal`)**: any hypothetical multi-replacement split beyond `DEC-P06` remains **`PENDING BUSINESS-OWNER APPROVAL`** and is **not** permitted here.

- **Proposed Single-Transaction Execution Sequence (`BookingPaymentService::reverseAndReplace`):**
  1. **Authorization & Payload Pre-Check:** Assert Admin role (`DEC-P03`), non-empty `correction_reason`, `new_amount > 0`, valid `payment_mode`, valid `payment_date`, and valid `collection_channel` for the replacement entry.
  2. **Acquire Transaction Locks (`DB::transaction`):** Lock `bookings` row, linked `owner_voucher_bookings` + `owner_vouchers` rows, target `$superseded` `booking_payments` row, and (if `$superseded.entry_type === 'replacement'`) its `$root` payment row via `lockForUpdate()`.
  3. **Finalized Voucher Gate (`DEC-P06`):** If any linked `owner_vouchers.workflow_status === 'finalized'`, **ABORT & rollback** (`Reopen voucher first`).
  4. **Chain State Validation (`PDR-09`):**
     - Assert `$superseded.entry_type` is `'payment'` or `'replacement'` (cannot reverse a `reversal` row).
     - Assert `$superseded` has **not already been reversed** (application check + physical `uq_bp_reversed_payment` guard).
     - Resolve `$root`: if `$superseded.entry_type === 'payment'`, `$root = $superseded`; otherwise fetch `$superseded->root_payment_id` and assert `$root.entry_type === 'payment'` and `$root.booking_id === $superseded.booking_id`.
  5. **Insert Contra Reversal Row (`entry_type = 'reversal'`):**
     - `booking_id = $superseded.booking_id` *(Same-booking invariant)*
     - `payment_reference = ReferenceNumberGenerator::payment()`
     - `reversed_payment_id = $superseded.id`
     - `replacement_for_reversal_id = NULL`
     - `root_payment_id = $root.id`
     - `original_payment_reference_snapshot = $root.payment_reference`
     - `amount = bcmul($superseded.amount, '-1', 2)` *(Exact negative match)*
     - `collection_channel = $superseded.collection_channel` *(Exact channel match so superseded channel cancels cleanly to `₹0`)*
     - `payment_mode = $superseded.payment_mode`, `payment_date = today/correction date`, `correction_reason`, `recorded_by = Admin`.
  6. **Insert Paired Replacement Row (`entry_type = 'replacement'`):**
     - `booking_id = $superseded.booking_id` *(Same-booking invariant)*
     - `payment_reference = ReferenceNumberGenerator::payment()`
     - `reversed_payment_id = NULL`
     - `replacement_for_reversal_id = $reversal.id` *(`1:1` pairing)*
     - `root_payment_id = $root.id`
     - `original_payment_reference_snapshot = $root.payment_reference`
     - `amount = $newAmount (> 0)` *(Wait: if `$newAmount` now creates excess over remaining booking outstanding, require `DEC-P05` excess handling or reject unconfirmed excess)*
     - `collection_channel = $newChannel`, `payment_mode = $newMode`, `payment_date`, `correction_reason`, `recorded_by = Admin`.
  7. **Commit / Failure Rollback:** MySQL evaluates `chk_bp_amount_nonzero` & `chk_bp_entry_semantics` and all unique/FK checks. Any violation (cross-booking ID, non-negative reversal, mismatched channel, duplicate reversal, missing reason, `finalized` voucher lock) triggers full rollback leaving zero partial reversal or replacement rows.

---

### E. Customer Credit Workflow (`Module 5 — customer_credits`, `DEC-P05`)

- **Approved Rules (`DEC-P01`, `DEC-B02`, `DEC-P05`, `PDR-10`):**
  - Excess customer payment above `Remaining Outstanding` **requires explicit Admin confirmation** (`admin_confirmed_by`, `admin_confirmed_at`).
  - Recorded in `customer_credits` **separately** from allocated `booking_payments`.
  - **Never auto-allocated** to any other booking; no Customer Refund workflow (`DEC-P01`) and no Customer Master (`DEC-B02`).
  - If source booking is later permanently deleted, `source_booking_id` becomes `NULL` (`ON DELETE SET NULL`) while `source_booking_reference_snapshot`, `customer_name`, `customer_mobile`, and `credit_amount` remain intact.

- **Proposed Workflow:**
  1. **Detection & Confirmation Gate:** When `entered_amount > remaining_outstanding` during installment entry (with `remaining_outstanding >= 0`), the Service throws/returns an explicit **Excess Payment Confirmation Required** challenge displaying: `Remaining Outstanding`, `Entered Amount`, and `Excess Credit Amount = entered_amount - remaining_outstanding`. Nothing writes to DB yet.
  2. **Confirmed Atomic Persistence (`DB::transaction`):**
     - Admin resubmits with explicit confirmation flag.
     - Service locks `bookings`, recalculates `remaining_outstanding` under lock, posts `allocated_part = remaining_outstanding` (if `> 0.00`) into `booking_payments` (`entry_type = 'payment'`), and inserts `excess = entered_amount - allocated_part` into `customer_credits` with `status = 'unallocated'`, `credit_reference`, `source_booking_id`, `source_booking_reference_snapshot`, `customer_name`, `customer_mobile`, `payment_mode`, `collection_channel`, `admin_confirmed_by`, and `admin_confirmed_at`.
  3. **Credit Balance, Status & Deletion Independence:**
     - Live Unallocated Customer Credit balance = `SUM(customer_credits.credit_amount WHERE status = 'unallocated')`, displayed separately from allocated collections.
     - Status transitions manually (`unallocated` → `resolved`) only by Admin action (e.g., manual administrative resolution/notes — never automated refund or cross-booking transfer).
     - Permanent deletion of source `bookings` triggers `ON DELETE SET NULL` on `source_booking_id`, leaving `customer_credits` completely operational via `source_booking_reference_snapshot` & `customer_mobile`.

---

### F. Owner Ledger Workflow (`Module 7` reading `Module 4`, `Module 5`, `Module 6`)

- **Approved Formulas & Rules (`DEC-S03`, `DEC-S04`, `DEC-C01`, `DEC-O01`, `DEC-SP04`, `PDR-12`):**
  - Scope: **`direct_office` and `agent` bookings ONLY**. **`other_office` bookings (`owner_id IS NULL`) MUST NEVER enter Owner Ledger calculations.**
  - Opening balance at initial go-live: **`₹0`** (`DEC-S03`).
  - Exact formulas (calculated dynamically over canonical rows — no mirror ledger table per `PDR-12`):
    ```text
    Gross Fare                   = SUM(bookings.total_fare)                         [direct_office, agent ONLY]
    LDR Commission               = SUM(bookings.ldr_commission_amount)              [10% direct, 5% agent]
    Agent Commission             = SUM(bookings.agent_commission_amount)            [0% direct, 10% agent]
    Net Owner Payable            = SUM(bookings.owner_payable_before_supplies)      = Gross Fare - Applicable Commission
    Actual Supplies Deductions   = SUM(daily_bus_supplies.total_amount)             [Live Admin-edited actuals: Bedsheet + Water]
    Final Owner Payable          = Net Owner Payable - Actual Bedsheet Deduction - Actual Water Bottle Deduction
    Direct Owner Receipts        = SUM(booking_payments.amount)                     [WHERE collection_channel = 'direct_owner_driver' on Owner's direct/agent bookings]
    Earlier Owner Payments       = SUM(owner_payments.amount)                       [WHERE owner_id = ?]
    Remaining Owner Payable      = Final Owner Payable - Direct Owner Receipts - Earlier Owner Payments
    ```
  - **Prior Unpaid Vouchers (`DEC-S04`):** Any unpaid `remaining_payable > 0` from prior finalized `owner_vouchers` is projected and **displayed separately** as `Prior Unpaid Voucher Balance` in the Owner Ledger UI and is **never auto-added** into new period voucher totals.
  - **Edge States:**
    - If `Actual Supplies Deductions > Net Owner Payable`, flag negative payable (`Final Owner Payable < 0`) cleanly for Admin visibility rather than hiding or clamping to `0`.
    - If `Direct Owner Receipts > Final Owner Payable`, display the over-collection explicitly as **Agency Commission Receivable from Owner** (never hide inside a merged total).
  - **Supply Edit Reaction (`DEC-SP04` Option A):** Because Live Owner Ledger aggregates `daily_bus_supplies.total_amount` directly, any Admin supply edit/deletion updates Live Owner Ledger immediately while finalized voucher snapshots stay frozen.

---

### G. Owner Voucher Lifecycle (`Module 7 — owner_vouchers`, `owner_voucher_bookings`)

- **Approved Rules (`DEC-V01`–`DEC-V03`, `DEC-S04`, `DEC-S05`, `DEC-SP04` Option A, `PDR-11`):**
  - Per-Bus initial scope (`bus_id NOT NULL`, `DEC-V01`; multi-bus consolidated voucher deferred).
  - Approved periods (`period_type`): `last_7_days`, `last_10_days`, `one_month`, `custom`.
  - Exact duplicate `(bus_id, period_start_date, period_end_date)` blocked by `uq_owner_vouchers_bus_period` with `"already exists"` indicator (`DEC-V02`); custom date overlap produces a **non-blocking advisory warning** in preview (`ADR-DB-12`/`PDR-11`).
  - Dual status dimensions:
    - `workflow_status`: `draft` ↔ `finalized` → `reopened` → `finalized`.
    - `settlement_status`: `not_settled` ↔ `settled`.
  - `DEC-V03` metrics: `total_trips_count = COUNT(DISTINCT bus_id, travel_date, route_id)`, `total_seats_count = SUM(number_of_seats)`.
  - **`DEC-SP04` Option A:** Finalized voucher is an **immutable financial snapshot**; later `daily_bus_supplies` edits do not recalculate it. Reopening (`finalized -> reopened`) is **Admin-only**, leaves all `owner_payments` intact with **zero duplication**, and allows explicit recalculation/refinalization.
  - Owner PDF uses `OwnerVoucherPdfDto` **`[PROPOSED]`** strictly omitting `gross_fare_total`, `ldr_commission_total`, and `agent_commission_total`.

- **Proposed Workflow:**
  1. **Preview & Validation:** Admin picks Bus (`buses.id`), resolves current Owner (`owner_id`), selects `period_type` + `period_start_date`..`period_end_date`. Service verifies zero exact duplicate in `owner_vouchers` (`DEC-V02`) and runs non-blocking overlap advisory query (`period_start_date <= end AND period_end_date >= start`).
  2. **Create Draft (`workflow_status = 'draft'`):** Inside `DB::transaction`, locks Bus & eligible records (`direct_office`/`agent` bookings for `bus_id` within period dates, `daily_bus_supplies` for `bus_id` within period dates, `booking_payments [direct_owner_driver]` on those bookings, and unlinked `owner_payments` for `bus_id` where `owner_voucher_id IS NULL` within/up to period). Computes all snapshot fields, checks `final_owner_payable < 0` → sets `is_negative_payable_flagged = 1`, inserts `owner_vouchers` (`draft`) + `owner_voucher_bookings` line snapshots, and attaches eligible unlinked `owner_payments` by updating `owner_voucher_id` (or previews them before finalization link). *Note on draft payments:* linking unlinked `owner_payments` on finalization (while keeping them canonical single rows) guarantees deleting a never-finalized `draft` doesn't delete `owner_payments` (it sets `owner_voucher_id = NULL` or only links at finalization — linking `owner_payments.owner_voucher_id` at **Finalization** or referencing eligible rows cleanly guarantees zero payment loss if a draft is discarded!). Let's standardize cleanly: during `draft`, `owner_voucher_bookings` links included bookings (`booking_id` `RESTRICT`), while unlinked `owner_payments` stay `owner_voucher_id IS NULL` or already-linked rows stay `owner_voucher_id = voucher.id` until **Finalization** locks `owner_voucher_id = voucher.id`!
  3. **Finalize (`draft` or `reopened` → `finalized`):** Inside `DB::transaction`, locks voucher, bookings, supplies, and payments; refreshes period aggregates (bookings, `DEC-V03` trips/seats, supplies, direct owner receipts, linked + unlinked eligible `owner_payments`), binds unlinked period `owner_payments` (`owner_voucher_id = voucher.id`), computes `remaining_payable` (strictly excluding prior unpaid voucher arrears per `DEC-S04`), updates `settlement_status` (`settled` if `remaining_payable <= 0` else `not_settled`), stamps `workflow_status = 'finalized'`, `finalized_at`, `finalized_by`, and freezes all snapshot columns.
  4. **Reopen (`finalized` → `reopened` — Admin Only):** Locks `owner_vouchers`, enforces Admin authorization (`DEC-S05`), sets `workflow_status = 'reopened'`, `reopened_at`, `reopened_by`, `reopen_reason`. **Never copies, deletes, or duplicates `owner_payments`.** Now unlocks:
     - Booking edit / permanent deletion (`DEC-B05`),
     - Booking payment reversal + replacement (`DEC-P06` / `PDR-09`),
     - Recalculation & re-finalization incorporating updated `daily_bus_supplies` (`DEC-SP04` Option A) or revised bookings/payments.
  5. **Confidential PDF Generation:** Reads **only** `owner_vouchers` (`finalized`/`reopened`/`draft` preview with clear watermark if not finalized) + linked `owner_payments` (dates & amounts) via `OwnerVoucherPdfDto` which physically omits `gross_fare_total`, `ldr_commission_total`, and `agent_commission_total`.

---

### H. Owner Payment Workflow (`Module 7 — owner_payments`)

- **Approved Rules (`DEC-S01`, `DEC-S02`, `DEC-S05`, `PDR-13`):**
  - Partial and multiple payouts allowed anytime **before or after** voucher creation/finalization without creating a new voucher (`DEC-S02`), with **no separate approval workflow** (`DEC-S01`).
  - Completely separate from `booking_payments` and `other_office_payments`.
  - Stored as canonical single rows in `owner_payments` (`owner_id`, `bus_id`, optional `owner_voucher_id`, `payment_date`, `amount > 0`, `payment_mode`, `upi_provider`, `transaction_reference`, `bus_number_snapshot`, `owner_name_snapshot`, `recorded_by`).

- **Proposed Workflow:**
  1. **Pre-Voucher Partial Payment (`owner_voucher_id = NULL`):** Admin selects Bus (and Owner snapshot), enters date, amount (`> 0`), mode, and notes. Inserts row with `owner_voucher_id = NULL`. Live Owner Ledger immediately reduces `Remaining Owner Payable`. When a voucher for that Bus later finalizes, the payout is linked (`owner_voucher_id = voucher.id`) and printed with exact `payment_date` and `amount`.
  2. **Post-Voucher / Direct Voucher Payment (`owner_voucher_id` set):** If paying against a specific `owner_vouchers` record inside `DB::transaction`, lock the `owner_vouchers` row (`lockForUpdate()`), insert `owner_payments`, and refresh cached `earlier_owner_payments_total`, `remaining_payable`, and `settlement_status` (`settled` when `remaining_payable <= 0.00`) — note that recording a settlement payout updates settlement payment totals without altering the frozen period booking/supply snapshot or needing to reopen supply/booking figures!
  3. **Reopen Interaction:** Reopening a voucher only transitions `workflow_status -> 'reopened'` and refreshes booking/supply aggregates; `owner_payments` remain untouched in place (`SUM(owner_payments.amount)` recomputed from canonical rows), guaranteeing **zero payment duplication**.

---

### I. Daily Bus Supplies Workflow (`Module 6 — supply_items`, `daily_bus_supplies`)

- **Approved Rules (`DEC-SP01`–`DEC-SP04`, `PDR-14`):**
  - Approved seeded items: `Bedsheet Set` (`bedsheet_set = ₹400.00`), `Water Bottle Kit` (`water_bottle_kit = ₹150.00`), **`daily_limit = 1` per bus per day** each, zero carry-forward of unused daily caps, deduct **actual recorded issues only** after commission.
  - Enforced physically by `uq_daily_bus_supplies_slot(bus_id, issue_date, supply_item_id)`.
  - Admin can edit or delete anytime (`DEC-SP01`) without approval workflow (`DEC-SP02`) or separate diff-history table (`DEC-SP03`).
  - Negative Owner Payable (`supplies > Net Owner Payable`) must be flagged (`is_negative_payable_flagged` / ledger alert), never hidden.
  - **`DEC-SP04` Option A:** Supply edits update Live Owner Ledger immediately while already-`finalized` Owner Vouchers preserve frozen snapshots.

- **Proposed Workflow:**
  1. **Daily Entry (`Bus Kit Entry` UI → `DailyBusSupplyService::store`):** Admin selects `issue_date` and `Bus` from central `buses` master (`bus_number` primary, route secondary for context only — never tied to fixed routes), toggles `Bedsheet`, `Water`, or `Both given together`.
  2. **Validation & Snapshot Persistence:** Inside `DB::transaction`, verifies active `Bus` & `SupplyItem`, requires `quantity = 1` (initial max cap), copies `bus_number_snapshot`, `owner_id`, `owner_name_snapshot`, `supply_item_name_snapshot`, `applied_rate` (`400.00` or `150.00`), `total_amount = bcmul(quantity, applied_rate, 2)`, `issued_by`. Duplicate `(bus_id, issue_date, supply_item_id)` rejected cleanly by check + `uq_daily_bus_supplies_slot`.
  3. **Edit / Delete Anytime (`DailyBusSupplyService::update` / `delete`):** Admin updates `applied_rate`/`total_amount`/`notes` (`updated_by = Admin`) or deletes the entry. Checks whether `(bus_id, issue_date)` overlaps any `finalized` `owner_vouchers` period:
     - **Does NOT block** the supply edit (`DEC-SP01`) and **does NOT auto-recalculate** the finalized voucher (`DEC-SP04` Option A).
     - Immediately reflects in **Live Owner Ledger** and surfaces an informational Admin notice (`"Voucher VCH-... covers this date and retains its frozen snapshot; reopen that voucher if you also want to revise the finalized voucher"`).

---

### J. Other Office Ledger Workflow (`Module 8 — other_office_payments` + `Module 3` `other_offices`)

- **Approved Rules (`DEC-O01`, `PDR-07`, `PDR-12`, `PDR-13`):**
  - Strictly isolated from Bus Owner Ledger and Owner Vouchers (`bookings.owner_id = NULL`; zero Owner Ledger/Voucher entries).
  - Applies ONLY to `booking_type = 'other_office'` (`10%` LDR Office share, `90%` Other Office share; `bookings.bus_id` mandatory from LDR Bus Master).
  - Office-level payments in `other_office_payments` link strictly to `other_offices.id` (never to individual `bookings.id`).
  - **Exclusively Monetary Formulas (`other_offices.is_settled` strictly excluded from math):**
    ```text
    Total Payable     = SUM(bookings.other_office_share_amount)  [WHERE booking_type = 'other_office' AND other_office_id = ?]
    Paid              = SUM(other_office_payments.amount)        [WHERE other_office_id = ?]
    Remaining         = MAX(Total Payable - Paid, 0)
    Credit Balance    = MAX(Paid - Total Payable, 0)
    ```
  - **Booking Deletion (`DEC-O01`):** Retaining `other_office_payments` permanently after booking cancellation recalculates `Total Payable` downward and surfaces any overpayment automatically as `Credit Balance` usable solely to offset future payables of that **same `other_office_id`**.
  - **`other_offices.is_settled`:** Manual settlement status indicator + `settled_at` toggled by Admin (`0`/`1`); **never** overrides or enters monetary calculations.
  - **No Other Office Voucher/PDF** in initial release.

- **Proposed Workflow:**
  1. **Record Partial/Full Settlement (`OtherOfficeLedgerService::recordPayment`):** Locks `other_offices` row (`lockForUpdate()`), generates `payment_reference`, copies `other_office_name_snapshot`, inserts `other_office_payments` (`amount > 0`, `payment_date`, `payment_mode`, `upi_provider`, `transaction_reference`, `recorded_by`), and commits.
  2. **Booking Cancellation Impact (`DEC-O01`):** `BookingService::permanentDelete` leaves `other_office_payments` intact; `OtherOfficeLedgerService` dynamically projects lower `Total Payable` and surfaces `Credit = MAX(Paid - Total Payable, 0)`. Future bookings for that same `other_office_id` increase `Total Payable`, automatically consuming that office's credit balance in projection.
  3. **Manual Settlement Status Toggle (`is_settled`):** Explicit Admin toggle updates `other_offices.is_settled` and `settled_at` without touching `other_office_payments` or `Total Payable`/`Remaining`/`Credit` math.

---

### K. Office Expense & Monthly Net Income Workflow (`Module 9 — office_expense_categories`, `office_expenses`)

- **Approved Rules (`DEC-E01`, `DEC-E02`, `PDR-15`):**
  - `8` seeded categories: `Office Rent`, `Electricity`, `Tea / Pantry`, `Internet / Phone`, `Stationery`, `Inventory`, `Cleaning Materials`, `Other Office Expenses`.
  - **`expense_date` determines the reporting month** (`DEC-E02`).
  - `receipt_path` attachment is **optional** (`NULL` permitted).
  - Admin can edit or delete expense entries directly (`DEC-E02`), updating monthly Net Office Income dynamically.
  - Exact Monthly Income Formulas (strictly keeping `7` accounting metrics distinct):
    ```text
    Monthly LDR Commission Income (Month M)
      = SUM(bookings.ldr_commission_amount) WHERE travel_date IN Month M
        -- Includes Direct Office 10% + Agent 5% + Other Office 10% ONLY
        -- Excludes Agent Commission (10%) & Other Office Share (90%)

    Monthly Office Expenses (Month M)
      = SUM(office_expenses.amount) WHERE expense_date IN Month M

    Monthly Net Office Income (Month M)
      = Monthly LDR Commission Income (Month M) - Monthly Office Expenses (Month M)
    ```

- **Proposed Workflow:**
  1. **Expense Entry (`OfficeExpenseService::create`):** Admin chooses `expense_date`, `category_id` (from `office_expense_categories`), `description`, `amount > 0`, `payment_mode`, optional `paid_to`, optional `receipt` file upload (stored cleanly in private local storage if uploaded), and `notes`. Copies `category_name_snapshot`, saves `created_by`.
  2. **Edit / Delete (`OfficeExpenseService::update` / `delete`):** Admin updates expense fields (`updated_by` recorded; replaced/removed receipt file cleaned safely) or deletes record inside `DB::transaction`. Monthly reporting aggregations reflect changes immediately.

---

## 2. Authoritative State Transitions Summary

### 2.1 Owner Voucher State Machine (`workflow_status` & `settlement_status`)

| Current `workflow_status` | Action & Actor | Guard / Precondition | Next `workflow_status` | Side Effects & Financial Snapshot Rules |
|---|---|---|---|---|
| *(None)* | Create Preview (`Admin`) | Valid `bus_id`, non-duplicate `(bus_id, start, end)` (`uq_owner_vouchers_bus_period`) | `draft` | Creates `owner_vouchers` (`draft`) + `owner_voucher_bookings` lines; flags `is_negative_payable_flagged` if supplies `> net_owner_payable`; leaves prior `owner_payments` intact (`NULL` or linked). |
| `draft` | Finalize (`Admin`) | Locked voucher + period bookings + supplies + eligible `owner_payments` | `finalized` | Freezes all snapshot aggregates (`DEC-SP04` Option A); binds eligible `owner_payments` (`owner_voucher_id = voucher.id`); sets `finalized_at`, `finalized_by`; updates `settlement_status` (`settled` if `remaining_payable <= 0`, else `not_settled`). |
| `finalized` | Underlying `daily_bus_supplies` edited (`Admin`) | Always permitted (`DEC-SP01`) | **`finalized` (Unchanged)** | **Live Owner Ledger updates immediately; Finalized Voucher snapshot stays frozen** (`DEC-SP04` Option A). Informational alert shown. |
| `finalized` | Attempt Booking Delete / Pre-Finalization Payment Edit | Linked `owner_voucher_bookings` joins `workflow_status = 'finalized'` | **BLOCKED** | Transaction aborts; Admin must Reopen first (`DEC-B05`, `DEC-P06`). |
| `finalized` | Reopen (`Admin-Only` — `DEC-S05`) | Authenticated `Admin` role | `reopened` | Sets `reopened_at`, `reopened_by`, `reopen_reason`. Unlocks booking edits/deletions and payment reversals. **Preserves all `owner_payments` without duplication or loss.** |
| `reopened` | Recalculate & Re-Finalize (`Admin`) | Valid updated period data | `finalized` | Refreshes bookings/supplies/`DEC-V03` counts & recomputes `earlier_owner_payments_total` from canonical `owner_payments`; freezes new snapshot. |
| `draft` / `finalized` / `reopened` | Record `owner_payments` (`Admin`) | `amount > 0` | *(Unchanged)* | Updates canonical `owner_payments`, refreshes `earlier_owner_payments_total`, `remaining_payable`, and `settlement_status` (`not_settled` ↔ `settled`). |

### 2.2 Payment Correction & Customer Credit States

- **`booking_payments.entry_type`:** `payment` (`+`, `reversed_payment_id IS NULL`) → superseded once by `reversal` (`-`, `reversed_payment_id = superseded.id`) + paired `replacement` (`+`, `replacement_for_reversal_id = reversal.id`, same `root_payment_id`), repeatable sequentially across `replacement` rows (`PDR-09`). Direct edit permitted **only** on `entry_type = 'payment'` when no linked voucher is `finalized`.
- **`customer_credits.status`:** Created strictly as `unallocated` after explicit Admin confirmation (`DEC-P05`) → survives booking deletion (`source_booking_id = NULL`) → `resolved` only via manual Admin administrative action (never auto-allocated).

---

## 3. Transaction Boundaries, Locking & Financial Integrity Matrix

> Every mutating financial workflow executes inside `DB::transaction(...)` (`InnoDB` `REPEATABLE READ` + explicit pessimistic `lockForUpdate()`). None of these classes/methods have been implemented or tested yet.

| Critical Workflow | Entry Conditions & Auth | Key Validation Rules | Data Read & Written | Transaction Boundary & `lockForUpdate()` | Success / Failure & Rollback Behavior |
|---|---|---|---|---|---|
| **1. Booking + Seat Allocation** (`BookingService::create`) | Auth + `role:Admin`; active `Bus`, `Route`, optional `Agent`/`OtherOffice` | All `DEC-B03` mandatory fields; `seats.count === number_of_seats`; normalized unique seats; `other_office` sets `owner_id = NULL` (`PDR-07`) & `bus_id NOT NULL` | **Read:** `buses`, `bus_owners`, `routes`, `travel_agents`, `other_offices`, `booking_seats` slot<br>**Write:** `bookings`, `booking_seats` *(+ optional initial `booking_payments`)* | Single `DB::transaction` wrapping booking + seats (+ initial payment if provided); unique physical lock via `uq_booking_seats_slot` | **Success:** Atomic booking + seats committed.<br>**Fail (`1062` seat clash / validation):** Full rollback; zero partial booking without seats. |
| **2. Booking Payment Recording** (`BookingPaymentService::recordInstallment`) | Auth + `role:Admin`; target `bookings` exists | `1 payment = 1 booking` (`DEC-P04`); `amount > 0`; valid mode/channel; excess `> remaining` requires Admin confirmation (`DEC-P05`) | **Read:** `bookings`, `booking_payments`<br>**Write:** `booking_payments` *(+ `customer_credits` if confirmed excess)* | Single `DB::transaction`; **`lockForUpdate()` on `bookings`** before summing receipts | **Success:** Updates outstanding (and Owner transfer due if `direct_owner_driver`).<br>**Fail (unconfirmed excess / invalid mode):** Full rollback; nothing posted. |
| **3. Payment Reversal & Replacement** (`BookingPaymentService::reverseAndReplace`) | Auth + `role:Admin` (`DEC-P03`); booking not inside `finalized` voucher (`DEC-P06`) | `PDR-09` cross-row rules: `$superseded` unreversed (`payment`\|`replacement`), `reversal.amount = -(superseded.amount)`, identical `booking_id` & `collection_channel`, true `entry_type='payment'` `root_payment_id`, valid `correction_reason` | **Read:** `bookings`, `owner_voucher_bookings`, `owner_vouchers`, `superseded` & `root` payment rows<br>**Write:** 1 `reversal` + 1 `replacement` in `booking_payments` | Single `DB::transaction`; **`lockForUpdate()`** on `bookings`, linked vouchers, `$superseded`, and `$root` | **Success:** Both contra rows commit together; net balance reflects exact correction.<br>**Fail (`CHECK`, `uq_bp_reversed_payment`, `finalized` voucher, mismatch):** Full rollback. |
| **4. Customer Excess Credit** (`BookingPaymentService::recordExcessWithCredit`) | Auth + `role:Admin`; explicit confirmation flag | `excess > 0`; `admin_confirmed_by = Admin` (`DEC-P05`) | **Read:** `bookings`, `booking_payments`<br>**Write:** `booking_payments` (if `remaining > 0`), `customer_credits` (`unallocated`) | Single `DB::transaction`; **`lockForUpdate()` on `bookings`** | **Success:** Allocated receipt & unallocated credit persisted distinctly.<br>**Fail (no Admin confirm):** Halts before write; full rollback on DB error. |
| **5. Owner Voucher Finalization** (`OwnerVoucherService::finalize`) | Auth + `role:Admin`; voucher in `draft` or `reopened` | Valid `bus_id`, non-duplicate period (`DEC-V02`); excludes `other_office`; checks `net < supplies` flag | **Read:** `owner_vouchers`, `bookings`, `daily_bus_supplies`, `booking_payments`, `owner_payments`<br>**Write:** `owner_vouchers`, `owner_voucher_bookings`, `owner_payments.owner_voucher_id` | Single `DB::transaction`; **`lockForUpdate()`** on `owner_vouchers`, target `bookings`, `daily_bus_supplies`, eligible `owner_payments` | **Success:** Snapshots frozen (`DEC-SP04` Option A); pre-voucher payouts linked without duplication.<br>**Fail:** Rollback leaves prior `draft`/`reopened` intact. |
| **6. Owner Voucher Reopening** (`OwnerVoucherService::reopen`) | Auth + `role:Admin` (`DEC-S05`); voucher currently `finalized` | Non-Admin forbidden; existing `owner_payments` never deleted/duplicated | **Read:** `owner_vouchers`, `owner_payments`<br>**Write:** `owner_vouchers` (`workflow_status = 'reopened'`, `reopened_by`, `reopened_at`, `reopen_reason`) | Single `DB::transaction`; **`lockForUpdate()` on `owner_vouchers`** | **Success:** Unlocks period bookings/payments/recalculation safely.<br>**Fail:** Stays `finalized`. |
| **7. Owner Payment Recording** (`OwnerPaymentService::record`) | Auth + `role:Admin`; `DEC-S01`/`S02` (no approval gate) | Active `Bus` + `Owner`; `amount > 0`; optional `owner_voucher_id` belongs to same `bus_id` | **Read:** `buses`, `bus_owners`, optional `owner_vouchers`<br>**Write:** `owner_payments` *(+ cached `remaining_payable` / `settlement_status` on linked voucher if set)* | Single `DB::transaction`; **`lockForUpdate()`** on linked `owner_vouchers` (when provided) | **Success:** Pre-voucher or voucher payout recorded cleanly.<br>**Fail:** Full rollback. |
| **8. Other Office Payment & Toggle** (`OtherOfficeLedgerService::recordPayment` / `toggleSettled`) | Auth + `role:Admin` | `other_office_id` valid; `amount > 0`; zero Owner FK; `is_settled` never touches monetary sums | **Read:** `other_offices`<br>**Write:** `other_office_payments` (or `other_offices.is_settled`, `settled_at`) | Single `DB::transaction`; **`lockForUpdate()` on `other_offices`** | **Success:** Isolated payout/status saved.<br>**Fail:** Full rollback. |
| **9. Daily Bus Supply Entry / Edit / Delete** (`DailyBusSupplyService`) | Auth + `role:Admin` (`DEC-SP01`–`SP03`) | Active `Bus` & `SupplyItem`; `quantity = 1` (`₹400`/`₹150`); max `1`/bus/day (`uq_daily_bus_supplies_slot`) | **Read:** `buses`, `bus_owners`, `supply_items`, `owner_vouchers` (for advisory notice)<br>**Write:** `daily_bus_supplies` | Single `DB::transaction` on insert/update/delete; physical unique slot lock | **Success:** Live Owner Ledger updates immediately; finalized vouchers remain frozen (`DEC-SP04`).<br>**Fail (duplicate slot / DB error):** Rollback; error banner shown. |
| **10. Permanent Booking Deletion** (`BookingService::permanentDelete`) | Auth + `role:Admin` (`DEC-B04`) | **No `finalized` linked voucher** (`DEC-B05`); reverse-chain delete for `booking_payments`; zero financial data in `DEC-B05-log` | **Read:** `bookings`, `owner_voucher_bookings`, `owner_vouchers`, `booking_payments`<br>**Write/Delete:** `owner_voucher_bookings` (`draft`/`reopened` only), `booking_payments` (reverse order), `bookings` (`CASCADE` seats, `SET NULL` credits), `booking_deletion_logs` *(retains `other_office_payments`)* | Single `DB::transaction`; **`lockForUpdate()`** on `bookings`, `owner_voucher_bookings`, `owner_vouchers`, `booking_payments` | **Success:** Seats freed, non-financial deletion logged, `customer_credits` & `other_office_payments` preserved.<br>**Fail (`finalized` guard / FK error):** Full rollback; nothing deleted. |

---

## 4. Cross-Module Operational Rules & Safeguards Check

1. **Zero Ledger Leakage (`Owner` vs `Other Office`):** `other_office` bookings never touch `owner_id`, `owner_vouchers`, `owner_voucher_bookings`, or `owner_payments`; `other_office_payments` never mix with Bus Owner balances or credits (`DEC-O01`).
2. **Non-Computational `other_offices.is_settled`:** Excluded from `Total Payable`, `Paid`, `Remaining`, and `Credit` projections across `M3`, `M8`, and `M10`.
3. **Finalized Voucher Snapshot Protection (`DEC-SP04` Option A):** Editing/deleting `daily_bus_supplies` updates Live Owner Ledger (`M7` projection) while keeping frozen `finalized` `owner_vouchers` immutable until explicit Admin `Reopen`.
4. **Pending / Deferred Questions Not Invented:** Hypothetical payment multi-replacement splitting beyond `DEC-P06` (`PDR-09`), custom commission override precedence (`DEC-C01`), multi-bus consolidated vouchers (`DEC-V01`), and multi-user staff provisioning (`DEC-U02`/`DEC-U03`) remain deferred/pending without invention (`PDR-02` retain `email_otps` untouched & `PDR-06` exclude `passenger_notes` are confirmed final decisions).
