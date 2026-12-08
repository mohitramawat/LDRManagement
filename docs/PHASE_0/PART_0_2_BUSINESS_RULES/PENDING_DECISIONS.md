# Pending Business Decisions Register

**Updated in Part 0.2.3 (Final Business Decisions Consolidation):** Reconciles all **`36` decision IDs** (`26` original Part 0.2 IDs + `8` Part 0.2.1 IDs + `2` new Part 0.2.3 IDs: `DEC-B05-log` and `DEC-SP04`). *(Note: Prior prose referenced `33 (25 + 8)` due to an earlier count of `25` instead of the actual `26` original Part 0.2 IDs.)*

**Summary Count (Exact):**
- **Total Decision IDs Tracked:** **`36`**
- **Resolved — Active in Initial Release:** **`32`**
- **Resolved — Deferred to Future Enhancement Scope:** **`3`** (`DEC-C01`, `DEC-V01`, `DEC-U03`)
- **Total Resolved:** **`35`**
- **Pending / Deferred to Future Enhancement:** **`1`** (`DEC-U02` — Future staff account lifecycle until multi-user access is approved)
- **Needs Clarification:** **`0`**

*(For the complete Part 0.2.3 authoritative decision register, questions, owner answers, and architectural implications, see [FINAL_DECISION_REGISTER.md](../PART_0_2_3_FINAL_BUSINESS_DECISIONS/FINAL_DECISION_REGISTER.md) and [PENDING_DECISIONS_REVIEW.md](../PART_0_2_1_BUSINESS_RULES_CONSOLIDATION/PENDING_DECISIONS_REVIEW.md).)*

---

## 1. Commission Decisions

| Decision ID | Topic | Question | Why It Matters | Authoritative Part 0.2.3 Decision | Status |
|---|---|---|---|---|---|
| `DEC-C01` | Commission Precedence | What is the exact priority order between Default, Owner-specific, Agent-specific, and Booking-level custom commission rates? | Determines whether custom override calculations run initially or later. | Custom commission overrides are **disabled in the initial release** until precedence rules are separately finalized; standard commission rules (`10%` Direct, `5% + 10%` Agent, `10% + 90%` Other Office) apply. | **RESOLVED (Deferred to Future Enhancement)** |
| `DEC-C02` | Dual Custom Rules (Owner + Agent) | When both an Owner-specific rule and an Agent-specific rule apply to a Travel Agent booking, how are the Agent share and Agency share split? | Removes ambiguity in future custom-rule conflicts. | If Owner-specific and Agent-specific custom rules conflict in a future implementation, standard Agent Booking split of **`5%` LDR Office + `10%` Agent** applies. | **RESOLVED** |

---

## 2. Booking Decisions

| Decision ID | Topic | Question | Why It Matters | Authoritative Part 0.2.3 Decision | Status |
|---|---|---|---|---|---|
| `DEC-B01` | Ticket / Seat Uniqueness | Should seat numbers or ticket numbers be unique per `(Bus, Travel Date, Route)`, globally unique, or advisory only? | Prevents accidental double-booking on the same bus/date/route. | Seat uniqueness is enforced per **`Bus + Travel Date + Route + Seat Number`**. Same seat number may exist for a different bus, travel date, or route. No visual seat map in initial release. | **RESOLVED** |
| `DEC-B02` | Customer Master | Do customers require a reusable Customer Master record, or are customer details stored directly on each booking? | Defines customer data storage in Part 0.3. | **No separate reusable Customer Master table** required initially. `Customer Name` and `Mobile Number` are stored directly on each booking; repeat customers create independent booking records. | **RESOLVED** |
| `DEC-B03` | Required Passenger Fields | Which passenger fields are mandatory vs optional on each booking? | Defines form validation and NOT NULL rules. | **Mandatory:** `Customer Name`, `Mobile Number`, `Number of Seats`, `Multiple Seat Numbers`, `Fare per Seat`, auto-calculated `Total Fare`. Other demographic fields are optional/not mandatory initially. | **RESOLVED** |
| `DEC-B04` | Booking Edit & Cancellation Workflow | Who can edit or cancel a confirmed booking, and does cancellation require Admin approval or trigger automatic payment/commission reversal? | Defines edit/delete authority and rebooking flow. | **Only Admin** can edit or permanently delete bookings. Cancellation permanently deletes the booking and booking details; no separate customer refund workflow; rebooking creates an independent new booking. Finalized vouchers must be reopened first. | **RESOLVED** |
| `DEC-B05` | Permanent Delete & Payment/Voucher Dependencies | When a cancelled booking is permanently deleted, how should existing linked payments and finalized vouchers be handled? | Prevents orphaned `payments` rows or silent finalized-PDF drift. | If included in a Finalized Owner Voucher, **Admin must reopen the voucher first**, then booking details and **linked customer payments are permanently deleted**. *(For Other Office deletion overpayment credit, see `DEC-O01`.)* | **RESOLVED** |
| `DEC-B05-log` | Non-Financial Booking Deletion Activity Record | *(Added Part 0.2.3)* What audit record should remain after permanent booking deletion? | Preserves basic operational accountability without retaining financial archive rows. | Retain a **non-financial deletion activity record** storing only **who deleted the booking**, **when**, and **booking reference** — must NOT store financial or payment details. | **RESOLVED** |
| `DEC-B06` | Cancellation Scope Across Booking Types | Does the delete-or-independent-rebook workflow apply only to `Other Office Bookings` or also to `Direct Office` and `Agent Bookings`? | Defines uniform cancellation handling. | Uniform policy: permanent deletion + independent rebooking applies to **Direct Office, Agent, and Other Office bookings** (`DEC-O01` governs Other Office excess payment credit). | **RESOLVED** |

---

## 3. Payment Decisions

| Decision ID | Topic | Question | Why It Matters | Authoritative Part 0.2.3 Decision | Status |
|---|---|---|---|---|---|
| `DEC-P01` | Refund Workflow | How are customer refunds recorded and approved? | Affects office cash reconciliation and owner payable reversal. | **No separate Customer Refund workflow** exists. | **RESOLVED** |
| `DEC-P02` | Payment Reversal Process | When an erroneous payment is entered, should it be reversed via a contra/offsetting entry rather than editing the original amount? | Ensures immutable post-finalization history while keeping draft fixes simple. | Before voucher finalization: **direct payment edits** permitted. After voucher finalization: reopen voucher first and use **reversal + replacement entries** with traceability. | **RESOLVED** |
| `DEC-P03` | Payment Correction Permissions | Which roles can record edits, reversals, or corrections? | Enforces financial accountability. | **Only Admin** can edit, correct, or reverse customer payments (single-Admin initial release). | **RESOLVED** |
| `DEC-P04` | Multi-Ticket Payment Allocation | Can a single customer payment be allocated across multiple separate bookings/tickets? | Determines booking-to-payment cardinality. | **One payment belongs to one booking only.** No multi-booking payment allocation pivot in initial release. *(Single booking already supports multiple seats and multiple installments.)* | **RESOLVED** |
| `DEC-P05` | Excess Payment Handling | Should the system block payments exceeding `Remaining Outstanding`, or allow recording advance/excess? | Handles accidental/advance overpayments cleanly. | If a payment exceeds remaining outstanding: **Admin confirmation is required**; excess is recorded separately as **unallocated Customer Credit** (never auto-allocated to another booking). | **RESOLVED** |
| `DEC-P06` | Direct Edit vs Reversal Boundary & Finalized Voucher Impact | Which payment changes allow direct edits vs mandatory contra reversals relative to finalized vouchers? | Protects finalized voucher totals. | Pre-finalization = direct Admin edit allowed. Post-finalization = **reopen associated voucher first**, then execute traceable **reversal + replacement entries** keeping original payment reference. | **RESOLVED** |

---

## 4. Owner Settlement, Voucher & Other Office Decisions

| Decision ID | Topic | Question | Why It Matters | Authoritative Part 0.2.3 Decision | Status |
|---|---|---|---|---|---|
| `DEC-S01` | Settlement Approval Process | Does recording an owner or Other Office settlement require separate approval? | Controls cash/bank disbursements. | **No separate approval workflow** for Owner or Other Office payments. | **RESOLVED** |
| `DEC-S02` | Partial Settlement Workflow | Can an owner voucher be settled in multiple partial payouts, and how is remaining payable tracked? | Mirrors real-world installment payouts. | Pre-voucher partial payouts & multiple Owner/Other Office payments allowed without generating a new voucher; finalized voucher lists earlier payments with dates & amounts. | **RESOLVED** |
| `DEC-S03` | Opening Balances | Will bus owners start with imported historical opening balances at go-live? | Defines initial ledger migration needs. | **All Owner ledgers start from zero**; no historical opening balances required at initial go-live. | **RESOLVED** |
| `DEC-S04` | Previous Settlement Adjustment Rules | Should a new voucher show period-only payable or auto-merge prior unpaid balances? | Prevents double-counting across sequential vouchers. | Previous period unpaid balances are **displayed separately in the Owner Ledger** and **must NOT be automatically added** to the current period's voucher payable. | **RESOLVED** |
| `DEC-S05` | Voucher Finalization & Reopening Rules | When is a voucher locked and who can reopen a finalized voucher? | Protects finalized vouchers and prior payouts. | Tracks `Draft / Pending`, `Finalized`, `Reopened`, `Settled / Not Settled`. **Admin-only reopening**; preserves previously recorded payments without duplication. | **RESOLVED** |
| `DEC-V01` | Multiple-Bus Consolidated Owner Voucher | Should multiple buses of one Owner be combined into one consolidated Owner Voucher initially? | Defines per-bus vs multi-bus scope. | Initial release generates **separate Owner Vouchers per Bus Number**. Consolidated multi-bus vouchers are deferred as a **Future Enhancement**. | **RESOLVED (Deferred to Future Enhancement)** |
| `DEC-V02` | Sequential Voucher Date Range Rules | How should overlapping custom voucher date ranges be handled? | Prevents duplicate range generation. | Sequential normal periods (`7d`, `10d`, `1m`, `Custom`); block creating the exact same date range again with an **"already exists"** indicator; no complex overlap locking initially. | **RESOLVED** |
| `DEC-V03` | Trips & Seats Count Definition on Owner PDF | How are "Total trips / journey count" and "Total seats booked" computed? | Guarantees deterministic Owner PDF totals. | **One trip = distinct `Bus + Travel Date + Route`** (multiple bookings on same combination = 1 trip). Total seats = `SUM(number_of_seats)`. | **RESOLVED** |
| `DEC-O01` | Other Office Cancellation After Partial Settlement | When an `Other Office Booking` is permanently deleted after payment, how is any resulting credit reconciled? | Prevents negative balance errors in Other Office Ledger. | **Keep the received payment record**, recalculate payable, show excess as a **credit balance in that Other Office Ledger**, allow offsetting future payable for the **same Other Office** only, and **never transfer to an Owner Ledger**. | **RESOLVED** |

---

## 5. Supply Management Decisions

| Decision ID | Topic | Question | Why It Matters | Authoritative Part 0.2.3 Decision | Status |
|---|---|---|---|---|---|
| `DEC-SP01` | Post-Issue Supply Edits | Can a daily supply entry (Bedsheet / Water Bottle) be edited or deleted after entry and after voucher finalization? | Balances operational correction flexibility with voucher integrity. | **Admin can edit/delete daily supply entries at any time**, including after voucher finalization. *(Finalized voucher protection handled by `DEC-SP04`.)* | **RESOLVED** |
| `DEC-SP02` | Supply Correction Approval | Which roles can approve or execute supply record corrections? | Controls who modifies ₹400 / ₹150 deductions. | **Admin-only** supply edits/deletions; **no separate supply correction approval workflow**. | **RESOLVED** |
| `DEC-SP03` | Historical Supply Correction Log | Should every supply edit/void store an explicit separate before/after correction log table? | Clarifies schema scope. | **No separate before/after supply correction history table** is required. | **RESOLVED** |
| `DEC-SP04` | Finalized Voucher Snapshot Protection *(Added Part 0.2.3)* | When Admin edits/deletes a supply entry after an Owner Voucher is finalized, should finalized voucher totals auto-recalculate or preserve snapshot? | Crucial historical financial integrity check. | **Option A — Preserve finalized voucher snapshot.** Later supply edits affect current ledger calculations, but existing finalized vouchers keep their original snapshot. To update a finalized voucher, **Admin must reopen it first**; prior Owner payments remain intact without duplication. | **RESOLVED** |

---

## 6. Expenses Decisions

| Decision ID | Topic | Question | Why It Matters | Authoritative Part 0.2.3 Decision | Status |
|---|---|---|---|---|---|
| `DEC-E01` | Other Business Expenses Scope | Whether general office expense tracking is needed. | Defines Office Expense module & Net Income. | Separate **Office Expense Management** module with 8 categories feeding `Net Office Income = LDR Commission Income - Monthly Office Expenses`. | **RESOLVED** |
| `DEC-E02` | Office Expense Edit/Delete & Receipt Rules | Can Office Expenses be edited/deleted directly, and is Receipt/Bill mandatory or optional? | Defines expense validation & reporting behavior. | `Expense Date` determines reporting month; **Admin can edit and delete** expenses; **Receipt/Bill upload is optional**; edits update monthly financial reporting. | **RESOLVED** |

---

## 7. Routes & Buses Decisions

| Decision ID | Topic | Question | Why It Matters | Authoritative Part 0.2.3 Decision | Status |
|---|---|---|---|---|---|
| `DEC-R01` | Overlapping Route Assignments | Can a single bus operate multiple routes on the same period? | Avoids artificial bus-route locking. | A bus has **no permanently fixed route**; Route and Bus Number are selected independently on every booking. | **RESOLVED** |
| `DEC-R02` | Ownership Transfer Rules | When a bus is transferred to a new owner, how are past vs future transactions separated? | Ensures accurate historical attribution. | Historical bookings, supplies, and finalized vouchers retain their **transaction-time Owner snapshot**; Bus Master is updated for future transactions. **No separate Bus Ownership History table** initially. | **RESOLVED** |
| `DEC-R03` | Bus Number Change / Update | Should Bus Number be editable or locked once transactions exist? | Handles registration updates safely. | **Bus Number can be edited by Admin.** Historical transaction snapshots retain the **old Bus Number**. | **RESOLVED** |

---

## 8. Users & Security Decisions

| Decision ID | Topic | Question | Why It Matters | Authoritative Part 0.2.3 Decision | Status |
|---|---|---|---|---|---|
| `DEC-U01` | Final Permission Matrix | Which users/dashboards exist in the initial release vs future expansion? | Defines auth and access boundaries cleanly. | **Initial release:** Single **Admin** account with full access across all modules; **no separate Booking Staff or Accounts Staff dashboards** initially. Spatie foundation remains ready for future multi-user expansion. | **RESOLVED** |
| `DEC-U02` | Staff Account Lifecycle | How will future Booking Staff / Accounts Staff accounts be created, updated, and deactivated? | Applies when multi-user access is enabled later. | Intentionally **Pending / Deferred to Future Enhancement** until multi-user access is approved. *(Do not build staff workflows in initial release.)* | **PENDING / DEFERRED TO FUTURE ENHANCEMENT** |
| `DEC-U03` | Staff Password Reset Process | How should future staff reset passwords if needed? | Defines future admin-assisted support. | Future staff password reset **may be initiated by Admin** *(future multi-user enhancement scope)*. | **RESOLVED (Future Multi-User Scope)** |
