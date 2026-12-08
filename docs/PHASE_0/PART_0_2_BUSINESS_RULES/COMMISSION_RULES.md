# Commission Management Rules

---

## 1. Approved Default Commission Structures (**APPROVED**)

### 1.1 Direct Office Booking
- **Default Agency (LDR Office) Commission:** **`10%`** of the full ticket fare (`0%` Agent).

### 1.2 Agent Booking
- **Total Default Commission:** **`15%`** of the full ticket fare, split as:
  - **Travel Agent Share:** **`10%`** of full ticket fare
  - **Agency (LDR Office) Share:** **`5%`** of full ticket fare

### 1.3 Other Office Booking (**APPROVED** — Added in Part 0.2.1)
- **LDR Office Commission:** **`10%`** of full ticket fare
- **Other Office Payable Share:** **`90%`** of full ticket fare (recorded strictly in Other Office Ledger; NO Bus Owner Ledger relationship)

## 2. Commission Calculation Base (**APPROVED**)

> **Commission is ALWAYS calculated on the Total Booking Fare (`Number of Seats × Fare per Seat`).**

It is **never** calculated on:
- Partial payment amounts
- Individual installment amounts
- Office-only collected amounts (when part of the fare was paid directly to the owner)

### 2.1 Approved Calculation Examples (Ticket Fare = `₹2,000`)

#### Case A — Direct Customer Booking
- Full Ticket Fare: `₹2,000`
- Agency Commission (`10% × ₹2,000`): **`₹200`**
- Agent Commission: `₹0`
- Total Commission Deducted from Owner: **`₹200`**

#### Case B — Agent Booking
- Full Ticket Fare: `₹2,000`
- Total Commission (`15% × ₹2,000`): **`₹300`**
  - Travel Agent Share (`10% × ₹2,000`): **`₹200`**
  - Agency (LDR Office) Share (`5% × ₹2,000`): **`₹100`**
- Total Commission Deducted from Owner: **`₹300`**

#### Case C — Other Office Booking (`Jain Travels`)
- Full Ticket Fare: `₹2,000`
- LDR Office Commission (`10% × ₹2,000`): **`₹200`**
- Jain Travels Ledger Share (`90% × ₹2,000`): **`₹1,800`**
- Bus Owner Ledger Impact: **`₹0`** (completely separate)

### 2.2 Monthly Office Commission Income Rule (**APPROVED** — Added in Part 0.2.1)
- Monthly Office Commission Income includes **ONLY**: `10%` Direct Office + `5%` Agent-booking Office share + `10%` Other Office share.
- Agent's `10%` and Other Office's `90%` are **excluded** from LDR Office Income.
- `Net Office Income = Total Office Commission Income - Monthly Office Expenses`.

*(Note: Even if the customer has only paid `₹500` so far or paid `₹1,000` directly to the owner, the commission remains calculated on the full `₹2,000` fare.)*

## 3. Custom Commission Policy (**APPROVED** — Updated in Part 0.2.3)

### 3.1 Initial Release Scope (`DEC-C01` Resolved — Deferred to Future Enhancement)
- **Standard commission rules remain active** (`10%` Direct Office; `5% LDR + 10% Agent` for Agent Bookings; `10% LDR + 90% Other Office` for Other Office Bookings).
- Future custom commission support (Owner-specific, Agent-specific, or custom overrides) may be considered later, **but custom commission overrides are DISABLED in the initial release** until precedence rules are separately finalized.
- **Do not implement active custom override calculations now.**

### 3.2 Future Conflict Fallback Rule (`DEC-C02` Resolved)
- If Owner-specific and Agent-specific custom rules conflict in a future implementation, the standard Agent Booking split of **`5%` LDR Office + `10%` Agent** applies.

## 4. Historical Commission Snapshot (**APPROVED**)

- Applicable commission rates (`%`) and computed amounts (`₹`) **must be snapshotted on each booking at booking time**.
- Changing default, owner-specific, or agent-specific commission rates later **must never recalculate or alter** previously confirmed bookings or finalized historical vouchers.
