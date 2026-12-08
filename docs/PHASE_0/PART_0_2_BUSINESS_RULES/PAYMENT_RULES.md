# Payment Management Rules

---

## 1. Independent Payment Ledger (**APPROVED**)

- Every customer payment is recorded as an independent payment transaction linked to **one booking only** (`DEC-P04` **Resolved** — no payment-allocation pivot across multiple separate bookings initially).
- One booking may receive multiple payment installments across different dates, payment modes, and collection channels.

## 2. Supported Payment Modes (**APPROVED**)

The system must support:
- `Cash`
- `UPI` *(provider names such as `GPay`, `PhonePe`, `Paytm` may be stored as payment metadata or subtype)*
- `Bank Transfer`
- `Card`
- `Other`

## 3. Payment Receiver / Collection Channel (**APPROVED**)

Every payment record **must explicitly identify who received the funds**:
1. **Office / Agency** (cash counter, agency UPI, agency bank/card)
2. **Bus Owner / Driver Directly** (collected directly on the bus or by the owner — reduces Customer Outstanding and **reduces Office-to-Owner Transfer Due**, while NOT counted as Office Collection).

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

## 6. Excess Customer Credit, Payment Corrections & Separate Flows (**APPROVED** — Resolved in Part 0.2.3)

- **Excess Customer Payment (`DEC-P05` Resolved):** If a customer pays more than the booking's remaining outstanding:
  - **Admin confirmation is required.**
  - The excess is recorded separately as **unallocated Customer Credit** (distinct from allocated booking payments).
  - Do **not** automatically allocate Customer Credit to another booking.
- **Three Separate Payment Flows (**APPROVED**):**
  1. **Customer Payments** (booking collections: `Office / Agency` vs `Direct Owner / Driver`; 1 payment = 1 booking only per `DEC-P04`).
  2. **Owner Payment Entries** (partial or final payouts to Bus Owners; allowed before voucher period ends without creating a new voucher; no separate approval workflow required per `DEC-S01`, `DEC-S02`).
  3. **Other Office Settlements** (partial or full payouts to external travel offices with `Settled / Cleared` toggle; ledger-only initially; no separate approval workflow required; deletion overpayment credit tracked in that Other Office Ledger per `DEC-O01`).
- **Payment Corrections (`DEC-P01`, `DEC-P02`, `DEC-P03`, `DEC-P06` Resolved):**
  - **Only Admin** can edit, correct, or reverse customer payments (`DEC-P03`).
  - **No separate Customer Refund workflow** exists (`DEC-P01`).
  - **Before voucher finalization:** direct payment edits are permitted.
  - **After voucher finalization:** the associated voucher **must first be reopened**, and corrections must use **reversal and replacement entries** rather than silently editing finalized financial history, preserving the original payment reference and traceability between reversal and replacement records (`DEC-P02`, `DEC-P06`).
