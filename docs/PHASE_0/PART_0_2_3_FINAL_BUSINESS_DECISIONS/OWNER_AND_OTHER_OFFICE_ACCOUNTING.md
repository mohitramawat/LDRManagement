# Owner & Other Office Accounting Rules — Part 0.2.3

**Critical Accounting Isolation Rule:** **Bus Owner Ledger** (`Direct Office` and `Agent` bookings on LDR buses) and **Other Office Ledger** (`Other Office` bookings at `90%` share) are completely independent ledgers and must **NEVER** share, merge, or transfer balances or credits between them.

---

## 1. Bus Owner Ledger & Payable Calculations (**APPROVED**)

### 1.1 Scope & Historical Attribution
- Applies ONLY to **`Direct Office Bookings`** and **`Agent Bookings`** on buses in **Bus Master**.
- Each transaction preserves **Bus Number** and **Bus Owner** snapshots (`DEC-R02`, `DEC-R03`).
- If a bus changes ownership, past transactions remain credited to the previous Owner snapshot while Bus Master maps future bookings to the new Owner. No separate Bus Ownership History table is required initially.

### 1.2 Exact Owner Payable Formulas
```text
Net Owner Payable (before supplies) = Gross Ticket Fare - Applicable Commission
  • Direct Office: 90% of Total Booking Fare (10% LDR commission)
  • Agent Booking: 85% of Total Booking Fare (5% LDR + 10% Agent)

Final Owner Payable = Net Owner Payable
                    - Actual Bedsheet Deductions (₹400/set)
                    - Actual Water Bottle Deductions (₹150/kit)

Remaining Payable (Office-to-Owner Transfer Due)
  = Final Owner Payable
  - Direct Owner / Driver Receipts
  - Earlier Owner Partial Payments Paid
```
- **Agency Commission Receivable Scenario:** If `Direct Owner Receipts` exceed Owner Entitlement, the difference tracks separately as **Agency Commission Receivable from Owner** (never masked in a single merged field).
- **Negative Owner Payable Guard:** If actual supply deductions exceed Net Owner Payable, flag the record/voucher for **Admin review**.

### 1.3 Opening Balances & Prior Unpaid Periods (`DEC-S03`, `DEC-S04`)
- **Zero Initial Opening Balances (`DEC-S03`):** All Owner ledgers start from `₹0` at initial go-live; no historical opening balance import is needed.
- **Previous Period Unpaid Balances (`DEC-S04`):** Unpaid balances from prior finalized periods are **displayed separately in the Owner Ledger** and must **NOT** be automatically added into a subsequent voucher's payable total.

### 1.4 Owner Partial Settlements (`DEC-S01`, `DEC-S02`)
- **Pre-Voucher Partial Payments Allowed:** Admin may record multiple partial Owner payments before a voucher period ends **without creating a new voucher**.
- **No Separate Approval Workflow:** Admin records Owner payments directly.
- Every Owner payment records `Payment Date`, `Amount`, `Payment Mode`, `Reference`, `Notes`, and Owner/Bus context, and must appear with exact dates and amounts on the finalized voucher.
- **Strictly Separate:** Owner payments remain completely separate from customer payments.

---

## 2. Other Office Ledger Rules (**APPROVED**)

### 2.1 Scope & Separation
- Applies ONLY to **`Other Office Bookings`** (`10%` LDR Office commission / `90%` Other Office payable).
- Has **NO relationship** to any Bus Owner Ledger or Owner Voucher.
- **Ledger Only Initially:** **No Other Office Voucher/PDF module** is built in the initial release (documented as a Future Enhancement).

### 2.2 Required Other Office Ledger Capabilities
- **Office-wise filtering** and **date-wise entries**
- Running totals: **`Total Payable (90%)`**, **`Paid Amount`**, and **`Remaining Balance`**
- Partial payment entries (`Payment Date`, `Amount`, `Payment Mode`, `Reference`, `Notes`) with **no separate approval workflow** (`DEC-S01`, `DEC-S02`)
- Status tracking (`Settled / Cleared`) + **manual settlement toggle** to mark an office account as settled

### 2.3 Other Office Booking Deletion & Overpayment Credit (`DEC-O01`)
If an `Other Office Booking` is permanently deleted after settlement payments were already recorded:
1. **Keep the received Other Office payment record** (do not discard payout history).
2. Recalculate the Other Office's `Total Payable` (`90%` of remaining active bookings).
3. If `Paid Amount > Total Payable`, display the excess amount as a **Credit Balance in that Other Office Ledger**.
4. This credit balance may offset future payable for the **same Other Office** only.
5. **Never** transfer Other Office credit to any Bus Owner Ledger or to another external office.

---

## 3. Separate Accounting Metrics Summary (**APPROVED**)

Reports, ledgers, and monthly income summaries must keep all 7 financial metrics strictly distinct:
1. `Gross Ticket Sales`
2. `LDR Commission Income` = `Direct Office 10% + Agent Booking LDR 5% + Other Office Booking LDR 10%`
3. `Agent Commission` (`10%` on Agent bookings — excluded from LDR income)
4. `Other Office Share` (`90%` on Other Office bookings — excluded from LDR income)
5. `Owner Payable` (post-commission and post-actual-supplies)
6. `Office Expenses` (categorized by `Expense Date` month across 8 approved categories)
7. `Net Office Income` = `LDR Commission Income - Monthly Office Expenses`
