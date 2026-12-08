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
- **Associated Bus Owner** (mandatory ownership link)
- **Bus Status** (e.g., active/inactive)
- **Current Route Assignment**
- Additional operational attributes as finalized in Part 0.3 (**PROPOSED**)

### 2.2 Bus-to-Route Assignment History (**APPROVED**)
A bus may operate on different routes during different periods. Therefore:
1. Bus-to-route assignments must be maintained as **historical records** with an **effective date** (and end/superseded date when changed).
2. Previous route assignments **must never be overwritten or deleted** when a bus moves to a new route.
3. Historical reports for past periods must reflect the route assignment that was active during that period.
4. Reassigning a bus to a new route **must never alter** the route classification of previously created bookings, supply records, or vouchers.

### 2.3 Historical Snapshot Rule (**APPROVED**)
Whenever a booking, payment-linked settlement calculation, or financial voucher is created:
- The **Bus Number at transaction time**, **Route at transaction time**, and **Owner association at transaction time** must be captured as immutable historical snapshot values.
- Subsequent edits to Bus Master (route reassignment, status change, or ownership update) must not retroactively rewrite historical financial records.

---

## 3. Open Decisions (`PENDING APPROVAL`)

- Whether a bus can hold overlapping/multiple active route assignments for the same effective period (`DEC-R01` in [PENDING_DECISIONS.md](PENDING_DECISIONS.md)).
- Ownership transfer rules for historical vs future transactions (`DEC-R02`).
- Bus registration/number correction or renumbering rules (`DEC-R03`).
