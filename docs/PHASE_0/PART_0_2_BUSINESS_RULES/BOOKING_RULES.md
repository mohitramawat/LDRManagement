# Booking Management Rules

---

## 1. Booking Scope (**APPROVED**)

- **Initial Operational Scope:** **Offline Booking Only.**
- All bookings are created and managed by authorized internal staff (`Admin` or `Booking Staff`).
- **Online Customer Booking (`OUT OF SCOPE` initially):** Reserved as a possible future extension; architecture must not prevent later online booking integration.

## 2. Core Booking Information (**APPROVED**)

Each booking record must support capturing:
- Unique booking reference
- Customer information
- Passenger information (where required — exact required fields `PENDING APPROVAL`)
- **Bus Number** (primary reporting reference, snapshotted at booking time)
- **Route** (directional route snapshotted at booking time)
- Travel date
- Full ticket fare
- Seat / ticket number (manual entry)
- Booking source (`Direct Customer` or `Travel Agent` + agent reference when applicable)
- Booking staff (user who entered the booking)
- Payment status (derived from linked payment records)
- Booking status

*(Final field-level database schema will be designed in Part 0.3.)*

## 3. Seat Management (**APPROVED**)

- **Manual Seat / Ticket Number Entry:** Staff manually type the seat number(s) or ticket number on the booking.
- **Visual Seat Layout (`OUT OF SCOPE` initially):** An interactive graphical bus seat-selection map is not required for initial release.

## 4. Multi-Payment Linkage (**APPROVED**)

- **One-to-Many Booking-to-Payment Model:** One booking may have **zero, one, or multiple independent payment records** (full payment, partial payment, installment, Cash + UPI split, Office + Direct Owner split).
- Payment records must never be collapsed into a single payment field on the booking record.

## 5. Historical Snapshots on Booking (**APPROVED**)

At booking confirmation/creation, the system must snapshot:
- Bus Number, Route Name/ID, and Bus Owner applicable at booking time
- Applicable commission rates (agency share %, agent share %, total %) and calculated commission amounts based on full ticket fare

Later edits to master records must not silently alter existing bookings.

## 6. Open Decisions (`PENDING APPROVAL`)

- Ticket number uniqueness rules (`DEC-B01`).
- Whether customers require a reusable Customer Master (`DEC-B02`).
- Mandatory passenger details per booking (`DEC-B03`).
- Booking modification and cancellation approval workflow (`DEC-B04`).
