# 04 — Remaining Phase 1 Build Roadmap & Existing UI Scaffold

**What Is Already Done:** Part 0.1 auth & public site + Phase 1 Tasks `01` (DB migrations/seeders), `02` (19 Models & 11 Enums), and `03` (8 Services, Helpers & Tests).  
**What Does NOT Exist Yet:** Policies, Form Requests, Admin Controllers, Portal Routes (`/admin/*`), Admin Blade/Tailwind/Alpine UI screens, Confidential Owner PDF renderer/export, Admin user setup command/seeder, and Reporting/Analytics controllers & exports.

---

## 1. Existing Frontend & Route Scaffold Already in Repo

- **`routes/web.php`:** Currently defines public `/`, `/about`, `/contact`, plus `auth`-protected `GET /dashboard` returning `resources/views/dashboard.blade.php` *(placeholder card showing User email/roles/logout — needs upgrading to Admin Command Center under `role:Admin`)*.
- **`bootstrap/app.php`:** Already registers Spatie aliases `role`, `permission`, `role_or_permission`.
- **`resources/css/app.css`:** Tailwind CSS v4 tokens already defined: `--color-ldr-navy: #0F2744`, `--color-ldr-navy-dark: #091A30`, `--color-ldr-gold: #D4A574`, `--color-ldr-gold-dark: #B6844E`, `--color-ldr-surface: #F4F6F9`, `--font-sans: Instrument Sans`.
- **Views Already Present (`resources/views/`):** `layouts/{public,auth,app}.blade.php`, `public/{home,about,contact}.blade.php`, `auth/{login,forgot-password,reset-password,verify-email}.blade.php`, `dashboard.blade.php`, `components/public/*`.
- **`app/Http/Controllers/`:** Currently only `Controller.php` exists. **`app/Policies/`**, **`app/Http/Requests/`**, and **`resources/views/admin/`** do not exist yet.

---

## 2. Recommended Remaining Phase 1 Execution Order (`Tasks 04` – `08`)

### Task 04 — Authorization Policies, Middleware Enforcement & Admin Portal Shell
- Wrap `/dashboard` and `/admin/*` in `Route::middleware(['auth', 'role:Admin'])` (`Booking Staff` / `Accounts Staff` receive `403 Forbidden`).
- Create `app/Policies/`: `BookingPolicy`, `BookingPaymentPolicy`, `OwnerVoucherPolicy`, `DailyBusSupplyPolicy`, `OfficeExpensePolicy`, `OtherOfficePolicy`, `MasterDataPolicy` (all enforcing `Admin` initial gate cleanly).
- Provide a safe non-destructive Admin provisioning workflow (e.g., `AdminUserCommand` / safe bootstrap) without hardcoding or resetting existing production credentials.
- Build `layouts/app.blade.php` + shared portal sidebar (`5` groups: `Overview`, `Booking Management`, `Master Management`, `Financial Management`, `System`) + reusable Blade components (flash toasts, `₹` `tabular-nums` formatters, confirmation modals).

### Task 05 — Master Management (`City`, `Owner`, `Bus`, `Route`, `Agent`, `Other Office`) + Controllers & FormRequests
- Create FormRequests & thin Controllers under `app/Http/Controllers/Admin/`:
  - **`CityController` (Required):** Admin City Master CRUD + active/inactive toggle feeding all `From City` and `To City` dropdowns.
  - **`BusOwnerController`**, **`BusController`** (editable `bus_number`, `owner_id` transfer, active toggle — NO fixed route lock), **`RouteController`** (City Master `From City` + `To City` dropdowns), **`TravelAgentController`**, **`OtherOfficeController`**.
- Feature + MySQL tests for `role:Admin` gate, `403` on non-Admin roles, City CRUD, duplicate/inactive guards, and quick-add JSON/partial endpoints.

### Task 06 — Operational Booking, Seats, Customer Payments/Credits & Daily Bus Supplies UI
- Thin Controllers + FormRequests wrapping `BookingService`, `BookingPaymentService`, and `DailyBusSupplyService`:
  - **Direct / Agent Bookings & Other Office Bookings & Unified Booking History:** Live Alpine.js fare preview (`Seats × Fare/Seat`), independent City Master From/To dropdowns, occupied seats display for `(Bus, Date, Route)`, Admin Edit modal/page, Permanent Delete modal (`Finalized` voucher guard UI + non-financial `DeletionLogController` view).
  - **Booking Payments & Customer Credits:** Installment entry, `office_agency` vs `direct_owner_driver` channel selector, explicit Admin excess credit confirmation modal (`DEC-P05`), pre-finalization edit form vs post-finalization `PDR-09` Reversal + Replacement form, Unallocated Customer Credits list & manual resolve.
  - **Daily Bus Supplies (`Bus Kit Entry`):** Mobile-first 1-tap `Bedsheet ₹400` / `Water Bottle ₹150` / `Both` cards tied to central `buses`, date picker, Admin edit/delete with `DEC-SP04` finalized-voucher notice, supply history.

### Task 07 — Financial Accounting UI, Owner Vouchers, Confidential PDF & Office Expenses
- Thin Controllers + FormRequests wrapping `OwnerLedgerService`, `OwnerVoucherService`, `OtherOfficeLedgerService`, `OfficeExpenseService`:
  - **Owner Ledger & Owner Payments:** Owner-wise/Bus-wise live ledger (displaying `prior_unpaid_voucher_balance` separately per `DEC-S04`), Pre-voucher & voucher partial payout form.
  - **Owner Vouchers & Confidential PDF:** Per-Bus Generator (`7d`/`10d`/`1m`/`Custom`), `"already exists"` hard block (`DEC-V02`), overlap warning banner (`ADR-DB-12`), Internal Admin View, Finalize, Admin Reopen (`DEC-S05`), and Confidential PDF export route (`GET /admin/owner-vouchers/{voucher}/export-pdf`) fed **strictly by `OwnerVoucherPdfDto`**. *(Note: Needs Business-Owner PDF package approval e.g. `barryvdh/laravel-dompdf` or server-print Blade view before composer install!)*
  - **Other Office Ledger:** Office/date filters, `Payable`, `Paid`, `Remaining`, isolated `Credit Balance` banner (`DEC-O01`), payout modal, manual `is_settled` toggle (no PDF module).
  - **Office Expenses:** `8`-category CRUD, optional receipt upload to private disk (`storage/app/private/receipts/`) streamed via authenticated `Admin` controller, Monthly Net Office Income view.

### Task 08 — Admin Command Center Dashboard, Business Analytics, Reports, Notifications & Final Audit
- Thin Controllers around `DashboardAnalyticsService` + read-only reporting queries:
  - `/dashboard`: Command Header (`7d`/`10d`/`1m`/`Custom`), `8` KPI cards, charts (real MySQL data), recent activity, Pending Actions & System Alerts (`/admin/notifications` — negative payable flagged vouchers, open Owner/Other Office balances, unallocated credits, today's missing Bus Kits).
  - **Business Trends & Performance Analytics + 6 Report Suites (`Bus Number`-grouped):** Booking, Collection, Commission & Net Income, Owner Ledger/Settlements, Other Office Ledger & Expenses, Supply reports, plus CSV/Print exports.
  - Full E2E Feature + MySQL test pass + Playwright/Dusk or live browser smoke walkthrough.

---

## 3. Open User Confirmations Needed Before Coding UI/PDF Tasks
1. **PDF Package Selection (Task 07):** Confirm whether to install `barryvdh/laravel-dompdf` (remember Composer installs need user approval) or use a clean browser-printable PDF layout first.
2. **Part 0.2.2 UI Sign-Offs (Tasks 04/06/08):** Confirm palette (`#0F2744` Navy in `app.css` vs `#442E3A` Plum), whether to add a top-level `Reports` sidebar group vs sub-tabs under Analytics/modules, and logo/typography (`Instrument Sans` vs `Montserrat` + `Instrument Sans`).
