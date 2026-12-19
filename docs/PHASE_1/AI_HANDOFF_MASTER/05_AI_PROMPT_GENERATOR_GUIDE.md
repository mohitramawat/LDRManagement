# 05 — AI Prompt Generator & Safety Handoff Guide

**How to Use These `5` Docs With Another AI:**  
Upload or paste `01`–`05` from `docs/PHASE_1/AI_HANDOFF_MASTER/` into your AI assistant and ask it to generate the next sequential Phase 1 prompt (`Task 04` first, then `05`, `06`, `07`, `08` one task at a time).

---

## 1. Non-Negotiable Technical & Business Constraints (Every Prompt Must Enforce)

1. **Preserve Locked Schema & Data:**
   - Do **NOT** create unneeded schema changes or re-seed/modify the `52` approved cities in `CitySeeder` (new cities belong in Admin City Master UI).
   - Keep `email_otps` and its migration untouched (`PDR-02`).
   - Keep `passenger_notes` permanently excluded (`PDR-06`).
   - **NEVER** run `migrate:fresh`, `migrate:reset`, `db:wipe`, or `truncate` against **`ldr_travels`** (main DB in `.env`). Use **`ldr_travels_test`** (`phpunit.mysql.xml`) for destructive/refreshing tests!
2. **Business & Financial Guardrails:**
   - Keep ALL business calculations inside `app/Services/*` using `MonetaryCalculator` (`bcmath` fixed 2-decimal precision) — zero financial math in Controllers or Blade.
   - Use **`BookingService`, `BookingPaymentService`, `DailyBusSupplyService`, `OwnerLedgerService`, `OwnerVoucherService`, `OtherOfficeLedgerService`, `OfficeExpenseService`, `DashboardAnalyticsService`** instead of writing duplicate DB logic in controllers.
   - `Admin` is the ONLY active role initially (`['auth', 'role:Admin']`). Never activate `Booking Staff` or `Accounts Staff` routes/dashboards yet.
   - Do **not** disable Fortify `two_factor_*` or `passkeys` scaffolding.
   - Never pass `gross_fare_total`, `ldr_commission_total`, or `agent_commission_total` into the external Owner Voucher PDF view (render strictly from `OwnerVoucherPdfDto`).
   - Keep `other_offices.is_settled` out of all monetary sums, keep `Other Office` completely out of `Owner Ledger`/`Owner Vouchers`, keep `direct_owner_driver` receipts out of `Office Collection`, and keep `booking_deletion_logs` strictly non-financial (`booking_reference`, `deleted_by`, `deleted_at` only).
3. **Environment & Testing Requirements (Windows Local Setup):**
   - MySQL `9.1.0` runs on **`127.0.0.1:3308`** (`root`, blank password).
   - Always run **BOTH** suites after every task:
     - `.\vendor\bin\phpunit.bat` *(SQLite `phpunit.xml`)*
     - `.\vendor\bin\phpunit.bat -c phpunit.mysql.xml` *(MySQL `9.1.0` `ldr_travels_test`)*
   - Do not install Composer/NPM packages or push/commit Git changes unless the prompt explicitly authorizes them.

---

## 2. Recommended Next Prompt Sequence For Your AI

Ask the AI to generate one prompt at a time in this exact order:

| Step | Task Title | Primary Deliverables |
|---:|---|---|
| **1** | **Phase 1 — Task 04: Auth Gates, Policies, Admin Bootstrap & Portal Layout Shell** | `7` Policies in `app/Policies/`, `role:Admin` middleware routing in `routes/web.php`, Admin user creation command, upgraded `layouts/app.blade.php` 5-group sidebar + Tailwind 4/Alpine components, and `403`/role isolation tests. |
| **2** | **Phase 1 — Task 05: Master Data Management (`City`, `Owner`, `Bus`, `Route`, `Agent`, `Other Office`)** | Thin Controllers + FormRequests + Blade views for all `6` masters (including Admin `CityController` CRUD powering `From City` / `To City` dropdowns, editable `bus_number`, `owner_id` transfer, quick-add endpoints). |
| **3** | **Phase 1 — Task 06: Booking, Seat Allocation, Customer Payments/Credits & Daily Bus Supplies UI** | Controllers + FormRequests + Alpine/Blade views wrapping `BookingService`, `BookingPaymentService`, `DailyBusSupplyService` (`Direct`/`Agent`, `Other Office`, `Booking History`, `Deletion Log`, installments + excess credit modal + `PDR-09` reversal form, mobile-first `Bus Kit Entry` cards). |
| **4** | **Phase 1 — Task 07: Owner Ledger, Owner Vouchers, Confidential PDF, Other Office Ledger & Office Expenses UI** | Controllers + FormRequests + Blade views wrapping `OwnerLedgerService`, `OwnerVoucherService` (`OwnerVoucherPdfDto` PDF view), `OtherOfficeLedgerService` (no PDF), and `OfficeExpenseService` (private receipt upload/download + Monthly Net Income). |
| **5** | **Phase 1 — Task 08: Command Center Dashboard, Business Analytics, 6 Report Suites, Notifications & Final QA** | `/dashboard` 8 KPIs + charts, `/admin/analytics`, Bus-wise `6` report suites (`Last 7d`/`10d`/`1m`/`Custom`), `/admin/notifications` live alerts, CSV/Print exports, full SQLite + MySQL test verification & live browser walkthrough. |

---

## 3. Quick Prompt You Can Copy-Paste Into The Next AI

```text
Attached/below are the 5 master context documents (01–05) for Shri L.D. Ramawat Travels Management System (ldr-travels).
Tasks 01 (Migrations & 52-City Seeder), 02 (19 Eloquent Models & 11 Enums), and 03 (8 Core Transactional Services + DTO + Tests) are COMPLETE and passing (23 SQLite / 29 MySQL tests).

Generate the exact implementation prompt for:
PHASE 1 — TASK 04: AUTHORIZATION POLICIES, ADMIN PORTAL SHELL & SHARED UI COMPONENTS

Strictly obey all rules in Document 01 and Document 05 (role:Admin only, dormant staff roles 403, no passenger_notes, keep email_otps untouched, reuse app/Services & resources/css/app.css, no migrations unless required, test on both phpunit.xml and phpunit.mysql.xml against ldr_travels_test without touching ldr_travels, no Git commit/push).
```
