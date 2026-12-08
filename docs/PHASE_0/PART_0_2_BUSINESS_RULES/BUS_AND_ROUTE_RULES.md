# Bus Master & Route Master Rules

**Primary Reference Principle:** **Bus Number** is the primary operational and financial reporting reference; **Route Name** serves as master data and historical classification (**APPROVED**).

---

## 1. Route Master Rules

### 1.1 Master Data Management (**APPROVED**)
- Authorized staff can create route names, edit route names, activate/deactivate routes, and view route listings.
- Examples of route names:
  - `Jodhpur – Jaipur`
  - `Jaipur – Jodhpur`
  - `Jodhpur – Jaisalmer`
  - `Jaisalmer – Jodhpur`
  - `Jodhpur – Ahmedabad`

### 1.2 Directional Routes (**APPROVED**)
- Different travel directions between the same city pair **must be treated as separate routes**:
  - `Jodhpur → Jaipur` and `Jaipur → Jodhpur` are two distinct Route Master records.
  - This directional rule applies to all city pairs operated by the agency.

---

## 2. Bus Master Rules

### 2.1 Core Bus Record (**APPROVED**)
Each physical bus operating for the agency must have a Bus Master record capturing:
- **Bus Number / Registration Number** (primary reporting key)
- **Associated Bus Owner** (mandatory ownership link — Owner Name is automatically identified from the selected Bus Number)
- **Bus Status** (e.g., active/inactive)
- **No Permanently Fixed Route:** A bus does **not** have a permanently fixed route; the same bus may operate on different routes at different times.
- Additional operational attributes as finalized in Part 0.3 (**PROPOSED**)

### 2.2 Booking-Level Route & Bus Selection (**APPROVED** — Updated in Part 0.2.1)
Because a bus does not have a permanently fixed route:
1. During **every booking**, **Route** and **Bus Number** are selected **separately**.
2. Once the **Bus Number** is selected, the **Owner Name** is automatically identified from Bus Master.
3. If optional route assignment history is tracked for scheduling reference, previous records must never be overwritten or deleted, and **route changes must never alter historical bookings, supply records, or vouchers**.

### 2.3 Historical Snapshot Rule (**APPROVED**)
Whenever a booking, payment-linked settlement calculation, or financial voucher is created:
- The **Bus Number at transaction time**, **Route at transaction time**, and **Owner association at transaction time** must be captured as immutable historical snapshot values.
- Subsequent edits to Bus Master (route reassignment, status change, or ownership update) must not retroactively rewrite historical financial records.

---

## 3. Resolved Decisions (Part 0.2.1 & Part 0.2.3)

- `DEC-R01` (Overlapping Route Assignments): **RESOLVED (Part 0.2.1)** — A bus has no permanently fixed route; Route and Bus Number are selected separately per booking.
- `DEC-R02` (Ownership Transfer Rules): **RESOLVED (Part 0.2.3)** — Historical bookings, supplies, and finalized vouchers retain their **transaction-time Owner snapshot**. Bus Master is updated for future transactions. A separate Bus Ownership History table is **not required** in the initial release.
- `DEC-R03` (Bus Number Change / Update): **RESOLVED (Part 0.2.3)** — **Bus Number can be edited by Admin.** Historical transaction snapshots retain the **old Bus Number**.
