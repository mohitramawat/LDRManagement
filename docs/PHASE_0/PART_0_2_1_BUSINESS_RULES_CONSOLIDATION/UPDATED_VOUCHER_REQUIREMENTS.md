# Updated Voucher Requirements — Part 0.2.1

---

## 1. Primary Grouping, Sequential Date Ranges & Scope (**APPROVED**)

### 1.1 Bus-Number-First Principle (Single-Bus Initially)
- **Initial Release:** Owner Vouchers are generated **separately for each Bus Number** (one Bus Number per voucher), never grouped by static Route Name.
- **Route Name Role:** Route Name(s) operated during the period appear as supporting metadata from booking snapshots.
- **Future Enhancement (`OUT OF SCOPE` initially):** **Multiple-Bus Consolidated Owner Voucher** (combining multiple buses of one Owner into one PDF) is deferred to a future version (`DEC-V01` Resolved/Deferred).
- **Other Office Voucher / PDF (`OUT OF SCOPE` initially):** Other Office does **not** have a Voucher Generation or PDF module in the initial version; it uses the separate **Other Office Ledger** only (Other Office Voucher/PDF is a **Future Enhancement**).

### 1.2 Supported Period Selections & Sequential Date Range Rules (`DEC-V02` Resolved)
Voucher reporting is **not** restricted to fixed calendar dates. Supported period selectors:
1. **Last 7 Days**
2. **Last 10 Days**
3. **One Month**
4. **Custom Date Range** (`From Date` – `To Date`)

**Sequential Period & Duplicate-Range Rules (**APPROVED**):**
- Normal voucher periods run **sequentially** (e.g., `1–7 December`, then `8–14 December`, then `15–21 December`).
- Once a date-range voucher is created for a bus and period, the **same date range must not be created again** through normal workflow.
- The voucher interface must clearly indicate whether a voucher for the selected period **already exists**.
- **No complex overlapping-period locking** is required in the initial version; duplicate entries or exceptional cross-period adjustments are handled via manual review and adjustment.

Dashboard and report screens must provide quick filters (`7 Days`, `10 Days`, `1 Month`, `Custom`), Owner-wise filters, Bus-wise filters, and separate **Other Office Ledger** filtering (`Total Payable`, `Paid Amount`, `Remaining Balance`, `Settled / Cleared`).

---

## 2. Strict Separation: Internal View vs Owner-Facing PDF (**APPROVED**)

### 2.1 Confidential Exclusion Rule (Owner-Facing PDF)
The external **Owner-facing Voucher PDF** shared with the Bus Owner **MUST NEVER disclose**:
- LDR Office Commission percentage (`10%`, `5%`, etc.)
- LDR Office Commission amount (`₹`)
- Internal commission calculations
- Internal profit details

*(Architectural rule: The PDF view/template and its DTO/payload must physically exclude internal commission fields so they cannot leak accidentally.)*

### 2.2 Comparison of Views

| Field / Section | Internal Admin / Accounts View | Owner-Facing External PDF |
|---|:---:|:---:|
| LDR Travels Branding, Voucher #, Period, Issue Date, Status | Yes | Yes |
| Owner Name, **Bus Number** & Route Details | Yes | Yes |
| Total Trips / Journey Count & Total Seats Booked *(distinct `Bus + Travel Date + Route` = 1 trip per `DEC-V03`; `SUM(number_of_seats)`)* | Yes | Yes |
| Gross Ticket Fare | **Yes** | **NO (Excluded)** |
| LDR Office Commission `%` and `₹` & Internal Profit | **Yes** | **NO (Strictly Prohibited)** |
| Agent Commission Breakdown | **Yes** | **NO (Excluded)** |
| **Net Owner Payable** *(before supply deductions)* | Yes | **Yes** |
| Actual Bedsheet Deductions (`qty × ₹400`) & Water Bottle Deductions (`qty × ₹150`) | Yes | **Yes** |
| Other Approved Actual Supply Deductions (if applicable) | Yes | **Yes** |
| Previous Payments *(exact payment dates and amounts)* & Total Paid | Yes | **Yes** |
| Direct Owner Receipts *(where applicable)* & **Final Remaining Payable** | Yes | **Yes** |

*(Note: Trip count = distinct `Bus + Travel Date + Route` combinations per `DEC-V03` **Resolved**; Total seats = `SUM(number_of_seats)`. Counts are always computed from actual bookings — never fabricated.)*

---

## 3. Future Enhancement: Multiple-Bus Consolidated Owner Voucher (**OUT OF SCOPE** Initially)

- Deferred from the initial release (`DEC-V01`).
- In a future version, when an Owner owns multiple buses, the system may allow selecting multiple buses for one consolidated voucher showing bus-wise breakdowns, consolidated totals, payment history, and remaining payable.

---

## 4. Voucher Lifecycle, Statuses, Snapshot Protection & Reopening (**APPROVED** — Resolved in Part 0.2.3)

### 4.1 Lifecycle, Settlement Tracking & Snapshot Protection (`DEC-SP04` Option A)
- **Finalization & Status Tracking:** Every voucher tracks **Finalized** (`Draft / Pending`, `Finalized`, `Reopened`) and **Settled / Not Settled** status.
- **Finalized Snapshot Preservation (`DEC-SP04` Resolved):** Once **Finalized**, a voucher preserves its original financial snapshot and must never automatically recalculate due to later Bus Number/Owner edits, commission updates, or supply edits/deletions (e.g., if a `₹400` Bedsheet entry is later edited to `₹300`, current ledger calculations update to `₹300`, while the existing finalized voucher keeps displaying `₹400` until reopened).
- **No Auto Carry-Forward (`DEC-S04` Resolved):** Prior unpaid voucher balances appear separately in the Owner Ledger and are not auto-added into the current period's voucher payable.

### 4.2 Admin-Only Reopening Safety Rules (`DEC-S05` Resolved)
- Finalized vouchers are **never** automatically reopened.
- **Only Admin** can reopen a finalized voucher to permit revised calculations and regeneration/refinalization.
- **Critical Safeguard:** Reopening a voucher **must never duplicate or lose** previously recorded Owner payments.
