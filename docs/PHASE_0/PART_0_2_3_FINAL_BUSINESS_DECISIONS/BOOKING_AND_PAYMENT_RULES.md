# Booking & Payment Rules — Part 0.2.3 Authoritative Specification

---

## 1. Booking Types & Commission Splits (**APPROVED**)

1. **Direct Office Booking:** `10%` LDR Office commission, `0%` Agent, `90%` Bus Owner share before supplies.
2. **Agent Booking:** `5%` LDR Office commission, `10%` Travel Agent commission (`15%` total commission), `85%` Bus Owner share before supplies.
3. **Other Office Booking:** `10%` LDR Office commission, `90%` Other Office Ledger share, **`₹0` Bus Owner share** (no Bus Owner Ledger relationship).

---

## 2. Bus, Route & Passenger Entry Rules (**APPROVED**)

- **Independent Selection:** **Route** (directional, e.g. `Jodhpur – Jaipur`) and **Bus Number** are selected independently on every booking (`DEC-R01`). Owner Name is resolved automatically from Bus Master.
- **Snapshots Preserved:** Each booking captures transaction-time snapshots of Bus Number, Bus Owner, Route, and commission terms (`DEC-R02`, `DEC-R03`).
- **No Customer Master Initially (`DEC-B02`):** Store `Customer Name` and `Mobile Number` directly on each booking. Repeat customers create new independent booking records.
- **Mandatory Booking Fields (`DEC-B03`):**
  1. `Customer Name` *(mandatory)*
  2. `Mobile Number` *(mandatory)*
  3. `Number of Seats` *(mandatory, integer >= 1)*
  4. `Multiple Seat Numbers` *(mandatory)*
  5. `Fare per Seat` *(mandatory)*
  6. `Total Fare` *(auto-calculated: `Number of Seats × Fare per Seat`)*
  *(Additional passenger demographic fields are optional/not mandatory initially.)*

---

## 3. Multi-Seat Booking & Seat Uniqueness (`DEC-B01`)

- A single booking supports **multiple seats** under one `Customer Name` & `Mobile Number` (e.g., `S1, S2, S3`, `3` seats × `₹1,000` = `₹3,000 Total Fare`).
- Commission (`10%`, `5% + 10%`, or `10% + 90%`) is always calculated on **`Total Booking Fare`**, never on partial installments.
- **Seat Uniqueness Rule:** Enforced strictly on **`Bus + Travel Date + Route + Seat Number`**.
  - Two active bookings cannot occupy the same Seat Number on the same Bus, Travel Date, and Route.
  - The same seat number is allowed on a different bus, travel date, or route.
- **No Visual Seat Map:** Seat numbers are entered manually initially.

---

## 4. Booking Editing, Cancellation & Permanent Deletion (`DEC-B04`–`DEC-B06`, `DEC-B05-log`, `DEC-P01`)

- **Authority:** **Only Admin** can edit or permanently delete bookings.
- **Permanent Cancellation Rule:**
  - Cancellation triggers **permanent deletion** of the booking entry and associated booking details.
  - **No separate Customer Refund workflow** exists (`DEC-P01`).
  - Applies uniformly across **Direct Office, Agent, and Other Office bookings** (`DEC-B06`).
  - **Independent Rebooking:** If a passenger switches buses, create a completely new independent booking with **no link** to the deleted booking.
- **Finalized Voucher Guard (`DEC-B05`):** If a booking is included in a **Finalized Owner Voucher**:
  1. **Admin must reopen the associated voucher first** before deletion can execute.
  2. Once reopened, booking deletion proceeds atomically.
  3. Associated booking details and linked payment records are permanently deleted (`Direct` / `Agent` bookings). *(For `Other Office` bookings deleted after payment, see `DEC-O01` in [OWNER_AND_OTHER_OFFICE_ACCOUNTING.md](OWNER_AND_OTHER_OFFICE_ACCOUNTING.md).)*
- **Non-Financial Deletion Activity Record (`DEC-B05-log`):**
  - Store **who deleted the booking**, **when**, and **booking reference** ONLY.
  - Must **NOT** store fare amounts, payment amounts, or act as a hidden financial archive.

---

## 5. Customer Payment Installments & Collection Channels (**APPROVED**)

- **Separate Payment Records (`DEC-P04`):** Payment rows are separate from booking records. **One payment belongs to one booking only** (no multi-booking payment allocation pivot initially). One booking supports multiple payment installments.
- **Supported Modes:** `Cash`, `UPI` *(optional metadata: `GPay`, `PhonePe`, `Paytm`)*, `Bank Transfer`, `Card`, `Other`.
- **Two Distinct Collection Channels:**
  1. **`Office / Agency`:** Increases `Total Office Collection` and `Total Received from Customer`.
  2. **`Direct Owner / Driver`:** Reduces `Customer Outstanding`, does **NOT** count in `Office Collection`, and reduces `Office-to-Owner Transfer Due` without double-counting.
- **Formulas:**
  ```text
  Total Received from Customer = Office Collections + Direct Owner Receipts
  Customer Outstanding         = Total Booking Fare - Total Received from Customer
  ```

---

## 6. Excess Customer Payment & Unallocated Credit (`DEC-P05`)

When a customer pays more than a booking's `Remaining Outstanding`:
1. **Admin confirmation is required.**
2. The excess amount is recorded separately as **unallocated Customer Credit** (distinct from allocated booking payment lines).
3. Do **not** automatically apply Customer Credit to another booking.
4. Keep allocated booking payments and unallocated Customer Credit clearly separated in totals and reports.

---

## 7. Customer Payment Editing & Reversal (`DEC-P02`, `DEC-P03`, `DEC-P06`)

- **Authority:** **Only Admin** can correct, edit, or reverse customer payments.
- **Before Owner Voucher Finalization:** Direct payment edits by Admin are permitted.
- **After Owner Voucher Finalization:**
  1. Admin **must reopen the associated finalized voucher first** (no silent mutation of finalized financial history).
  2. Corrections **must use contra reversal and replacement entries** rather than overwriting the finalized original entry.
  3. Preserve the **original payment reference** and explicit traceability between the original entry, reversal entry, and replacement entry.
