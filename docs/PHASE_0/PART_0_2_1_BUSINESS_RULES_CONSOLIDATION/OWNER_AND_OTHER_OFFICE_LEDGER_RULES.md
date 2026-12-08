# Owner & Other Office Ledger Rules — Part 0.2.1

**Critical Separation Rule:** **Bus Owner Ledger** and **Other Office Ledger** are completely independent accounting ledgers and must NEVER share, mix, or cross-allocate balances (**APPROVED**).

---

## 1. Customer Payments vs Settlement Payments (**APPROVED**)

The system maintains three distinct financial ledgers/flows:
1. **Customer Payments (Booking Collections):** Paid by passengers (`Cash`, `UPI`, `Bank Transfer`, `Card`, `Other`) to either `Office / Agency` or `Direct Owner / Driver`.
   - Direct Owner/Driver receipts reduce `Customer Outstanding`, are NOT `Office Collection`, and reduce `Office-to-Owner Transfer Due`.
2. **Owner Settlements (Owner Payment Entries):** Payouts from LDR Office to Bus Owners for buses belonging to LDR Travels' Bus Master.
3. **Other Office Settlements (Other Office Payment Entries):** Payouts from LDR Office to external travel offices (e.g., Jain Travels) for Other Office Bookings (`90%` shares).

---

## 2. Bus Owner Ledger Rules (**APPROVED**)

### 2.1 Scope
- Applies ONLY to `Direct Office Bookings` and `Agent Bookings` on buses registered in **Bus Master**.
- `Other Office Bookings` never enter the Bus Owner Ledger.
- **Zero Opening Balances (`DEC-S03` Resolved):** All Owner ledgers start from `₹0` at initial go-live; no historical opening balances are imported.
- **Previous Unpaid Balances Display (`DEC-S04` Resolved):** Unpaid balances from prior periods are displayed separately in the Owner Ledger and **must NOT be automatically added** to the current period's voucher payable.

### 2.2 Formula
```text
Net Owner Payable (before supplies) = Gross Ticket Fare - Applicable Commission
Final Owner Payable                 = Net Owner Payable - Actual Bedsheet (₹400/set) - Actual Water Bottle (₹150/kit)
Office-to-Owner Transfer Due        = Final Owner Payable - Direct Owner Receipts - Owner Partial Payments Already Paid
```
*(Note: If Direct Owner Receipts exceed Owner Entitlement, the excess is tracked distinctly as `Agency Commission Receivable from Owner`.)*

### 2.3 Partial Owner Payments Before Voucher End
- Authorized staff may record partial payments to an Owner **before** the voucher period ends.
- **Approved Example:**
  - Owner: `Abhishek` | Bus: `123` | Period: `1–10 December`
  - Owner Net Payable: `₹20,000`
  - Payment made on `7 December`: `₹10,000`
  - Remaining Payable: **`₹10,000`**
- **Operational Requirements:**
  1. Recording a partial payment **must NOT create a new voucher**.
  2. Each entry records `Payment Date`, `Amount`, `Payment Mode`, `Reference`, `Notes`, and Owner/Bus accounting context.
  3. Multiple partial payments are supported; Total Paid and Remaining Payable recalculate automatically.
  4. The final voucher for the period displays all relevant earlier payments with their exact dates and amounts.
  5. **No separate approval workflow** is required for Owner payment entries.

---

## 3. Other Office Ledger Rules (**APPROVED**)

### 3.1 Scope (Ledger Only — No Voucher/PDF Initially)
- Applies ONLY to `Other Office Bookings` linked to an **Other Office Master** record.
- Credits the Other Office with `90%` of the total booking fare (`10%` retained by LDR Office) and remains completely separate from Bus Owner accounting.
- **No Voucher Generation or PDF Module for Other Office Initially:** Other Office uses **only** a dedicated **Other Office Ledger** in the initial release. Other Office Voucher/PDF generation is documented as a **Future Enhancement**.

### 3.2 Ledger Features, Partial Settlements & Settlement Toggle
- **Approved Example:**
  - Other Office: `Jain Travels` | Total Payable Share: `₹30,000`
  - First Payment: `₹10,000` → Remaining Balance: **`₹20,000`**
  - Second Payment: `₹20,000` → Remaining Balance: **`₹0`** → Account Status: **`Settled / Cleared`**
- **Operational Requirements:**
  1. Separate **Other Office Ledger** supporting **office-wise filters** and **date-wise entries**.
  2. Displays **`Total Payable`**, **`Paid Amount`**, and **`Remaining Balance`**.
  3. Separate **Other Office Payment Entry** capturing `Payment Date`, `Amount`, `Payment Mode`, `Reference`, and `Notes` (supports multiple partial payments).
  4. Tracks **`Settled / Cleared`** status and includes a **settlement toggle** to explicitly mark an office account as settled (while keeping settled accounts visible in historical reports).
  5. **No approval workflow** is required; **Admin** records Other Office payments and settlement toggles directly.

### 3.3 Deletion & Overpayment Credit Rule (`DEC-O01` Resolved in Part 0.2.3)
- If an **Other Office Booking** is permanently deleted after partial or full settlement payment has been recorded:
  1. **Keep the received Other Office payment record** (do not delete settlement history).
  2. Recalculate the Other Office's `Total Payable` (`90%`).
  3. Display any excess amount (`Paid Amount - Total Payable > 0`) as a **Credit Balance** in **that Other Office Ledger**.
  4. Allow that credit balance to offset future payables for the **same Other Office** only.
  5. **Never** transfer this credit to any Bus Owner Ledger or to another external office.
