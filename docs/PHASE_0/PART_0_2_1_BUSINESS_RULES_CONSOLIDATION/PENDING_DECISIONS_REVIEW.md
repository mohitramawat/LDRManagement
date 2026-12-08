# Pending Decisions Review — Part 0.2.1 *(Reconciled in Part 0.2.3)*

Reviews all original Part 0.2 IDs (`26` actual IDs — formerly referred to as "25"), Part 0.2.1 IDs (`8` IDs), and Part 0.2.3 IDs (`2` IDs: `DEC-B05-log`, `DEC-SP04`) = **`36` Total Decision IDs**.

**Exact Summary Counts:**
- **Resolved — Active in Initial Release:** **`32`**
- **Resolved — Deferred to Future Enhancement Scope:** **`3`** (`DEC-C01`, `DEC-V01`, `DEC-U03`)
- **Total Resolved:** **`35`**
- **Pending / Deferred to Future Enhancement:** **`1`** (`DEC-U02`)
- **Needs Clarification:** **`0`**

*(Authoritative full register: [FINAL_DECISION_REGISTER.md](../PART_0_2_3_FINAL_BUSINESS_DECISIONS/FINAL_DECISION_REGISTER.md).)*

---

## 1. Original Part 0.2 Decision IDs (26 Items)

| ID | Topic | Part 0.2.3 Final Business-Owner Decision | Final Status |
|---|---|---|---|
| `DEC-C01` | Commission Precedence | Custom commission overrides are **disabled in initial release** until precedence rules are finalized; standard rates (`10%` Direct, `5%+10%` Agent, `10%+90%` Other Office) apply. | **Resolved (Deferred to Future Enhancement)** |
| `DEC-C02` | Dual Custom Rules (Owner + Agent) | If Owner-specific & Agent-specific custom rules conflict in future, `5% LDR + 10% Agent` applies. | **Resolved** |
| `DEC-B01` | Ticket / Seat Uniqueness | Seat uniqueness enforced per **`Bus + Travel Date + Route + Seat Number`**; same seat allowed on other bus/date/route; no visual seat map initially. | **Resolved** |
| `DEC-B02` | Customer Master | **No Customer Master table** required initially; Customer Name & Mobile stored directly on each booking. | **Resolved** |
| `DEC-B03` | Required Passenger Fields | **`Customer Name`** & **`Mobile Number`** mandatory (with seat/fare fields); other demographics optional. | **Resolved** |
| `DEC-B04` | Booking Edit & Cancellation Workflow | **Admin-only** edit/permanent delete; finalized voucher must be reopened first; rebooking is an independent new booking. | **Resolved** |
| `DEC-P01` | Refund Workflow | No separate Customer Refund workflow. | **Resolved** |
| `DEC-P02` | Payment Reversal Process | Pre-finalization: direct edits permitted; Post-finalization: reopen voucher first + traceable reversal & replacement entries. | **Resolved** |
| `DEC-P03` | Payment Correction Permissions | **Admin-only** payment edits and reversals. | **Resolved** |
| `DEC-P04` | Multi-Ticket Payment Allocation | **One payment = one booking only**; no multi-booking allocation pivot initially. | **Resolved** |
| `DEC-P05` | Excess Payment Handling | Requires **Admin confirmation**; stored separately as unallocated **Customer Credit** (never auto-allocated). | **Resolved** |
| `DEC-S01` | Settlement Approval Process | No separate approval workflow for Owner or Other Office payments. | **Resolved** |
| `DEC-S02` | Partial Settlement Workflow | Pre-voucher Owner partial payouts & Other Office partial settlements supported; prior payments listed with dates & amounts on voucher. | **Resolved** |
| `DEC-S03` | Opening Balances | All Owner ledgers start from **zero**; no historical opening balances at initial go-live. | **Resolved** |
| `DEC-S04` | Previous Settlement Adjustment Rules | Previous unpaid balances display **separately in Owner Ledger** and are **NOT auto-added** to current period voucher payable. | **Resolved** |
| `DEC-S05` | Voucher Finalization & Reopening Rules | Lifecycle `Draft/Pending`, `Finalized`, `Reopened`, `Settled/Not Settled`; **Admin-only reopening**; preserves prior payments without duplication. | **Resolved** |
| `DEC-SP01` | Post-Issue Supply Edits | **Admin can edit/delete** daily supply entries anytime (even after voucher finalization). | **Resolved** |
| `DEC-SP02` | Supply Correction Approval | Admin-only supply edits; **no separate supply correction approval workflow**. | **Resolved** |
| `DEC-SP03` | Historical Supply Correction Log | **No separate before/after supply correction history table** required. | **Resolved** |
| `DEC-E01` | Other Business Expenses Scope | Separate Office Expense module (`8` categories) feeding `Net Office Income = LDR Commission Income - Monthly Office Expenses`. | **Resolved** |
| `DEC-R01` | Overlapping Route Assignments | No permanently fixed route on a bus; Route & Bus selected separately on every booking. | **Resolved** |
| `DEC-R02` | Ownership Transfer Rules | Past transactions preserve historical **Owner snapshot**; Bus Master updated for future trips; no separate Ownership History table initially. | **Resolved** |
| `DEC-R03` | Bus Number Change / Update | **Admin can edit Bus Number**; historical snapshots retain old Bus Number. | **Resolved** |
| `DEC-U01` | Final Permission Matrix | **Single Admin account** with full access initially; no Booking Staff / Accounts Staff dashboards initially; Spatie ready for future. | **Resolved** |
| `DEC-U02` | Staff Account Lifecycle | Intentionally deferred until future multi-user access is approved. | **Pending / Deferred to Future Enhancement** |
| `DEC-U03` | Staff Password Reset Process | Future staff password reset may be initiated by Admin. | **Resolved (Future Multi-User Scope)** |

---

## 2. Part 0.2.1 & Part 0.2.3 Decision IDs (8 + 2 = 10 Items)

| ID | Origin | Topic | Part 0.2.3 Final Business-Owner Decision | Final Status |
|---|---|---|---|---|
| `DEC-B05` | 0.2.1 | Permanent Delete & Payment/Voucher Dependencies | If booking is in a Finalized Owner Voucher, **Admin reopens voucher first**, then booking details & linked payments are permanently deleted. | **Resolved** |
| `DEC-B05-log` | **0.2.3** | Non-Financial Booking Deletion Activity Record | Retain **non-financial deletion activity record** (`who`, `when`, `booking reference`) with zero financial/payment details. | **Resolved** |
| `DEC-B06` | 0.2.1 | Cancellation Scope Across Booking Types | Applies uniformly to **Direct Office, Agent, and Other Office bookings** (`DEC-O01` handles Other Office overpayment). | **Resolved** |
| `DEC-P06` | 0.2.1 | Payment Direct Edit vs Reversal Boundary | Direct edit allowed before voucher finalization; reopen voucher + traceable reversal & replacement entries afterward. | **Resolved** |
| `DEC-V01` | 0.2.1 | Multiple-Bus Consolidated Owner Voucher | Separate per-bus Owner Vouchers initially; multi-bus consolidated voucher deferred as **Future Enhancement**. | **Resolved (Deferred to Future Enhancement)** |
| `DEC-V02` | 0.2.1 | Sequential Voucher Date Range Rules | Sequential periods (`7d`, `10d`, `1m`, `Custom`); block duplicate same range with "already exists" indicator; no complex overlap locking initially. | **Resolved** |
| `DEC-V03` | 0.2.1 | Trips & Seats Count Definition on Owner PDF | **1 Trip = distinct `Bus + Travel Date + Route`**; Total seats = `SUM(number_of_seats)`. | **Resolved** |
| `DEC-O01` | 0.2.1 | Other Office Cancellation After Partial Settlement | Keep received payment record, recalculate payable, show excess as isolated **credit balance in that Other Office Ledger** (never transfers to Owner Ledger). | **Resolved** |
| `DEC-E02` | 0.2.1 | Office Expense Edit/Delete & Receipt Rules | `Expense Date` determines reporting month; **Admin can edit/delete**; Receipt/Bill optional; updates monthly reporting. | **Resolved** |
| `DEC-SP04` | **0.2.3** | Finalized Voucher Snapshot Protection | **Option A — Preserve finalized voucher snapshot:** later supply edits update current ledger immediately without auto-recalculating finalized vouchers; Admin reopens voucher first to update it without duplicating prior payments. | **Resolved** |
