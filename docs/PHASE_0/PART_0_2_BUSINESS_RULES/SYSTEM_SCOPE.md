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
  - Role foundation uses **Spatie Laravel Permission** (`Admin`, `Booking Staff`, `Accounts Staff` seeded in foundation); **initial operational release uses a single Admin account with full access** (`DEC-U01`), with no separate staff dashboards until multi-user expansion is approved.

## 2. In-Scope Modules (Target System — Future Phases) (**APPROVED**)

| Module | Scope Summary |
|---|---|
| **Route Master** | Directional route creation, editing, activation/deactivation |
| **Bus Master** | Bus Number registry, owner association, status (no permanently fixed route; Admin may edit Bus Number keeping historical snapshots; no separate Ownership History table initially) |
| **Bus Owner Management** | Owner profiles, multi-bus ownership, owner-specific commission settings, payables & pre-voucher partial settlements |
| **Travel Agent Management** | Agent profiles, status, dropdown + add-new-agent on booking, commission settings, history |
| **Other Office Management** | External travel office master, Other Office bookings (`10%` LDR / `90%` Office), separate Other Office Ledger & settlement toggle *(no Voucher/PDF initially)* |
| **Booking Management** | Admin-managed manual/offline Direct Office, Agent & Other Office bookings, multi-seat entry (`Seat Numbers`, `Number of Seats`, `Fare per Seat`, `Total Fare`), mandatory Name/Mobile (no Customer Master), `Bus+Date+Route+Seat` uniqueness, historical snapshots |
| **Payment Management** | Multi-payment records per booking, modes (`Cash`, `UPI`, `Bank Transfer`, `Card`, `Other`), Office vs Direct Owner channels, edits/reversals |
| **Commission Management** | `10%` Direct; `5% + 10%` Agent; `10% + 90%` Other Office; full-fare calculation base; custom commission overrides disabled initially (`DEC-C01`) |
| **Office Expense Management** | Categorized monthly office expenses & `Net Office Income` (`Office Commission Income - Monthly Expenses`) |
| **Owner Payable & Settlement** | Net payable calculation, direct receipt adjustment, pre-voucher partial payments, office-to-owner transfer due |
| **Bus-Number-Wise Vouchers** | Sequential per-bus periods (`7d`, `10d`, `1m`, `Custom`), internal view vs confidential Owner PDF, `Finalized` & `Settled / Not Settled` lifecycle *(multi-bus consolidated & Other Office PDF are Future Enhancements)* |
| **Daily Bus Supplies** | Daily per-bus issue tracking for Bedsheet Set (₹400, max 1/day) and Water Bottle Kit (₹150, max 1/day) |
| **Reports & Analytics** | Bus-wise, date-wise, route-wise, collection, commission, owner, other office, expense/net-income, and supply reports + KPI dashboard |
| **Users & Access Control** | Single Admin account with full access initially (`DEC-U01`); Spatie foundations kept for future multi-user staff expansion (`DEC-U02` deferred) |

## 3. Initial Scope Boundaries (**APPROVED** / **OUT OF SCOPE**)

| Item | Classification | Notes |
|---|---|---|
| Offline staff-assisted ticket booking | **APPROVED** (In Scope) | Bookings entered manually/offline by Admin initially |
| Reusable Customer Master & visual seat map | **OUT OF SCOPE** (Initial) | Name + Mobile stored per booking (`DEC-B02`); manual seat numbers (`DEC-B01`) |
| Separate Booking Staff / Accounts Staff dashboards | **OUT OF SCOPE** (Initial) | Single Admin account initially; future multi-user expansion (`DEC-U01`, `DEC-U02`) |
| Active custom commission overrides | **OUT OF SCOPE** (Initial) | Disabled until precedence rules are finalized (`DEC-C01`) |
| Multi-booking payment allocation pivot | **OUT OF SCOPE** (Initial) | One payment belongs to one booking only (`DEC-P04`) |
| Manual ticket / seat number entry | **APPROVED** (In Scope) | No visual seat map required initially |
| Online customer self-booking & checkout | **OUT OF SCOPE** (Initial) | Reserved as possible future extension |
| Interactive graphical bus seat-layout builder | **OUT OF SCOPE** (Initial) | Manual seat entry used instead |
| Email OTP login verification | **OUT OF SCOPE** | Explicitly removed by user decision |
| Public user registration | **OUT OF SCOPE** | Internal business app; Admin provisions staff |
| Automated bank/UPI payment gateway webhooks | **OUT OF SCOPE** (Initial) | Staff record verified payment modes manually |
| Office expense management & Monthly Net Office Income | **APPROVED** (In Scope) | Resolved (`DEC-E01`) in Part 0.2.1 |
| Separate Customer Refund workflow | **OUT OF SCOPE** | Explicitly not used per business owner (`DEC-P01`) |
| Multiple-bus consolidated Owner Voucher & Other Office Voucher/PDF | **OUT OF SCOPE** (Initial) | Future Enhancements (`DEC-V01` deferred; initial release uses per-bus Owner Vouchers & Other Office Ledger) |
| Detailed database schema / Laravel migrations | **OUT OF SCOPE** (Part 0.2) | Deferred to Part 0.3 |
