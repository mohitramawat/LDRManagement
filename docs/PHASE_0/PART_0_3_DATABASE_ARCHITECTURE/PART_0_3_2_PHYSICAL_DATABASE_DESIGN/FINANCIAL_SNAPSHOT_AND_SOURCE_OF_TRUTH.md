# Financial Snapshot Strategy & Authoritative Source of Truth — Part 0.3.2

Defines what is copied at transaction time vs derived dynamically, ensuring **zero duplicate financial sources of truth** and complete protection of historical records across master edits and **`DEC-SP04` Option A**.

---

## 1. Authoritative Source of Truth Matrix (6 Critical Accounting Contexts)

| # | Accounting Context | Authoritative Source of Truth Table(s) | Must NOT Be Read From | Why / Financial Rule |
|---|---|---|---|---|
| 1 | **Current Master Data** *(Dropdowns, current bus owner, active status)* | `bus_owners`, `buses`, `routes`, `travel_agents`, `other_offices`, `supply_items`, `office_expense_categories` | Historical snapshot columns on `bookings` or `owner_vouchers` | Masters govern **future** transactions (`DEC-R02`, `DEC-R03`). |
| 2 | **Historical Booking Calculations & Commissions** | `bookings` (`total_fare`, `ldr_commission_*`, `agent_commission_*`, `other_office_share_*`, `owner_payable_before_supplies`) + `booking_seats` + `booking_payments` | Live `buses.owner_id`, `buses.bus_number`, `routes.route_name`, or `travel_agents` master rates | Guarantees bus renumbering (`DEC-R03`), owner transfers (`DEC-R02`), or future commission changes (`DEC-C01`) never recalculate past bookings. |
| 3 | **Current Bus Owner Ledger** *(Live Running Balance)* | Live SQL aggregation of:<br>• `+ bookings.owner_payable_before_supplies` (`direct_office`, `agent` ONLY)<br>• `- daily_bus_supplies.total_amount` *(live Admin-edited values)*<br>• `- booking_payments.amount` (`collection_channel = direct_owner_driver`)<br>• `- owner_payments.amount` | Frozen `owner_vouchers` snapshot totals *(which only reflect period PDFs at finalization)* or `other_office_payments` | Satisfies **`DEC-SP04` Option A** (later supply edits update current Owner Ledger immediately), starts from `₹0` (`DEC-S03`), excludes `Other Office`, and tracks prior unpaid vouchers separately (`DEC-S04`). |
| 4 | **Finalized Owner Voucher** *(PDF & Frozen Statement)* | `owner_vouchers` (frozen aggregate snapshot columns) + `owner_voucher_bookings` (frozen line items) + `owner_payments` (`payment_date`, `amount` linked to voucher/period) | Live `daily_bus_supplies` table once `workflow_status = 'finalized'` | **Critical `DEC-SP04` Option A:** Once `finalized`, editing `daily_bus_supplies` (`₹400 -> ₹300`) updates **#3 Current Owner Ledger**, NOT this **Finalized Voucher** until Admin transitions `finalized -> reopened` and refreshes it. Owner PDF projection explicitly omits `gross_fare_total`, `ldr_commission_total`, and `agent_commission_total`. |
| 5 | **Other Office Ledger** *(90% Payable, Paid, Credit)* | Exclusively monetary SQL aggregation:<br>• `Total Payable = SUM(bookings.other_office_share_amount)` (`other_office`)<br>• `Paid Amount = SUM(other_office_payments.amount)`<br>• `Remaining Balance = MAX(Total Payable - Paid Amount, 0)`<br>• `Credit Balance = MAX(Paid Amount - Total Payable, 0)` | `bus_owners`, `owner_vouchers`, `owner_payments`, or `booking_payments` | Enforces complete isolation (`DEC-O01`). `bookings.bus_id` selects a valid Bus (`buses.id`), while `bookings.owner_id` stays `NULL`. Deleting a paid `other_office` booking lowers `Total Payable` while retaining `other_office_payments`, creating an isolated `Credit Balance` for that `other_office_id`. **`other_offices.is_settled` is strictly an independent manual settlement-status indicator and is excluded from all financial arithmetic.** |
| 6 | **Unallocated Customer Credit** | `customer_credits` (`status = 'unallocated'`) | `booking_payments` (`SUM(amount)`) | Strictly separates Admin-confirmed excess (`DEC-P05`) from allocated booking installments; never auto-allocates to other bookings. |

---

## 2. Mandatory Transaction-Time Snapshot Field Mapping

Every snapshot value listed below is copied at write/finalization time inside `DB::transaction(...)` and never recomputed from mutable master rows afterward:

| Target Table | Snapshot Column(s) | Copied From (At Write Time) | Triggering Business Rule |
|---|---|---|---|
| `bookings` | `bus_number_snapshot` | `buses.bus_number` | `DEC-R03` & `CONFIRMED` Other Office Bus Master rule: preserves `Bus Number` across all `3` booking types. |
| `bookings` | `owner_id`, `owner_name_snapshot` | `buses.owner_id` → `bus_owners.name` *(Strictly `NULL` if `other_office`)* | `DEC-R02` & `DEC-O01`: Ownership transfers affect future `direct`/`agent` bookings only; `other_office` always keeps `NULL` owner isolation. |
| `bookings` | `route_name_snapshot` | `routes.route_name` | Route label changes never corrupt history. |
| `bookings` | `agent_name_snapshot` / `other_office_name_snapshot` | `travel_agents.name` / `other_offices.office_name` | Preserves booking source identity at sale time. |
| `bookings` | `fare_per_seat`, `total_fare`, `number_of_seats`, `seat_numbers_summary` | Validated booking inputs | Locks multi-seat fare base. |
| `bookings` | `ldr_commission_rate/amount`, `agent_commission_rate/amount`, `other_office_share_rate/amount`, `owner_payable_before_supplies` | Active standard rules (`10%` / `5%+10%` / `10%+90%`) | Commission snapshotted on full `total_fare`; independent of future rule changes (`DEC-C01`). |
| `booking_payments` | `payment_reference`, `original_payment_reference_snapshot` | Generated / reversed `booking_payments` row | `DEC-P06`: Traces reversal & replacement back to original receipt ref. |
| `customer_credits` | `source_booking_reference_snapshot`, `customer_name`, `customer_mobile`, `credit_amount` | Source `bookings` row & Admin-confirmed excess | `DEC-P05`: Retains context even if `source_booking_id` becomes `NULL` after booking deletion. |
| `daily_bus_supplies` | `bus_number_snapshot`, `owner_id`, `owner_name_snapshot`, `supply_item_name_snapshot`, `applied_rate`, `total_amount` | `buses`, `bus_owners`, `supply_items` (`₹400` / `₹150`) | Historical supply rates preserved across future catalog changes. |
| `owner_vouchers` | `bus_number_snapshot`, `owner_name_snapshot`, `routes_summary_snapshot`, `total_trips_count`, `total_seats_count`, `gross_fare_total`, `ldr_commission_total`, `agent_commission_total`, `net_owner_payable`, `bedsheet_*`, `water_bottle_*`, `final_owner_payable`, `direct_owner_receipts_total`, `earlier_owner_payments_total`, `remaining_payable` | Frozen period aggregates from `bookings`, `daily_bus_supplies`, `booking_payments`, `owner_payments` | **`DEC-SP04` Option A:** Preserves exact finalized statement until Admin `reopens`. **`DEC-V03`:** Trip count = `COUNT(DISTINCT bus_id, travel_date, route_id)`. |
| `owner_voucher_bookings` | `booking_reference_snapshot`, `travel_date_snapshot`, `route_id_snapshot`, `number_of_seats_snapshot`, `gross_fare_snapshot`, `ldr_commission_snapshot`, `agent_commission_snapshot`, `net_owner_payable_snapshot` | Included `bookings` rows | Preserves line-level breakdown frozen on `Finalized` voucher. |
| `owner_payments` / `other_office_payments` | `bus_number_snapshot` / `owner_name_snapshot` / `other_office_name_snapshot` | Master tables at payout date | Settlement receipts keep original labels after master edits. |
| `office_expenses` | `category_name_snapshot` | `office_expense_categories.name` | Monthly expense reports retain category labels cleanly. |
| `booking_deletion_logs` | `booking_reference` | Deleted `bookings.booking_reference` | **`DEC-B05-log`:** Strictly non-financial reference only. |

---

## 3. Payment, Reversal, Reopening & Monthly Income Mechanics

### 3.1 Voucher Snapshot Lifecycle (`DEC-SP04` & `DEC-S05`)
1. **Create (`draft`):** Aggregates period Direct/Agent bookings (`owner_voucher_bookings`), supplies (`daily_bus_supplies`), direct receipts, and eligible `owner_payments` (`owner_voucher_id IS NULL` or already linked to this voucher). Flags `is_negative_payable_flagged = 1` if supplies exceed `net_owner_payable`.
2. **Finalize (`finalized`):** Locks snapshot columns on `owner_vouchers` and links pre-voucher payouts by setting `owner_payments.owner_voucher_id = voucher.id` *(inside one row, never copying payments into a duplicate ledger table)*.
3. **Supply Edited Later (`DEC-SP04` Option A):** Admin edits `daily_bus_supplies` (`₹400 -> ₹300`). Live Owner Ledger recalculates immediately (`-₹300`). `owner_vouchers` (`workflow_status = 'finalized'`) stays untouched (`-₹400`).
4. **Admin Reopen (`reopened`):** Only Admin runs `Reopen`. Transitions `workflow_status -> 'reopened'` cleanly. `owner_payments` rows remain **unchanged and unduplicated** because they stay stored once in `owner_payments`. When Admin clicks recalculate/refinalize, `owner_vouchers` refreshes booking & supply figures and recomputes `earlier_owner_payments_total = SUM(owner_payments.amount)` cleanly!

### 3.2 Payment Reversal & Replacement Chain Semantics (`PDR-09`, `DEC-P06` — `Correction B`)

- **Pre-Finalization (`DEC-P02`):** If the booking has no `finalized` link in `owner_voucher_bookings`, Admin may edit `booking_payments` (`entry_type = 'payment'`) directly without inserting reversal rows.
- **Post-Finalization (`DEC-P06`):** Direct mutation is blocked until Admin transitions the finalized voucher to `reopened` (`DEC-S05`). Why `3` dedicated self-FK columns (`reversed_payment_id`, `replacement_for_reversal_id`, `root_payment_id`) replace a single overloaded `reversed_payment_id`: one column cannot cleanly distinguish *which row a reversal cancels* from *which reversal a replacement replaces*, cannot physically prevent reversing the same row twice (`UNIQUE(reversed_payment_id)`), and forces recursive SQL on multi-correction chains.

#### Worked Chain Example (Including Sequential Multi-Correction)
```text
Row #101 (Original):    PAY-001 | entry_type='payment'     | +₹1,000 | reversed=NULL | repl_for=NULL | root=NULL
   ──Correction #1 (₹1,000 → ₹900, reason: "Wrong UPI entry")──
Row #102 (Reversal):    PAY-002 | entry_type='reversal'    | -₹1,000 | reversed=101  | repl_for=NULL | root=101 | orig_ref='PAY-001'
Row #103 (Replacement): PAY-003 | entry_type='replacement' | +₹  900 | reversed=NULL | repl_for=102  | root=101 | orig_ref='PAY-001'
   Effective Collection = +1,000 - 1,000 + 900 = ₹900
   ──Correction #2 (₹900 → ₹950, reason: "Corrected cash balance")──
Row #104 (Reversal):    PAY-004 | entry_type='reversal'    | -₹  900 | reversed=103  | repl_for=NULL | root=101 | orig_ref='PAY-001'
Row #105 (Replacement): PAY-005 | entry_type='replacement' | +₹  950 | reversed=NULL | repl_for=104  | root=101 | orig_ref='PAY-001'
   Effective Collection = +1,000 - 1,000 + 900 - 900 + 950 = ₹950
```

#### Explicit Chain Rules (`1`–`10`)
1. **Which Row the Reversal References:** `reversal` (`#102`, then `#104`) sets **`reversed_payment_id`** directly to the exact superseded positive entry (`#101`, then `#103`). `UNIQUE(reversed_payment_id)` prevents reversing any payment row twice.
2. **Which Row the Replacement References:** `replacement` (`#103`, then `#105`) sets **`replacement_for_reversal_id`** directly to its paired `reversal` (`#102`, then `#104`) with `UNIQUE(replacement_for_reversal_id)` (`1:1` pairing; splitting one reversal into multiple replacement rows beyond `DEC-P06` is `PENDING BUSINESS-OWNER APPROVAL`).
3. **Linking Multiple Corrections:** Correction #2 reverses the active `replacement` (`#103` via `reversed_payment_id = 103`), while **every** correction row (`#102`–`#105`) sets **`root_payment_id = 101`** so `WHERE id = 101 OR root_payment_id = 101` fetches the full multi-step chain in 1 flat indexed lookup.
4. **Root Original Payment Reference Preservation:** Row `#101` stays physically intact with `payment_reference = 'PAY-001'`, and every `reversal`/`replacement` copies `'PAY-001'` into **`original_payment_reference_snapshot`**.
5. **Correction Reason Preservation:** **`correction_reason`** is mandatory (`CHECK` constraint) on every `reversal` and `replacement` (`Reason 1` on `#102/#103`; `Reason 2` on `#104/#105`).
6. **How Ledger Identifies Effective Collections:** `SUM(booking_payments.amount)` grouped by `(booking_id)` or `(collection_channel)` yields exact net collected cash (`+1,000 - 1,000 + 900 = ₹900`).
7. **Excluding Reversed Entries from Successful Totals:** Algebraically, every `reversal` matches the exact negative amount and `collection_channel` of its superseded row (`#101 + #102 = ₹0`); for UI active-receipt lists, exclude rows where `EXISTS (SELECT 1 FROM booking_payments r WHERE r.reversed_payment_id = booking_payments.id)`.
8. **Counting Replacements Exactly Once:** Active `replacement` rows (`#103` initially, `#105` after Correction #2) contribute once to `SUM(amount)`; any superseded replacement (`#103`) is canceled algebraically by its `reversal` (`#104`).
9. **Unchanged Booking Ownership (`DEC-P04`):** Every row in the chain inherits **`booking_id = original.booking_id`** (`NOT NULL`), preserving strict `1 payment = 1 booking` cardinality with zero cross-booking transfers or refund workflows (`DEC-P01`).
10. **Permanent Booking Deletion Behavior (`DEC-B05`):** Because all `3` self-FKs use `ON DELETE RESTRICT ON UPDATE RESTRICT` (required so MySQL `9.1.0` allows `CHECK (chk_bp_entry_semantics)` without Error `3823`), authorized booking deletion deletes in reverse dependency order (`replacements` → `reversals ORDER BY id DESC` → `payment` roots) inside the Finalized-Voucher-guarded `DB::transaction`.

#### Database-Enforced vs Application Service-Layer Validation Boundary
Because MySQL `9.1.0` `CHECK` constraints validate single-row expressions and cannot inspect columns on referenced parent rows, correction integrity relies on two explicit layers working together inside a **single atomic `DB::transaction(...)`** with `FOR UPDATE` row locking:

| Validation Layer | Enforced By | Exact Rules Verified |
|---|---|---|
| **Database Structural Layer** | MySQL `9.1.0` `CHECK`, `UNIQUE`, & `FK` constraints (`InnoDB`) | • `chk_bp_amount_nonzero` & `chk_bp_entry_semantics` (sign of `amount`, mandatory `correction_reason`, exact null/non-null presence of `reversed_payment_id`, `replacement_for_reversal_id`, `root_payment_id`, `original_payment_reference_snapshot` by `entry_type`)<br>• `uq_bp_reversed_payment` (prevents reversing any row twice)<br>• `uq_bp_replacement_for_reversal` (`1:1` reversal-to-replacement pairing)<br>• Non-null `booking_id` & `ON DELETE RESTRICT ON UPDATE RESTRICT` self-FKs |
| **Application / Service-Layer Cross-Row Validation** *(Mandatory Inside `DB::transaction`)* | Laravel Payment Correction Service (before committing `reversal` + `replacement`) | • **Voucher Lock Check:** Verify target booking has no `finalized` voucher (must be `reopened` first per `DEC-P06`).<br>• **Same-Booking Invariant:** Reject if `reversal.booking_id != superseded.booking_id`, `replacement.booking_id != reversal.booking_id`, or `root_payment.booking_id != reversal.booking_id`.<br>• **Exact Negative Reversal Amount:** Enforce `reversal.amount === -(superseded.amount)` (`DEC-P06` contra cancellation; `superseded` must have `entry_type IN ('payment','replacement')` and must not already be reversed).<br>• **Matching Collection Channel:** Enforce `reversal.collection_channel === superseded.collection_channel` (`office_agency` vs `direct_owner_driver`).<br>• **Authentic Root Verification:** Verify `root_payment_id` points strictly to an actual `entry_type = 'payment'` row on the same booking and `original_payment_reference_snapshot === root_payment.payment_reference`.<br>• **Paired Replacement Consistency:** Verify `replacement.replacement_for_reversal_id === reversal.id`, `replacement.root_payment_id === reversal.root_payment_id`, `replacement.amount > 0`, and valid `correction_reason` on both rows.<br>• **Atomic Rejection:** Immediately roll back and reject any invalid, duplicate, cross-booking, wrong-channel, mismatched-amount, or incomplete chain. |

### 3.3 Custom Voucher Exact Duplicate vs Overlap Advisory (`Correction 4`)
- **Exact Duplicate Block (`DEC-V02` Confirmed Rule):** `uq_owner_vouchers_bus_period` (`bus_id, period_start_date, period_end_date`) blocks recreating the exact same date range for a Bus in normal workflow, paired with an `"already exists"` indicator.
- **Overlapping Custom Range Advisory (`ADR-DB-12` Non-Blocking Recommendation):** When previewing a `custom` range overlapping an existing active voucher (`draft`, `finalized`, or `reopened`) for the same `bus_id`, display a non-blocking **advisory warning** listing overlapping voucher details—without complex interval locking, auto-modifying dates, or silently blocking creation.

### 3.4 Monthly Net Office Income Derivation (`DEC-E01`, `DEC-E02`)
```text
Monthly LDR Commission Income (Month M)
  = SUM(bookings.ldr_commission_amount) WHERE travel_date IN Month M   -- (or consistent booking period)
    -- Captures 10% Direct + 5% Agent LDR + 10% Other Office LDR ONLY
    -- Excludes bookings.agent_commission_amount (10%) & bookings.other_office_share_amount (90%)

Monthly Office Expenses (Month M)
  = SUM(office_expenses.amount) WHERE expense_date IN Month M

Monthly Net Office Income (Month M)
  = Monthly LDR Commission Income (Month M) - Monthly Office Expenses (Month M)
```
*(Because `office_expenses` is editable/deletable by Admin at any time, `Net Office Income` updates live for `expense_date`'s calendar month.)*
