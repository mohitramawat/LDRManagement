# Module Architecture — Part 0.4.1

Decomposes **LDR-TMS** into **`11` cohesive domain modules** with non-overlapping table ownership aligned 1:1 with the **`18` proposed physical tables** and existing **`users`/Spatie** foundation from Part 0.3.2 & Part 0.3.3.

---

## 1. Module Inventory, Data Ownership & Strict Boundaries

> **Non-Overlapping Ownership Check (`18/18` Proposed Tables + Existing Auth/Spatie Foundation):**  
> - **Proposed New Tables (`18` Total — Exact 1:1 Ownership, Zero Duplicates, Zero Omissions):** `M3` (`5`) + `M4` (`2`) + `M5` (`2`) + `M6` (`2`) + `M7` (`3`) + `M8` (`1`) + `M9` (`2`) + `M10` (`0`) + `M11` (`1`) = **`18` tables**.  
> - **Existing Auth & Spatie Foundation (`M2`):** `users`, `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`, `sessions`, `password_reset_tokens`, `passkeys`.  
> - **Outside Operational Module Ownership:** Laravel infrastructure tables (`cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations`) and untouched legacy `email_otps` (`PDR-02` pending business-owner authorization).

| # | Module Name | Primary Responsibilities | Authoritative Tables Owned *(Single Owner)* | Strict Module Boundaries (Must NOT Do) |
|---:|---|---|---|---|
| **1** | **Public Website Module** *(Existing)* | Preserved static L.D. Ramawat Travels pages (`/`, `/about`, `/contact`) and navigation link to `/login`. | None *(Static Blade + `public/assets/`)* | Must never access internal booking/financial data or expose internal portal routes. |
| **2** | **Authentication & Access Control Module** *(Foundation Existing)* | Fortify email/password login/logout/password-reset/email-verification, preserved `two_factor_*` & `passkeys` scaffolding (do not disable without explicit approval), session/rate-limiting (`5/min`), Spatie role/permission enforcement, future staff gates (`DEC-U01`–`DEC-U03`). | Existing `users`, `roles`, `permissions`, `model_has_*`, `role_has_permissions`, `sessions`, `password_reset_tokens`, `passkeys` | No public `/register`, no Email OTP, no automatic access from dormant seeded `Booking Staff` / `Accounts Staff` rows, no staff dashboards built initially (`DEC-U02` deferred). |
| **3** | **Master Data Module** | CRUD & active/inactive toggling for Bus Owners (`bus_owners`), Buses (`buses` — Admin-editable `bus_number`, `owner_id` transfer), Directional Routes (`routes` — normalized `origin`/`destination`), Travel Agents (`travel_agents` + booking quick-add), and Other Offices (`other_offices` + quick-add & manual `is_settled` status toggle). | `bus_owners`, `buses`, `routes`, `travel_agents`, `other_offices` | Must **not** attach fixed routes to `buses` (`DEC-R01`), create a Customer Master (`DEC-B02`), create `bus_ownership_histories` (`DEC-R02`), delete masters with financial history (`RESTRICT`), or include `is_settled` in monetary math. |
| **4** | **Booking & Seat Management Module** | Offline Admin entry/editing across all `3` booking types (`direct_office`, `agent`, `other_office`), independent Bus (`NOT NULL`) & Route selection, inline mandatory `customer_name`/`customer_mobile` (`passenger_notes` excluded per `PDR-06`), multi-seat allocation (`booking_seats`), transaction-time snapshots & standard commissions (`DEC-C01`), Admin-only permanent deletion + independent rebooking (`DEC-B04`–`DEC-B06`). | `bookings`, `booking_seats` | Must never assign `owner_id` on `other_office` bookings, bypass `uq_booking_seats_slot`, compute commission on partial installments, delete bookings inside `Finalized` vouchers directly, or drop non-financial audit rules. |
| **5** | **Customer Payments & Credit Module** | Installment receipts (`1 payment = 1 booking` per `DEC-P04`), mode/UPI metadata, channel isolation (`office_agency` vs `direct_owner_driver`), pre-finalization edits, post-finalization `reversal` + `replacement` chains (`PDR-09` cross-row validation), and Admin-confirmed unallocated Customer Credit (`DEC-P05`). | `booking_payments`, `customer_credits` | Must never double-count Direct Owner receipts as Office Cash, allocate one payment across multiple bookings, erase post-finalization payment history, auto-allocate `customer_credits`, or invent a Customer Refund workflow (`DEC-P01`). |
| **6** | **Daily Bus Supplies Module** | Daily `Bus Kit Entry` UI integrated with central `buses` (`Bedsheet ₹400`, `Water Bottle ₹150`, max `1`/bus/day), historical rate snapshots, Admin edits/deletions anytime (`DEC-SP01`–`DEC-SP03`). | `supply_items`, `daily_bus_supplies` | Must never assume unrecorded daily supplies, create a separate before/after correction log table (`DEC-SP03`), or auto-recalculate already-`Finalized` `owner_vouchers` (`DEC-SP04` Option A). |
| **7** | **Owner Ledger & Voucher Module** | Live Owner Ledger projections (`₹0` initial opening balance per `DEC-S03`, separate prior unpaid display per `DEC-S04`), per-bus sequential Owner Vouchers (`7d`/`10d`/`1m`/`Custom`, exact duplicate block `DEC-V02`, advisory overlap warning `ADR-DB-12`), `Draft`/`Finalized`/`Reopened` & `Settled`/`Not Settled` lifecycle (`DEC-S05`), confidential external Owner PDF DTO, and Owner partial payouts (`DEC-S02`). | `owner_vouchers`, `owner_voucher_bookings`, `owner_payments` | Must **NEVER** include `other_office` bookings or `other_office_payments`; never auto-add prior unpaid voucher balances into a new voucher; never duplicate `owner_payments` on reopen; never expose LDR commissions/profit on Owner PDF; never auto-build multi-bus consolidated vouchers initially (`DEC-V01`). |
| **8** | **Other Office Ledger Module** | Isolated `Other Office` ledger projection (`Total Payable 90%`, `Paid Amount`, `Remaining Balance`, isolated `Credit Balance` from deleted bookings per `DEC-O01`), `other_office_payments` entry, and triggering non-computational `is_settled` status toggle via `M3`-owned `other_offices`. | `other_office_payments` *(`1` table only; reads `bookings [other_office]` owned by `M4` & `other_offices` owned by `M3`)* | Must **NEVER** mix balances or credits with Bus Owner Ledger (`DEC-O01`), include `other_offices.is_settled` in monetary arithmetic, delete `other_office_payments` on booking cancellation, claim ownership of `other_offices`/`bookings`, or build an Other Office Voucher/PDF initially. |
| **9** | **Office Expense & Net Income Module** | Categorized agency operational expense CRUD across `8` approved categories (`office_expense_categories`), optional receipt uploads, `Expense Date` monthly aggregation, and `Monthly Net Office Income` computation (`LDR Commission Income - Monthly Office Expenses`). | `office_expense_categories`, `office_expenses` | Must never include Agent `10%`, Other Office `90%`, or Bus Owner Payable inside `LDR Commission Income` (`DEC-E01`, `DEC-E02`). |
| **10** | **Reporting, Analytics & Notifications Module** | Read-only Command Center KPIs, comparative Trends & Analytics (`Week`/`Month`/`Custom`), Bus/Route/Agent/Collection/Supply/Expense/Net-Income reports, and live pending action alerts. | *Read-Only Projections across owned tables* *(Zero dedicated write tables)* | Must never mutate ledger state or invent placeholder/estimated totals. |
| **11** | **Non-Financial Deletion Activity Module** | Writes immutable non-financial audit records (`booking_reference`, `deleted_by`, `deleted_at`) whenever Admin permanently deletes a booking (`DEC-B05-log`). | `booking_deletion_logs` | Must **strictly exclude** all fare, payment, and financial archive columns (`DEC-B05-log`). |

---

## 2. Module Dependency Architecture Diagram

```mermaid
flowchart LR
    M2["2. Auth & Access<br/>(users / roles / Spatie)"]
    M3["3. Master Data<br/>(Owners, Buses, Routes,<br/>Agents, Other Offices)"]
    M4["4. Booking & Seats<br/>(bookings, booking_seats)"]
    M5["5. Customer Payments & Credit<br/>(booking_payments, customer_credits)"]
    M6["6. Daily Bus Supplies<br/>(supply_items, daily_bus_supplies)"]
    M7["7. Owner Ledger & Vouchers<br/>(owner_vouchers, voucher_bookings,<br/>owner_payments)"]
    M8["8. Other Office Ledger<br/>(other_office_payments,<br/>isolated 90% ledger)"]
    M9["9. Office Expenses & Net Income<br/>(office_expense_categories,<br/>office_expenses)"]
    M10["10. Reporting & Analytics<br/>(Read-Only Projections)"]
    M11["11. Non-Financial Deletion Log<br/>(booking_deletion_logs)"]

    M2 --> M3
    M2 --> M4
    M3 --> M4
    M3 --> M6
    M4 --> M5
    M4 -->|"Direct/Agent ONLY"| M7
    M6 -->|"After-commission actuals"| M7
    M5 -->|"Finalized Voucher Guard +<br/>Direct Owner Receipts"| M7
    M3 -->|"Other Office Master"| M8
    M4 -->|"Other Office 90% ONLY<br/>(NEVER enters Owner Ledger)"| M8
    M4 -->|"Permanent Delete Audit"| M11
    M2 --> M9
    M4 -->|"LDR Commission (10%/5%/10%)"| M9
    M4 --> M10
    M5 --> M10
    M6 --> M10
    M7 --> M10
    M8 --> M10
    M9 --> M10
```

---

## 3. Financially Sensitive Cross-Module Contracts *(Proposed Service Interactions)*

| Producer → Consumer | Exact Allowed Interaction | Hard Isolation / Safety Rule |
|---|---|---|
| **Booking (`M4`) → Owner Voucher (`M7`)** | Deletion & Payment Edit Guard queries `owner_voucher_bookings` + `owner_vouchers` **before** modifying bookings/payments (`DEC-B05`, `DEC-P06`). | Only `Booking`s with `booking_type IN ('direct_office','agent')` may ever enter `owner_voucher_bookings`; `M4` must abort deletion if any linked voucher is `finalized`. |
| **Daily Supplies (`M6`) → Owner Ledger / Vouchers (`M7`)** | Live Owner Ledger reads `daily_bus_supplies` directly; Finalized Voucher reads frozen `owner_vouchers` snapshot columns (`DEC-SP04` Option A — immutable after finalization). | `M6` Admin supply edits must **never** call `M7` to silently recalculate a `finalized` voucher. |
| **Customer Payments (`M5`) → Owner Accounting (`M7`)** | `M7` queries `booking_payments` where `collection_channel = 'direct_owner_driver'` to compute `Office-to-Owner Transfer Due` and `Agency Commission Receivable`. | `M7` must never count `office_agency` payments as Direct Owner payouts or include unallocated `customer_credits` in voucher settlement totals. |
| **Booking (`M4`) / Master (`M3`) → Other Office Ledger (`M8`)** | `M8` reads active `bookings` (`M4`, `booking_type = 'other_office'`, `90%` share) and `other_offices` (`M3`). On Booking deletion (`DEC-O01`), `M4` does NOT touch `other_office_payments`; `other_offices.is_settled` remains strictly a non-computational manual indicator. | **Zero code path or query** may ever transfer `M8` overpayment credit into `M7` Bus Owner Ledger or mix `is_settled` into payable/credit formulas. |
| **Booking Deletion (`M4`) → Activity Log (`M11`)** | `M4` invokes `M11` synchronously inside the deletion `DB::transaction`, passing **only** `booking_reference`, `deleted_by`, `deleted_at`. | `M11` interface physically rejects any monetary payload (`DEC-B05-log`). |
