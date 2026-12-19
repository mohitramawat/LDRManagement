# 01 — Business Rules & Financial Accounting Master

**Project:** Shri L.D. Ramawat Travels Management System (`ldr-travels`)  
**Stack:** Laravel `13.45.0`, PHP `8.4.11`, MySQL `9.1.0` (`127.0.0.1:3308`), Tailwind CSS `4.3.5`, Alpine.js `3.17.6`, Laravel Fortify `1.44.0`, Spatie Permission `8.6.0`  
**Purpose:** Single authoritative reference of **locked business & financial rules** for any AI generating Phase 1 tasks.

---

## 1. Access, Roles & Scope (`Initial Release`)

- **Single Unified Monolith:** Public website (`/`, `/about`, `/contact` — already live and untouched) + Private Admin portal (`/dashboard`, `/admin/*`) in one Laravel app.
- **Auth (`Preserved`):** Fortify email + password (`5/min` rate limit, `MustVerifyEmail`, password reset). Public `/register` is disabled (`404`). Legacy Email OTP is permanently excluded. Existing `two_factor_*` columns and `passkeys` remain preserved untouched.
- **Initial Access (`DEC-U01`):** Single **`Admin`** user account with full access (`['auth', 'role:Admin']`).
  - Dormant `Booking Staff` and `Accounts Staff` rows exist in `roles` ONLY for future expansion (`DEC-U02`/`DEC-U03`). They **MUST NOT** grant any route/dashboard/API access or permissions in the initial release.
- **Explicitly Excluded From Initial Release:** Staff CRUD/dashboards (`DEC-U02`), Customer Master table (`DEC-B02`), Customer Refund workflow (`DEC-P01`), visual bus seat map (`DEC-B01`), active custom commission overrides (`DEC-C01`), Multi-Bus Consolidated Owner Vouchers (`DEC-V01`), Other Office Voucher/PDF, and online self-booking.

---

## 2. Masters, City Master & Historical Snapshots

- **Bus Owners (`bus_owners`):** Initial go-live ledger starts at `₹0` (`DEC-S03`). One Owner can own multiple buses.
- **Buses (`buses`):** Identified by editable `bus_number` (`DEC-R03`) backed by stable surrogate `id`. **No permanently fixed route** (`DEC-R01`). Ownership transfer updates `buses.owner_id` for **future** records only without a `bus_ownership_histories` table (`DEC-R02`).
- **Common City Master (`cities` — Business-Owner Approved Addition):**
  - `52` approved locations seeded idempotently via `CitySeeder`.
  - **Both From City and To City dropdowns must use this same active `cities` list.** New cities are added via **Admin City Master CRUD** (not by editing the seeder).
  - Bus's current/past routes shown on UI are informational only — never restrict booking journey to them.
- **Routes (`routes`):** Directional (`origin_city` → `destination_city`; `Jodhpur – Jaipur` ≠ `Jaipur – Jodhpur`), case-insensitive unique (`utf8mb4_unicode_ci`).
- **Mandatory Snapshots:** `bookings`, `daily_bus_supplies`, `owner_vouchers`, `owner_voucher_bookings`, `owner_payments`, `other_office_payments`, and `office_expenses` copy labels/rates at transaction time so later master edits never rewrite past history.

---

## 3. Booking & Commission Rules (`Standard Only — DEC-C01`)

Every booking **MUST** select a `Bus` (`bus_id NOT NULL` across ALL `3` types per `PDR-07`) and directional `Route` independently, enter mandatory `customer_name` + `customer_mobile`, `number_of_seats >= 1`, normalized `seat_numbers`, and `fare_per_seat > 0`.
- **`passenger_notes` is permanently EXCLUDED (`PDR-06`):** Never add, accept, store, or display `passenger_notes`.
- **Seat Uniqueness (`DEC-B01`):** Enforced across ALL booking types by `(bus_id, travel_date, route_id, seat_number)`.
- **Total Fare:** `Number of Seats × Fare per Seat` (`bcmath` fixed 2-decimal precision). Commissions ALWAYS calculate on full `total_fare`:

| Booking Type | LDR Share | Agent Share | Bus Owner Share (Pre-Supplies) | Other Office Share | Ledger Target |
|---|---:|---:|---:|---:|---|
| **`direct_office`** | **`10%`** | `0%` | **`90%`** | `0%` | **Bus Owner Ledger** |
| **`agent`** | **`5%`** | **`10%`** | **`85%`** | `0%` | **Bus Owner Ledger** (+ Agent `10%`) |
| **`other_office`** | **`10%`** | `0%` | **`₹0` (`owner_id = NULL`)** | **`90%`** | **Other Office Ledger ONLY** |

- **Admin-Only Permanent Deletion (`DEC-B04`–`DEC-B06`, `DEC-B05-log`):** Blocked if booking belongs to any `finalized` `owner_vouchers` row (Admin must reopen voucher first). Deleting clears linked `booking_payments` (`Direct`/`Agent` or booking receipts), cascades `booking_seats`, preserves `customer_credits` (`SET NULL`), preserves `other_office_payments` (`DEC-O01`), and writes a strictly **non-financial** row to `booking_deletion_logs` (`booking_reference`, `deleted_by`, `deleted_at` ONLY). Rebooking creates a brand-new unlinked booking.

---

## 4. Payments, Channels, Reversals & Customer Credit

- **1 Payment = 1 Booking (`DEC-P04`):** Multiple installments allowed; no multi-booking payment pivot.
- **Modes:** `cash`, `upi` (optional `upi_provider`: `gpay`, `phonepe`, `paytm`, `other`), `bank_transfer`, `card`, `other`.
- **Collection Channels:**
  - `office_agency`: Increases `Office Collection` + `Total Received`, reduces `Customer Outstanding`.
  - `direct_owner_driver`: Reduces `Customer Outstanding` AND reduces `Office-to-Owner Transfer Due`, and **MUST NEVER** count in `Office Collection`.
- **Excess Payment → Unallocated Customer Credit (`DEC-P05`):** Payments exceeding `Remaining Outstanding` require explicit Admin confirmation and write excess separately to `customer_credits` (`status = unallocated`). Never auto-allocated to another booking; survives source booking deletion.
- **Corrections (`DEC-P02`, `DEC-P03`, `DEC-P06`, `PDR-09`):**
  - Before voucher finalization: Admin direct edit on `entry_type = payment` allowed.
  - After voucher finalization: Admin must **Reopen** the voucher first, then post a traceable `1:1` **`reversal` (`-superseded.amount`, same `collection_channel`) + `replacement` (`+newAmount`)** preserving `root_payment_id` and `original_payment_reference_snapshot`.

---

## 5. Owner Ledger, Vouchers, Daily Supplies, Other Office & Expenses

- **Owner Ledger & Vouchers (`DEC-S01`–`S05`, `DEC-V01`–`V03`, `DEC-SP04` Option A):**
  - Per-Bus sequential vouchers (`last_7_days`, `last_10_days`, `one_month`, `custom`); duplicate `(bus_id, start, end)` hard-blocked (`DEC-V02`); custom overlap gives non-blocking advisory warning (`ADR-DB-12`).
  - Trip Count (`DEC-V03`) = distinct `(bus_id, travel_date, route_id)`; Total Seats = `SUM(number_of_seats)`.
  - `Net Owner Payable = Gross - Applicable Commission`; `Final Owner Payable = Net Owner Payable - Actual Supplies`; `Remaining Payable = Final Owner Payable - Direct Owner Receipts - Earlier Owner Payments`. Negative payable flagged (`is_negative_payable_flagged`). Prior unpaid voucher arrears display **separately** (`DEC-S04`).
  - Pre-voucher `owner_payments` (`owner_voucher_id = NULL`, `DEC-S02`) allowed anytime without approval gates; linked cleanly on finalize and **never duplicated on Admin reopen**.
  - **`DEC-SP04` Option A:** Finalized vouchers preserve frozen snapshots; later supply edits update **Live Owner Ledger** immediately without altering finalized vouchers until Admin explicitly reopens and refinalizes.
  - **Confidential Owner PDF (`OwnerVoucherPdfDto`):** MUST NEVER display `gross_fare_total`, `ldr_commission_total`, or `agent_commission_total`.
- **Daily Bus Supplies (`DEC-SP01`–`SP04`):** `Bedsheet Set = ₹400.00`, `Water Bottle Kit = ₹150.00`, max `1`/bus/day (`uq_daily_bus_supplies_slot`), actuals only, Admin editable/deletable anytime.
- **Other Office Ledger (`DEC-O01`):** Strictly isolated from Owner Ledger. `Payable = SUM(90% shares)`, `Paid = SUM(other_office_payments)`, `Remaining = MAX(Payable - Paid, 0)`, `Credit = MAX(Paid - Payable, 0)`. Payments survive booking deletion creating office-specific credit. `other_offices.is_settled` is manual metadata ONLY — never included in monetary math.
- **Office Expenses & Net Office Income (`DEC-E01`, `DEC-E02`):** `8` categories; `expense_date` determines month; optional receipt (`private` storage); `Monthly Net Office Income = LDR Commission Income (Direct 10% + Agent 5% + Other Office 10%) - Monthly Office Expenses`.
