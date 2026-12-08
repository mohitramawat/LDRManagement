# Payment Management Rules

---

## 1. Independent Payment Ledger (**APPROVED**)

- Every customer payment is recorded as an independent payment transaction linked to its booking.
- One booking may receive multiple payments across different dates, payment modes, and collection channels.

## 2. Supported Payment Modes (**APPROVED**)

The system must support:
- `Cash`
- `UPI`
- `GPay`
- `PhonePe`
- `Paytm`
- `Bank Transfer`
- `Card`
- `Other`

*(UPI provider names such as GPay, PhonePe, or Paytm may be stored as payment metadata or subtype — exact column structure deferred to Part 0.3.)*

## 3. Payment Receiver / Collection Channel (**APPROVED**)

Every payment record **must explicitly identify who received the funds**:
1. **Office / Agency** (cash counter, agency UPI, agency bank/card)
2. **Bus Owner / Driver Directly** (collected directly on the bus or by the owner)

These are distinct accounting channels and must never be conflated.

## 4. Split Payment & Non-Double-Counting Rule (**APPROVED**)

A single booking's fare may be settled via multiple modes and receivers simultaneously.

### Approved Split-Payment Example
- **Ticket Fare:** `₹2,000`
  - Office Cash: `₹500`
  - Office UPI: `₹500`
  - Direct Owner Receipt: `₹1,000`
- **Total Office Collection:** `₹500 + ₹500 = ₹1,000`
- **Total Direct Owner Receipt:** `₹1,000`
- **Total Received from Customer:** `₹1,000 + ₹1,000 = ₹2,000`
- **Customer Outstanding:** `₹2,000 - ₹2,000 = ₹0`

**Rule:** Direct owner receipts **must** be included in `Total Received from Customer` so customer outstanding is zero, while remaining separated from `Office Collection` so the agency is not treated as holding cash it never received. Payments must never be double-counted.

## 5. Customer Outstanding Calculation (**APPROVED**)

```text
Total Received from Customer = Office Collections + Direct Owner Receipts
Customer Outstanding         = Full Ticket Fare - Total Received from Customer
```

## 6. Traceable Payment Corrections (**APPROVED** / **PENDING APPROVAL**)

- Financial payment records **must never be silently deleted** (**APPROVED**).
- Corrections, reversals, and refunds must be traceable via adjustment/reversal entries (**APPROVED**).
- Exact refund workflow, reversal approval, multi-ticket allocation, and excess-payment handling are **PENDING APPROVAL** (`DEC-P01`–`DEC-P05` in [PENDING_DECISIONS.md](PENDING_DECISIONS.md)).
