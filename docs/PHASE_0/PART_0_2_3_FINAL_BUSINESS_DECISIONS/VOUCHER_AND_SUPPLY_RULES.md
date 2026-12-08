# Owner Voucher & Daily Bus Supplies Rules — Part 0.2.3

---

## 1. Owner Voucher Scope & Period Rules (**APPROVED**)

- **Per-Bus Vouchers Initially (`DEC-V01`):** Generate **separate Owner Vouchers per Bus Number** initially. Consolidated multi-bus Owner Vouchers are a **Future Enhancement**.
- **Supported Period Selectors:**
  - `Last 7 Days`
  - `Last 10 Days`
  - `One Month`
  - `Custom Date Range` (`From Date` – `To Date`)
- **Sequential Period Rules (`DEC-V02`):**
  - Normal voucher periods run sequentially (e.g., `1–7 December`, `8–14 December`, `15–21 December`).
  - Once a date-range voucher exists for a Bus Number, the **exact same date range cannot be created again** through normal workflow.
  - Display an explicit **"already exists"** indicator when a matching voucher already exists.
  - **No complex overlapping-period locking** in the initial release; exceptional duplicates/adjustments are manually reviewed.

---

## 2. Voucher Lifecycle, Statuses & Reopening (`DEC-S05`)

- **Statuses:**
  - `Draft / Pending`
  - `Finalized`
  - `Reopened`
  - `Settled / Not Settled`
- **Admin-Only Reopening:** Only **Admin** can reopen a `Finalized` voucher. Finalized vouchers never auto-reopen.
- **Payment Preservation Guarantee:** Reopening a voucher **must keep all previously recorded Owner payments intact** and **must NEVER duplicate earlier payments**.
- **No Auto Arrears Merge (`DEC-S04`):** Prior unpaid voucher balances remain separate in the Owner Ledger and are not auto-added into the current voucher's payable.

---

## 3. Actual Trip Count, Seat Sum & Owner PDF Privacy (`DEC-V03`)

- **Trip Count (`DEC-V03`):** **One trip = distinct `Bus + Travel Date + Route`**. Multiple separate bookings sharing the same Bus, Travel Date, and Route count as **1 trip**.
- **Total Seats Booked (`DEC-V03`):** `SUM(number_of_seats)` across applicable non-deleted bookings in the period.
- **Owner-Facing PDF Confidentiality:**
  - **Strictly Excluded (MUST NEVER Appear):** LDR Office commission `%`, LDR commission `₹`, internal commission math, or internal profit.
  - **Required / Permitted Fields:** Branding, Voucher Number, Period, Owner, **Bus Number**, Routes (from snapshots), Actual Trip Count, Total Seats, **Net Owner Payable**, itemized actual Bedsheet & Water Bottle deductions, previous payments with **exact dates and amounts**, Total Paid, **Remaining Payable**, Status, and Issue Date.
  - Internal Admin view displays complete commission and gross fare details separately.

---

## 4. Daily Bus Supplies Rules (`DEC-SP01` – `DEC-SP03`)

- **Fixed Rates & Daily Caps:**
  - **Bedsheet Set:** **`₹400`** per set, maximum **`1` per bus per day**.
  - **Water Bottle Kit:** **`₹150`** per kit, maximum **`1` per bus per day**.
- **Master & Duplicate Integrity:**
  - Uses central **Bus Master** (`Bus Number` primary heading in `Bus Kit Entry`, Route secondary).
  - Prevents duplicate `(Date, Bus, Supply Item)` entries.
  - Deducts **actual recorded issues only** (never assumes daily supply issuance).
  - Preserves **historical supply rates** (`₹400` / `₹150` at issue time).
  - **No carry-forward** of unused daily caps.
  - Supplies are deducted **after commission**; if deductions exceed Net Owner Payable, **flag for Admin review**.
- **Admin Supply Corrections (`DEC-SP01`–`DEC-SP03`):**
  - **Admin** can edit or delete daily supply entries **at any time**, including after voucher finalization.
  - **No separate supply correction approval workflow**.
  - **No separate before/after supply correction history table** required.

---

## 5. CRITICAL `DEC-SP04` — Finalized Voucher Snapshot Protection (**Option A — APPROVED**)

To prevent supply edits from silently rewriting finalized accounting documents while preserving Admin editing freedom:

1. **Frozen Snapshot:** A `Finalized` Owner Voucher **preserves its original financial snapshot** (including snapshotted supply deductions and payable totals).
2. **Live Ledger Update:** Later Admin supply edits or deletions **update current Owner Ledger calculations immediately**.
3. **No Silent Recalculation:** Existing finalized vouchers **must NOT automatically recalculate** when underlying supply entries are later changed.
4. **Explicit Reopen Workflow:** If the finalized voucher itself needs updating, **Admin must reopen it first** to allow revised calculations and regeneration/refinalization.
5. **Payment Integrity:** Reopening preserves all previously recorded Owner payments intact without duplication or loss.

### Authoritative Example (`DEC-SP04`)
- Original Bedsheet deduction recorded at `₹400`; Owner Voucher finalized using `₹400`.
- Admin later edits that supply entry to `₹300`.
- **Current Owner Ledger** immediately reflects `₹300`.
- **Existing Finalized Owner Voucher** continues showing `₹400`.
- To update the voucher to `₹300`, Admin must first **Reopen** the finalized voucher, recalculate, and re-finalize (keeping prior Owner payments intact).
