# Financial Data Architecture — Part 0.3.1

**Core Invariant:** Every rupee flowing through **LDR-TMS** must trace deterministically across **4 isolated accounting domains** — (1) Customer Collections & Customer Credit, (2) **Bus Owner Ledger** (`Direct` + `Agent` bookings), (3) **Other Office Ledger** (`Other Office` bookings only), and (4) **LDR Office Commission & Net Income** — with zero cross-ledger leakage.

---

## 1. Financial Entity Boundaries & Isolation Architecture

```text
                       ┌──────────────────────────────────────┐
                       │               BOOKINGS               │
                       │  Total Fare = Seats × Fare per Seat  │
                       └──────┬─────────────────┬─────────────┘
                              │                 │
        ┌─────────────────────┴───┐       ┌─────┴──────────────────────┐
        │ Direct Office / Agent   │       │    Other Office Booking    │
        │  • Direct: 10% LDR/90%  │       │  • 10% LDR / 90% Other Off │
        │  • Agent: 5% LDR + 10%  │       │  • NO Bus Owner Link       │
        │    Agent / 85% Owner    │       └─────┬──────────────────────┘
        └──────┬──────────────────┘             │
               ▼                                ▼
  ┌──────────────────────────┐     ┌───────────────────────────────┐
  │    BUS OWNER LEDGER      │     │     OTHER OFFICE LEDGER       │
  │ • Gross - Commission     │     │ • Total Payable (90%)         │
  │ • - Actual Supplies      │     │ • - Other Office Payments     │
  │   (Bedsheet ₹400/Water   │     │ • Settled / Cleared Toggle    │
  │    ₹150, after comm.)    │  X  │ • Deletion Overpayment Credit │
  │ • - Direct Owner Recpts  │◄───►│   (Isolated to Same Office)   │
  │ • - Owner Partial Pays   │NEVER│                               │
  │ • Frozen Final Voucher   │ MIX │  (No Voucher/PDF Initially)   │
  │   Snapshot (DEC-SP04)    │     └───────────────────────────────┘
  └──────────────────────────┘
               ▲
               │ Agency LDR Commission ONLY (10% Direct + 5% Agent + 10% Other Office)
               ▼
  ┌────────────────────────────────────────────────────────────────┐
  │              LDR AGENCY COMMISSION & NET INCOME                │
  │  Monthly Net Office Income = LDR Commission Income             │
  │                            - Monthly Office Expenses (8 cats)  │
  │  (Excludes Agent 10%, Other Office 90%, and Owner Payable)     │
  └────────────────────────────────────────────────────────────────┘
```

---

## 2. How the Architecture Supports All 12 Financial Flows

### 2.1 Direct Office Bookings (`10%` LDR / `0%` Agent / `90%` Owner before supplies)
- Snapshot stores `booking_type = Direct Office`, `ldr_rate = 10.00%`, `agent_rate = 0.00%`, `ldr_amount`, `owner_entitlement_before_supplies = 90%`.
- Credits Bus Owner Ledger (`bus_id` + `owner_id_snapshot`) and LDR Commission Income (`10%`).

### 2.2 Agent Bookings (`5%` LDR / `10%` Agent / `85%` Owner before supplies)
- Snapshot stores `agent_id`, `ldr_rate = 5.00%`, `agent_rate = 10.00%`, `ldr_amount`, `agent_amount`, `owner_entitlement_before_supplies = 85%`.
- Agent `10%` is stored as Agent commission liability/tracking and is **excluded** from `LDR Commission Income`.
- Standard `5% + 10%` runs cleanly; future overlapping Owner/Agent custom rule fallback (`5% + 10%` per `DEC-C02`) is honored without activating custom overrides initially (`DEC-C01`).

### 2.3 Other Office Bookings (`10%` LDR / `90%` Other Office / `₹0` Owner)
- Snapshot stores `other_office_id`, `ldr_rate = 10.00%`, `other_office_rate = 90.00%`, `ldr_amount`, `other_office_share = 90%`.
- **Hard Architectural Guard:** Never included in Bus Owner Ledger aggregations or Owner Vouchers (`Bus Owner Impact = ₹0`), even when a Bus Reference or Travel Date is recorded for operational context.

### 2.4 Installment-Based Customer Payments (`1 Payment = 1 Booking`)
- `Booking Payments` live in a dedicated transactional child entity linking strictly to **one `booking_id` (`DEC-P04`)**.
- Supports `0..N` payments across `Cash`, `UPI` *(with `GPay`/`PhonePe`/`Paytm` provider metadata)*, `Bank Transfer`, `Card`, `Other`.
- Commission is **never** recalculated on partial installments — always anchored to `Booking.total_fare`.

### 2.5 Direct Owner / Driver Receipts (Zero Double-Counting)
- Every `Booking Payment` captures explicit `collection_channel` (`Office / Agency` vs `Direct Owner / Driver`).
- Accounting derivation:
  - `Total Received from Customer = SUM(Office Collections) + SUM(Direct Owner Receipts)`
  - `Customer Outstanding = Total Fare - Total Received from Customer`
  - `Office-to-Owner Transfer Due` deducts `SUM(Direct Owner Receipts)` so the office does not pay cash twice.
  - `Office Collection Report` sums **only** `collection_channel = Office / Agency`.
  - If `SUM(Direct Owner Receipts) > Net Owner Entitlement`, the negative owner payable/excess surfaces distinctly as **`Agency Commission Receivable from Owner`**.

### 2.6 Owner Partial Payments (Pre-Voucher Support)
- Stored in a dedicated **Owner Payments** entity (`owner_id`, `bus_id`, optional `voucher_id`, `payment_date`, `amount`, `mode`, `reference`, `notes`).
- Recording a partial payment before period end **never** generates a new Owner Voucher (`DEC-S02`) and requires **no separate approval workflow (`DEC-S01`)**.
- Remaining Payable dynamically reflects pre-voucher payouts, and finalized vouchers list all applicable prior payments with exact dates and amounts.

### 2.7 Other Office Partial Payments & Settlement Toggle
- Stored in a dedicated **Other Office Payments** entity (`other_office_id`, `payment_date`, `amount`, `mode`, `reference`, `notes`).
- Supports multiple partial payouts (`DEC-S02`), office-wise and date-wise filtering, live `Total Payable (90%) - Paid Amount = Remaining Balance`, and an explicit account status (`Settled / Cleared` manual toggle).

### 2.8 Customer Excess Payment & Unallocated Customer Credit (`DEC-P05`)
- Before saving a customer payment:
  1. Compute `Remaining Outstanding = Booking.total_fare - SUM(net valid allocated booking payments)`.
  2. If `entered_amount <= remaining_outstanding`: record directly as an allocated `Booking Payment`.
  3. If `entered_amount > remaining_outstanding`: **pause for explicit Admin confirmation**. Once confirmed, record `remaining_outstanding` (if any) toward the booking and write `excess = entered_amount - remaining_outstanding` into a **separate Unallocated Customer Credit record** (preserving customer name/mobile, originating booking reference, date, mode, and channel).
- **Hard Guard:** Never auto-offset unallocated Customer Credit against a second booking.

### 2.9 Other Office Credit After Booking Cancellation (`DEC-O01`)
- Because **Other Office Payments** attach to `other_office_id` (the office account) rather than `1:1` to a specific Booking row, permanently deleting an `Other Office Booking`:
  1. Removes the booking + seats (`DEC-B06`) and reduces `Total Payable (90%)` for that office.
  2. **Preserves all existing Other Office Payment records** cleanly.
  3. If `SUM(Paid Amount) > Revised Total Payable`, `Remaining Balance` naturally goes negative (credit surplus), which the **Other Office Ledger** displays explicitly as **`Credit Balance: ₹X`**.
  4. Subsequent `Other Office Bookings` for that **same** `other_office_id` draw down that credit balance automatically when computing payable, while **zero foreign keys or queries allow transferring that credit to any Bus Owner Ledger**.

### 2.10 Daily Bus Supplies Deductions
- **Daily Bus Supplies** store `(issue_date, bus_id, bus_number_snapshot, owner_id_snapshot, supply_item, quantity=1, applied_unit_rate, total_amount)` with composite uniqueness on `(issue_date, bus_id, supply_item)` (`Bedsheet ₹400`, `Water Bottle ₹150`).
- **Actual-Only & Post-Commission:** Owner Ledger deducts only recorded supply entries after subtracting LDR/Agent commission (`DEC-SP01`–`DEC-SP03`).
- If `Actual Supplies > Net Owner Payable`, flag the period/voucher for Admin review.

### 2.11 Owner Voucher Snapshot Lifecycle (`DEC-SP04` Option A, `DEC-S04`, `DEC-S05`, `DEC-V02`, `DEC-V03`)
- **Single-Bus Initially (`DEC-V01`):** One voucher targets one `bus_id` + `(period_start_date, period_end_date)`.
- **Statuses:** `Draft / Pending`, `Finalized`, `Reopened`, `Settled / Not Settled`.
- **State Machine Behavior:**
  1. **`Draft / Pending`:** Preview aggregates live bookings (`distinct Bus + Travel Date + Route` trips per `DEC-V03`, `SUM(number_of_seats)` seats), live supplies, direct receipts, and prior payouts.
  2. **Transition to `Finalized`:** Inside an atomic locked transaction, copy/freeze the exact period financial figures, itemized supply totals, trip count, seat total, and included payment references into the **Voucher Snapshot**. Verify `(bus_id, period_start_date, period_end_date)` duplicate-period warning (`DEC-V02`).
  3. **Live Ledger vs Frozen Voucher (`DEC-SP04` Option A):** If Admin edits/deletes a supply record (`₹400` → `₹300`) **after** finalization, **live Owner Ledger** recalculates using `₹300`, whereas the **existing `Finalized` Voucher continues displaying its frozen `₹400` snapshot**.
  4. **Admin-Only `Reopen` (`DEC-S05`):** Transitions `Finalized` → `Reopened` so Admin can delete an included booking (`DEC-B05`), record a post-finalization payment reversal+replacement (`DEC-P06`), or refresh updated supplies (`DEC-SP04`) and re-finalize.
  5. **Payment Preservation:** `Owner Payments` remain linked via `voucher_id` / period context without ever cloning, deleting, or double-counting prior payout rows upon reopen.
  6. **No Auto Carry-Forward (`DEC-S04`):** Prior finalized vouchers with unpaid balances render separately in the **Owner Ledger** and are **never** added into the next sequential voucher's payable total.
  7. **Confidential External Projection:** PDF generator queries **only** non-confidential Owner PDF fields (`Net Owner Payable`, itemized supplies, prior payments with dates & amounts, `Remaining Payable`) — withholding LDR commission `%`, `₹`, and Gross Fare.

### 2.12 Monthly Office Expenses & Net Office Income (`DEC-E01`, `DEC-E02`)
- **Office Expenses** record `expense_date`, `category` (`8` approved categories), `amount`, `description`, `payment_mode`, `paid_to`, optional `receipt_path`, and `created_by`.
- Monthly summary groups expenses by `YEAR(expense_date), MONTH(expense_date)` (`Expense Date` governs reporting month), updates dynamically when Admin edits/deletes an expense, and computes:
  `Net Office Income = (10% Direct + 5% Agent LDR + 10% Other Office LDR) - Monthly Office Expenses`.

---

## 3. Financial Consistency Risks & Architectural Mitigations

| Risk Area | Root Cause Risk | Architectural Mitigation Strategy |
|---|---|---|
| **1. Supply Double-Deduction Across Custom Voucher Ranges (`DEC-V02`)** | Because business owner explicitly deferred complex overlapping-period date locks (`DEC-V02`) to manual review, two custom overlapping vouchers (`1–10 Dec` and `8–14 Dec`) could reference supplies on `8–10 Dec` twice if unchecked. | While keeping exact `(bus_id, period_start_date, period_end_date)` duplicate blocking as ordered, store explicit **included-supply / included-booking attribution** (or warn clearly in the Voucher preview when any supply/booking date already appears in another non-Reopened voucher) so duplicate deductions cannot occur silently. |
| **2. Finalized Voucher vs Deleted Booking / Mutated Payment Drift** | Permanent booking delete (`DEC-B05`) or payment edit (`DEC-P06`) could invalidate an already-sent Owner PDF. | Enforce hard transaction-level guard blocking Booking deletion and direct Payment edits whenever the booking falls under a `Finalized` Owner Voucher — forcing Admin to explicitly **Reopen** first, and using contra reversal + replacement rows post-finalization (`DEC-P06`). |
| **3. Duplicate Owner Payments on Voucher Reopen (`DEC-S05`)** | Re-generating voucher summary lines on reopen might re-import or double-count earlier Owner payouts. | Store `Owner Payments` in a single canonical settlement table; vouchers reference actual payout rows or period-linked settlement queries rather than duplicating payment amounts as additive static rows. |
| **4. Double-Counting Direct Owner Receipts as Office Cash** | Mixing cash collected at Office counter with cash collected directly by Bus Owner/Driver inflates Office Cash balances. | Mandatory `collection_channel` discriminator on every Booking Payment (`Office / Agency` vs `Direct Owner / Driver`), separating `Office Cash Flow` vs `Owner Direct Offset` in all aggregations. |
| **5. Concurrent Double-Booking of Same Seat (`DEC-B01`)** | Two browser tabs submitting the same seat simultaneously pass application-level validation before commit. | Physical composite `UNIQUE (bus_id, travel_date, route_id, seat_number)` on active Seat records guarantees MySQL rejects the race condition at commit time. |
