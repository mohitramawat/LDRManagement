# Updated Commission & Accounting Flows — Part 0.2.1

**Core Rule:** Commission is ALWAYS calculated on the **Total Booking Fare** (`Number of Seats × Fare per Seat`), never on installment, partial, or office-only collected amounts (**APPROVED**).

### Multi-Seat Booking Fare Calculation (**APPROVED**)
- A single booking may contain **multiple seats** under one customer/passenger name (`Seat Numbers`, `Number of Seats`, `Fare per Seat`).
- `Total Booking Fare = Number of Seats × Fare per Seat` (automatically calculated).
- Example: `3 seats × ₹1,000/seat = ₹3,000 Total Fare` → Direct Office Commission (`10%`) = `₹300`; Owner Share (before supplies) = `₹2,700`. *(Multiple payment installments remain linked to this single booking; per `DEC-P04` **Resolved**, one payment belongs to one booking only.)*

---

## 1. Three Booking Types & Commission Splits (**APPROVED**)

### 1.1 Direct Office Booking
- **LDR Office Commission:** `10%` of full Ticket Fare
- **Travel Agent Share:** `0%`
- **Owner Share (before supply deductions):** `90%` of full Ticket Fare
- **Example (`Ticket Fare = ₹2,000`):**
  - LDR Office Commission = **`₹200`**
  - Net Owner Amount (before supplies) = **`₹1,800`**

### 1.2 Agent Booking
- **Total Commission:** `15%` of full Ticket Fare
  - **LDR Office Commission:** `5%`
  - **Travel Agent Commission:** `10%`
- **Owner Share (before supply deductions):** `85%` of full Ticket Fare
- **Example (`Ticket Fare = ₹2,000`):**
  - LDR Office Commission = **`₹100`**
  - Travel Agent Commission = **`₹200`**
  - Total Commission = **`₹300`**
  - Net Owner Amount (before supplies) = **`₹1,700`**

### 1.3 Other Office Booking
- **Booking Passed To:** External Travel Office (e.g., `Jain Travels`) from Other Office Master
- **Split:**
  - **LDR Office Commission:** `10%` of full Ticket Fare
  - **Other Office Payable Share:** `90%` of full Ticket Fare
- **Bus Owner Share:** **`₹0` — NO relationship with Bus Owner Ledger**
- **Example (`Ticket Fare = ₹2,000`, Other Office = `Jain Travels`):**
  - LDR Office Commission = **`₹200`**
  - Jain Travels Ledger Payable = **`₹1,800`**
  - Bus Owner Ledger Impact = **`₹0` (None)**

---

## 2. Summary Comparison Matrix (`Ticket Fare = ₹2,000`)

| Booking Type | LDR Office Income | Agent Share | Other Office Ledger | Bus Owner Entitlement (before supplies) |
|---|---:|---:|---:|---:|
| **Direct Office Booking** | `₹200` (10%) | `₹0` | `₹0` | `₹1,800` (90%) |
| **Agent Booking** | `₹100` (5%) | `₹200` (10%) | `₹0` | `₹1,700` (85%) |
| **Other Office Booking** | `₹200` (10%) | `₹0` | `₹1,800` (90%) | **N/A (`₹0`)** |

---

## 3. Monthly Office Income & Net Office Income Formula (**APPROVED**)

### 3.1 What Counts in Monthly Office Commission Income
Monthly Office Commission Income includes **ONLY** LDR Office's share:
1. Direct Office Bookings: **`10%`**
2. Agent Bookings: **`5%`** *(Agent's `10%` is EXCLUDED)*
3. Other Office Bookings: **`10%`** *(Other Office's `90%` is EXCLUDED)*

### 3.2 Office Expense Recognition
- Recorded via **Office Expense Entry Form** under categories: `Office Rent`, `Electricity`, `Tea / Pantry`, `Internet / Phone`, `Stationery`, `Inventory`, `Cleaning Materials`, `Other Office Expenses`.
- Every expense is counted in the calendar month corresponding to its **`Expense Date`**.
- **Admin** can edit or delete expenses (`DEC-E02` **Resolved**), Receipt/Bill upload is **optional**, and any edit immediately updates monthly reporting.

### 3.3 Net Office Income Formula & Example
```text
Total Office Commission Income = Direct Office (10%) + Agent Booking Office Share (5%) + Other Office (10%)
Net Office Income              = Total Office Commission Income - Monthly Office Expenses
```

**Approved Numerical Example:**
- Direct Office Commission: `₹20,000`
- Agent Booking Office Commission (`5%` share): `₹10,000`
- Other Office Commission (`10%` share): `₹5,000`
- **Total Office Commission Income:** `₹20,000 + ₹10,000 + ₹5,000 =` **`₹35,000`**
- **Monthly Office Expenses:** **`₹12,000`**
- **Net Office Income:** `₹35,000 - ₹12,000 =` **`₹23,000`**

---

## 4. Custom Commission Policy (**APPROVED** — Updated in Part 0.2.3)

- Historical commission rates (`%`) and calculated amounts (`₹`) are snapshotted on every booking at creation time and remain independent of later master changes.
- **Custom Commission Overrides Disabled Initially (`DEC-C01` Resolved — Deferred):** Standard commission rules apply throughout the initial release (`10%` Direct; `5% + 10%` Agent; `10% + 90%` Other Office). Do **not** implement active custom override calculations until precedence rules are separately finalized.
- **Future Conflict Fallback (`DEC-C02` Resolved):** If Owner-specific and Agent-specific custom rules conflict in a future implementation, the standard Agent Booking split (`5% LDR + 10% Agent`) applies.
