# Phase 1 — Task 04 Work Report: Authorization, Form Requests & HTTP Controllers

**Project:** Shri L.D. Ramawat Travels Management System (`ldr-travels`)  
**Phase / Task:** Phase 1 — Task 04  
**Date:** 2026-12-19  
**Git Commit:** `264dbfd` (`origin/main`)  
**Status:** Completed, Verified & Pushed

---

## 1. Summary of Work Done

*(Note: Task 04 instructions restricted extra documentation during execution; this short report documents the completed Task 04 deliverables in `docs/PHASE_1/`.)*

### A. Authorization Policies (`app/Policies/`, `app/Providers/AppServiceProvider.php`)
- Added base policy [AdminOnlyPolicy.php](../../app/Policies/AdminOnlyPolicy.php) and `14` entity policies (`BookingPolicy`, `BookingPaymentPolicy`, `BusPolicy`, `BusOwnerPolicy`, `RoutePolicy`, `CityPolicy`, `TravelAgentPolicy`, `OtherOfficePolicy`, `OwnerVoucherPolicy`, `OwnerPaymentPolicy`, `OtherOfficePaymentPolicy`, `DailyBusSupplyPolicy`, `OfficeExpensePolicy`, `CustomerCreditPolicy`) registered via `Gate::policy` in `AppServiceProvider`.
- Enforced single-`Admin` access across all CRUD endpoints and sensitive actions (`permanentDelete`, `finalize`, `reopen`, `exportPdf`, `confirmExcess`, `resolve`, `reverse`, `toggleSettled`), rejecting unauthenticated callers and dormant `Booking Staff` / `Accounts Staff` / roleless users (`403`).

### B. Validation Form Requests (`app/Http/Requests/Admin/`)
- Added `AdminFormRequest` plus `28` focused Form Requests (`29` files total) covering Master Data, Cities, Routes, Bookings, Booking Payments & Reversals, Customer Credits, Daily Bus Supplies, Owner Payments, Owner Vouchers (preview/create/finalize/reopen), Other Office Payments & Settled toggle, and Office Expenses.
- Enforced `bus_id` required, active & distinct `City` master selection (`from_city_id` / `to_city_id`), independent journey route (never locked to a bus's prior route), and `passenger_notes => prohibited`.

### C. Thin HTTP Controllers & Routes (`app/Http/Controllers/Admin/`, `routes/web.php`)
- Added `18` Admin controllers: `DashboardController`, `BookingController`, `BookingPaymentController`, `BusController`, `BusOwnerController`, `RouteController`, `CityController`, `TravelAgentController`, `OtherOfficeController`, `DailyBusSupplyController`, `OwnerLedgerController`, `OwnerVoucherController`, `OwnerPaymentController`, `OtherOfficeLedgerController`, `OtherOfficePaymentController`, `OfficeExpenseController`, `CustomerCreditController`, and `ReportController`.
- Updated [Controller.php](../../app/Http/Controllers/Controller.php) with `AuthorizesRequests`, `actionResponse()`, and `runService()` (maps `DomainException` / `InvalidArgumentException` to `422` validation errors without duplicating business math).
- `OwnerVoucherController::exportPdf` strictly outputs `OwnerVoucherPdfDto` fields only (never exposes `gross_fare_total`, `ldr_commission_total`, or `agent_commission_total`).
- Registered `67` named `admin.*` routes in `routes/web.php` under `['auth', 'role:Admin']`, preserving existing public routes (`/`, `/about`, `/contact`) and `/dashboard`.

---

## 2. Verification Results

- **Route Check (`php artisan route:list --path=admin`):** `67` Admin routes registered.
- **SQLite Suite (`.\vendor\bin\phpunit.bat`):** `27 / 27` tests passed (`446` assertions).
- **MySQL 9.1.0 Suite (`.\vendor\bin\phpunit.bat -c phpunit.mysql.xml` on `ldr_travels_test`):** `33 / 33` tests passed (`420` assertions), including [Task04AdminAuthorizationAndHttpTest.php](../../tests/Feature/Task04AdminAuthorizationAndHttpTest.php).
- **Safety Boundaries Preserved:** Zero new migrations, `ldr_travels` left unmodified, `email_otps` untouched, `passenger_notes` excluded, and no Blade UI started yet.

---

## 3. Next Remaining Phase 1 Scope

- Implement Admin Blade + Alpine.js UI views (using the existing `admin.*` routes and City Master dropdowns).
- Select and wire a PDF rendering package for `OwnerVoucherController::exportPdf` binary download.
- Provision the live `Admin` user account for portal sign-in.
