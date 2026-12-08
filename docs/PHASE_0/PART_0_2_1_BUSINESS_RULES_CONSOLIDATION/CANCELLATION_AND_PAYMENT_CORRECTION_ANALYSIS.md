# Cancellation & Payment Correction Analysis — Part 0.2.1 *(Updated in Part 0.2.3)*

---

## 1. Booking Cancellation — Permanent Delete & Independent Rebooking (**APPROVED** — Resolved in Part 0.2.3)

### 1.1 Authoritative Business-Owner Decisions (`DEC-B04`, `DEC-B05`, `DEC-B05-log`, `DEC-B06` Resolved)
- **Admin-Only Authority:** Only **Admin** can edit or permanently delete bookings.
- **Permanent Delete on Cancellation:** When a booking is cancelled, **permanently delete** its booking entry and associated booking details.
- **No Separate Customer Refund Workflow:** Confirmed (`DEC-P01` **Resolved**).
- **Uniform Scope (`DEC-B06` Resolved):** The same deletion policy applies identically to **Direct Office**, **Agent**, and **Other Office** bookings.
- **Independent Rebooking:** If the customer chooses another bus, create a **completely new independent normal booking** with **no relationship/link** to the deleted booking.
- Cancelled bookings never remain in active booking totals, commission totals, or Owner/Other Office payable calculations.

### 1.2 Finalized Voucher Protection & Deletion Dependencies (`DEC-B05`, `DEC-B05-log`, `DEC-O01` Resolved)

| Dependency Scenario | Required Documentation & Technical Handling (**APPROVED**) |
|---|---|
| **1. Booking Included in a `Finalized` Owner Voucher** | 1. **Admin must reopen the associated voucher first** (booking deletion is blocked while locked inside a Finalized voucher).<br>2. Once reopened, booking deletion proceeds atomically.<br>3. Associated booking details and linked payment records are permanently deleted (`Direct`/`Agent` bookings). |
| **2. Associated Customer Payments Exist** (`Direct` / `Agent` Bookings) | Permanently delete associated booking details and linked customer payment records atomically so no orphaned payment rows remain and office/owner collection totals recalculate cleanly. |
| **3. Other Office Booking Deleted After Payment (`DEC-O01` Resolved)** | If an `Other Office Booking` is permanently deleted after partial or full settlement payment was recorded: **keep the received Other Office payment record**, recalculate payable, show any excess amount as a **credit balance in that Other Office Ledger**, allow offsetting future payable for the **same Other Office** only, and **never transfer this credit to an Owner Ledger**. |
| **4. Non-Financial Deletion Activity Record (`DEC-B05-log` Resolved)** | Retain a minimal **non-financial deletion activity record** storing ONLY:<br>- **Who deleted the booking**<br>- **When it was deleted**<br>- **Booking reference**<br>**Strict Boundary:** Must **NOT** retain financial/payment details or become a hidden financial archive. |

---

## 2. Payment Editing, Reversal & Excess Credit Analysis (**APPROVED** — Resolved in Part 0.2.3)

### 2.1 Authoritative Payment Correction Rules (`DEC-P02`, `DEC-P03`, `DEC-P05`, `DEC-P06` Resolved)
- **One Payment = One Booking (`DEC-P04` Resolved):** One payment belongs to one booking only (no multi-booking payment allocation pivot initially). One booking may have multiple payment installments.
- **Admin-Only Corrections (`DEC-P03` Resolved):** Only **Admin** can edit, correct, or reverse customer payments.
- **No Separate Approval Workflow (`DEC-S01`):** Admin records Owner and Other Office payments directly.

### 2.2 Pre-Finalization vs Post-Finalization Correction Boundary (`DEC-P02`, `DEC-P06` Resolved)

| Timing Relative to Owner Voucher Finalization | Mandatory Correction Rule | Traceability & Voucher Impact |
|---|---|---|
| **Before Voucher Finalization** | **Direct payment edits are permitted** by Admin. | Booking `Customer Outstanding`, collection totals, and draft Owner/Other Office balances recalculate immediately. |
| **After Voucher Finalization** | 1. Associated finalized voucher **must first be reopened** by Admin.<br>2. Corrections **must use reversal and replacement entries** rather than silently editing finalized financial history. | Preserves the original payment reference and explicit traceability between the original entry, contra reversal, and replacement entry. |

### 2.3 Excess Customer Payment & Unallocated Customer Credit (`DEC-P05` Resolved)
- If a customer pays more than the booking's `Remaining Outstanding`:
  1. **Admin confirmation is required.**
  2. Excess amount is recorded separately as **unallocated Customer Credit** (preserving the strict separation between allocated booking payment and unallocated credit).
  3. **Never** automatically allocate Customer Credit to another booking.
