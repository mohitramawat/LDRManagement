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
- Owner-specific commission rate configuration *(reserved for future custom rule phase; overrides disabled in initial release per `DEC-C01`)*
- Bus-to-owner association tracking
- Bus-wise owner payable calculation (after commission and actual supply deductions)
- Owner settlement payment tracking
- Weekly and monthly **Bus-Number-Wise** vouchers

### 1.3 Historical Owner Association (**APPROVED** — Updated in Part 0.2.3)
- Financial transactions, bookings, supplies, and finalized vouchers preserve the **owner association applicable at transaction time**.
- If bus ownership changes, old transactions retain their historical Owner snapshot and Bus Master is updated for future transactions. A separate Bus Ownership History table is not required in the initial release (`DEC-R02` **Resolved**).

---

## 2. Travel Agent & Other Office Management Rules

### 2.1 Booking Source Classification (**APPROVED** — Updated in Part 0.2.1)
Every booking falls into one of **three** distinct booking types:
1. **Direct Office Booking** (booked directly through LDR office; no agent/other office involved)
2. **Agent Booking** (booked through a registered Travel Agent with shared commission)
3. **Other Office Booking** (booking passed by LDR office to an external travel office such as Jain Travels; credited strictly to the Other Office Ledger with NO relationship to our Bus Owner Ledger)

### 2.2 Agent Capabilities (**APPROVED**)
The Travel Agent module must support:
- Agent Master management (name, contact information, status; standard `10%` Agent + `5%` LDR split active initially, with custom overrides disabled until precedence rules are finalized per `DEC-C01`)
- Booking form **Agent dropdown** (select existing agent or **add a new agent when required**)
- Agent booking history and historical commission snapshot preservation
- Agent commission earned & payable reports

*(Note: No additional mandatory agent fields are invented beyond those approved; optional fields will be evaluated in Part 0.3 if needed.)*

### 2.3 Historical Agent Terms (**APPROVED**)
- Changing a Travel Agent's commission settings in the future must not alter commission amounts already snapshotted on past bookings.

### 2.4 Other Office Master & Ledger Separation (**APPROVED** — Added in Part 0.2.1)
- Maintain an **Other Office Master** supporting selecting existing external travel offices and adding new offices.
- Every Other Office has its own **independent Other Office Ledger** (`90%` share of Other Office bookings), completely separate from the **Bus Owner Ledger**.
- An Other Office's `90%` share must **never** be allocated to any Bus Owner.
