# Bus-Number-Wise Voucher Rules

**Critical Approved Rule:** **Vouchers MUST be generated primarily on Bus Number, NOT on static Route Name.** (**APPROVED**)

---

## 1. Voucher Grouping & Flexible Periods (**APPROVED** — Updated in Part 0.2.1)

### 1.1 Supported Period Selections
Voucher reporting is **not** restricted to fixed calendar dates. Supported period options:
- **Last 7 Days** (weekly quick filter)
- **Last 10 Days**
- **One Month** (monthly quick filter)
- **Custom Date Range** (`From Date` to `To Date`)

### 1.2 Primary Grouping & Sequential Period Rules (`DEC-V01`, `DEC-V02` Resolved)
- **Single-Bus Initially:** Owner Vouchers are generated **separately for each Bus Number** (one Bus Number per voucher). Multiple-bus consolidated Owner Vouchers are a **Future Enhancement** (`DEC-V01`).
- **Sequential Periods:** Normal voucher periods run sequentially (e.g., `1–7 December`, `8–14 December`, `15–21 December`). Once a date-range voucher is created, the **same date range must not be created again** through normal workflow; the UI displays whether a voucher for the selected period **already exists**.
- **No Complex Overlap Locking:** Complex overlapping-period locking is not required initially; duplicate entries or exceptional adjustments are handled manually.
- **Route Name Role:** Route Name(s) operated during the period appear as supporting classification metadata from booking snapshots, never replacing Bus Number as the primary anchor.

## 2. Internal Admin/Accounts View vs Confidential Owner-Facing PDF (**APPROVED** — Added in Part 0.2.1)

### 2.1 Strict Confidentiality on Owner-Facing PDF
The **Owner-facing Voucher PDF** shared with the Bus Owner **MUST NEVER disclose**:
- LDR Office Commission percentage (`10%`, `5%`, etc.)
- LDR Office Commission amount (`₹`)
- Internal commission calculations or internal profit details

Internal Admin/Accounts views remain separate and display Gross Fare, commission calculations, supplies, owner payable, payment history, and remaining balance.

### 2.2 Required Owner-Facing PDF Contents
The Owner-facing PDF must display:
1. LDR Travels branding, Voucher Title, Voucher Number, Issue Date, and Voucher Status (`Draft / Pending`, `Finalized`, `Reopened`, `Settled / Cleared`)
2. Voucher Period (`Start Date` – `End Date`)
3. Owner Name and **Bus Number(s)** (with bus-wise breakdown when consolidated across multiple buses)
4. Route details (from period booking snapshots)
5. **Total trips / journey count** (`DEC-V03` **Resolved** = distinct `Bus + Travel Date + Route` combinations; multiple bookings on the same combination count as 1 trip) and **Total seats booked** (`SUM(number_of_seats)`)
6. **Net Owner Payable** *(before supply deductions — no commission lines shown)*
7. Actual Bedsheet deductions (`qty × ₹400`), Actual Water Bottle deductions (`qty × ₹150`), and other approved actual supply deductions if applicable
8. Previous payments with **exact payment dates and amounts** and Total amount already paid
9. **Final Remaining Payable**

## 3. Approved Voucher Calculation Example (**APPROVED**)

- **Bus Number:** Sample Bus (Weekly/Monthly Period)
- **Gross Ticket Fare:** `₹50,000`
- **Office / Applicable Commission:** `₹5,000`
- **Net Owner Payable (before supplies):** `₹50,000 - ₹5,000 =` **`₹45,000`**
- **Actual Supply Deductions (shown separately):**
  - Bedsheet Usage: `5 sets × ₹400 =` **`₹2,000`**
  - Water Bottle Usage: `5 kits × ₹150 =` **`₹750`**
- **Final Owner Payable:** `₹45,000 - ₹2,000 - ₹750 =` **`₹42,250`**

## 4. Voucher Lifecycle, Immutability, Snapshot Protection & Reopening (**APPROVED** — Resolved in Part 0.2.3)

- **Lifecycle & Settlement Tracking:** Tracks `Draft / Pending`, `Finalized`, `Reopened`, and `Settled / Not Settled` status.
- **Historical Snapshot Protection (`DEC-SP04` Option A Resolved):** Once **Finalized**, a voucher preserves its original financial snapshot and must never automatically recalculate due to later bus/route changes, Bus Number edits, Owner updates, commission changes, or supply edits/deletions (e.g., editing a ₹400 supply to ₹300 updates current ledger calculations immediately, while the existing finalized voucher continues showing ₹400 until reopened).
- **Admin-Only Reopening (`DEC-S05` Resolved):** Finalized vouchers are **never** automatically reopened; **only Admin** can reopen a finalized voucher to permit revised calculations and regeneration/refinalization. Reopening must preserve all previously recorded Owner payments intact and never duplicate earlier payments.
- **Separate Unpaid Prior Balances (`DEC-S04` Resolved):** Previous period unpaid balances display separately in the Owner Ledger and are **not** automatically added to a new period's voucher payable.
