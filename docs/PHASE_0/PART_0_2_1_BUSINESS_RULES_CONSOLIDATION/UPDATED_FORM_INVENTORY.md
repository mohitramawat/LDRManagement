# Updated Form & Interface Inventory — Part 0.2.1

This planning baseline consolidates the required operational forms and supporting screens across all approved modules. It avoids duplicate entry forms while ensuring clean separation between booking types, ledgers, and internal/external views.

---

## 1. Main Operational Forms (9 Core Forms) (**APPROVED** Baseline)

| # | Form Name | Primary Purpose & Key Inputs | Notes / Master Links |
|---|---|---|---|
| 1 | **Direct / Agent Booking Form** | Create offline bookings for `Direct Office` (10% LDR) or `Agent` (5% LDR + 10% Agent) | Separate Route & Bus Number selectors; auto-resolves Owner from Bus Master; Agent dropdown + quick "Add New Agent"; mandatory **`Customer Name` & `Mobile Number`** (no Customer Master); **multiple seat-number entry, `Number of Seats`, `Fare per Seat`, auto `Total Fare`**, `Bus+Date+Route+Seat` uniqueness; initial payment section |
| 2 | **Other Office Booking Form** | Record bookings passed to external travel offices (10% LDR + 90% Other Office) | Selects/adds **Other Office** from Other Office Master; mandatory `Customer Name` & `Mobile Number`, multi-seat entry (`Seat Numbers`, `Number of Seats`, `Fare per Seat`, auto `Total Fare`), Travel Date, Route, `Bus+Date+Route+Seat` uniqueness; posts 90% share strictly to Other Office Ledger (no Bus Owner link) |
| 3 | **Owner Payment Entry Form** | Record advance/partial or final payments made to a Bus Owner | Supports pre-period-end partial payouts; captures Owner, Bus Number (and/or Voucher context), Date, Amount, Payment Mode, Reference, Notes; no approval workflow required |
| 4 | **Other Office Payment / Settlement Form** | Record partial or full settlements to an Other Office (e.g., Jain Travels) | Captures Other Office, Date, Amount, Payment Mode, Reference, Notes; displays Total Payable, Paid, Remaining; includes **settlement toggle** to mark office account as `Settled / Cleared` |
| 5 | **Office Expense Entry Form** | Record monthly agency operational expenses | Expense Date (determines reporting month), Category (`Office Rent`, `Electricity`, `Tea / Pantry`, `Internet / Phone`, `Stationery`, `Inventory`, `Cleaning Materials`, `Other Office Expenses`), Description, Amount, Mode, Paid To/Vendor, optional Receipt/Bill upload/ref, Notes *(Admin can edit/delete)* |
| 6 | **Bus Master Form** | Manage agency-operated buses | Bus Number (primary reporting reference; Admin-editable while preserving historical snapshots), Associated Bus Owner, Bus Status (no fixed route lock; no Ownership History table initially) |
| 7 | **Route Master Form** | Manage directional travel routes | Route Name (`Origin – Destination`), active/inactive status; directional pairs stored separately |
| 8 | **Agent Master Form** | Manage travel agents | Agent Name, Contact info, Status *(standard `10%` Agent + `5%` LDR applies initially; custom overrides disabled per `DEC-C01`)* |
| 9 | **Other Office Master Form** | Manage partner travel offices | Office Name (e.g., Jain Travels), Contact info, Status, Notes |

*(Note: Bus Owner Master creation/editing and Daily Bus Supplies Entry — already audited from `Bus Kit Entry.html` — are supporting master/operational interfaces detailed below.)*

---

## 2. Supporting Operational & Reporting Interfaces (**APPROVED** / **PROPOSED**)

| # | Interface | Purpose |
|---|---|---|
| 1 | **Bus Owner Master** | Manage Bus Owner profiles, contact details, and linked multi-bus ownership |
| 2 | **Booking List & Details** | Filterable list by Bus Number, Date, Route, Booking Type (`Direct`/`Agent`/`Other Office`), Payment Status; view payment entries & snapshots |
| 3 | **Customer Payment Entry & Correction Interface** | Add split/installment customer payments (`1 payment = 1 booking` only; `Office` vs `Direct Owner`), handle excess Customer Credit with Admin confirmation, and perform **Admin-only** pre-finalization edits or post-finalization voucher reopen + reversal/replacement entries |
| 4 | **Booking Cancellation / Permanent Deletion & Rebooking Action** | **Admin-only:** requires reopening finalized voucher first, permanently deletes booking + details + linked payments (Other Office overpayment kept as isolated Other Office credit per `DEC-O01`), logs non-financial deletion record (`DEC-B05-log`), and supports independent new booking |
| 5 | **Daily Bus Supplies (`Bus Kit Entry`)** | Mobile-first per-bus daily kit entry (`Bedsheet ₹400`, `Water Bottle ₹150`) integrated with central Bus Master; Admin can edit/delete anytime preserving finalized voucher snapshots (`DEC-SP04`) |
| 6 | **Owner Ledger** | Bus-Number-wise and Owner-wise running payable (`₹0` initial opening balances; prior unpaid balances displayed separately per `DEC-S04`), supply deductions, direct receipts, partial payouts, and remaining balance |
| 7 | **Other Office Ledger** | Separate per-Office ledger with office-wise & date-wise filters, `Total Payable`, `Paid Amount`, `Remaining Balance`, payment entries, isolated deletion overpayment credit (`DEC-O01`), `Settled / Cleared` status & settlement toggle *(no Voucher/PDF module in initial version)* |
| 8 | **Owner Voucher (Internal + External PDF)** | Sequential per-bus period selector (`Last 7 Days`, `Last 10 Days`, `One Month`, `Custom`), "already exists" period check, `Finalized` & `Settled / Not Settled` status, `DEC-SP04` snapshot protection, Internal Admin view vs confidential Owner PDF *(multi-bus consolidated voucher deferred)* |
| 9 | **Voucher Finalization / Reopening Controls** | Manage `Draft / Pending` → `Finalized` → `Reopened` (`Admin-only`) → `Settled / Cleared` transitions without duplicating prior Owner payments |
| 10 | **Commission Reports** | Direct (`10%`), Agent (`5%` Office + `10%` Agent), and Other Office (`10%` LDR) commission breakdowns |
| 11 | **Monthly Expense & Net Office Income Reports** | Expense totals by category & month alongside `Net Office Income = Total Office Commission Income - Monthly Office Expenses` |
| 12 | **Payment History** | Unified traceable log of customer collections, Admin payment edits/reversals, unallocated Customer Credit, owner payouts, and other office settlements |
| 13 | **Dashboard** | Single **Admin** Command Center KPIs (`DEC-U01` **Resolved**) with quick period filters (`Last 7 Days`, `Last 10 Days`, `One Month`, `Custom`) — staff dashboards deferred (`DEC-U02`) |

---

## 3. Future Enhancements (**OUT OF SCOPE** for Initial Release)

- **Other Office Voucher / PDF Module:** Deferred to a future update; initial release uses the **Other Office Ledger** only.
- **Multiple-Bus Consolidated Owner Voucher:** Deferred to a future update; initial release generates **Owner Vouchers separately per Bus Number**.
