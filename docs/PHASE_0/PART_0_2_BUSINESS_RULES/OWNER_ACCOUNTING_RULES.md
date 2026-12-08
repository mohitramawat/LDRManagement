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

## 4. Owner Settlement Rules (**APPROVED** / **PENDING APPROVAL**)

- Owner settlements are **independent financial transactions** (**APPROVED**).
- Each settlement record must track (**APPROVED**):
  - Settlement date
  - Payment amount
  - Payment mode
  - Related Bus Number
  - Related Voucher (where applicable)
  - Remaining owner payable balance
- Exact settlement approval workflow, partial settlement handling, opening balance carry-forward, and settlement correction rules are **PENDING APPROVAL** (`DEC-S01`–`DEC-S05`).
