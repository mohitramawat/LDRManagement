# Owner Payable & Settlement Accounting Rules

---

## 1. Core Owner Payable Formula (**APPROVED**)

```text
Net Owner Payable Before Supply Deductions = Gross Ticket Fare - Applicable Commission

Final Owner Payable = Net Owner Payable Before Supply Deductions
                      - Actual Bedsheet Deduction
                      - Actual Water Bottle Deduction
```

- Commission is deducted **first** from Gross Ticket Fare.
- Actual supply deductions (Bedsheet + Water Bottle) are deducted **after** commission.

## 2. Direct Owner Receipt Accounting Rule (**APPROVED**)

When a passenger pays part or all of the fare directly to the bus owner/driver:
- Owner's total entitlement remains `Gross Ticket Fare - Applicable Commission` (before supplies).
- Because the owner already holds the **Direct Owner Receipt**, that direct receipt reduces the cash the office must transfer to the owner.

### Approved Split-Collection Accounting Example
- **Ticket Fare:** `₹2,000` (Direct Customer Booking, `10%` commission)
- **Customer Payments:**
  - Office Cash: `₹500`
  - Office UPI: `₹500`
  - Direct Owner Receipt: `₹1,000`
- **Derived Accounting Values:**
  - Total Customer Payment Received: `₹2,000` (`₹1,000` Office + `₹1,000` Direct Owner)
  - Customer Outstanding: `₹0`
  - Agency Commission (`10% × ₹2,000`): **`₹200`**
  - Owner Entitlement (before supplies): `₹2,000 - ₹200 =` **`₹1,800`**
  - Already Received Directly by Owner: **`₹1,000`**
  - **Office-to-Owner Transfer Due:** `₹1,800 - ₹1,000 =` **`₹800`**
  - **Agency Commission Retained by Office:** `₹1,000 (Office Collection) - ₹800 (Transfer to Owner) =` **`₹200`**

### Agency Commission Receivable Scenario (**APPROVED**)
If Direct Owner Receipts exceed Owner Entitlement (for example, a passenger pays the full `₹2,000` directly to the bus owner/driver while the agency earned `₹200` commission):
- Office holds `₹0`, Owner holds `₹2,000` against `₹1,800` entitlement → **Agency Commission Receivable from Owner = `₹200`** (must be tracked distinctly rather than lumped into a single net column).

## 3. Required Separate Accounting Values (**APPROVED**)

The accounting model must explicitly distinguish and never merge:
1. Gross Ticket Fare
2. Customer Amount Received
3. Office Cash Collection
4. Office UPI Collection
5. Other Office Collection
6. Direct Owner Receipt
7. Customer Outstanding
8. Agency Commission Earned
9. Agent Commission
10. Owner Entitlement
11. Owner Direct Receipt
12. Office-to-Owner Transfer Due
13. Owner Payable (after supply deductions)
14. Agency Commission Receivable (where applicable)

## 4. Owner Payment Entries & Pre-Voucher Partial Payments (**APPROVED** — Updated in Part 0.2.1)

- Owner settlements are **independent financial transactions** (**APPROVED**).
- **No separate approval workflow** is required for Owner payment entries (`DEC-S01` **Resolved**).
- **Partial Payments Before Voucher End (`DEC-S02` Resolved):**
  - An Owner may receive multiple partial payments before the voucher period ends (e.g., Owner `Abhishek`, Bus `123`, Period `1–10 December`, Net Payable `₹20,000`, partial payout `₹10,000` on `7 December` → Remaining `₹10,000`).
  - Recording a partial payment **must NOT create a new voucher**.
  - Each payment records: `Payment Date`, `Amount`, `Payment Mode`, `Reference`, `Notes`, and Owner/Bus accounting context.
  - Final vouchers must display all relevant earlier payments with exact payment dates and amounts and calculate Remaining Payable automatically.

## 5. Opening Balances, Carry-Forward & Other Office Ledger Separation (**APPROVED** — Resolved in Part 0.2.3)

- **Zero Opening Balances (`DEC-S03` Resolved):** All Owner ledgers start from zero (`₹0`); no historical opening balances are required at initial go-live.
- **Separate Unpaid Prior Balances (`DEC-S04` Resolved):** Previous period unpaid balances are **displayed separately in the Owner Ledger** and must **NOT** be automatically added to the current period's voucher payable.
- **Bus Owner Ledger vs Other Office Ledger:** Bus Owner Ledger applies ONLY to Direct Office and Agent bookings on buses in Bus Master. `Other Office Bookings` (`10%` LDR + `90%` Other Office) go strictly to the **Other Office Ledger** and have **NO relationship with the Bus Owner Ledger**.
- **Other Office Ledger Features:** Separate **Other Office Ledger** with office-wise filters, date-wise entries, `Total Payable`, `Paid Amount`, `Remaining Balance`, partial settlements, `Settled / Cleared` status, and a manual **settlement toggle** *(Other Office Voucher/PDF is a Future Enhancement)*.
- **Other Office Booking Deletion & Overpayment (`DEC-O01` Resolved):** If an Other Office booking is permanently deleted after payment, **keep the received payment record**, recalculate payable, and show the excess amount as a **credit balance in that Other Office Ledger**. This credit may offset future payable for the **same Other Office** only and must **never** be transferred to an Owner Ledger.
