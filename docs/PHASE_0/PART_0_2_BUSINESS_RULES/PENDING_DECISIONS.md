# Pending Business Decisions Register

All items below are **PENDING APPROVAL** and **must not be assumed, hardcoded, or converted into approved rules** without explicit user confirmation.

---

## 1. Commission Decisions

| Decision ID | Topic | Question | Why It Matters | Recommended Options | Status |
|---|---|---|---|---|---|
| `DEC-C01` | Commission Precedence | What is the exact priority order between Default, Owner-specific, Agent-specific, and Booking-level custom commission rates? | Determines which rate wins automatically during booking creation. | Option A: Booking-level override > Agent-specific > Owner-specific > System Default.<br>Option B: Booking-level override > Owner-specific > Agent-specific > System Default. | **PENDING APPROVAL** |
| `DEC-C02` | Dual Custom Rules (Owner + Agent) | When both an Owner-specific rule and an Agent-specific rule apply to a Travel Agent booking, how are the Agent share and Agency share split? | Avoids ambiguity in owner deduction vs agent payable. | Option A: Total commission from Owner rule minus Agent share from Agent rule = Agency share.<br>Option B: Agent rate applies to Agent share (`10%`) while Owner rule overrides only Agency share (`5%`). | **PENDING APPROVAL** |

---

## 2. Booking Decisions

| Decision ID | Topic | Question | Why It Matters | Recommended Options | Status |
|---|---|---|---|---|---|
| `DEC-B01` | Ticket / Seat Uniqueness | Should seat numbers or ticket numbers be unique per `(Bus, Travel Date, Route)`, globally unique, or advisory only? | Prevents accidental double-booking of the same seat while allowing manual flexibility if multi-segment boarding exists. | Option A: Unique ticket/booking reference globally; seat number advisory or unique per `(Bus, Travel Date)`.<br>Option B: Warning-only duplicate seat check. | **PENDING APPROVAL** |
| `DEC-B02` | Customer Master | Do customers require a reusable Customer Master record, or are customer details stored directly on each booking? | Impacts Part 0.3 schema and repeat-customer lookup UX. | Option A: Optional/lightweight Customer Master keyed by phone number.<br>Option B: Store customer name & phone directly on bookings initially. | **PENDING APPROVAL** |
| `DEC-B03` | Required Passenger Fields | Which passenger fields are mandatory vs optional on each booking (e.g., name, phone, age, gender, boarding/dropping point)? | Defines form validation and database NOT NULL constraints in Part 0.3. | Option A: Customer Name + Phone + Seat No mandatory; age/gender/boarding point optional.<br>Option B: Full per-seat passenger manifest mandatory. | **PENDING APPROVAL** |
| `DEC-B04` | Booking Edit & Cancellation Workflow | Who can edit or cancel a confirmed booking, and does cancellation require Admin approval or trigger automatic payment/commission reversal? | Prevents unauthorized fare tampering or missing revenue on cancelled tickets. | Option A: Booking Staff can request; Admin/Accounts approve edits/cancellations after payments exist.<br>Option B: Admin/Booking Staff can cancel with mandatory reason & audit log. | **PENDING APPROVAL** |

---

## 3. Payment Decisions

| Decision ID | Topic | Question | Why It Matters | Recommended Options | Status |
|---|---|---|---|---|---|
| `DEC-P01` | Refund Workflow | How are customer refunds recorded (negative payment entry vs separate refund ledger) and who approves them? | Affects office cash reconciliation and owner payable reversal. | Separate traceable refund transaction linked to original booking/payment, approved by Admin/Accounts. | **PENDING APPROVAL** |
| `DEC-P02` | Payment Reversal Process | When an erroneous payment is entered, should it be reversed via a contra/offsetting entry rather than editing the original amount? | Ensures audit-compliant immutable ledger. | Contra reversal entry + new corrected payment entry with mandatory reason. | **PENDING APPROVAL** |
| `DEC-P03` | Payment Correction Permissions | Which roles (`Admin`, `Accounts Staff`, `Booking Staff`) can record reversals or corrections? | Enforces separation of duties at cash counters. | Booking Staff enters payments; only Accounts Staff / Admin can reverse or adjust. | **PENDING APPROVAL** |
| `DEC-P04` | Multi-Ticket Payment Allocation | Can a single customer payment (e.g., one UPI transfer for a family) be allocated across multiple bookings/tickets? | Determines whether `payments` is 1:1 with `booking` or many-to-many via allocation lines. | Option A: One payment per booking initially.<br>Option B: Payment header + booking allocation rows. | **PENDING APPROVAL** |
| `DEC-P05` | Excess Payment Handling | Should the system block payments exceeding `Remaining Outstanding`, or allow recording advance/excess? | Prevents accidental over-entry vs accommodating advance/tips. | Option A: Reject payments exceeding remaining customer outstanding.<br>Option B: Allow with warning/confirmation. | **PENDING APPROVAL** |

---

## 4. Owner Settlement & Voucher Decisions

| Decision ID | Topic | Question | Why It Matters | Recommended Options | Status |
|---|---|---|---|---|---|
| `DEC-S01` | Settlement Approval Process | Does recording an owner settlement require Admin approval before finalizing, or can Accounts Staff finalize directly? | Controls cash/bank disbursements to owners. | Option A: Accounts Staff creates draft, Admin approves.<br>Option B: Accounts Staff or Admin can record directly with audit log. | **PENDING APPROVAL** |
| `DEC-S02` | Partial Settlement Workflow | Can an owner voucher be settled in multiple partial payouts, and how is remaining payable tracked? | Mirrors real-world installment payouts to bus owners. | Support multiple settlement payments linked to a voucher or owner+bus until remaining payable reaches `₹0`. | **PENDING APPROVAL** |
| `DEC-S03` | Opening Balances | Will bus owners start with imported historical opening balances (payable or receivable) at go-live? | Essential for accurate balances during transition from manual books. | Support an explicit opening balance ledger entry per Bus/Owner at system cutover. | **PENDING APPROVAL** |
| `DEC-S04` | Previous Settlement Adjustment Rules | Should a newly generated weekly/monthly voucher show period-only payable or include carry-forward unpaid balances from prior vouchers? | Prevents double-counting or omitting unpaid prior-period balances. | Display period net payable distinctly alongside prior unpaid voucher balance and total due. | **PENDING APPROVAL** |
| `DEC-S05` | Voucher Finalization & Reopening Rules | When is a voucher locked (draft vs finalized), and who can reopen/adjust a finalized voucher if a late booking or supply correction arises? | Protects historical financial statements while allowing controlled error recovery. | Draft → Finalized (immutable); only Admin can reopen or issue an adjustment voucher with audit reason. | **PENDING APPROVAL** |

---

## 5. Supply Management Decisions

| Decision ID | Topic | Question | Why It Matters | Recommended Options | Status |
|---|---|---|---|---|---|
| `DEC-SP01` | Post-Issue Supply Edits | Can a daily supply entry (Bedsheet / Water Bottle) be edited or voided after entry (and before/after voucher generation)? | Balances daily typo fixes against voucher deduction integrity. | Editable before voucher inclusion; locked once included in a finalized voucher (adjustments only via Admin). | **PENDING APPROVAL** |
| `DEC-SP02` | Supply Correction Approval | Which roles can approve or execute supply record corrections? | Prevents unauthorized removal of ₹400/₹150 deductions. | Admin or Accounts Staff with mandatory reason. | **PENDING APPROVAL** |
| `DEC-SP03` | Historical Supply Correction Log | Should every supply edit/void store an explicit before/after correction log? | Ensures auditability when owners dispute deductions. | Store immutable audit log (actor, timestamp, previous state, new state, reason). | **PENDING APPROVAL** |

---

## 6. Expenses Decisions

| Decision ID | Topic | Question | Why It Matters | Recommended Options | Status |
|---|---|---|---|---|---|
| `DEC-E01` | Other Business Expenses Scope | Beyond Bedsheet and Water Bottle supplies, does the agency need general bus/office expense tracking (diesel, toll, repairs, office rent) in this system? | Determines whether an Expenses module and categories are needed in Part 0.3/later phases. | Option A: Out of scope for Phase 1; add later.<br>Option B: Include configurable Expense Categories module. | **PENDING APPROVAL** |

---

## 7. Routes & Buses Decisions

| Decision ID | Topic | Question | Why It Matters | Recommended Options | Status |
|---|---|---|---|---|---|
| `DEC-R01` | Overlapping Route Assignments | Can a single bus have multiple active route assignments on the same effective date (e.g., morning vs evening trips, or multi-leg routes)? | Affects unique/date-overlap rules on bus-to-route assignment history. | Option A: Strictly one active primary route per bus per date range.<br>Option B: Allow multiple assignments (with shift/trip tag). | **PENDING APPROVAL** |
| `DEC-R02` | Ownership Transfer Rules | When a bus is sold/transferred to a new owner, how should un-settled past payables vs new bookings be separated? | Prevents paying the new owner for the previous owner's trips. | Effective-dated Bus Ownership History; vouchers/payables split by owner at transaction time. | **PENDING APPROVAL** |
| `DEC-R03` | Bus Number Change / Update | Should a Bus Master's registration/bus number be editable in place or locked once transactions exist? | Preserves Bus Number as the immutable primary reporting anchor. | Lock Bus Number once financial records exist; corrections require Admin audit or new record. | **PENDING APPROVAL** |

---

## 8. Users & Security Decisions

| Decision ID | Topic | Question | Why It Matters | Recommended Options | Status |
|---|---|---|---|---|---|
| `DEC-U01` | Final Permission Matrix | Approve or adjust the proposed permission matrix in [USER_ROLES_AND_ACCESS.md](USER_ROLES_AND_ACCESS.md). | Required before seeding Spatie permissions in Phase 1. | Review and confirm proposed `Admin`, `Booking Staff`, `Accounts Staff` matrix. | **PENDING APPROVAL** |
| `DEC-U02` | Staff Account Lifecycle | Confirm that only `Admin` can create, edit roles, and deactivate staff accounts (soft deactivation rather than deleting users linked to history). | Preserves audit attribution on historical bookings/payments/supplies. | Only `Admin` manages staff accounts; use active/inactive status rather than hard delete. | **PENDING APPROVAL** |
| `DEC-U03` | Staff Password Reset Process | Should staff reset passwords via self-service email reset link (Fortify) and/or Admin-assisted password reset? | Balances convenience on local/offline networks where SMTP may not be active vs email security. | Keep Fortify email reset + add Admin-initiated temporary password reset with forced change on login. | **PENDING APPROVAL** |
