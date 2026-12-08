# Final Business Rules Master — Part 0.2.3 Authoritative Lock

This document is the single authoritative business-rule reference for **Shri L.D. Ramawat Travels Management System (`ldr-travels`)**, consolidating Part 0.2, Part 0.2.1, Part 0.2.2 cross-checks, and all authoritative business-owner resolutions.

---

## 1. Platform, Access & Initial Scope Rules (**APPROVED**)

1. **Unified Application:** Public L.D. Ramawat Travels website (`/`, `/about`, `/contact`) and private Admin management portal operate inside one single Laravel 13 application (`ldr-travels`).
2. **Authentication:** Standard Laravel Fortify username/email + password. Public registration is disabled. Email OTP is permanently excluded.
3. **Single-Admin Initial Access (`DEC-U01`):** Initial production release has **one Admin account with full access** across all modules.
   - No separate `Booking Staff` or `Accounts Staff` dashboards in the initial release.
   - Spatie Laravel Permission foundations remain intact in the codebase for future multi-user expansion (`DEC-U02` staff account lifecycle remains deferred; `DEC-U03` future staff password reset may be initiated by Admin).
4. **Offline Manual Entry:** All initial bookings are entered manually/offline by Admin. Online customer self-booking is a **Future Enhancement**.

---

## 2. Bus, Owner & Route Master Rules (**APPROVED**)

1. **Primary Reporting Key:** **Bus Number** is the primary operational and financial reporting reference.
2. **Bus-Owner Relationship:** Bus Master links Bus Number with Bus Owner. One Bus Owner can own one or multiple buses.
3. **No Permanently Fixed Route (`DEC-R01`):** A bus has no permanently fixed route. **Route** and **Bus Number** are selected independently on every booking. Owner Name is automatically identified from the selected Bus Number.
4. **Directional Routes:** Opposite travel directions (`Jodhpur → Jaipur` vs `Jaipur → Jodhpur`) are separate Route Master records.
5. **Transaction-Time Historical Snapshots:** Bookings, daily bus supplies, and finalized Owner Vouchers preserve point-in-time snapshots of **Bus Number, Owner, Route, commission rules/amounts, and supply rates/amounts**.
6. **Bus Ownership Transfer (`DEC-R02`):** If bus ownership changes, old transactions retain their historical Owner snapshot and Bus Master is updated for future transactions. **A separate Bus Ownership History table is NOT required in the initial release.**
7. **Bus Number Editing (`DEC-R03`):** **Bus Number can be edited by Admin.** Historical transaction snapshots retain the old Bus Number.

---

## 3. Booking Types & Commission Rules (**APPROVED**)

### 3.1 Booking Types & Standard Splits

| Booking Type | LDR Office Commission | External Agent / Office Share | Bus Owner Payable (Before Supplies) | Owner Ledger Impact |
|---|---:|---:|---:|---|
| **Direct Office Booking** | **`10%`** | `0%` | **`90%`** | Credited to Bus Owner Ledger |
| **Agent Booking** | **`5%`** | **`10%`** *(Travel Agent)* | **`85%`** | Credited to Bus Owner Ledger |
| **Other Office Booking** | **`10%`** | **`90%`** *(Other Office)* | **`₹0` (N/A)** | **Other Office Ledger ONLY — NO Bus Owner Ledger impact** |

*(Booking form provides Agent dropdown + quick add new agent for `Agent Booking`, and Other Office selector/quick add for `Other Office Booking`.)*

### 3.2 Commission Calculation & Snapshots
- Commission is **ALWAYS calculated on `Total Booking Fare`** (`Number of Seats × Fare per Seat`).
- Commission is **never** calculated on partial payment installments.
- Commission applicable at booking time is preserved as a **historical snapshot** independent of later master-data updates.

### 3.3 Custom Commission Policy (`DEC-C01`, `DEC-C02`)
- **Initial Release:** Standard commission rules remain active. **Custom commission overrides are DISABLED in the initial release** until precedence rules are separately finalized (`DEC-C01` Resolved — Deferred). Do not implement active custom override calculations now.
- **Future Conflict Fallback:** If Owner-specific and Agent-specific custom rules conflict in a future implementation, the standard Agent Booking split of **`5%` LDR Office + `10%` Agent** applies (`DEC-C02`).

---

## 4. Multi-Seat Bookings, Fields & Cancellation (**APPROVED**)

1. **Multi-Seat Booking:** One booking can contain multiple seats under the same customer/passenger name capturing:
   - **`Customer Name`** *(mandatory)*
   - **`Mobile Number`** *(mandatory)*
   - **`Number of Seats`** *(mandatory)*
   - **`Multiple Seat Numbers`** *(mandatory)*
   - **`Fare per Seat`** *(mandatory)*
   - **`Total Fare`** *(auto-calculated: `Number of Seats × Fare per Seat`)*
2. **Seat Uniqueness (`DEC-B01`):** Enforced per **`Bus + Travel Date + Route + Seat Number`**. The same seat number may exist on a different bus, travel date, or route. No visual seat map in initial release.
3. **Customer Storage (`DEC-B02`, `DEC-B03`):** No separate reusable **Customer Master** table initially. `Customer Name` and `Mobile Number` are stored directly on each booking. Repeated customers create independent booking records. Additional demographic fields are optional/not mandatory.
4. **Admin-Only Edit & Permanent Cancellation (`DEC-B04`–`DEC-B06`, `DEC-B05-log`, `DEC-P01`):**
   - **Only Admin** can edit or permanently delete bookings.
   - **Permanent Deletion Policy:** Cancellation permanently deletes the booking entry and associated booking details across **Direct Office, Agent, and Other Office bookings**.
   - **No separate Customer Refund workflow.**
   - **Independent Rebooking:** Choosing another bus creates a new independent booking with no link to the deleted booking.
   - **Finalized Voucher Protection:** If a booking belongs to a **Finalized Owner Voucher**, **Admin must reopen the associated voucher first** before deletion proceeds. Associated booking details and linked customer payments are then permanently deleted *(for Other Office post-payment deletions, keep payment & show credit per Section 6)*.
   - **Non-Financial Deletion Activity Record (`DEC-B05-log`):** Retain a minimal non-financial record storing ONLY **who deleted the booking**, **when**, and **booking reference** — never storing financial or payment details.

---

## 5. Customer Payments & Credit Rules (**APPROVED**)

1. **Cardinality & Installments (`DEC-P04`):** Payment records are separate from booking records. **One payment belongs to one booking only** (no multi-booking payment allocation pivot initially). One booking can receive multiple payment installments.
2. **Modes:** `Cash`, `UPI` *(provider metadata may include `GPay`, `PhonePe`, `Paytm`)*, `Bank Transfer`, `Card`, `Other`.
3. **Collection Channels:**
   - **Office / Agency** (counts in Office Collection).
   - **Direct Owner / Driver** (reduces `Customer Outstanding`, does **NOT** count in Office Collection, reduces `Office-to-Owner Transfer Due`, and must never be double-counted; if direct receipts exceed entitlement, excess tracks distinctly as `Agency Commission Receivable from Owner`).
4. **Excess Customer Payment (`DEC-P05`):** If a customer pays more than the booking's `Remaining Outstanding`:
   - **Admin confirmation is required.**
   - Excess is stored separately as **unallocated Customer Credit**.
   - Never auto-allocate Customer Credit to another booking.
5. **Payment Editing & Reversal (`DEC-P02`, `DEC-P03`, `DEC-P06`):**
   - **Only Admin** can correct or reverse customer payments.
   - **Before voucher finalization:** direct payment edits are permitted.
   - **After voucher finalization:** associated voucher **must first be reopened**, and corrections must use **reversal + replacement entries** keeping the original payment reference and full traceability.

---

## 6. Owner Ledger & Other Office Ledger Rules (**APPROVED**)

1. **Zero Opening Balances (`DEC-S03`):** All Bus Owner ledgers start from `₹0` at initial go-live; no historical opening balances required.
2. **Pre-Voucher Partial Owner Payments (`DEC-S02`, `DEC-S01`):** Multiple Owner partial payments are allowed before voucher period end without creating a new voucher and with **no separate approval workflow**. Earlier payments appear with exact dates and amounts on the finalized voucher.
3. **Prior Period Unpaid Balances (`DEC-S04`):** Unpaid balances from previous periods display separately in the **Owner Ledger** and must **NOT** be automatically added to the current period's voucher payable.
4. **Other Office Ledger Separation (`DEC-O01`):**
   - Completely isolated from Bus Owner accounting (`90%` share only; **no Voucher/PDF module in initial release**).
   - Supports office-wise filter, date-wise filter, `Total Payable`, `Paid Amount`, `Remaining Balance`, partial payment history, `Settled / Cleared` status, manual settlement toggle, and no separate approval workflow.
   - **Deletion & Overpayment Credit (`DEC-O01`):** If an Other Office booking is permanently deleted after payment, **keep the received payment record**, recalculate payable, and display any excess as a **Credit Balance in that Other Office Ledger** (may offset future payable for that same Other Office only; never transfer to an Owner Ledger).

---

## 7. Daily Bus Supplies & Owner Voucher Rules (**APPROVED**)

### 7.1 Daily Bus Supplies
- **Fixed Rates & Caps:** **Bedsheet Set = `₹400`** (max `1`/bus/day); **Water Bottle Kit = `₹150`** (max `1`/bus/day).
- **Operational Integrity:** Uses central Bus Master; prevents duplicate `(Date, Bus, Item)` entries; deducts actual recorded issues only (never assumed); preserves historical supply rates; no carry-forward; deducted **after** commission; negative Owner payable flagged for Admin review.
- **Supply Editing (`DEC-SP01`–`DEC-SP03`):** **Admin can edit/delete supply entries at any time**, including after voucher finalization. **No separate approval workflow** and **no separate before/after supply correction history table** required.

### 7.2 `DEC-SP04` — Finalized Voucher Snapshot Protection (**Option A — APPROVED**)
1. A finalized Owner Voucher **preserves its original financial snapshot**.
2. Later supply edits/deletions update **current Owner Ledger** calculations immediately.
3. Existing finalized vouchers **must NOT automatically recalculate** (e.g., if `₹400` Bedsheet was finalized in a voucher and Admin later edits it to `₹300`, current ledger uses `₹300` while the finalized voucher still displays `₹400`).
4. To reflect updated supplies in the voucher itself, **Admin must reopen the finalized voucher first**, recalculate, and refinalize.
5. Reopening **must keep all previously recorded Owner payments intact** and never duplicate earlier payments.

### 7.3 Owner Vouchers
- **Scope (`DEC-V01`):** Separate Owner Vouchers per **Bus Number** initially (`Multiple-Bus Consolidated Owner Voucher` is a Future Enhancement).
- **Periods & Sequential Ranges (`DEC-V02`):** `Last 7 Days`, `Last 10 Days`, `One Month`, `Custom Date Range`. Normal periods run sequentially (`1–7`, `8–14`, `15–21`); block recreating exact same range in normal workflow and display an **"already exists"** indicator; no complex overlap locking initially.
- **Statuses (`DEC-S05`):** `Draft / Pending`, `Finalized`, `Reopened` (**Admin-only** reopening), `Settled / Not Settled`.
- **Formulas & Trip Count (`DEC-V03`):**
  - `Net Owner Payable = Gross Fare - Applicable Commission`
  - `Final Owner Payable = Net Owner Payable - Actual Bedsheet Deductions - Actual Water Bottle Deductions`
  - `Remaining Payable = Final Owner Payable - Direct Owner Receipts - Earlier Owner Payments`
  - **One Trip = distinct `Bus + Travel Date + Route`** (multiple bookings on the same combination count as 1 trip); **Total Seats = `SUM(number_of_seats)`**.
- **Owner PDF Confidentiality:** Never display LDR commission `%`, `₹`, internal commission math, or internal profit. Displays branding, Voucher #, Period, Owner, Bus Number, Routes, Actual Trip Count, Total Seats, Net Owner Payable, itemized actual supply deductions, previous payments with dates & amounts, Total Paid, Remaining Payable, Status, and Issue Date. Internal Admin view shows full details.

---

## 8. Office Expenses & Monthly Net Office Income (**APPROVED**)

1. **8 Approved Categories (`DEC-E01`):** `Office Rent`, `Electricity`, `Tea / Pantry`, `Internet / Phone`, `Stationery`, `Inventory`, `Cleaning Materials`, `Other Office Expenses`.
2. **Rules (`DEC-E02`):** **`Expense Date`** determines reporting month; **Admin** can edit and delete expenses; **Receipt/Bill upload is optional**; edits update monthly financial reporting immediately.
3. **Monthly Income Formula:**
   - `LDR Commission Income = Direct Office 10% + Agent Booking LDR 5% + Other Office Booking LDR 10%` *(excludes Agent 10% and Other Office 90%)*.
   - `Net Office Income = LDR Commission Income - Monthly Office Expenses`.
4. **Metric Isolation:** Keep `Gross Ticket Sales`, `LDR Commission Income`, `Agent Commission`, `Other Office Share`, `Owner Payable`, `Office Expenses`, and `Net Office Income` strictly separate across ledgers and reports.
