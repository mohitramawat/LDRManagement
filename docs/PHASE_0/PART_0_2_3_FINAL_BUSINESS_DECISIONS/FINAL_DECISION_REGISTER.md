# Final Consolidated Decision Register — Part 0.2.3

Preserves every historical decision ID across Part 0.2 (`26` original IDs), Part 0.2.1 (`8` IDs), and Part 0.2.3 (`2` new IDs: `DEC-B05-log`, `DEC-SP04`) without deleting or renaming any ID.

## Exact Decision Count Reconciliation
*(Note: Earlier Part 0.2 / 0.2.1 prose described `33 (25 + 8)` IDs due to miscounting the `26` original Part 0.2 IDs as `25`. Verified line-by-line count below establishes exact totals:)*

| Status Classification | Count | Exact Decision IDs |
|---|---:|---|
| **Resolved — Active in Initial Release** | **`32`** | `DEC-C02`, `DEC-B01`, `DEC-B02`, `DEC-B03`, `DEC-B04`, `DEC-B05`, `DEC-B05-log`, `DEC-B06`, `DEC-P01`, `DEC-P02`, `DEC-P03`, `DEC-P04`, `DEC-P05`, `DEC-P06`, `DEC-S01`, `DEC-S02`, `DEC-S03`, `DEC-S04`, `DEC-S05`, `DEC-V02`, `DEC-V03`, `DEC-O01`, `DEC-SP01`, `DEC-SP02`, `DEC-SP03`, `DEC-SP04`, `DEC-E01`, `DEC-E02`, `DEC-R01`, `DEC-R02`, `DEC-R03`, `DEC-U01` |
| **Resolved — Deferred to Future Enhancement Scope** | **`3`** | `DEC-C01` *(custom overrides disabled initially; wait for precedence approval)*, `DEC-V01` *(per-bus vouchers initially; multi-bus consolidated voucher deferred)*, `DEC-U03` *(Admin-initiated staff password reset applies to future multi-user activation)* |
| **Total Resolved** | **`35`** | `32` active initial-release + `3` deferred-scope resolved |
| **Pending / Deferred to Future Enhancement** | **`1`** | `DEC-U02` *(future staff account lifecycle — intentionally deferred until multi-user access is approved)* |
| **Needs Clarification** | **`0`** | None remaining |
| **Grand Total Unique Decision IDs** | **`36`** | `26` (Part 0.2) + `8` (Part 0.2.1) + `2` (Part 0.2.3) |

---

## 1. Commission Decisions (`DEC-C01` – `DEC-C02`)

| ID | Original Question | Business-Owner Final Decision | Final Status | Architectural Implication |
|---|---|---|---|---|
| `DEC-C01` | Exact priority order between Default, Owner-specific, Agent-specific, and Booking-level custom commission rates. | Custom commission overrides are **disabled in the initial release** until precedence rules are separately finalized; standard commission rules (`10%` Direct, `5% + 10%` Agent, `10% + 90%` Other Office) remain active. Do not implement active custom override calculations now. | **Resolved (Deferred to Future Enhancement)** | Use snapshotted standard commission rates on bookings initially; do not activate override calculation precedence engine yet. |
| `DEC-C02` | How Agent share and Agency share split when both Owner-specific and Agent-specific rules apply. | If Owner-specific and Agent-specific custom rules conflict in a future implementation, the standard Agent Booking split of **`5%` LDR Office + `10%` Agent** applies. | **Resolved** | Deterministic fallback rule established for future custom rule phase without affecting initial standard calculations. |

---

## 2. Booking Decisions (`DEC-B01` – `DEC-B06`, `DEC-B05-log`)

| ID | Original Question | Business-Owner Final Decision | Final Status | Architectural Implication |
|---|---|---|---|---|
| `DEC-B01` | Should seat/ticket numbers be unique per `(Bus, Travel Date, Route)`, globally unique, or advisory? | Seat uniqueness is enforced per **`Bus + Travel Date + Route + Seat Number`**. Same seat number may exist for another bus, travel date, or route. No visual seat map initially. | **Resolved** | Requires seat-level validation/uniqueness keyed by `(bus, travel_date, route, seat_number)` across active non-deleted seats. |
| `DEC-B02` | Do customers require a reusable Customer Master table or inline booking storage? | **No separate reusable Customer Master table** initially. `Customer Name` and `Mobile Number` store directly on each booking; repeat customers get independent booking records. | **Resolved** | No `customers` master table in initial schema; Customer fields live directly on booking records. |
| `DEC-B03` | Which passenger fields are mandatory vs optional on each booking? | **Mandatory:** `Customer Name`, `Mobile Number`, `Number of Seats`, `Multiple Seat Numbers`, `Fare per Seat`, auto `Total Fare`. Other demographic fields are optional/not mandatory. | **Resolved** | Defines strict `NOT NULL` requirements on bookings without adding unapproved mandatory fields. |
| `DEC-B04` | Who can edit/cancel confirmed bookings and what is the cancellation flow? | **Only Admin** can edit or permanently delete bookings. Cancellation permanently deletes booking & details; no customer refund workflow; independent rebooking; finalized vouchers must be reopened first. | **Resolved** | Enforces Admin-only authorization and finalized-voucher guard before permanent deletion. |
| `DEC-B05` | How should linked payments and finalized vouchers behave when a cancelled booking is permanently deleted? | If a booking is inside a **Finalized Owner Voucher**, **Admin must reopen the voucher first**. Booking deletion then proceeds, permanently deleting booking details and linked payment records *(for Other Office post-payment deletion, see `DEC-O01`)*. | **Resolved** | Atomic deletion transaction gated behind non-finalized voucher status check (`Draft`/`Reopened`). |
| `DEC-B05-log` | *(New Part 0.2.3)* What audit record remains after permanent booking deletion? | Retain a **non-financial deletion activity record** storing ONLY: **who deleted the booking**, **when it was deleted**, and **booking reference**. Must NOT retain financial/payment details or act as a hidden financial archive. | **Resolved** | Lightweight non-financial activity log entry written on permanent deletion; excludes fare/payment columns. |
| `DEC-B06` | Does permanent delete / independent rebook apply only to Other Office or all 3 booking types? | Applies uniformly to **Direct Office, Agent, and Other Office bookings** (`DEC-O01` governs Other Office overpayment credit). | **Resolved** | Single unified deletion workflow across all booking types with type-appropriate settlement impact. |

---

## 3. Payment Decisions (`DEC-P01` – `DEC-P06`)

| ID | Original Question | Business-Owner Final Decision | Final Status | Architectural Implication |
|---|---|---|---|---|
| `DEC-P01` | How are customer refunds recorded and approved? | **No separate Customer Refund workflow** exists. | **Resolved** | No `customer_refunds` module or table in initial release. |
| `DEC-P02` | Contra reversal entry vs direct payment edit. | Before voucher finalization: **direct payment edits** permitted. After voucher finalization: reopen voucher first, then **reversal + replacement entries**. | **Resolved** | Payment entity needs reversal/replacement linkage and original payment reference metadata. |
| `DEC-P03` | Which roles can record payment edits, reversals, or corrections? | **Only Admin** can edit, correct, or reverse customer payments (single-Admin initial release). | **Resolved** | Enforces Admin-only authorization on all payment corrections/reversals. |
| `DEC-P04` | Can one customer payment be allocated across multiple separate bookings/tickets? | **One payment belongs to one booking only.** No multi-booking payment allocation pivot in initial release. *(Multi-seat in one booking and multiple installments per booking remain active.)* | **Resolved** | Direct 1-to-many relationship from Booking to Customer Payments; eliminates pivot table complexity. |
| `DEC-P05` | Block payments exceeding Remaining Outstanding or allow excess? | Excess above `Remaining Outstanding` requires **Admin confirmation** and is recorded separately as **unallocated Customer Credit**. Never auto-allocate to another booking. | **Resolved** | Separate Customer Credit concept distinct from allocated booking payment lines. |
| `DEC-P06` | Exact boundary between direct edits vs contra reversals & finalized voucher behavior. | Pre-finalization = direct edit allowed. Post-finalization = **reopen associated voucher first**, then execute traceable **reversal + replacement entries** keeping original payment reference. | **Resolved** | Locks pre-reversal mutation of payments tied to Finalized vouchers until voucher state transitions to `Reopened`. |

---

## 4. Owner Settlement, Voucher & Other Office Decisions (`DEC-S01`–`DEC-S05`, `DEC-V01`–`DEC-V03`, `DEC-O01`)

| ID | Original Question | Business-Owner Final Decision | Final Status | Architectural Implication |
|---|---|---|---|---|
| `DEC-S01` | Approval workflow for Owner or Other Office settlements? | **No separate approval workflow** for Owner or Other Office payments. | **Resolved** | Direct posting of settlement transactions by Admin. |
| `DEC-S02` | Multiple partial payouts before/after voucher end? | Pre-voucher Owner partial payouts & Other Office partial settlements allowed without creating new vouchers; finalized voucher lists prior payments with dates & amounts. | **Resolved** | Independent settlement payments linked per Bus/Owner (optional voucher period association) and per Other Office. |
| `DEC-S03` | Historical opening balances at initial go-live? | **All Owner ledgers start from zero**; no historical opening balances required at go-live. | **Resolved** | Eliminates historical cutover opening-balance import workflow initially. |
| `DEC-S04` | Include prior unpaid voucher balances automatically in current voucher payable? | Previous period unpaid balances are **displayed separately in the Owner Ledger** and **must NOT be automatically added** to the current period's voucher payable. | **Resolved** | Each voucher reflects its own period's trips, supplies, and linked/period payouts without auto-merging prior voucher arrears. |
| `DEC-S05` | Voucher lifecycle states and who can reopen finalized vouchers? | Statuses: `Draft / Pending`, `Finalized`, `Reopened`, `Settled / Not Settled`. **Only Admin** can reopen finalized vouchers; preserves prior payments intact without duplication. | **Resolved** | Explicit voucher status state machine with Admin-only reopen guard and non-duplicating payment linkage. |
| `DEC-V01` | Combine multiple buses of one Owner into one consolidated voucher initially? | Initial release generates **separate Owner Vouchers per Bus Number**. Consolidated multi-bus vouchers are deferred as a **Future Enhancement**. | **Resolved (Deferred to Future Enhancement)** | Each initial voucher binds strictly to a single Bus Number snapshot. |
| `DEC-V02` | Sequential voucher date ranges & overlapping custom range rules? | Normal periods run sequentially (`7d`, `10d`, `1m`, `Custom`); prevent duplicate exact range in normal workflow with `"already exists"` indicator; no complex overlap locking initially. | **Resolved** | Simple duplicate check on `(Bus Number, Start Date, End Date)` instead of complex date-interval overlap lock tables. |
| `DEC-V03` | How are Trip Count and Total Seats computed on Owner PDF? | **One trip = distinct `Bus + Travel Date + Route`** (multiple bookings on same combination = 1 trip). Total seats = `SUM(number_of_seats)`. | **Resolved** | Deterministic real aggregation rules from actual booking snapshots. |
| `DEC-O01` | Other Office cancellation after partial/full settlement payments? | On permanent deletion of a paid Other Office booking: **keep received payment record**, recalculate payable, show excess as a **credit balance in that Other Office Ledger**, allow offsetting future payable for the **same Other Office** only, and **never transfer to an Owner Ledger**. | **Resolved** | Other Office payment records persist independently of deleted bookings so isolated office-specific credit balances stay accurate. |

---

## 5. Supply Management Decisions (`DEC-SP01` – `DEC-SP04`)

| ID | Original Question | Business-Owner Final Decision | Final Status | Architectural Implication |
|---|---|---|---|---|
| `DEC-SP01` | Can daily supply entries be edited/deleted after entry and after voucher finalization? | **Admin can edit/delete supply entries at any time**, including after voucher finalization. | **Resolved** | Do not hard-block supply edits after voucher finalization; pair with `DEC-SP04` snapshot protection. |
| `DEC-SP02` | Who approves or executes supply corrections? | **Admin-only** supply edits/deletions; **no separate supply correction approval workflow**. | **Resolved** | Simple Admin edit/delete flow without multi-step approval state. |
| `DEC-SP03` | Separate explicit before/after historical supply correction log table? | **No separate before/after supply correction history table** required. | **Resolved** | No dedicated supply edit-diff history table needed initially. |
| `DEC-SP04` | *(New Part 0.2.3)* When Admin edits/deletes supply entries after voucher finalization, should finalized vouchers recalculate or preserve snapshot? | **Option A — Preserve finalized voucher snapshot.** Later supply edits affect current ledger calculations, while existing finalized vouchers must NOT auto-recalculate. To update a finalized voucher, **Admin must reopen it first**; prior Owner payments remain intact and never duplicate. | **Resolved** | Finalized Owner Vouchers store frozen calculation & itemized supply snapshots so later supply mutations update live ledgers without silently mutating finalized PDFs. |

---

## 6. Expenses, Routes, Buses & Users Decisions (`DEC-E01`–`DEC-E02`, `DEC-R01`–`DEC-R03`, `DEC-U01`–`DEC-U03`)

| ID | Original Question | Business-Owner Final Decision | Final Status | Architectural Implication |
|---|---|---|---|---|
| `DEC-E01` | Is an Office Expense tracking module required? | Separate **Office Expense Management** (`8` categories) feeding `Net Office Income = LDR Commission Income - Monthly Office Expenses`. | **Resolved** | Dedicated expense records grouped by `Expense Date` month. |
| `DEC-E02` | Can expenses be edited/deleted and is Receipt/Bill mandatory? | `Expense Date` determines reporting month; **Admin can edit and delete** expenses; **Receipt/Bill upload is optional**; edits update monthly reporting. | **Resolved** | Nullable receipt storage and dynamic monthly aggregation from active expense records. |
| `DEC-R01` | Can a bus operate multiple routes over time without route-locking? | A bus has **no permanently fixed route**; Route and Bus Number are selected independently on every booking. | **Resolved** | Bookings reference Bus and Route independently without restricting buses to one route. |
| `DEC-R02` | Bus ownership transfer handling (historical vs future transactions)? | Historical transactions keep **transaction-time Owner snapshot**; Bus Master updates for future transactions. **No separate Bus Ownership History table** required initially. | **Resolved** | Relies on transaction-time Owner snapshots across bookings, supplies, and vouchers rather than an ownership-history audit table. |
| `DEC-R03` | Can Bus Number be updated if registration changes? | **Bus Number can be edited by Admin.** Historical transaction snapshots retain the **old Bus Number**. | **Resolved** | Bookings, supplies, and vouchers must store snapshotted Bus Number text alongside reference linkage. |
| `DEC-U01` | Initial access & permission structure across roles? | Initial release has **one Admin account with full access** across all modules. No Booking Staff or Accounts Staff dashboards initially. Spatie foundations stay ready for future expansion. | **Resolved** | Single-Admin dashboard & full-access gates initially; staff permission matrices wait for future multi-user phase. |
| `DEC-U02` | Future staff user provisioning and soft deactivation lifecycle? | Intentionally **deferred until multi-user access is approved**. Do not build staff management workflows initially. | **Pending / Deferred to Future Enhancement** | Preserve user table extensibility (`Spatie` already installed) without building staff lifecycle UI/controllers in initial scope. |
| `DEC-U03` | How should future staff password resets work? | Future staff password reset **may be initiated by Admin** *(future multi-user enhancement scope)*. | **Resolved (Future Multi-User Scope)** | Admin-initiated password reset to be implemented only when multi-user staff access (`DEC-U02`) is activated. |
