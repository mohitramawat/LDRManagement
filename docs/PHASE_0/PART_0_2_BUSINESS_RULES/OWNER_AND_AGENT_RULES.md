# Bus Owner & Travel Agent Rules

---

## 1. Bus Owner Management Rules

### 1.1 Ownership Model (**APPROVED**)
- The system maintains a dedicated **Bus Owner Master**.
- One Bus Owner may own **one bus or multiple buses**.
- Every bus in the Bus Master must be associated with a Bus Owner.

### 1.2 Owner Operations (**APPROVED**)
The system must support:
- Owner master management (create, view, update, status control)
- Owner-specific commission rate configuration (subject to commission precedence rules — see `DEC-C01`)
- Bus-to-owner association tracking
- Bus-wise owner payable calculation (after commission and actual supply deductions)
- Owner settlement payment tracking
- Weekly and monthly **Bus-Number-Wise** vouchers

### 1.3 Historical Owner Association (**APPROVED**)
- Financial transactions, bookings, and finalized vouchers must preserve the **owner association applicable at transaction time**.
- Updating a bus's owner in the Bus Master later must not rewrite historical owner payables or finalized past vouchers.

---

## 2. Travel Agent Management Rules

### 2.1 Booking Source Classification (**APPROVED**)
Every booking originates from one of two sources:
1. **Direct Customer Booking** (no travel agent involved)
2. **Travel Agent Booking** (booked through a registered travel agent with shared commission)

### 2.2 Agent Capabilities (**APPROVED**)
The Travel Agent module must support:
- Agent name
- Contact information
- Agent status (active/inactive)
- Applicable agent commission settings
- Agent booking history
- Agent commission earned & payable reports

*(Note: No additional mandatory agent fields are invented beyond those approved; optional fields will be evaluated in Part 0.3 if needed.)*

### 2.3 Historical Agent Terms (**APPROVED**)
- Changing a Travel Agent's commission settings in the future must not alter commission amounts already snapshotted on past bookings.
