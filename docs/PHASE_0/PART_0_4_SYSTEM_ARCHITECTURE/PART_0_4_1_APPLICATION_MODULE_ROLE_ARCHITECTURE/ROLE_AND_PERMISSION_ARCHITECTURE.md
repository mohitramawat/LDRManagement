# Role & Permission Architecture — Part 0.4.1

---

## 1. Existing Fortify + Spatie Foundation (Preserved Untouched)

Verified in existing repository (`bootstrap/app.php`, `config/fortify.php`, `app/Providers/FortifyServiceProvider.php`, `app/Models/User.php`, `database/migrations/2026_12_08_064642_add_two_factor_columns_to_users_table.php`, `database/migrations/2026_12_08_064643_create_passkeys_table.php`, `database/seeders/RoleSeeder.php`):
- **Authentication (Preserved):** **Laravel Fortify** (`web` guard) with email + password, login throttling (`5/min` per email+IP), password reset, email verification (`MustVerifyEmail`), and `/dashboard` home redirect. Public `/register` is disabled (`404`); **legacy Email OTP is excluded and must not be reintroduced**.
- **Existing Two-Factor & Passkey Functionality (Preserved):** Existing `two_factor_*` columns on `users` and the `passkeys` table created in Part 0.1 remain preserved. **Do not propose disabling or removing existing two-factor authentication or passkey functionality without explicit Business-Owner approval.**
- **Spatie Middleware Aliases Registered in `bootstrap/app.php`:**
  - `'role' => RoleMiddleware::class`
  - `'permission' => PermissionMiddleware::class`
  - `'role_or_permission' => RoleOrPermissionMiddleware::class`
- **Seeded Database Roles (`RoleSeeder`):** `Admin`, `Booking Staff`, `Accounts Staff` (`guard_name = 'web'`). *(Seeded non-Admin records carry zero automatic operational access — see Section 2.)*

---

## 2. Initial Release vs Future Role Boundaries (`DEC-U01`, `DEC-U02`, `DEC-U03`)

1. **Initial Operational Release (`DEC-U01` Approved — Active Scope):**
   - **Single `Admin` user account** with **full unrestricted access** across all management routes and actions.
   - All initial portal routes run under `['auth', 'role:Admin']` *(plus optional granular permissions / Policies attached to `Admin`)*.
   - **No separate `Booking Staff` or `Accounts Staff` dashboards, sidebars, or user management UI are activated initially.**
   - **`Admin`-Only Critical Operations Enforced Architecturally:** Booking edits & permanent deletions (`DEC-B04`), customer payment corrections & contra reversals (`DEC-P03`), excess Customer Credit confirmation (`DEC-P05`), daily supply edits/deletions (`DEC-SP02`), Owner Voucher finalization & reopening (`DEC-S05`), Office Expense edits/deletions (`DEC-E02`), and Other Office `is_settled` status toggling.
2. **Future Multi-User Staff Roles (`DEC-U02` & `DEC-U03` — DORMANT / DO NOT ACTIVATE WITHOUT AUTHORIZATION):**
   - `Booking Staff` and `Accounts Staff` exist solely as dormant rows in `roles` (`RoleSeeder`) so future multi-user activation requires zero schema redesign.
   - **Zero Automatic Access from Seeded Roles:** Existing seeded role records (`Booking Staff`, `Accounts Staff`) in `roles` **MUST NOT automatically grant any operational access, route entry, dashboard access, or permissions** in the initial release. Initial portal middleware enforces `['auth', 'role:Admin']` exclusively, so any non-`Admin` authenticated user receives `403 Forbidden`.
   - Future staff account lifecycle (`DEC-U02`) remains `PENDING / DEFERRED TO FUTURE ENHANCEMENT`; future Admin-initiated staff password reset (`DEC-U03`) remains future scope.

---

## 3. Role & Permission Architecture Diagram

```mermaid
flowchart TB
    PublicReq["Public Visitors<br/>GET / , /about , /contact"] -->|Zero Auth| PublicZone["Public Website Views<br/>(public.home, public.about, public.contact)"]

    AuthReq["Portal Request<br/>POST /login / GET /dashboard / /admin/*"] --> Fortify["Fortify Session Auth<br/>(web guard • 5/min throttle • CSRF • No OTP)"]
    Fortify -->|Unauthenticated| LoginRedirect["Redirect to /login"]
    Fortify -->|Authenticated User| RoleGate{"Spatie Role Gate<br/>(Initial Release: role:Admin)"}

    RoleGate -->|"Admin (ACTIVE INITIAL ROLE)"| AdminScope["Full Portal Access + Action Policies<br/>Masters • Bookings • Payments/Credit • Supplies •<br/>Owner Ledger/Vouchers • Other Office Ledger • Expenses • Reports"]
    RoleGate -->|"Booking Staff (DORMANT / FUTURE)"| BlockedInitial["403 Forbidden Initially<br/>(Activated ONLY after DEC-U02 approval)"]
    RoleGate -->|"Accounts Staff (DORMANT / FUTURE)"| BlockedInitial
```

---

## 4. Two-Tier Authorization Strategy (`Route-Level` + `Action-Level`)

1. **Tier 1 — Route-Level Middleware (`bootstrap/app.php`):**
   - Public routes (`/` `/about` `/contact`): open web group, zero `auth` middleware.
   - Guest routes (`/login`, `/forgot-password`, `/reset-password`): Fortify `guest` middleware.
   - Authenticated private management portal (`/dashboard` + proposed `/admin/*` module groups): wrapped strictly in `Route::middleware(['auth', 'role:Admin'])->group(...)` initially.
2. **Tier 2 — Action-Level Policies & Permissions (`app/Policies/` `[PROPOSED — NOT YET CREATED]` + Service Checks):**
   - Even with single-`Admin` initial access, proposed mutating controller actions and sensitive services are planned to check dedicated Policies (`BookingPolicy`, `PaymentPolicy`, `OwnerVoucherPolicy`, `DailySupplyPolicy`, `OfficeExpensePolicy` — all **`[PROPOSED]`**) and record `user_id` attribution (`created_by`, `updated_by`, `recorded_by`, `finalized_by`, `reopened_by`, `deleted_by`, `admin_confirmed_by`).
   - Why? When `Booking Staff` or `Accounts Staff` are activated later (`DEC-U02`), switching route middleware from `role:Admin` to Spatie `permission:...` checks will enforce granular action boundaries without rewriting controllers or tables!

---

## 5. Comprehensive Initial vs Future Permission Matrix (`[PROPOSED SLUGS]`)

> **Important:** All Spatie permission slugs listed below are **`[PROPOSED ARCHITECTURE]`** (no permission rows or Policies have been implemented yet). **`Admin`** capabilities below apply to the **Initial Release** (`role:Admin`). All **`Booking Staff`** and **`Accounts Staff`** columns are **FUTURE SCOPE (Dormant — Seeded role records MUST NOT automatically grant access, and NO staff dashboards or live users may be activated without explicit `DEC-U02` approval)**.

| Module / Action | Proposed Spatie Permission Slug | `Admin` *(Initial Active)* | Future `Booking Staff` *(Dormant)* | Future `Accounts Staff` *(Dormant)* |
|---|---|---|---|---|
| **Dashboard & Analytics View** | `dashboard.view`, `analytics.view` | **Allow** | Booking Summary Only *(Future)* | Full Financial *(Future)* |
| **Masters (Bus, Owner, Route, Agent, Other Office)** | `masters.view`, `masters.manage` | **Allow (Full)** | `masters.view` + Quick Add Agent/Office *(Future)* | `masters.view` / `owners.edit` *(Future)* |
| **Bookings (Create & View — All 3 Types)** | `bookings.view`, `bookings.create` | **Allow** | Allow *(Future)* | View Only *(Future)* |
| **Bookings (Edit & Permanent Delete — `DEC-B04`)** | `bookings.update`, `bookings.delete` | **Allow (Admin-Only)** | **Deny** | **Deny** |
| **Customer Payments (Create Installment)** | `payments.view`, `payments.create` | **Allow** | Allow *(Future)* | Allow *(Future)* |
| **Customer Payments (Pre-Finalization Edit & Reversal — `DEC-P03`)** | `payments.correct`, `payments.reverse` | **Allow (Admin-Only)** | **Deny** | **Deny** *(Future review)* |
| **Excess Customer Credit Confirmation (`DEC-P05`)** | `customer_credits.confirm` | **Allow (Admin-Only)** | **Deny** | **Deny** |
| **Daily Bus Supplies (View & Daily Entry)** | `supplies.view`, `supplies.create` | **Allow** | Allow *(Future)* | View Only *(Future)* |
| **Daily Bus Supplies (Edit / Delete — `DEC-SP02`)** | `supplies.update`, `supplies.delete` | **Allow (Admin-Only)** | **Deny** | **Deny** |
| **Owner Ledger & Pre-Voucher Owner Payouts** | `owner_ledger.view`, `owner_payments.create` | **Allow** | **Deny** | Allow *(Future)* |
| **Owner Vouchers (Generate, Finalize, PDF Export)** | `owner_vouchers.view`, `owner_vouchers.finalize`, `owner_vouchers.pdf` | **Allow** | **Deny** | Allow *(Future)* |
| **Owner Vouchers (Reopen Finalized Voucher — `DEC-S05`)** | `owner_vouchers.reopen` | **Allow (Admin-Only)** | **Deny** | **Deny** |
| **Other Office Ledger, Payouts & `is_settled` Toggle** | `other_offices.ledger`, `other_offices.pay`, `other_offices.toggle_settled` | **Allow** | **Deny** | Allow *(Future)* |
| **Office Expenses & Monthly Net Income** | `expenses.view`, `expenses.create`, `expenses.update`, `expenses.delete` | **Allow (Edit/Delete Admin)** | **Deny** | View / Create *(Future)* |
| **Deletion Activity Log View (`DEC-B05-log`)** | `audit.deletion_logs.view` | **Allow** | **Deny** | **Deny** |
| **Future Staff User Lifecycle (`DEC-U02`, `DEC-U03`)** | `users.manage` *(Dormant)* | **Deferred (`DEC-U02`)** | **Deny** | **Deny** |
