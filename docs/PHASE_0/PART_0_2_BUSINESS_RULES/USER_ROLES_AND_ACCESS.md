# User Roles & Access Control Requirements

---

## 1. Approved Authentication & Role Foundation (**APPROVED**)

- **Authentication Mechanism:** Standard **Laravel Fortify** username/email & password authentication (implemented in Part 0.1).
- **Email OTP:** **NOT part of authentication** (removed by user Change Request).
- **Public Registration:** **Disabled** — staff accounts are created internally by authorized administrators.
- **Initial Release Access Model (`DEC-U01` Resolved in Part 0.2.3):** **One Admin account with full access** across all modules. All initial bookings, edits, permanent deletions, payment corrections, supply edits, expense edits, and voucher reopenings are performed by **Admin**. **No separate `Booking Staff` or `Accounts Staff` dashboards are built in the initial release.**
- **Role Foundation (Future Multi-User Ready):** **Spatie Laravel Permission** (`roles` table seeded with `Admin`, `Booking Staff`, `Accounts Staff` in `RoleSeeder`) remains preserved in the application architecture for future multi-user expansion.

## 2. Initial vs Future Role Responsibility Descriptions (**APPROVED**)

### 2.1 `Admin` *(Active in Initial Release — Full Access)*
- Full access to all modules (Dashboard, Analytics, Masters, Direct/Agent/Other Office Bookings, Payments & Customer Credit, Daily Bus Supplies, Office Expenses, Owner Ledger & Vouchers, Other Office Ledger, Reports)
- Admin-only authority for booking edits/permanent deletion, payment edits/reversals, supply corrections, and voucher reopening
- Future staff user provisioning and Admin-initiated password resets (`DEC-U03` **Resolved** for future multi-user scope)

### 2.2 `Booking Staff` & `Accounts Staff` *(Future Multi-User Enhancement — Do NOT Build Initially)*
- Staff dashboards, multi-user workflows, and staff account lifecycle rules (`DEC-U02`) remain **Pending / Deferred to Future Enhancement** until multi-user access is approved.
- Below are **proposed future-only role concepts** preserved for eventual multi-user expansion:

#### Future `Booking Staff` Concept
- Creating and managing offline customer bookings
- Entering passenger and manual seat/ticket details
- Recording customer payments where authorized
- Viewing operational bus/route booking schedules

#### Future `Accounts Staff` Concept
- Payment verification and collection reconciliation
- Commission reports and agent commission tracking
- Managing Bus-Number-Wise owner vouchers and settlements

---

## 3. Initial Access vs Proposed Future Multi-User Permission Matrix

> **Initial Release (`DEC-U01` Resolved):** Single **Admin** account has full access to all capabilities below; no staff accounts or role-specific dashboards exist initially.  
> **Future Multi-User Expansion (`DEC-U02` Pending / Deferred):** Granular `Booking Staff` / `Accounts Staff` permissions below apply ONLY when multi-user expansion is approved in a future phase. (`DEC-U03` **Resolved** for future scope: Admin may initiate staff password resets.)

| Capability / Module | `Admin` *(Initial Release)* | Future `Booking Staff` *(Deferred)* | Future `Accounts Staff` *(Deferred)* | Status |
|---|:---:|:---:|:---:|---|
| User & Role Management | Full | None | None | **DEFERRED (`DEC-U02`)** |
| Route & Bus Master Management | Full | View | View | **APPROVED (Admin) / DEFERRED (Staff)** |
| Bus Owner & Travel Agent Master | Full | View | View / Edit | **APPROVED (Admin) / DEFERRED (Staff)** |
| Bookings (Create / View) | Full | Create / View | View | **APPROVED (Admin) / DEFERRED (Staff)** |
| Other Office Bookings & Settlements | Full | Create / View *(Bookings)* | Create / View *(Settlements)* | **APPROVED (Admin) / DEFERRED (Staff)** |
| Bookings (Edit / Cancel / Delete) | **Admin-Only** | None / Deferred | None | **APPROVED (Admin-Only)** |
| Customer Payment Entry | Full | Create / View | Full / Verify | **APPROVED (Admin) / DEFERRED (Staff)** |
| Payment Edit / Reversal / Adjustment | **Admin-Only** | None | None / Deferred | **APPROVED (Admin-Only)** |
| Office Expense Management | Full *(Edit/Delete Admin)* | None | Create / View | **APPROVED (Admin) / DEFERRED (Staff)** |
| Daily Bus Supplies Entry & Edits | Full *(Edits Admin-Only)* | Create / View | View | **APPROVED (Admin) / DEFERRED (Staff)** |
| Vouchers & Owner Settlements | Full *(Reopen Admin-Only)* | None | Create / View | **APPROVED (Admin) / DEFERRED (Staff)** |
| Financial & Commission Reports | Full | Booking Reports Only | Full | **APPROVED (Admin) / DEFERRED (Staff)** |
| Commission Rate Configuration | Full *(Overrides Disabled Initially)* | None | View | **APPROVED (`DEC-C01`) / DEFERRED (Staff)** |
