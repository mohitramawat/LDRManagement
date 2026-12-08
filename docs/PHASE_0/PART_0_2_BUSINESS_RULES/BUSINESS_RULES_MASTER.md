# Business Rules Master Reference — Shri L.D. Ramawat Travels (LDR-TMS)

Consolidated rule index across Part 0.2, Part 0.2.1, and Part 0.2.3 ([FINAL_BUSINESS_RULES_MASTER.md](../PART_0_2_3_FINAL_BUSINESS_DECISIONS/FINAL_BUSINESS_RULES_MASTER.md)).

---

## 1. Platform & Scope Rules

| Rule ID | Rule Summary | Status |
|---|---|---|
| `BR-SYS-01` | Public website and private management portal run inside a single Laravel 13 application (`ldr-travels`). | **APPROVED** |
| `BR-SYS-02` | Authentication uses standard Laravel Fortify username/email + password; Email OTP is NOT part of authentication. | **APPROVED** |
| `BR-SYS-03` | Public user registration is disabled; **initial release has one Admin account with full access** (`DEC-U01` **Resolved**; no separate Booking Staff / Accounts Staff dashboards initially). | **APPROVED** |
| `BR-SYS-04` | Initial booking scope is Manual / Offline Entry Only; online customer self-booking is a **Future Enhancement**. | **APPROVED** / **FUTURE ENHANCEMENT** |

## 2. Bus, Route, Owner, Agent & Other Office Rules

| Rule ID | Rule Summary | Status |
|---|---|---|
| `BR-BUS-01` | **Bus Number** is the primary operational and financial reporting reference. Admin may edit Bus Number (`DEC-R03` **Resolved**); historical snapshots retain the old Bus Number. | **APPROVED** |
| `BR-BUS-02` | Route Name is master data and supporting/historical classification; directional pairs (`Jodhpur → Jaipur` vs `Jaipur → Jodhpur`) are separate Route Master records. | **APPROVED** |
| `BR-BUS-03` | A bus has no permanently fixed route; Route and Bus Number are selected separately during every booking, and Owner Name auto-identifies from Bus Number. | **APPROVED** |
| `BR-BUS-04` | Bookings, supplies, and finalized vouchers capture historical Bus Number, Route, Owner, commission, and supply-rate snapshots (`DEC-R02` **Resolved** — ownership changes update Bus Master for future trips without a separate Ownership History table initially). | **APPROVED** |
| `BR-OWN-01` | One Bus Owner may own one or multiple buses; every bus maps to an owner. All Owner ledgers start from zero at go-live (`DEC-S03` **Resolved**). | **APPROVED** |
| `BR-AGT-01` | Agent Master exists; booking form provides an Agent dropdown with option to add a new agent when required. | **APPROVED** |
| `BR-OTH-01` | Other Office Master exists for external travel offices; initial release uses a **separate Other Office Ledger** (`90%` share, office/date filters, `Total Payable`, `Paid`, `Remaining`, settlement toggle, overpayment credit isolated to same office per `DEC-O01`) — Other Office Voucher/PDF is a **Future Enhancement**. | **APPROVED** |

## 3. Booking & Payment Rules

| Rule ID | Rule Summary | Status |
|---|---|---|
| `BR-BKG-01` | Three booking types exist: **Direct Office**, **Agent**, and **Other Office**. Single booking supports **multiple seats** under one customer with mandatory **`Customer Name`** & **`Mobile Number`** (`DEC-B03`), `Seat Numbers`, `Number of Seats`, `Fare per Seat`, auto `Total Fare = Number of Seats × Fare per Seat`, uniqueness per **`Bus + Travel Date + Route + Seat Number`** (`DEC-B01`), no Customer Master (`DEC-B02`), and no visual seat map initially. | **APPROVED** |
| `BR-BKG-02` | **Admin-only** booking edit & permanent deletion (`DEC-B04`–`DEC-B06`). Cancellation permanently deletes booking, details, and linked payments (must reopen finalized voucher first; no customer refund workflow; independent rebooking). Retains only a non-financial deletion activity log (`DEC-B05-log`: actor, timestamp, booking reference). | **APPROVED** |
| `BR-PAY-01` | Payment records are separate (`1 payment = 1 booking` only per `DEC-P04`; multi-installments supported across `Cash`, `UPI` [GPay/PhonePe/Paytm], `Bank Transfer`, `Card`, `Other`). | **APPROVED** |
| `BR-PAY-02` | Customer payment channels: `Office / Agency` or `Direct Owner / Driver`; direct receipts reduce customer outstanding and Office-to-Owner Transfer Due without being counted as Office Collection. | **APPROVED** |
| `BR-PAY-03` | Owner partial payouts before voucher end and Other Office partial settlements require no separate approval workflow (`DEC-S01`, `DEC-S02`). Excess customer payment requires **Admin confirmation** and creates separate unallocated **Customer Credit** (`DEC-P05`). | **APPROVED** |
| `BR-PAY-04` | **Admin-only** payment edits/reversals (`DEC-P02`, `DEC-P03`, `DEC-P06`): before voucher finalization → direct edit permitted; after voucher finalization → reopen voucher first, then reversal + replacement entries with original reference traceability. | **APPROVED** |

## 4. Commission & Monthly Office Income Rules

| Rule ID | Rule Summary | Status |
|---|---|---|
| `BR-COM-01` | **Direct Office Booking:** `10%` LDR Office commission (`0%` Agent), `90%` Owner payable before supplies. | **APPROVED** |
| `BR-COM-02` | **Agent Booking:** `15%` total commission (`5%` LDR Office + `10%` Agent), `85%` Owner payable before supplies. | **APPROVED** |
| `BR-COM-03` | **Other Office Booking:** `10%` LDR Office + `90%` Other Office share (Other Office Ledger only; no Bus Owner Ledger impact). | **APPROVED** |
| `BR-COM-04` | Commission is always calculated on **Total Booking Fare** (`Number of Seats × Fare per Seat`), never on partial installments, and snapshotted at booking time. **Custom commission overrides are disabled initially** (`DEC-C01`); if future Owner & Agent rules conflict, `5% LDR + 10% Agent` applies (`DEC-C02`). | **APPROVED** |
| `BR-EXP-01` | Separate **Office Expense Management** (`Office Rent`, `Electricity`, `Tea / Pantry`, `Internet / Phone`, `Stationery`, `Inventory`, `Cleaning Materials`, `Other Office Expenses`); `Expense Date` determines reporting month; Receipt/Bill optional; Admin can edit/delete (`DEC-E01`, `DEC-E02`). | **APPROVED** |
| `BR-EXP-02` | `Net Office Income = Total Office Commission Income (10% Direct + 5% Agent Office + 10% Other Office) - Monthly Office Expenses` (excludes Agent `10%` & Other Office `90%`). | **APPROVED** |

## 5. Daily Bus Supplies & Voucher Rules

| Rule ID | Rule Summary | Status |
|---|---|---|
| `BR-SUP-01` | Bedsheet Set = **`₹400`** (max 1/bus/day); Water Bottle Kit = **`₹150`** (max 1/bus/day); unique `(Date, Bus, Item)`; actual issues only; no carry-forward; historical rates preserved. **Admin can edit/delete anytime** without separate approval or separate before/after correction log (`DEC-SP01`–`DEC-SP03`). | **APPROVED** |
| `BR-VCH-01` | Voucher periods (`Last 7 Days`, `Last 10 Days`, `One Month`, `Custom`) run sequentially (`1–7`, `8–14`, `15–21`); **separate per Bus Number** initially (`DEC-V01` multi-bus consolidated voucher & Other Office PDF deferred). Exact duplicate ranges blocked with `"already exists"` indicator; no complex overlap locking (`DEC-V02`). | **APPROVED** |
| `BR-VCH-02` | `Net Owner Payable = Gross Fare - Applicable Commission`; `Final Owner Payable = Net Owner Payable - Actual Bedsheet - Actual Water Bottle`; `Remaining Payable = Final Owner Payable - Direct Owner Receipts - Earlier Owner Payments`. Trip count = distinct `Bus + Travel Date + Route`; Total seats = `SUM(number_of_seats)` (`DEC-V03`). Negative payable flagged. | **APPROVED** |
| `BR-VCH-03` | **Owner-facing PDF** strictly excludes LDR Office commission `%`, `₹`, internal commission math, and profit, while showing Net Owner Payable, actual supplies, previous payments with dates & amounts, and remaining payable. | **APPROVED** |
| `BR-VCH-04` | Voucher lifecycle tracks `Draft / Pending`, `Finalized`, `Reopened`, and `Settled / Not Settled`. **Admin-only reopening** (`DEC-S05`). **`DEC-SP04` (Option A — Snapshot Protection):** finalized vouchers preserve their original financial snapshot even when supplies are edited later; updating a finalized voucher requires Admin to reopen it first without duplicating prior Owner payments. Prior unpaid voucher balances display separately in Ledger, not auto-added (`DEC-S04`). | **APPROVED** |

## 6. Roles & Governance

| Rule ID | Rule Summary | Status |
|---|---|---|
| `BR-ROL-01` | Initial release uses a **single Admin account** with full access (`DEC-U01` **Resolved**). Spatie Laravel Permission foundations remain ready for future `Booking Staff` / `Accounts Staff` expansion; Admin may initiate future staff password resets (`DEC-U03`). | **APPROVED** |
| `BR-ROL-02` | Future staff account lifecycle (`DEC-U02`) remains intentionally **Pending / Deferred to Future Enhancement** until multi-user access is approved. | **PENDING / DEFERRED** |
