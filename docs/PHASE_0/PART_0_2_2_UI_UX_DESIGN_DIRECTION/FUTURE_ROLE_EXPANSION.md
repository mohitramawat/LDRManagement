# Future Role Expansion & Multi-Staff UI Path — Part 0.2.2

---

## 1. Initial Release Boundary (**APPROVED**)

- The initial production release operates with **only ONE Admin account**.
- This Admin user has unrestricted access to Dashboard, Analytics, Bookings, Masters, Payments, Ledgers, Owner Vouchers, Daily Bus Supplies, Office Expenses, and Settings.
- **No separate `Booking Staff` or `Accounts Staff` dashboards are designed or built for the initial release.**
- Existing Part 0.1 foundations (**Laravel Fortify** auth + **Spatie Laravel Permission** with `Admin`, `Booking Staff`, `Accounts Staff` roles seeded in `RoleSeeder`) remain untouched so future expansion requires zero architectural rewrite.

---

## 2. Future Multi-User Expansion Path (**PROPOSED** / Future Phase)

When the business expands beyond single-Admin operations:

1. **System Sidebar Expansion:**
   - Enable `User & Staff Management` under the `System` sidebar group (Admin-only) to create staff accounts, assign Spatie roles, and toggle active/inactive status (`DEC-U02`).
2. **Permission-Driven Navigation (`@can` / Role Middleware):**
   - Instead of building disconnected UIs, reuse the same Blade layouts and sidebar component gated by Spatie permissions (`DEC-U01` once approved):
     - **`Booking Staff` View:** Overview (Booking summary only), Direct/Agent Bookings, Other Office Bookings, Booking History, Daily Bus Supplies, Customer Payment Entry (no access to Office Expenses, Net Office Income, Owner Vouchers, or Settings).
     - **`Accounts Staff` View:** Payments & Corrections, Owner Ledger, Other Office Ledger, Owner Vouchers, Office Expenses, Commission & Net Income Reports (read-only view of Bookings/Masters).
3. **Audit Attribution Readiness:**
   - Recording `created_by` / `updated_by` / `issued_by` user IDs from day one ensures seamless transition when multiple staff accounts begin operating concurrently.
