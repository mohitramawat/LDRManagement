# System Scope — Shri L.D. Ramawat Travels Management System

---

## 1. Unified Application Architecture (**APPROVED**)

The **public L.D. Ramawat Travels website** and the **private LDR Travels Management System (LDR-TMS)** operate inside **one single Laravel 13 application** (`ldr-travels`), sharing one domain and routing system:

- **Public Website Area (Implemented in Part 0.1):**
  - Preserved static L.D. Ramawat Travels site (`/`, `/about`, `/contact`) accessible without authentication.
  - Provides a navigation link to the staff portal (`/login`).
- **Private Management Area (Foundation in Part 0.1; Modules in Phases 1–6):**
  - Protected behind standard **Laravel Fortify** username/email and password authentication (`auth` middleware).
  - Public self-registration is disabled (`404`).
  - **Email OTP is NOT part of authentication** (removed in Part 0.1 cleanup; standard password login redirects directly to `/dashboard`).
  - Role foundation uses **Spatie Laravel Permission** with `Admin`, `Booking Staff`, and `Accounts Staff`.

## 2. In-Scope Modules (Target System — Future Phases) (**APPROVED**)

| Module | Scope Summary |
|---|---|
| **Route Master** | Directional route creation, editing, activation/deactivation |
| **Bus Master** | Bus Number registry, owner association, status, historical route assignments |
| **Bus Owner Management** | Owner profiles, multi-bus ownership, owner-specific commission settings, payables & settlements |
| **Travel Agent Management** | Agent profiles, status, agent commission settings, booking & commission history |
| **Booking Management** | Offline staff-entered bookings, manual seat entry, historical bus/route/commission snapshots |
| **Payment Management** | Multi-payment records per booking, modes (Cash, UPI, Bank, Card, etc.), collection channels (Office vs Direct Owner) |
| **Commission Management** | 10% direct default; 15% agent booking default (10% agent + 5% agency); full-fare calculation base |
| **Owner Payable & Settlement** | Net payable calculation, direct receipt adjustment, office-to-owner transfer due, independent settlement records |
| **Bus-Number-Wise Vouchers** | Weekly and monthly vouchers grouped by Bus Number with separate supply deductions |
| **Daily Bus Supplies** | Daily per-bus issue tracking for Bedsheet Set (₹400, max 1/day) and Water Bottle Kit (₹150, max 1/day) |
| **Reports & Analytics** | Bus-wise, date-wise, route-wise, collection, commission, owner, and supply reports + KPI dashboard |
| **Users & Access Control** | Internal user provisioning by Admin and role-based permissions |

## 3. Initial Scope Boundaries (**APPROVED** / **OUT OF SCOPE**)

| Item | Classification | Notes |
|---|---|---|
| Offline staff-assisted ticket booking | **APPROVED** (In Scope) | Bookings entered by internal staff only |
| Manual ticket / seat number entry | **APPROVED** (In Scope) | No visual seat map required initially |
| Online customer self-booking & checkout | **OUT OF SCOPE** (Initial) | Reserved as possible future extension |
| Interactive graphical bus seat-layout builder | **OUT OF SCOPE** (Initial) | Manual seat entry used instead |
| Email OTP login verification | **OUT OF SCOPE** | Explicitly removed by user decision |
| Public user registration | **OUT OF SCOPE** | Internal business app; Admin provisions staff |
| Automated bank/UPI payment gateway webhooks | **OUT OF SCOPE** (Initial) | Staff record verified payment modes manually |
| General business expense accounting | **PENDING APPROVAL** | Listed in [PENDING_DECISIONS.md](PENDING_DECISIONS.md) |
| Detailed database schema / Laravel migrations | **OUT OF SCOPE** (Part 0.2) | Deferred to Part 0.3 |
