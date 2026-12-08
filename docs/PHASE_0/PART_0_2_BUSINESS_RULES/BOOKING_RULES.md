# Booking Management Rules

---

## 1. Booking Scope (**APPROVED**)

- **Initial Operational Scope:** **Manual / Offline Entry Only.**
- All initial bookings are entered and managed by the single **Admin** account (`DEC-U01` **Resolved**); future staff roles (`Booking Staff`) remain deferred (`DEC-U02`).
- **Online Customer Booking (`OUT OF SCOPE` initially):** Reserved as a possible future extension; architecture must not prevent later online booking integration.

## 2. Core Booking Information (**APPROVED**)

Each booking record must support capturing:
- Unique booking reference
- **Customer / Passenger Fields (`DEC-B02`, `DEC-B03` Resolved):**
  - **Mandatory:** `Customer Name` and `Mobile Number` (stored directly on each booking — no separate reusable Customer Master table initially; repeat customers create independent booking records).
  - **Optional:** Other demographic fields are not mandatory in the initial release.
- **Route** (selected separately during every booking, snapshotted at booking time)
- **Bus Number** (selected separately during every booking; Owner Name auto-identified from Bus Master; snapshotted at booking time)
- **Booking Type:** `Direct Office Booking`, `Agent Booking` (Agent dropdown + quick add new agent), or `Other Office Booking` (Other Office dropdown/master)
- Travel date
- Full ticket fare
- Seat / ticket number (manual entry)
- Booking source (`Direct Office`, `Agent`, or `Other Office` + Agent / Other Office reference when applicable)
- **Booking Access & Uniqueness (`DEC-B01` Resolved):**
  - **Seat Uniqueness Rule:** **`Bus + Travel Date + Route + Seat Number`** — a seat cannot be booked twice for the same Bus, Travel Date, and Route, while the same seat number may exist on a different bus, travel date, or route.
  - Booking entered by (`Admin` initially; `Only Admin` can edit or permanently delete bookings).
- Payment status (derived from linked payment records)
- Booking status

*(Final field-level database schema will be designed in Part 0.3.)*

## 3. Seat Management & Multi-Seat Bookings (**APPROVED** — Updated)

- **Manual Seat / Ticket Number Entry:** Staff manually enter seat number(s) (e.g., `S1, S2, S3`).
- **Multiple Seats in One Booking:** A single booking can contain **multiple seats** under the same passenger/customer name:
  - Multiple seat-number entry
  - `Number of Seats`
  - `Fare per Seat`
  - Automatically calculated **`Total Fare`** (`Number of Seats × Fare per Seat`)
  - Commission is calculated on **Total Booking Fare**; one booking still supports multiple payment installments.
  - *(Note: Distinct from allocating one payment across multiple separate bookings — per `DEC-P04`, one payment belongs to one booking only.)*
- **Visual Seat Layout (`OUT OF SCOPE` initially):** An interactive graphical bus seat-selection map is not required for initial release.

## 4. Multi-Payment Linkage (**APPROVED**)

- **One-to-Many Booking-to-Payment Model:** One booking may have **zero, one, or multiple independent payment records** (full payment, partial payment, installment, Cash + UPI split, Office + Direct Owner split).
- Payment records must never be collapsed into a single payment field on the booking record.

## 5. Historical Snapshots on Booking (**APPROVED**)

At booking confirmation/creation, the system must snapshot:
- Bus Number, Route Name/ID, and Bus Owner applicable at booking time
- Applicable commission rates (agency share %, agent share %, total %) and calculated commission amounts based on full ticket fare

Later edits to master records must not silently alter existing bookings.

## 6. Cancellation & Rebooking Rules (**APPROVED** — Resolved in Part 0.2.3)

- **Admin-Only Edit & Deletion (`DEC-B04` Resolved):** Only **Admin** can edit or permanently delete bookings.
- **Permanent Delete Policy (`DEC-B05`, `DEC-B06` Resolved):** Applies uniformly to **Direct Office, Agent, and Other Office bookings**:
  - Permanently delete the booking entry and associated booking details.
  - **No separate Customer Refund workflow** (`DEC-P01` **Resolved**).
  - **Independent Rebooking:** If the customer chooses another bus, create a completely new independent booking with **no link** to the deleted booking.
  - Cancelled bookings never remain in active booking totals or Owner payable calculations.
- **Finalized Voucher Protection & Deletion Dependencies (`DEC-B05`, `DEC-B05-log`, `DEC-O01` Resolved):**
  - If a booking is included in a **Finalized Owner Voucher**, Admin **must reopen the associated voucher first** before deletion can proceed.
  - Booking details and linked customer payments on Direct/Agent bookings are then **permanently deleted**. *(For Other Office bookings deleted after payment, see `DEC-O01` — keep the received payment record, recalculate payable, and show excess as an isolated Other Office Ledger credit balance.)*
  - Retain a **non-financial deletion activity record** (`DEC-B05-log`) storing **who deleted the booking**, **when it was deleted**, and **booking reference** — never storing financial or payment details.

## 7. Resolved Decisions Reference (`DEC-B01`–`DEC-B06`, `DEC-B05-log`)

All booking decisions (`DEC-B01`, `DEC-B02`, `DEC-B03`, `DEC-B04`, `DEC-B05`, `DEC-B05-log`, `DEC-B06`) are **RESOLVED** in [FINAL_DECISION_REGISTER.md](../PART_0_2_3_FINAL_BUSINESS_DECISIONS/FINAL_DECISION_REGISTER.md).
