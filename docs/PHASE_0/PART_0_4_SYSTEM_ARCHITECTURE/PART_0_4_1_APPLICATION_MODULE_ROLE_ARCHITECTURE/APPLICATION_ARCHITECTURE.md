# Application Architecture — Part 0.4.1

---

## 1. Unified Monolithic Laravel 13 Architecture

Per approved `BR-SYS-01`, **Shri L.D. Ramawat Travels** runs as a **single unified Laravel `13.45` modular monolith** (`PHP 8.4.11` + `MySQL 9.1.0` + `Blade` + `Tailwind CSS 4.3.5` + `Alpine.js 3.17.6` + `Vite 8.4.1`), serving two strictly separated HTTP zones on one domain:

1. **Public Website Zone *(Existing — Implemented in Part 0.1)*:**
   - Routes (`routes/web.php`): `GET /` (`public.home`), `GET /about` (`public.about`), `GET /contact` (`public.contact`) + public `/assets/*` fleet imagery and stylesheets.
   - Stateless Blade views (`layouts/public.blade.php`, `components/public/*`) requiring zero authentication.
   - Provides navigation link to `/login` (`auth`).
2. **Private Admin Management Portal *(Foundation in Part 0.1; Modules in Phase 1+)*:**
   - Protected by **Laravel Fortify** email/password session authentication (`auth` middleware) and **`role:Admin`** authorization initially (`DEC-U01`).
   - Renders `layouts/app.blade.php` with server-rendered Blade views enhanced locally by `Alpine.js` interactivity (`Bus Kit Entry`, live seat fare totals, modals, date presets).
   - Zero public self-registration (`/register` disabled) and zero Email OTP (`config/fortify.php`, `FortifyServiceProvider`).
   - **Existing Two-Factor & Passkey Preservation:** Existing Fortify two-factor authentication (`two_factor_*` columns on `users`) and `passkeys` scaffolding from Part 0.1 remain **preserved intact**; this architecture does **not** propose disabling or removing existing 2FA or passkey functionality without explicit Business-Owner approval.

> **Why Monolithic Laravel Architecture:** Matches single-office offline operational deployment (`xampp`/`wamp` Windows/MySQL), eliminates distributed API serialization drift across financial transactions, enables direct ACID `DB::transaction` consistency across bookings, seats, payments, and vouchers, and keeps server-side Blade + Vite builds fast and maintainable.

---

## 2. Overall Application Architecture Diagram

```mermaid
flowchart TB
    Browser["Browser Client (Desktop / Tablet / Mobile)<br/>Tailwind CSS 4.3.5 + Alpine.js 3.17.6 (Vite 8)"]

    subgraph LaravelApp["Unified Laravel 13 Application (Monolith)"]
        direction TB
        PublicRoutes["Public Routes (/ , /about , /contact)<br/>Zero Auth • public.blade.php"]
        AuthLayer["Auth & Security Edge<br/>Fortify Login (5/min Throttle) • CSRF • Session • Spatie role:Admin"]
        HTTP["HTTP Layer<br/>Thin Controllers • FormRequests • Auth Policies"]
        Services["Application & Financial Services Layer<br/>DB::transaction • FOR UPDATE Locks • Domain Calculations • PDF DTOs"]
        Models["Domain Models & Eloquent<br/>18 Business Models + User (HasRoles)"]
    end

    DB[("MySQL 9.1.0 InnoDB<br/>18 Business Tables + Auth/Spatie Foundation<br/>39 FKs • 20 Unique Indexes • 2 CHECKs")]

    Browser -->|"HTTP GET"| PublicRoutes
    Browser -->|"POST /login, Portal Requests"| AuthLayer
    AuthLayer --> HTTP
    HTTP --> Services
    Services --> Models
    Models --> DB
```

---

## 3. Application Layer Architecture (`5` Clean Layers — Proposed Target Layout)

> **Scope Note:** All new Controllers (`Admin\*`), FormRequests, Services (`*Service`), DTOs (`OwnerVoucherPdfDto`), Enums, Policies, `18` domain Models, and `resources/views/admin/*` templates named below are **`[PROPOSED ARCHITECTURE — NOT YET CREATED]`**. Only `User.php`, `Controller.php`, Fortify actions/views, public views, and an **empty** `app/Services/` directory exist today.

| Layer | Directory / Locus | Strict Responsibility | Prohibited Concerns |
|---|---|---|---|
| **1. Presentation Layer** | `resources/views/` *(Existing public/auth/dashboard)* + `admin/*` **`[PROPOSED]`** (`Blade`, `Tailwind`, `Alpine.js`) | Render UI, date pickers, live client-side fare previews (`Seats × Fare/Seat`), confirmation prompts, Printable/Export PDF Blade templates *(strictly using proposed sanitized DTOs)*. | Never execute SQL queries, mutate financial balances directly in Blade, or compute authoritative commissions/totals client-side only. |
| **2. HTTP & Validation Layer** | `app/Http/Controllers/Admin/` **`[PROPOSED]`**, `app/Http/Requests/Admin/` **`[PROPOSED]`**, `app/Http/Middleware/` | Route binding, `FormRequest` structural validation, Policy/Permission gate checks, passing validated DTO/array payloads to Services, returning redirects/views/PDF responses. | Keep Controllers **thin**: never embed `DB::transaction`, `lockForUpdate()`, raw accounting math, or multi-model mutations directly in controllers. |
| **3. Application & Financial Services Layer** | `app/Services/` *(Existing empty dir; `*Service` classes **`[PROPOSED]`**)* & `app/DTOs/` **`[PROPOSED]`** | Orchestrate all multi-table atomic writes (`DB::transaction`), acquire `FOR UPDATE` locks, enforce cross-row invariants (`PDR-09`, `DEC-B05`), calculate authoritative decimals (`bcmath`/decimal arithmetic), build confidential `OwnerVoucherPdfDto` **`[PROPOSED]`**, and record `DEC-B05-log`. | Never access `Request`/`Session` superglobals directly; accept clean typed inputs and throw explicit domain exceptions. |
| **4. Domain Models, Enums & Policies Layer** | `app/Models/` *(only `User.php` exists; `18` Models **`[PROPOSED]`**)*, `app/Enums/` **`[PROPOSED]`**, `app/Policies/` **`[PROPOSED]`** | Define Eloquent relationships, safe `$fillable` guards, decimal/date/enum casts, read-only query scopes (e.g., excluding `other_office` from Owner scopes), and resource Policies. | Never trigger silent cascades overriding `Finalized` voucher guards or financial `RESTRICT` invariants. |
| **5. Persistence Layer** | `MySQL 9.1.0` (`InnoDB`) | Enforce surrogate `PK`s, `39` `FK`s, `20` unique indexes (`uq_booking_seats_slot`, `uq_daily_bus_supplies_slot`, `uq_owner_vouchers_bus_period`), and `2` `booking_payments` `CHECK` constraints (`PART_0_3_2` / `PART_0_3_3`). | Never execute financial mutations outside transactions or mutate finalized voucher snapshots automatically. |

---

## 4. Frontend / Backend Responsibility Split

| Concern | Backend (`Laravel 13` / `MySQL 9.1`) | Frontend (`Blade` / `Alpine.js` / `Tailwind CSS 4`) |
|---|---|---|
| **Commission & Fare Calculations** | **Authoritative computation** (`Total Fare = Seats × Fare/Seat`, `10%`/`5%+10%`/`10%+90%`) verified inside transaction before DB write. | **Advisory live preview** in Alpine.js (`Seat Count × Fare per Seat` & commission preview) for operator convenience only. |
| **Seat Uniqueness (`DEC-B01`)** | Validated in transaction + physically enforced by `uq_booking_seats_slot`. | Displays already-booked seat numbers hint or validation error banner cleanly. |
| **Excess Payment Confirmation (`DEC-P05`)** | Detects `entered_amount > remaining_outstanding`; requires explicit confirmed submission parameter + Admin role before writing `customer_credits`. | Renders explicit Admin confirmation modal showing excess `₹` before resubmitting confirmed flag. |
| **Confidential Owner PDF** | Assembles sanitized `OwnerVoucherPdfDto` physically omitting `gross_fare_total`, `ldr_commission_total`, and `agent_commission_total`. | Renders clean print/PDF Blade layout from `OwnerVoucherPdfDto` only. |
| **Bus Kit Entry (`Daily Bus Supplies`)** | Loads central active `buses`, enforces `uq_daily_bus_supplies_slot`, processes Admin edits (`DEC-SP04` snapshot protection). | Retains fast 1-tap card toggles (`Bedsheet ₹400`, `Water Bottle ₹150`) + confirmation prompts on bulk actions. |

---

## 5. Request Lifecycle (Authenticated Management Request)

```text
Browser Request
  → web middleware group (EncryptCookies, Session, VerifyCsrfToken, ValidatePostSize)
  → auth middleware (Fortify authenticated session check)
  → Spatie role:Admin middleware (initial release; policy checks on actions)
  → Controller delegates input validation to FormRequest
  → FormRequest validates field format, enum values, positive numbers, dates
  → Controller invokes Service method (and Policy authorization)
  → Service opens DB::transaction() + locks target rows (lockForUpdate)
  → Service executes cross-row business checks (Finalized voucher check, payment chain check, etc.)
  → Eloquent writes atomic snapshots + MySQL 9.1 enforces PK/FK/UNIQUE/CHECK constraints
  → Transaction commits cleanly
  → Controller returns Redirect + Flash Toast / Blade View / Confidential PDF Stream
```

---

## 6. Shared Services & Cross-Cutting Components (`[PROPOSED ARCHITECTURE — NOT YET IMPLEMENTED]`)

1. **`ReferenceNumberGenerator` `[PROPOSED]`:** Generates collision-safe structured references (`booking_reference`, `booking_payments.payment_reference`, `customer_credits.credit_reference`, `owner_vouchers.voucher_number`, `owner_payments.payment_reference`, `other_office_payments.payment_reference`).
2. **`MonetaryCalculator` `[PROPOSED]`:** Standardized `bcmath` / exact-scale decimal helper avoiding PHP float rounding errors across seat totals, percentage splits, and ledger sums.
3. **Shared Portal Blade Components (`resources/views/components/`) `[PROPOSED]`:** Compact form inputs, currency formatters (`₹` Indian numbering / `tabular-nums`), confirmation modals (`permanent delete`, `voucher finalize`, `voucher reopen`, `excess credit`), status badges, and notification flash banners.
4. **Notification / Alert Projection Service (`Notifications` Panel) `[PROPOSED]`:** Queries **real database state only** (open Owner payables, open Other Office balances, unallocated Customer Credits, today's missing Bus Kit counts, `is_negative_payable_flagged` vouchers) — zero dummy alerts.
