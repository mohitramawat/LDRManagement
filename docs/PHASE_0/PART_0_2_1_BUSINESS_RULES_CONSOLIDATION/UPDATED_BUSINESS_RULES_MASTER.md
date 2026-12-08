# Updated Business Rules Master — Part 0.2.1 Consolidation

Consolidated authoritative rule index reconciling Part 0.2 with all latest business-owner clarifications.

**Status Labels:** `APPROVED` | `PROPOSED` | `PENDING APPROVAL` | `NEEDS CLARIFICATION` | `OUT OF SCOPE`

---

## 1. Platform & Scope Rules

| Rule ID | Rule Summary | Status |
|---|---|---|
| `BR-SYS-01` | Public website and private management system operate inside one unified Laravel 13 application (`ldr-travels`). | **APPROVED** |
| `BR-SYS-02` | Authentication uses standard Laravel Fortify (username/email + password); Email OTP is NOT part of authentication. | **APPROVED** |
| `BR-SYS-03` | Public registration is disabled; **initial release uses one Admin account with full access** (`DEC-U01` **Resolved**; Spatie foundation kept for future staff expansion; no separate staff dashboards initially). | **APPROVED** |
| `BR-SYS-04` | Initial booking scope is Offline Booking Only; online booking remains a possible future extension. | **APPROVED** / **OUT OF SCOPE** (initial) |

## 2. Bus, Owner, Route, Agent & Other Office Masters

| Rule ID | Rule Summary | Status |
|---|---|---|
| `BR-BUS-01` | **Bus Number** is the primary operational and financial reporting reference. | **APPROVED** |
| `BR-BUS-02` | Bus Master registers every bus with its **Bus Number** and associated **Bus Owner**; one Owner may own multiple buses. | **APPROVED** |
| `BR-BUS-03` | A bus does **not** have a permanently fixed route; the same bus can operate on different routes at different times. | **APPROVED** |
| `BR-BUS-04` | On every booking, **Route** and **Bus Number** are selected separately, and **Owner Name** is automatically identified from the selected Bus Number. | **APPROVED** |
| `BR-BUS-05` | Directional routes (`Jodhpur → Jaipur` vs `Jaipur → Jodhpur`) are distinct Route Master records. | **APPROVED** |
| `BR-BUS-06` | Bookings, supplies, and finalized vouchers preserve transaction-time Bus Number, Owner, Route, commission, and supply snapshots (`DEC-R02`, `DEC-R03` **Resolved**: ownership updates leave past snapshots intact without a separate Ownership History table; Admin can edit Bus Number while snapshots preserve old Bus Number). | **APPROVED** |
| `BR-AGT-01` | Agent Master is required; booking forms provide an Agent dropdown with ability to add a new agent when required. | **APPROVED** |
| `BR-OTH-01` | Other Office Master is required for selecting/adding external travel offices (e.g., Jain Travels) for Other Office Bookings. | **APPROVED** |

## 3. Booking Types & Seat Rules

| Rule ID | Rule Summary | Status |
|---|---|---|
| `BR-BKG-01` | Three distinct booking types exist: **Direct Office Booking**, **Agent Booking**, and **Other Office Booking**. | **APPROVED** |
| `BR-BKG-02` | Seat/ticket numbers are entered manually (no visual seat map initially); single booking supports **multiple seats** under one customer with mandatory **`Customer Name`** & **`Mobile Number`** (`DEC-B03` **Resolved**), `Seat Numbers`, `Number of Seats`, `Fare per Seat`, auto `Total Fare`, no reusable Customer Master initially (`DEC-B02` **Resolved**), and uniqueness per **`Bus + Travel Date + Route + Seat Number`** (`DEC-B01` **Resolved**). | **APPROVED** |
| `BR-BKG-03` | **Admin-only** booking edit & permanent deletion (`DEC-B04`–`DEC-B06` **Resolved**). Applies uniformly to Direct, Agent, and Other Office bookings: permanently deletes booking, details, and linked payments (must reopen finalized voucher first); no customer refund workflow; independent rebooking; retains only a non-financial deletion activity log (`DEC-B05-log`: who, when, booking ref — no financial data). | **APPROVED** |

## 4. Payments, Owner Partial Payments & Other Office Settlements

| Rule ID | Rule Summary | Status |
|---|---|---|
| `BR-PAY-01` | Customer payments are separate records (`1 payment = 1 booking` only per `DEC-P04` **Resolved** — no multi-booking allocation pivot initially); multiple installments per booking supported (`Cash`, `UPI` [GPay/PhonePe/Paytm], `Bank Transfer`, `Card`, `Other`). | **APPROVED** |
| `BR-PAY-02` | Customer payment channels are `Office / Agency` and `Direct Owner / Driver`; direct owner receipts reduce customer outstanding and reduce Office-to-Owner Transfer Due without being counted as Office Collection. | **APPROVED** |
| `BR-PAY-03` | Customer payments, Owner settlements, and Other Office settlements are three strictly separate payment flows. Excess customer payment requires **Admin confirmation** and records separate unallocated **Customer Credit** (`DEC-P05` **Resolved**). | **APPROVED** |
| `BR-PAY-04` | Owner partial payments can be recorded before a voucher period ends; all Owner ledgers start at zero (`DEC-S03` **Resolved**); prior unpaid balances display separately in Owner Ledger and do NOT auto-add to the current voucher payable (`DEC-S04` **Resolved**). | **APPROVED** |
| `BR-PAY-05` | Other Office accounting uses a **separate Other Office Ledger** (office/date filters, `Total Payable`, `Paid Amount`, `Remaining Balance`, partial settlements, **Settled/Cleared toggle**, isolated deletion overpayment credit per `DEC-O01` **Resolved**); Other Office Voucher/PDF is a **Future Enhancement**. | **APPROVED** |
| `BR-PAY-06` | **Admin-only** payment corrections (`DEC-P02`, `DEC-P03`, `DEC-P06` **Resolved**): pre-finalization → direct payment edits permitted; post-finalization → reopen associated voucher first and use traceable **reversal + replacement entries** keeping original reference. | **APPROVED** |

## 5. Commission & Office Monthly Income Rules

| Rule ID | Rule Summary | Status |
|---|---|---|
| `BR-COM-01` | Commission is always calculated on **Total Booking Fare** (`Number of Seats × Fare per Seat`), never on installment/partial amounts. | **APPROVED** |
| `BR-COM-02` | **Direct Office Booking:** `10%` LDR Office commission (`0%` Agent); remaining `90%` is owner amount before supplies. | **APPROVED** |
| `BR-COM-03` | **Agent Booking:** `15%` total commission = `5%` LDR Office + `10%` Agent share. | **APPROVED** |
| `BR-COM-04` | **Other Office Booking:** `10%` LDR Office + `90%` Other Office share; Other Office `90%` enters Other Office Ledger ONLY and has NO relationship with Bus Owner Ledger. | **APPROVED** |
| `BR-COM-05` | Commission terms are preserved as historical booking snapshots. **Custom commission overrides are disabled in initial release** (`DEC-C01` **Resolved — Deferred**); if future Owner & Agent rules conflict, `5% LDR + 10% Agent` applies (`DEC-C02` **Resolved**). | **APPROVED** |
| `BR-EXP-01` | Separate **Office Expense Management** tracks operational expenses by `Expense Date` month (`Office Rent`, `Electricity`, `Tea / Pantry`, `Internet / Phone`, `Stationery`, `Inventory`, `Cleaning Materials`, `Other Office Expenses`); Admin may edit/delete; Receipt/Bill optional (`DEC-E01`, `DEC-E02` **Resolved**). | **APPROVED** |
| `BR-EXP-02` | **Monthly Office Commission Income** includes ONLY `10%` Direct + `5%` Agent-booking Office share + `10%` Other Office share (excludes Agent `10%` and Other Office `90%`). `Net Office Income = Total Office Commission Income - Monthly Office Expenses`. | **APPROVED** |

## 6. Daily Bus Supplies & Owner Voucher Rules

| Rule ID | Rule Summary | Status |
|---|---|---|
| `BR-SUP-01` | Bedsheet Set = `₹400` (max `1`/bus/day); Water Bottle Kit = `₹150` (max `1`/bus/day); actual issues only; duplicate `(date, bus, item)` prevented; historical rates preserved. **Admin can edit/delete anytime** without separate approval or separate correction-history table (`DEC-SP01`–`DEC-SP03` **Resolved**). | **APPROVED** |
| `BR-SUP-02` | Supply deductions occur after commission (`Net Owner Payable - Actual Bus Supply Charges = Final Owner Payable`); negative payables flagged for review; no auto carry-forward; reuses Bus Master. **`DEC-SP04` (Option A Resolved):** later supply edits update current ledger but never auto-recalculate existing finalized voucher snapshots (reopen required first). | **APPROVED** |
| `BR-VCH-01` | **Owner-facing Voucher PDF** is confidential regarding LDR earnings: it MUST NOT display LDR Office Commission `%`, LDR Office Commission `₹`, internal commission math, or internal profit. | **APPROVED** |
| `BR-VCH-02` | **Owner-facing PDF** displays branding, voucher #, period, owner, bus, routes, actual **Trip Count** (`distinct Bus + Travel Date + Route` per `DEC-V03` **Resolved**), **Total Seats** (`SUM(number_of_seats)`), Net Owner Payable, itemized actual supply deductions, previous payments with dates & amounts, total paid, remaining payable, status, and issue date. | **APPROVED** |
| `BR-VCH-03` | Internal Admin/Accounts view stays separate from external PDF and shows Gross Fare + commission details + supplies + payable + payment history + remaining balance. | **APPROVED** |
| `BR-VCH-04` | Initial release generates **Owner Vouchers separately per Bus Number**; multi-bus consolidated Owner Vouchers are documented as a **Future Enhancement** (`DEC-V01` Resolved/Deferred). | **APPROVED** |
| `BR-VCH-05` | Voucher reporting supports `Last 7 Days`, `Last 10 Days`, `One Month`, and `Custom Date Range` (`From Date` – `To Date`); normal periods run **sequentially** (e.g., `1–7 Dec`, `8–14 Dec`, `15–21 Dec`), duplicate creation of the same date range is prevented in normal workflow with an "already exists" indicator, and no complex overlapping-period locking is required initially (`DEC-V02` Resolved). | **APPROVED** |
| `BR-VCH-06` | Voucher lifecycle tracks `Draft / Pending`, `Finalized`, `Reopened`, and `Settled / Not Settled` status; **Admin-only reopening** (`DEC-S05` **Resolved**) preserves prior recorded payments without duplication or loss and respects `DEC-SP04` finalized snapshot protection. | **APPROVED** |
