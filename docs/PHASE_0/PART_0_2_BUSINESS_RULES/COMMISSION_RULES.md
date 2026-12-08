# Commission Management Rules

---

## 1. Approved Default Commission Structures (**APPROVED**)

### 1.1 Direct Customer Booking
- **Default Agency Commission:** **`10%`** of the full ticket fare.

### 1.2 Travel Agent Booking
- **Total Default Commission:** **`15%`** of the full ticket fare, split as:
  - **Travel Agent Share:** **`10%`** of full ticket fare
  - **Agency Share:** **`5%`** of full ticket fare

## 2. Commission Calculation Base (**APPROVED**)

> **Commission is ALWAYS calculated on the full ticket fare.**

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

#### Case B — Travel Agent Booking
- Full Ticket Fare: `₹2,000`
- Total Commission (`15% × ₹2,000`): **`₹300`**
  - Travel Agent Share (`10% × ₹2,000`): **`₹200`**
  - Agency Share (`5% × ₹2,000`): **`₹100`**
- Total Commission Deducted from Owner: **`₹300`**

*(Note: Even if the customer has only paid `₹500` so far or paid `₹1,000` directly to the owner, the commission remains calculated on the full `₹2,000` fare.)*

## 3. Configurable Commission Levels (**APPROVED** / **PENDING APPROVAL**)

The system must support storing/configuring commission rates at multiple levels (**APPROVED**):
1. System Default Rates (`10%` Direct; `15% = 10% Agent + 5% Agency` for Agent bookings)
2. Owner-specific commission settings
3. Agent-specific commission settings
4. Custom booking-level commission overrides (for authorized staff)

### Pending Priority Rule (**PENDING APPROVAL**)
- The exact precedence order when multiple commission rules exist simultaneously (e.g., when both an owner-specific rule and an agent-specific rule apply to the same booking) is **NOT YET APPROVED** (`DEC-C01`, `DEC-C02` in [PENDING_DECISIONS.md](PENDING_DECISIONS.md)).
- No precedence hierarchy may be assumed or hardcoded until explicitly approved.

## 4. Historical Commission Snapshot (**APPROVED**)

- Applicable commission rates (`%`) and computed amounts (`₹`) **must be snapshotted on each booking at booking time**.
- Changing default, owner-specific, or agent-specific commission rates later **must never recalculate or alter** previously confirmed bookings or finalized historical vouchers.
