# Business Trends & Performance Analytics UI — Part 0.2.2

Dedicated executive analytics page providing deep period comparisons, Route/Bus/Agent performance rankings, and strict separation of financial metrics (**APPROVED** rules + **PROPOSED** UI).

---

## 1. Confirmed Commission & Financial Metric Rules (**APPROVED**)

### 1.1 Confirmed Commission Table
| Booking Type | LDR Commission | Other Share | Included in LDR Commission Income? |
|---|---:|---:|---|
| **Direct Office Booking** | **10%** | None | Yes (`10%`) |
| **Agent Booking** | **5%** | Agent receives **10%** | Yes (`5%` ONLY — Agent `10%` excluded) |
| **Other Office Booking** | **10%** | Other Office receives **90%** | Yes (`10%` ONLY — Other Office `90%` excluded) |

### 1.2 Seven Metrics That MUST Remain Strictly Separate
Every analytics card, chart tooltip, and summary table must label and separate:

| # | Metric | Exact Meaning & Calculation |
|---|---|---|
| 1 | **Gross Ticket Sales** | Total booking value across active bookings (`SUM(Number of Seats × Fare per Seat)`). |
| 2 | **LDR Commission Income** | Agency commission ONLY: `10% Direct Office + 5% Agent Office Share + 10% Other Office Share`. |
| 3 | **Agent Commission** | `10%` share earned by Travel Agents on Agent Bookings *(NOT LDR income)*. |
| 4 | **Other Office Share** | `90%` share payable to external Other Offices on Other Office Bookings *(NOT LDR income, NOT Bus Owner payable)*. |
| 5 | **Owner Payable** | Bus Owner entitlement on LDR buses (`Gross Fare - Applicable Commission - Actual Bus Supplies`). *(LDR Commission is NEVER described as owner profit.)* |
| 6 | **Office Expenses** | Total monthly operational agency expenses (`Office Rent`, `Electricity`, `Tea / Pantry`, `Internet / Phone`, `Stationery`, `Inventory`, `Cleaning Materials`, `Other Office Expenses`) by `Expense Date`. |
| 7 | **Net Office Income** | **`LDR Commission Income - Office Expenses`** (confirmed agency net profit formula). |

---

## 2. Date Comparison Experience (**PROPOSED**)

### 2.1 Supported Comparison Modes
1. **This Week vs Last Week** (7-day rolling or Monday–Sunday aligned — selector clearly shows exact date windows)
2. **This Month vs Last Month** (Month-to-date vs prior month same-span, or full completed months)
3. **Custom Date Range Comparison** (Primary Range `From–To` vs Comparison Range `From–To`)

### 2.2 Growth / Decline Display Rules
- Every comparison KPI shows:
  - **Current Period Value** (`tabular-nums`, e.g., `₹35,000`)
  - **Previous Period Value** (muted subtitle, e.g., `vs ₹29,500`)
  - **Delta Amount & Percentage Badge:** e.g., `▲ +18.6% (+₹5,500)` in green (`#15803D`) for favorable growth (or red `#B91C1C` when Office Expenses rise disproportionately / income drops).
  - If previous period value is `₹0`, display `N/A (no prior baseline)` instead of dividing by zero.

---

## 3. Analytics Sections & Visualizations

### A. Net Office Income & Commission Trend (Top Section)
- **Line Chart:** Daily/weekly comparison overlay (Current Period solid gold/navy line vs Previous Period dashed slate line) for **Gross Ticket Sales** and **LDR Commission Income**.
- **Summary Strip:** `LDR Commission Income` − `Office Expenses` = **`Net Office Income`** (showing Direct `10%`, Agent `5%`, and Other Office `10%` contribution pills).

### B. Route Performance Section
- **Columns / Metrics:** Directional Route Name (e.g., `Jodhpur – Jaipur` vs `Jaipur – Jodhpur`), Total Bookings, Tickets/Seats Sold, Gross Ticket Sales, **LDR Commission Earned**, `%` Contribution, and Period-over-Period Growth.
- **Visuals:** Horizontal Bar Chart ranking **Best-Performing Routes by LDR Commission Earned** + sortable comparison table.

### C. Bus Performance Section
- **Columns / Metrics:** **Bus Number** (primary key), Owner Name, Active Bookings Count, Tickets/Seats Sold, Gross Ticket Sales, **LDR Commission Earned**, and Period Trend.
- **Visuals:** Horizontal Bar Chart ranking **Best-Performing Buses by LDR Commission Earned** + bus-wise trend sparkline/table.
- *(Strict rule: Column headers and tooltips explicitly state `LDR Commission Earned`, never `Owner Profit`.)*

### D. Agent Performance Section
- **Columns / Metrics:** Agent Name, Agent Bookings Count, Tickets/Seats Sold, Gross Ticket Sales, **LDR Commission Earned (5% share)**, and **Agent Commission (10% share)** displayed in clearly separate columns.
- **Visuals:** Stacked/Grouped Bar Chart comparing `LDR Share (5%)` vs `Agent Share (10%)` per Agent + ranking table.
- *(Strict rule: Agent `10%` is never added into LDR Commission Income.)*

### E. Office Expenses & Booking Mix (Bottom Row)
- **Donut Chart 1:** Booking Type Distribution (`Direct Office` vs `Agent` vs `Other Office`).
- **Donut Chart 2:** Office Expense Distribution by Category.
