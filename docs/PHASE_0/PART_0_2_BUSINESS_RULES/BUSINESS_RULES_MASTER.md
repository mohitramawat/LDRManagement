# Business Rules Master Reference — Shri L.D. Ramawat Travels (LDR-TMS)

Consolidated rule index across all Part 0.2 specifications. Every rule carries its exact approval status.

---

## 1. Platform & Scope Rules

| Rule ID | Rule Summary | Status |
|---|---|---|
| `BR-SYS-01` | Public website and private management portal run inside a single Laravel 13 application (`ldr-travels`). | **APPROVED** |
| `BR-SYS-02` | Authentication uses standard Laravel Fortify username/email + password; Email OTP is NOT part of authentication. | **APPROVED** |
| `BR-SYS-03` | Public user registration is disabled; internal staff accounts are provisioned by `Admin`. | **APPROVED** |
| `BR-SYS-04` | Initial booking scope is Offline Booking Only; online booking is a possible future extension. | **APPROVED** / **OUT OF SCOPE** (initial) |

## 2. Bus, Route, Owner & Agent Rules

| Rule ID | Rule Summary | Status |
|---|---|---|
| `BR-BUS-01` | **Bus Number** is the primary operational and financial reporting reference. | **APPROVED** |
| `BR-BUS-02` | Route Name is master data and supporting/historical classification; directional pairs (e.g., `Jodhpur → Jaipur` vs `Jaipur → Jodhpur`) are separate routes. | **APPROVED** |
| `BR-BUS-03` | Bus-to-route assignments maintain effective-dated history without overwriting prior assignments. | **APPROVED** |
| `BR-BUS-04` | Bookings, supplies, and finalized vouchers capture historical Bus Number, Route, and Owner snapshots. | **APPROVED** |
| `BR-OWN-01` | One Bus Owner may own one or multiple buses; every bus maps to an owner. | **APPROVED** |
| `BR-AGT-01` | Bookings are either `Direct Customer` or `Travel Agent` bookings. | **APPROVED** |

## 3. Booking & Payment Rules

| Rule ID | Rule Summary | Status |
|---|---|---|
| `BR-BKG-01` | Seat/ticket numbers are entered manually; visual seat map is not required initially. | **APPROVED** |
| `BR-PAY-01` | One booking supports multiple independent payment records across `Cash`, `UPI`, `GPay`, `PhonePe`, `Paytm`, `Bank Transfer`, `Card`, `Other`. | **APPROVED** |
| `BR-PAY-02` | Every payment identifies its receiver channel: `Office / Agency` or `Bus Owner / Driver Directly`. | **APPROVED** |
| `BR-PAY-03` | `Customer Received = Office Collections + Direct Owner Receipts` (no double-counting); `Customer Outstanding = Ticket Fare - Customer Received`. | **APPROVED** |
| `BR-PAY-04` | Financial payments are never silently deleted; corrections must be traceable. | **APPROVED** |

## 4. Commission Rules

| Rule ID | Rule Summary | Status |
|---|---|---|
| `BR-COM-01` | Direct Customer Booking default commission = **`10%`** of full ticket fare. | **APPROVED** |
| `BR-COM-02` | Travel Agent Booking default total commission = **`15%`** (`10%` Agent share + `5%` Agency share). | **APPROVED** |
| `BR-COM-03` | Commission is always calculated on **full ticket fare**, never on partial/installment/office-only payments. | **APPROVED** |
| `BR-COM-04` | Commission rates and amounts are snapshotted at booking time. | **APPROVED** |
| `BR-COM-05` | Priority order across Default, Owner-specific, Agent-specific, and Booking-custom rates (`DEC-C01`, `DEC-C02`). | **PENDING APPROVAL** |

## 5. Daily Bus Supplies & Voucher Rules

| Rule ID | Rule Summary | Status |
|---|---|---|
| `BR-SUP-01` | Bedsheet Set fixed rate = **`₹400`**, maximum **1 set per bus per day**. | **APPROVED** |
| `BR-SUP-02` | Water Bottle Kit fixed rate = **`₹150`**, maximum **1 kit per bus per day**. | **APPROVED** |
| `BR-SUP-03` | Duplicate issue records for the same `(Date, Bus, Supply Item)` are prohibited. | **APPROVED** |
| `BR-SUP-04` | Only actual recorded supply issues count toward deductions; no carry-forward; no double deduction; rates snapshotted on issue records. | **APPROVED** |
| `BR-VCH-01` | Weekly and Monthly vouchers are generated primarily by **Bus Number**, not static Route Name. | **APPROVED** |
| `BR-VCH-02` | `Net Owner Payable = Gross Fare - Commission`; `Final Owner Payable = Net Owner Payable - Actual Bedsheet - Actual Water Bottle` (supplies deducted **after** commission). | **APPROVED** |
| `BR-VCH-03` | Exceptional supply deductions exceeding Net Owner Payable are flagged for review rather than silently creating negative payables. | **APPROVED** |
| `BR-VCH-04` | `Office-to-Owner Transfer Due = Owner Entitlement - Direct Owner Receipts` (with separate tracking for `Agency Commission Receivable` when direct receipts exceed entitlement). | **APPROVED** |
| `BR-VCH-05` | Finalized vouchers remain immutable against later master-data edits. | **APPROVED** |

## 6. Roles & Governance

| Rule ID | Rule Summary | Status |
|---|---|---|
| `BR-ROL-01` | Three base roles exist via Spatie Laravel Permission: `Admin`, `Booking Staff`, `Accounts Staff`. | **APPROVED** |
| `BR-ROL-02` | Granular permission matrix (`DEC-U01`) and workflow approvals (`PENDING_DECISIONS.md`). | **PENDING APPROVAL** |
