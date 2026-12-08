# Notifications & Alerts Specification — Part 0.2.2

All notifications and alerts below map strictly to confirmed business rules and real database/validation events (**APPROVED** Triggers + **PROPOSED** UI Treatment).

---

## 1. Notification Channels (**PROPOSED**)

1. **Toast Banners (Ephemeral, Top-Right):** Immediate feedback after form submissions, updates, and quick toggles (auto-dismiss after `4–5s` with manual close button).
2. **Inline Form Alerts (Contextual):** Positioned above/below the affected field or card (validation errors, "Voucher already exists", negative payable warnings).
3. **Dashboard & System Notification Center (`/notifications` + Header Bell Badge):** Persistent operational alerts requiring Admin attention (pending payables, flagged negative payables, unfinished daily bus kits).

---

## 2. Trigger & Treatment Matrix

| # | Event / Alert | Trigger Condition | Severity | Suggested Message | Visual Treatment | Relevant Admin Action |
|---|---|---|---|---|---|---|
| 1 | **Successful Booking Creation** | `Direct Office`, `Agent`, or `Other Office` booking persisted cleanly in DB transaction | **Success** | *"Booking #{ref} created for {Bus/Office} ({seats} seat(s), ₹{total})."* | Green toast (`#ECFDF5` / `#15803D`) | `View Booking` / `Add Payment` |
| 2 | **Payment Received** | Customer payment, Owner partial payment, or Other Office settlement saved | **Success** | *"Payment of ₹{amount} recorded via {mode}. Remaining balance: ₹{remaining}."* | Green toast | `View Ledger` / `Print Receipt` |
| 3 | **Pending Owner Payable** | Active bus/owner balance `> ₹0` for completed/open periods | **Warning / Info** | *"{N} bus(es) have pending Owner Payable totaling ₹{amount}."* | Persistent Notification Center item + Dashboard alert card (`#FFFBEB` / `#B45309`) | `Open Owner Ledger` / `Generate Voucher` |
| 4 | **Pending Other Office Payable** | Other Office account has `Remaining Balance > ₹0` and is `Not Settled` | **Warning / Info** | *"{Office Name} has ₹{amount} pending settlement."* | Persistent Notification Center item + Dashboard alert card | `Open Other Office Ledger` |
| 5 | **Voucher Finalized** | Admin marks a per-bus Owner Voucher `Finalized` | **Success** | *"Voucher #{v_no} for Bus {bus_no} ({period}) finalized."* | Green toast + status badge update | `Download Owner PDF` |
| 6 | **Voucher Already Exists for Period** | Admin selects `(Bus Number, Period Start, Period End)` matching an existing voucher | **Warning** | *"A voucher (#{v_no}, {status}) already exists for Bus {bus_no} for {start} – {end}."* | Inline amber alert banner (`#FFFBEB` / `#FCD34D`) disabling normal duplicate creation | `Open Existing Voucher` |
| 7 | **Negative Owner Payable** | `Actual Supply Deductions > Net Owner Payable` for a bus/period | **Danger / Critical** | *"Review required: Bus {bus_no} supplies (₹{supplies}) exceed Net Owner Payable (₹{net})."* | Red inline banner + persistent Notification Center alert (`#FEF2F2` / `#B91C1C`) | `Review Supply Entries & Bookings` |
| 8 | **Duplicate Supply Entry Blocked** | Attempt to create >1 `Bedsheet` (`₹400`) or >1 `Water Bottle` (`₹150`) for same `(Date, Bus, Item)` | **Warning** | *"{Item} is already recorded for Bus {bus_no} on {date} (limit 1 per day)."* | Inline amber banner + toast; server rejects duplicate insert | `View Today's Entry` |
| 9 | **Validation Errors** | Missing required field, invalid date range, non-numeric fare, or invalid format | **Danger** | Field-specific concise error message (e.g., *"Fare per seat must be greater than 0."*) | Red input border (`#DC2626`) + inline error text + top summary alert | Correct highlighted field |
| 10 | **Important Administrative Actions** | **Admin-only** permanent booking deletion (recording non-financial activity entry `DEC-B05-log`), voucher reopening, or payment edit/reversal executed | **Info / Warning** | *"Booking #{ref} permanently deleted"* / *"Voucher #{v_no} reopened — prior payments preserved."* | Confirmation modal before execution + persistent toast/alert after completion | `Review Ledger / Activity Log` |
| 11 | **Excess Customer Payment Confirmation** | Customer payment exceeds booking's `Remaining Outstanding` (`DEC-P05`) | **Warning / Confirmation** | *"Payment exceeds outstanding by ₹{excess}. Confirm recording ₹{excess} as separate unallocated Customer Credit?"* | Modal/inline confirmation prompt requiring explicit Admin confirmation | `Confirm & Record Credit` / `Adjust Amount` |
| 12 | **Finalized Voucher Guard (Booking Delete / Payment Correction)** | Admin attempts to permanently delete a booking or correct a payment included in a `Finalized` Owner Voucher (`DEC-B05`, `DEC-P06`) | **Warning / Blocked** | *"Booking/Payment belongs to Finalized Voucher #{v_no}. Reopen the voucher first before deleting or issuing reversal + replacement."* | Inline amber/red guard modal blocking direct mutation | `Go to Voucher #{v_no} & Reopen` |
| 13 | **Finalized Voucher Snapshot Preserved on Supply Edit** | Admin edits or deletes a daily supply entry falling inside a `Finalized` Owner Voucher period (`DEC-SP04` Option A) | **Info / Warning** | *"Supply updated in current Owner Ledger. Existing Finalized Voucher #{v_no} snapshot remains unchanged until reopened."* | Toast/inline notice with direct link to voucher if regeneration is intended | `Review Current Ledger` / `Reopen Voucher` |
| 14 | **Other Office Overpayment Credit Balance** | An `Other Office Booking` is permanently deleted after partial/full Other Office payments were recorded (`DEC-O01`) | **Info** | *"{Office Name} now holds ₹{credit} credit balance (available for future {Office Name} payables only)."* | Ledger banner in Other Office Ledger + Notification Center notice | `View Other Office Ledger` |
