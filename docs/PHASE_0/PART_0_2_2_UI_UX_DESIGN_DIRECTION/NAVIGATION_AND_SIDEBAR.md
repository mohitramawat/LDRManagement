# Navigation & Sidebar Structure — Part 0.2.2

**Access Scope (Initial Release):** Single **Admin** sidebar with full module visibility (**APPROVED**). Multi-role navigation filtering (`Booking Staff`, `Accounts Staff`) is reserved for future expansion ([FUTURE_ROLE_EXPANSION.md](FUTURE_ROLE_EXPANSION.md)).

---

## 1. Proposed Admin Sidebar Structure (**PROPOSED**)

### Group 1: Overview
| Nav Label | Purpose | Important Subpages | Quick Actions |
|---|---|---|---|
| **Dashboard** | Executive command center with 8 KPIs, trends, pending alerts & recent activity | Period filter view (`7d` / `10d` / `1m` / `Custom`) | `+ Direct/Agent Booking`, `+ Other Office Booking`, `+ Expense`, `Bus Kit Entry` |
| **Business Trends & Performance Analytics** | Deep comparative analytics across periods, routes, buses, and agents | Date Comparison (`Week` / `Month` / `Custom`), Route Analytics, Bus Analytics, Agent Analytics, Monthly Net Income Summary | Export/Print Analytics View, Jump to Top Route/Bus/Agent |

### Group 2: Booking Management
| Nav Label | Purpose | Important Subpages | Quick Actions |
|---|---|---|---|
| **Direct / Agent Bookings** | Create and manage Direct Office (`10%`) & Agent (`5% + 10%`) bookings | Create Booking (multi-seat), Booking Detail (with payments), Edit Booking, Permanent Cancel/Delete, Independent Rebook | `+ New Direct/Agent Booking`, `Add Payment`, `Quick Add Agent` |
| **Other Office Bookings** | Record and manage bookings passed to external travel offices (`10%` LDR / `90%` Office) | Create Other Office Booking (multi-seat), Booking Detail, Permanent Cancel/Delete, Independent Rebook | `+ New Other Office Booking`, `Quick Add Other Office` |
| **Booking History** | Unified searchable booking archive across all 3 booking types | Filter by Bus Number, Route, Date Range, Booking Type, Payment Status | `Search Booking`, `View Receipt/Payments` |

### Group 3: Master Management
| Nav Label | Purpose | Important Subpages | Quick Actions |
|---|---|---|---|
| **Bus Management** | Central Bus Master (`Bus Number` primary reference + Owner mapping; no fixed route) | Bus List, Create/Edit Bus, Bus Performance Link | `+ Add Bus` |
| **Route Management** | Directional Route Master (`Origin – Destination`) | Route List, Create/Edit Route, Activate/Deactivate | `+ Add Route` |
| **Owner Management** | Bus Owner Master (single or multi-bus owners) | Owner List, Create/Edit Owner, Owner Detail (linked buses + ledger shortcut) | `+ Add Owner` |
| **Agent Management** | Travel Agent Master | Agent List, Create/Edit Agent, Agent Booking & Commission Summary | `+ Add Agent` |
| **Other Office Management** | Partner Travel Office Master (e.g., Jain Travels) | Office List, Create/Edit Office, Office Ledger Shortcut | `+ Add Other Office` |

### Group 4: Financial Management
| Nav Label | Purpose | Important Subpages | Quick Actions |
|---|---|---|---|
| **Payments** | Unified customer payment log, split/installment entry, and payment edits/reversals | Payment History, Record Customer Payment, Edit/Reverse Payment | `+ Record Customer Payment` |
| **Owner Ledger** | Bus-Number-wise and Owner-wise running payable & pre-voucher partial payment tracking | Owner Ledger Summary, Bus-Wise Breakdown, Record Owner Payment Entry | `+ Record Owner Payment` |
| **Other Office Ledger** | Separate `90%` external office ledger *(no Voucher/PDF module in initial release)* | Office-Wise & Date-Wise Ledger, Record Other Office Payment, Manual `Settled / Cleared` Toggle | `+ Record Other Office Payment`, `Toggle Settled` |
| **Owner Vouchers** | Sequential per-bus Owner Vouchers (`Last 7d`, `10d`, `1m`, `Custom`) | Generate Per-Bus Voucher (with "already exists" check), Internal Admin View, Confidential Owner PDF Export, Finalize / Reopen / Settle | `Generate Voucher`, `Download Owner PDF` |
| **Daily Bus Supplies** | Daily per-bus Bedsheet (`₹400`) & Water Bottle (`₹150`) tracking (migrated from `Bus Kit Entry.html`) | Today's Bus Kit Entry, Date Picker, Past Entry History, Monthly Supply Report | `Mark Bedsheet`, `Mark Water`, `Both Given` |
| **Office Expenses** | Agency operational expense ledger & Monthly Net Office Income calculation | Expense List by Month/Category, Create/Edit Expense, Monthly Net Office Income Summary | `+ Add Office Expense` |

### Group 5: System
| Nav Label | Purpose | Important Subpages | Quick Actions |
|---|---|---|---|
| **Notifications** | Centralized system alerts (negative payables, pending balances, duplicate checks) | Unread Alerts, Resolved/All Alerts | `Mark Read`, `Jump to Issue` |
| **Settings** | Application & business configuration (default commission rates, supply rates, future custom rate rules) | Commission Defaults, Supply Rate Reference | `Update Settings` |
| **Admin Profile** | Admin account details & password update (Fortify profile/password) | Profile Info, Change Password, Sign Out | `Update Password` |

---

## 2. Cross-Check Against Part 0.2 & Part 0.2.1 Documentation

| Finding | Analysis | Recommendation |
|---|---|---|
| **Commission Reports & Supply Reports** (`REPORTING_REQUIREMENTS.md`) | Proposed sidebar places analytics under `Business Trends & Performance Analytics` and module logs under `Payments`, `Daily Bus Supplies`, and `Office Expenses`, without a top-level `Reports` group. | Surface Commission Breakdowns inside `Business Trends & Performance Analytics` (Agent/Route/Bus) and add quick report tabs inside `Daily Bus Supplies` and `Office Expenses` (or add a dedicated `Reports` group in Phase 1 if preferred). |
| **Customer Master** (`DEC-B02` **Resolved**) | Not included in `Master Management` (`DEC-B02` confirmed: no reusable Customer Master table initially; `Customer Name` and `Mobile Number` stored directly on bookings). | Keep excluded from sidebar (`Master Management` has Bus, Route, Owner, Agent, Other Office). |
| **Other Office Voucher / PDF** & **Multi-Bus Consolidated Owner Voucher** | Confirmed **OUT OF SCOPE** for initial release (Future Enhancements only). | Excluded from sidebar; Other Office uses `Other Office Ledger`, and `Owner Vouchers` generates per-bus vouchers initially. |
| **Custom Commission Settings** (`DEC-C01` **Resolved — Deferred**) | `Settings` displays active standard commission rules (`10%`, `5%+10%`, `10%+90%`); custom commission overrides remain disabled in initial release until precedence rules are separately finalized. | Keep custom override toggles disabled/hidden in initial release UI. |
| **User / Role Management** (`DEC-U02` **Pending / Deferred**) | Excluded from initial `System` sidebar because initial release has **Single Admin Access only** (`DEC-U01` **Resolved**). | Documented in [FUTURE_ROLE_EXPANSION.md](FUTURE_ROLE_EXPANSION.md) for future multi-staff rollout. |
