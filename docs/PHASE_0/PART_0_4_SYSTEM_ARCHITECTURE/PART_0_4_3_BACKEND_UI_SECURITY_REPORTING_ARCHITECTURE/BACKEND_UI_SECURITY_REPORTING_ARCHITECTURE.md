# Backend, UI, Security & Reporting Architecture — Part 0.4.3

**Project:** Shri L.D. Ramawat Travels Management System (`ldr-travels`)  
**Stage:** Phase 0 — Part 0.4.3 *(Stage 3 of 4)*  
**Task Type:** Architecture Planning & Documentation Only *(Zero code, migrations, SQL, or config edits performed)*  
**Status:** **`PROPOSED ARCHITECTURE — AWAITING BUSINESS-OWNER REVIEW`**

> **Rule Distinction:** Approved Part 0.2.3 business rules, Part 0.2.2 visual specs, Part 0.3 database constraints, and Part 0.4.1–0.4.2 boundaries remain locked (`[APPROVED]`). Laravel classes, routes, Blade components, policies, and report endpoints below are **`[PROPOSED — NOT YET CREATED]`** unless explicitly tagged **`[EXISTING]`**.

---

## 1. Laravel 13 Backend Architecture (`routes/web.php` & `app/`)

Builds strictly on the existing Part 0.1 scaffold (`User.php`, `Controller.php`, `FortifyServiceProvider.php`, `bootstrap/app.php` Spatie aliases, `app/Actions/Fortify/`, and empty `app/Services/`).

### 1.1 Route Structure (`routes/web.php`)
- **Public Routes `[EXISTING — Keep Untouched]`:** `GET /` (`home`), `GET /about` (`about`), `GET /contact` (`contact`).
- **Fortify Auth Routes `[EXISTING — Package Managed]`:** `/login`, `/logout`, `/forgot-password`, `/reset-password`, `/email/verify` + preserved `two_factor_*` & `passkeys` support (`/register` disabled; Email OTP excluded).
- **Private Admin Portal `[PROPOSED under middleware(['auth', 'role:Admin'])]`:**
  - `/dashboard` (`DashboardController` `[PROPOSED]`), `/admin/analytics` (`AnalyticsController`)
  - `/admin/masters/{owners,buses,routes,agents,other-offices}` (`BusOwnerController`, `BusController`, `RouteController`, `TravelAgentController`, `OtherOfficeController`)
  - `/admin/bookings` (`BookingController` — Direct/Agent, Other Office, History, Edit, Permanent Delete, Independent Rebook)
  - `/admin/payments` & `/admin/customer-credits` (`BookingPaymentController`, `CustomerCreditController`)
  - `/admin/supplies` (`DailyBusSupplyController` — `Bus Kit Entry`, History, Monthly Summary)
  - `/admin/owner-ledger`, `/admin/owner-payments`, `/admin/owner-vouchers` (`OwnerLedgerController`, `OwnerPaymentController`, `OwnerVoucherController` including Internal View, Finalize, Admin Reopen, and Confidential `export-pdf`)
  - `/admin/other-office-ledger` (`OtherOfficeLedgerController` — Ledger, Payouts, Manual `is_settled` Toggle; zero PDF routes initially)
  - `/admin/office-expenses` (`OfficeExpenseController` — Expenses, Receipt Download/View, Monthly Net Income)
  - `/admin/notifications`, `/admin/deletion-logs`, `/admin/settings` (`NotificationController`, `DeletionLogController`, read-only standard commission/supply reference settings)

### 1.2 Backend Component Responsibilities (`[PROPOSED]` Except Where Noted)
- **Controllers (`app/Http/Controllers/Admin/`):** Thin HTTP adapters only. Authorize via Policy/middleware, pass validated payloads from `FormRequest`s to Services, and return Blade views, redirects with flash messages, or PDF streams. Zero inline `DB::transaction`, `lockForUpdate()`, or accounting math.
- **Form Requests (`app/Http/Requests/Admin/`):** Validate request shapes, positive amounts, dates, seat arrays (`count === number_of_seats`), conditional agent/other-office IDs, enum values (`BookingType`, `PaymentMode`, `CollectionChannel`, `VoucherPeriodType`), and optional receipt MIME/size (`office_expenses`).
- **Services & Support (`app/Services/` `[EXISTING empty dir]`):**
  - Core Domain Services: `BookingService`, `BookingPaymentService`, `DailyBusSupplyService`, `OwnerLedgerService`, `OwnerVoucherService`, `OtherOfficeLedgerService`, `OfficeExpenseService`, `DashboardAnalyticsService` (all transactional writes wrapped in `DB::transaction` + `lockForUpdate()`).
  - Support Utilities: `ReferenceNumberGenerator`, `MonetaryCalculator` (`bcmath` fixed 2-decimal math), and `app/DTOs/OwnerVoucherPdfDto` (physically omits `gross_fare_total`, `ldr_commission_total`, and `agent_commission_total`).
- **Models & Enums (`app/Models/`, `app/Enums/`):** Keep `User.php` **`[EXISTING]`** (`HasRoles`, `MustVerifyEmail`); add `18` Eloquent models matching the `18` Part 0.3.2 tables (`$fillable` explicitly defined, `decimal:2`/`date`/enum casts, `scopeDirectAndAgent()` / `scopeOtherOffice()` query isolation) paired with backed string Enums matching SQL `ENUM` columns.
- **Policies (`app/Policies/`):** Action-level policies (`BookingPolicy`, `BookingPaymentPolicy`, `OwnerVoucherPolicy`, `DailyBusSupplyPolicy`, `OfficeExpensePolicy`, `OtherOfficePolicy`) enforcing `Admin`-only checks now and clean transition to Spatie `permission:...` gates if `DEC-U02` is ever approved later.

---

## 2. Admin Panel Navigation & Essential Module Screens

Aligned with Part 0.2.2 (`NAVIGATION_AND_SIDEBAR.md`) for single-**Admin** access (`DEC-U01`):

| Sidebar Group | Menu Item | Essential Screens & Key UI Actions | Excluded Initially |
|---|---|---|---|
| **Overview** | **Dashboard** (`/dashboard`) | Command Header (`7d`/`10d`/`1m`/`Custom` presets + quick shortcuts), `8` KPI cards, `2×2` real-data charts, recent activity tabs, Pending Actions & Alerts panel | Staff/Accounts dashboards (`DEC-U01`) |
| **Overview** | **Business Trends & Analytics** | Period comparison (`Week`/`Month`/`Custom`), Bus/Route/Agent performance, Monthly Net Office Income, Commission & Expense breakdown | Fabricated demo totals |
| **Booking Management** | **Direct / Agent Bookings** | Create Booking (Agent dropdown + quick-add), Booking Detail + installment payments, Edit, Permanent Delete modal, Independent Rebook | Visual seat map (`DEC-B01`), Customer Master (`DEC-B02`) |
| **Booking Management** | **Other Office Bookings** | Create Booking (mandatory LDR Bus Master + Other Office quick-add; shows `No Owner Ledger impact`), Booking Detail, Edit, Permanent Delete | — |
| **Booking Management** | **Booking History** | Unified searchable booking list across all `3` types with type/bus/route/date/payment filters | — |
| **Master Management** | **Buses, Routes, Owners, Agents, Other Offices** | Compact Index + Create/Edit modals/pages + `Active/Inactive` toggle (`buses` supports `bus_number` edit & Owner transfer with no fixed `route_id`; `owners` starts at `₹0`) | `Bus Ownership History` screen (`DEC-R02`) |
| **Financial Management** | **Payments & Customer Credits** | Customer Payment History, Record Installment, Excess Credit Admin Confirmation modal, Reopen-guarded Pre-Finalization Edit / Post-Finalization `PDR-09` Reversal+Replacement form, Unallocated Credits tab | Customer Refund workflow (`DEC-P01`), multi-booking pivot (`DEC-P04`) |
| **Financial Management** | **Owner Ledger** | Owner-wise & Bus-wise live balances (`Direct` + `Agent` only; prior unpaid vouchers displayed separately per `DEC-S04`), Pre-Voucher & Voucher Partial Payout entry | Merging `Other Office` (`DEC-O01`) |
| **Financial Management** | **Owner Vouchers** | Per-Bus Generator (`Last 7d`/`10d`/`1m`/`Custom` + `"already exists"` check `DEC-V02` + custom overlap warning), Internal Admin View, **Confidential Owner PDF**, Finalize / Admin Reopen / Settle controls | Multi-bus consolidated voucher (`DEC-V01`) |
| **Financial Management** | **Daily Bus Supplies** | Mobile-first `Bus Kit Entry` (`Bedsheet ₹400`, `Water Bottle ₹150`, max `1`/bus/day), Past History, Admin Edit/Delete (`DEC-SP04` frozen-voucher notice), Supply Report tab | Separate supply diff-log screen (`DEC-SP03`) |
| **Financial Management** | **Other Office Ledger** | Office-wise & date-wise Ledger (`Total Payable 90%`, `Paid`, `Remaining`, isolated `DEC-O01` `Credit Balance`), Partial Payout modal, Manual `Settled / Cleared` toggle (`is_settled`) | Other Office Voucher/PDF |
| **Financial Management** | **Office Expenses** | Expense List by `Expense Date` month & `8` categories, Add/Edit/Delete form (optional receipt upload), Monthly Net Office Income summary | — |
| **System** | **Notifications, Deletion Log & Profile** | Live Pending Alerts center (`/notifications`), non-financial `booking_deletion_logs` viewer (`DEC-B05-log`), read-only Commission/Supply Reference, Fortify Admin Profile/Password/2FA/Passkeys | User/Role CRUD (`DEC-U02`), custom commission toggles (`DEC-C01`) |

*(Pending UI/UX Sign-Off from Part 0.2.2: confirm whether reports live inside `Business Trends & Performance Analytics` + module tabs or under an added top-level `Reports` sidebar group.)*

---

## 3. UI Consistency, Responsive Layout & Form/Table Conventions

- **Dual-Mode Design System (`Tailwind CSS 4.3.5` + `Alpine.js 3.17.6` + `Vite 8.4.1`):**
  - **Executive Mode (`/dashboard`, Analytics):** Dark command header/KPI cards (`#0F2744` Navy scaffold / pending `#0F2744` vs `#442E3A` sign-off) with `#D4A574` gold accents and `tabular-nums`.
  - **Operational Mode (Forms & Tables):** Clean white cards (`#FFFFFF`) on light neutral canvas (`#F4F6F9`), compact `py-2 px-3` inputs (`14px` labels), red `*` for mandatory fields, inline validation errors + `old()` retention, and explicit confirmation modals before permanent booking deletion, voucher finalization/reopening, payment reversal, and excess credit confirmation.
- **Shared Blade Components (`resources/views/components/` `[PROPOSED]`):** Standardized currency badge (`₹` Indian grouping + `tabular-nums`), semantic status pill (`Draft`, `Finalized`, `Reopened`, `Settled`, `Not Settled`, `Unallocated`), alert/toast banners, filter toolbar, and reusable confirmation modal.
- **Standard Table Rules:** Single search/filter toolbar above table (`Keyword`, `Date From/To`, contextual `Bus`/`Route`/`Type`/`Status`, `Reset`), sortable headers, right-aligned numbers/currency (`tabular-nums`), rightmost compact action menu, explicit empty state with CTA, and `15 / 25 / 50` pagination.
- **Responsive Breakpoints (`RESPONSIVE_DESIGN_GUIDELINES.md`):**
  - **Desktop (`>= 1280px`) & Laptop (`1024px–1279px`):** Persistent left sidebar (`w-64` / `w-60`), `4×2` KPI grid, `2×2` charts, 2-column compact forms (`max-w-4xl`), full tables (`overflow-x-auto` fallback).
  - **Tablet (`768px–1023px`) & Mobile (`< 768px`):** Off-canvas Alpine drawer sidebar, `2-col` / `1-col` KPIs, stacked forms with `44px` touch buttons, horizontal-scroll tables or summary cards, and **1-tap mobile-first `Bus Kit Entry` cards** matching the audited `Bus Kit Entry.html` ergonomics.

---

## 4. Security Architecture (Auth, Access Control & Financial Integrity)

1. **Authentication (`Preserved Part 0.1 Fortify Foundation`):**
   - Email + password login over `web` session guard (`5/min` per email+IP rate throttle in `FortifyServiceProvider`), password reset, and `MustVerifyEmail`.
   - Public `/register` stays disabled (`404`); legacy Email OTP stays excluded and must not be reintroduced.
   - **Existing Two-Factor & Passkey Preservation:** Existing `two_factor_*` columns on `users` and the `passkeys` table remain preserved intact (do **not** disable or remove without explicit Business-Owner approval).
2. **Authorization & Role Isolation:**
   - Every portal route uses `Route::middleware(['auth', 'role:Admin'])` (`DEC-U01`), returning `403 Forbidden` to any non-`Admin` user.
   - **Zero Automatic Access from Seeded Roles:** Existing `Booking Staff` and `Accounts Staff` rows in `roles` (`RoleSeeder`) grant **zero** route, dashboard, or action permissions until separate `DEC-U02` approval.
   - Every controller mutation calls `$this->authorize(...)` against proposed `Policy` classes and stamps actor columns (`created_by`, `updated_by`, `recorded_by`, `finalized_by`, `reopened_by`, `deleted_by`, `admin_confirmed_by`).
3. **Request, CSRF & Session Security:**
   - Standard `web` middleware enforces `VerifyCsrfToken`, encrypted cookies, and `database` session driver (`config/session.php`, default `120` min lifetime; session ID regenerated on login/logout via Fortify).
   - Server-side `FormRequest` validation rejects bad enums, negative/zero rates, duplicate seat tokens, and malformed receipts; controllers/services **recalculate all fares, commissions, and deductions server-side** using `bcmath` (never trusting hidden totals).
   - Optional `office_expenses.receipt_path` uploads validate MIME/extension + file size, store under non-public local storage (`storage/app/private/receipts/...`), and stream only through authenticated `role:Admin` controller responses (never symlinked into `public/`).
4. **Financial-Operation Security Controls:**
   - **Concurrency & Atomicity:** Multi-table financial operations run inside `DB::transaction(...)` with `lockForUpdate()` on target `bookings`, `owner_vouchers`, `booking_payments`, and `other_offices` rows, backed by `39` FKs (`ON DELETE RESTRICT` on financial anchors), `20` unique indexes, and `2` MySQL `CHECK` constraints (`PART_0_3_2` / `0.3.3`).
   - **Immutable Finalized Statements & Reversal Chains:** Direct deletion/edits on bookings/payments tied to a `finalized` `owner_vouchers` row fail hard (`DEC-B05`, `DEC-P06`); post-finalization payment corrections require Admin `Reopen` + atomic `PDR-09` cross-row validated `reversal`/`replacement` pairs.
   - **Confidentiality & Ledger Isolation:** Owner PDF rendering consumes `OwnerVoucherPdfDto` only (zero `ldr_commission_total`, `agent_commission_total`, `gross_fare_total`); `other_office` bookings stay strictly out of Owner Ledger; `other_offices.is_settled` never enters monetary formulas; `booking_deletion_logs` stores `booking_reference`, `deleted_by`, `deleted_at` strictly without financial columns (`DEC-B05-log`).

---

## 5. Dashboard KPIs & Essential Operational / Financial Reports

All dashboard figures and reports aggregate **real canonical MySQL rows only** (never placeholder totals) and support **Bus Number** as the primary operational grouping key (`REPORTING_REQUIREMENTS.md`).

### 5.1 Single-Admin Dashboard (`/dashboard`) — `8` Core KPIs & Visuals
1. **Total Bookings** (`COUNT` active across all `3` types)
2. **Total Tickets / Seats Sold** (`SUM(number_of_seats)`)
3. **Gross Ticket Sales** (`SUM(total_fare)`)
4. **LDR Commission Income** (`10% Direct + 5% Agent + 10% Other Office` — excludes Agent `10%` & Other Office `90%`)
5. **Pending Owner Payable** (`Net Owner Payable - Actual Supplies - Direct Owner Receipts - Owner Payments Paid`)
6. **Pending Other Office Payable** (`SUM(90% Share) - SUM(other_office_payments)` across offices)
7. **Office Expenses** (`SUM(amount)` by `expense_date`)
8. **Net Office Income** (`LDR Commission Income - Office Expenses`)

Paired with `4` visual analytics widgets (`Revenue vs LDR Commission`, `Monthly Income vs Office Expenses`, `Booking Type Share`, `Payment Collection Mix`), recent activity tables, and real-DB Pending Actions (`negative payable`, `unsettled owners`, `open other offices`, `unallocated customer credits`, `today's missing Bus Kits`).

### 5.2 Essential Operational & Financial Report Suites (`6` Suites)

| Report Suite | Primary Grouping & Essential Metrics | Strict Metric Isolation |
|---|---|---|
| **1. Booking Reports** | **Bus-wise**, Date-wise, Route-wise (`route_name_snapshot`), Booking Source (`direct_office` / `agent` / `other_office`), Booking History, and Deletion Activity (`DEC-B05-log`) | Excludes permanently deleted bookings from active sales; preserves snapshot names |
| **2. Collection & Credit Reports** | `Office Cash`, `Office UPI` (by `upi_provider`), `Bank/Card/Other`, `Direct Owner / Driver` receipts (by Bus/Owner), Total Received (`Office + Direct Owner`), Customer Outstanding, and **Unallocated Customer Credits** (`DEC-P05`) | Never counts `direct_owner_driver` inside `Office Collection`; keeps `customer_credits` separate from allocated receipts |
| **3. Commission & Net Office Income Reports** | **LDR Commission Income** (`10% Direct + 5% Agent + 10% Other Office`), Travel Agent `10%` Payable (`travel_agent_id`), Bus-wise & Owner-wise Commissions, and **Monthly Net Office Income** (`LDR Income - Monthly Expenses`) | Keeps all `7` financial metrics distinct; excludes Agent `10%` & Other Office `90%` from LDR income |
| **4. Owner Ledger & Voucher Reports** | Bus-wise & Owner-wise running payable (`₹0` initial `DEC-S03`), Prior Unpaid Vouchers displayed separately (`DEC-S04`), **Owner Vouchers** (`DEC-V03` distinct Trips & Seats), and Owner Settlement History (`owner_payments` dates & amounts, including pre-voucher partial payouts & Agency Commission Receivable) | Excludes `other_office` completely; finalized vouchers retain frozen `DEC-SP04` snapshots |
| **5. Other Office Ledger & Expense Reports** | **Other Office Ledger** (`Total Payable 90%`, `Paid`, `Remaining`, isolated `DEC-O01` `Credit Balance`, manual `is_settled` badge) and **Monthly Office Expenses** (grouped by `Expense Date` month & `8` categories) | `other_offices.is_settled` excluded from arithmetic; no Owner Ledger leakage |
| **6. Daily Bus Supply Reports** | Daily Bedsheet (`₹400`) & Water Bottle (`₹150`) logs, Bus-wise consumption, Weekly & Monthly supply deductions by Bus Number | Actual recorded issues only (`1`/bus/day max; negative payable flagged) |

---

## 6. Report Filters, Date Ranges & Export Requirements

- **Standard Filter Controls:**
  - **Date Presets (Aligned Across Dashboard, Owner Vouchers & Reports):** `Last 7 Days`, `Last 10 Days`, `One Month`, and `Custom Date Range` (`From Date` – `To Date`), plus **Calendar Month (`YYYY-MM` by `expense_date`)** on Office Expenses & Monthly Net Office Income.
  - **Dimension Filters:** `Bus Number` (primary), `Route` (directional), `Owner`, `Travel Agent`, `Other Office`, `Booking Type`, `Payment Mode` / `UPI Provider` / `Collection Channel`, `Workflow Status` (`draft` / `finalized` / `reopened`), `Settlement Status` (`settled` / `not_settled`), and customer name/mobile search.
- **Export & Print Boundaries:**
  - **Confidential Owner Voucher PDF (`GET /admin/owner-vouchers/{voucher}/export-pdf`):** Generated **solely from `OwnerVoucherPdfDto`** via DomPDF/Snappy or clean server print PDF in Phase 1 (exact PDF package choice deferred to implementation). Physically omits `gross_fare_total`, `ldr_commission_total`, and `agent_commission_total`; outputs branding, Voucher #, Period, Owner, Bus Number, Routes, Actual Trip Count (`DEC-V03`), Total Seats, Net Owner Payable, itemized actual Bedsheet & Water Bottle deductions, prior payments with dates & amounts, Total Paid, Remaining Payable, Status, and Issue Date.
  - **Internal Admin Views & Print/CSV Exports:** Full internal Owner Voucher detail view (including Gross Fare & Commissions) stays Admin-only inside the portal; Analytics & tabular operational reports (`Booking`, `Collection`, `Supply`, `Expense`) support clean **Print / CSV export** formatted with `tabular-nums` and applied filter headers.
  - **Explicitly Excluded:** **No Other Office Voucher/PDF export** and **no Multi-Bus Consolidated Owner Voucher PDF** in the initial release (`DEC-O01`, `DEC-V01`).
