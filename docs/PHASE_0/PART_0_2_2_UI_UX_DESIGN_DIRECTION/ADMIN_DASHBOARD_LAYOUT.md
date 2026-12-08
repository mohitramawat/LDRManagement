# Admin Dashboard Layout — Part 0.2.2

**Access Scope (Initial Release):** Single **Admin** account with full access across all modules (**APPROVED**). No separate Booking Staff or Accounts Staff dashboards are created initially.

---

## 1. Visual Hierarchy & Command Center Structure (**PROPOSED**)

1. **Command Header Bar (Top):**
   - Page title (`Admin Command Center`), active date-range filter pills (`Last 7 Days`, `Last 10 Days`, `One Month`, `Custom Date Range`), and quick-action triggers (`+ Direct/Agent Booking`, `+ Other Office Booking`, `+ Record Expense`, `+ Daily Supplies`).
2. **Primary KPI Telemetry Grid (8 Cards — 4×2 on Desktop):**
   - Dark navy command cards (`#0F2744` / `#132E52`) with subtle `#D4A574` gold accents, large `tabular-nums` primary value, previous-period comparison badge where applicable, and click-through link to the underlying module/report.
3. **Charts & Visual Intelligence Row (2×2 Grid on Desktop):**
   - Crisp interactive charts backed strictly by real MySQL query aggregates (no dummy values).
4. **Operations, Alerts & Activity Split (Bottom Grid):**
   - Left/Center (8 cols): Tabbed or stacked recent operational tables (Recent Bookings, Recent Customer Payments, Recent Owner & Other Office Settlements, Recent Voucher Activity).
   - Right (4 cols): Pending Actions & System Alerts panel + Quick Action shortcuts.

---

## 2. KPI Card Definitions (8 Core Metrics — **APPROVED** Rules + **PROPOSED** Presentation)

| # | Metric Name | Business Meaning | Exact Calculation Definition | Data Source | Date Filter Applied | Previous-Period Comparison? |
|---|---|---|---|---|---|---|
| 1 | **Total Bookings** | Count of active confirmed bookings across all 3 booking types (`Direct Office`, `Agent`, `Other Office`) *(excludes permanently deleted/cancelled bookings)* | `COUNT(active bookings)` | `bookings` | Booking creation or travel date (configurable/consistent filter; default period range) | **Yes** (`%` change vs prior equal period) |
| 2 | **Total Tickets / Seats Sold** | Total passenger seats booked across active bookings (reflects multi-seat bookings) | `SUM(number_of_seats)` across active bookings | `bookings` | Selected period | **Yes** (`%` change) |
| 3 | **Gross Ticket Sales** | Total booking value across active bookings (`Number of Seats × Fare per Seat`) | `SUM(total_fare)` | `bookings` | Selected period | **Yes** (`%` change) |
| 4 | **LDR Commission Income** | Total agency commission earned by LDR Travels ONLY *(excludes Agent `10%` and Other Office `90%`)* | `SUM(10% Direct Office) + SUM(5% Agent Office Share) + SUM(10% Other Office Share)` | `bookings` (snapshotted LDR commission) | Selected period | **Yes** (`%` change) |
| 5 | **Pending Owner Payable** | Total unpaid net balance currently owed to all Bus Owners across LDR buses *(after commission, supplies, direct owner receipts & prior owner partial payments)* | `SUM(Net Owner Payable - Actual Supplies - Direct Owner Receipts - Owner Payments Paid)` across open/unsettled owner balances *(or flagged if negative)* | `bookings`, `bus_supplies`, `customer_payments`, `owner_payments` | Running cumulative balance *(or as-of period end)* | **Optional / Snapshot** (better as live balance + count of unsettled buses) |
| 6 | **Pending Other Office Payable** | Total unpaid `90%` balance currently owed to external travel offices (e.g., Jain Travels) | `SUM(Other Office 90% Share) - SUM(Other Office Payments Paid)` across non-cleared accounts | `bookings` (`Other Office`), `other_office_payments` | Running cumulative balance *(non-settled offices)* | **Optional / Snapshot** (live balance + count of open offices) |
| 7 | **Office Expenses** | Total operational agency expenses recorded in the selected period/month | `SUM(amount)` | `office_expenses` (by `expense_date`) | Selected period / Month | **Yes** (`%` change vs prior period) |
| 8 | **Net Office Income** | True agency net earnings after deducting office expenses from LDR Commission Income | `LDR Commission Income - Office Expenses` | Derived from KPI #4 and KPI #7 | Selected period / Month | **Yes** (`%` change) |

---

## 3. Charts & Visualizations (**PROPOSED**)

All charts map directly to confirmed business data and render clean empty states when no records exist:

| Chart Title | Chart Type | Data Plotted | Notes |
|---|---|---|---|
| **Revenue vs LDR Commission Trend** | Multi-series Line Chart | Daily/weekly `Gross Ticket Sales` vs `LDR Commission Income` | Uses time-based trend lines; clear legend separating gross fare from LDR commission |
| **Monthly Income vs Office Expenses** | Grouped Bar / Line Chart | `LDR Commission Income`, `Office Expenses`, and `Net Office Income` | Supports monthly comparison across months |
| **Booking Type Distribution** | Donut Chart | Share of bookings/revenue by `Direct Office`, `Agent`, `Other Office` | Visually distinguishes the 3 booking channels |
| **Top Routes & Top Buses by LDR Commission** | Horizontal Bar Charts (Side-by-Side) | Top 5 Routes and Top 5 Bus Numbers ranked by `LDR Commission Income` | Strictly labeled as LDR Commission (never described as owner profit) |
| **Payment Collection Mix** | Donut / Stacked Bar Chart | `Office Cash`, `Office UPI`, `Office Bank/Card/Other`, vs `Direct Owner / Driver` | Prevents double-counting; highlights office cash inflow vs direct owner receipts |
| **Office Expense Breakdown** | Donut Chart | Expense share across `Rent`, `Electricity`, `Tea/Pantry`, `Internet/Phone`, `Stationery`, `Inventory`, `Cleaning`, `Other` | Driven by `office_expenses` categories |
| **Agent Performance Summary** | Compact Bar Chart + Table | `LDR Commission (5%)` vs `Agent Commission (10%)` per Agent | Keeps Agent `10%` visibly separate from LDR income |

---

## 4. Activity, Pending Actions, Alerts & Quick Actions (**PROPOSED**)

### 4.1 Recent Activity Feeds (Real Database Records Only)
- **Recent Bookings:** Booking Ref, Type (`Direct` / `Agent` / `Other Office`), Bus Number / Other Office, Route, Seats, Total Fare, Payment Status.
- **Recent Customer Payments:** Date, Booking Ref, Amount, Mode (`Cash` / `UPI` / `Bank` / `Card` / `Other`), Receiver (`Office` vs `Direct Owner`).
- **Recent Owner & Other Office Settlements:** Recipient (`Owner` / `Other Office`), Bus Number (for Owner), Date, Amount, Mode.
- **Recent Voucher Activity:** Voucher #, Bus Number, Period, Status (`Draft`, `Finalized`, `Reopened`, `Settled / Not Settled`).

### 4.2 Pending Actions & Alerts Panel
- Buses with pending/unsettled Owner Vouchers or open payable balances.
- Other Office accounts with `Remaining Balance > 0` (`Not Settled`).
- Bookings with `Customer Outstanding > 0`.
- Today's buses missing Daily Bus Supplies (`Bus Kit Entry` completion count).
- Any flagged **Negative Owner Payable** anomaly requiring Admin review.

### 4.3 Quick Action Shortcuts
- `+ New Direct / Agent Booking`
- `+ New Other Office Booking`
- `+ Record Owner Payment`
- `+ Record Other Office Payment`
- `+ Add Office Expense`
- `Today's Bus Kit Entry`
- `Generate Owner Voucher`
