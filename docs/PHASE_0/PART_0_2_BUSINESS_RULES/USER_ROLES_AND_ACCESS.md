# User Roles & Access Control Requirements

---

## 1. Approved Authentication & Role Foundation (**APPROVED**)

- **Authentication Mechanism:** Standard **Laravel Fortify** username/email & password authentication (implemented in Part 0.1).
- **Email OTP:** **NOT part of authentication** (removed by user Change Request).
- **Public Registration:** **Disabled** — staff accounts are created internally by authorized administrators.
- **Role Engine:** **Spatie Laravel Permission** (`roles` table seeded with 3 roles in `RoleSeeder`):
  1. `Admin`
  2. `Booking Staff`
  3. `Accounts Staff`

## 2. Initial Role Responsibility Descriptions (**APPROVED** — High-Level)

### 2.1 `Admin`
- Overall application access and oversight
- Staff user account management
- Master data management (Routes, Buses, Bus Owners, Travel Agents)
- System & commission configuration
- All operational and financial reports
- Financial oversight and approvals

### 2.2 `Booking Staff`
- Creating and managing offline customer bookings
- Entering passenger and manual seat/ticket details
- Recording customer payments where authorized
- Viewing operational bus/route booking schedules

### 2.3 `Accounts Staff`
- Payment verification and collection reconciliation
- Commission reports and agent commission tracking
- Generating and managing Bus-Number-Wise weekly/monthly owner vouchers
- Recording owner settlements and reviewing financial reports

---

## 3. Proposed Permission Matrix (**PENDING APPROVAL**)

> **Important:** The matrix below is a **PROPOSED** starter specification marked **PENDING APPROVAL** (`DEC-U01`). Detailed permissions must **not** be seeded or enforced until approved.

| Capability / Module | `Admin` | `Booking Staff` | `Accounts Staff` | Status |
|---|:---:|:---:|:---:|---|
| User & Role Management | Full | None | None | **PENDING APPROVAL** |
| Route & Bus Master Management | Full | View | View | **PENDING APPROVAL** |
| Bus Owner & Travel Agent Master | Full | View | View / Edit | **PENDING APPROVAL** |
| Bookings (Create / View) | Full | Create / View | View | **PENDING APPROVAL** |
| Bookings (Edit / Cancel) | Full | Restricted / Request | View | **PENDING APPROVAL** |
| Customer Payment Entry | Full | Create / View | Full / Verify | **PENDING APPROVAL** |
| Payment Reversal / Refund | Full | None | Verify / Propose | **PENDING APPROVAL** |
| Daily Bus Supplies Entry | Full | Create / View | View / Verify | **PENDING APPROVAL** |
| Vouchers & Owner Settlements | Full | None | Create / View | **PENDING APPROVAL** |
| Voucher Reopening / Adjustments | Full | None | Request | **PENDING APPROVAL** |
| Financial & Commission Reports | Full | Booking Reports Only | Full | **PENDING APPROVAL** |
| Commission Rate Configuration | Full | None | View | **PENDING APPROVAL** |
