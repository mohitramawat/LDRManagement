# Reporting & Analytics Requirements

**Primary Grouping Requirement:** All core operational and financial reports **must support Bus-Number-based grouping**, while preserving Route Name as classification/filter metadata (**APPROVED**).

---

## 1. Required Report Suites (**APPROVED**)

### 1.1 Booking Reports
- **Bus-wise booking report** (primary operational view)
- Date-wise booking report
- Route-wise booking report (using historical route snapshots)
- Booking source report (`Direct Office` vs `Agent` vs `Other Office`)

### 1.2 Collection Reports
- Office Cash collection
- Office UPI collection (with provider breakdown where recorded)
- Other office collections (Bank Transfer, Card, Other)
- Direct owner collections (by bus/owner)
- Total customer collection (`Office + Direct Owner`)
- Customer outstanding balances

### 1.3 Commission & Office Income Reports
- Agency (LDR Office) commission earned (`10%` Direct Office + `5%` Agent-booking Office share + `10%` Other Office share — excluding Agent `10%` and Other Office `90%`)
- Travel Agent commission payable/earned (`10%` default)
- Bus-wise commission report
- Owner-wise commission report

### 1.4 Owner Reports
- Bus-wise & Owner-wise payable summary (with flexible `Last 7 Days`, `Last 10 Days`, `One Month`, `Custom Date Range` filters)
- Owner Ledger & **Bus-Number-Wise Vouchers** (generated separately per Bus Number; internal view vs confidential Owner PDF; sequential period check)
- Owner settlement history (including pre-voucher partial payments with dates & amounts)
- Remaining owner payable balance (and Agency Commission Receivable where applicable)

### 1.5 Other Office & Office Expense Reports (**APPROVED** — Added in Part 0.2.1)
- **Other Office Ledger** (office-wise & date-wise filters, Total Payable `90%`, Paid Amount, Remaining Balance, isolated deletion overpayment credit balance per `DEC-O01`, `Settled / Cleared` status & settlement toggle — *no Voucher/PDF module initially*)
- **Monthly Office Expense Reports** (by Expense Date month and category)
- **Monthly Net Office Income Report** (`Total Office Commission Income - Monthly Office Expenses`)

### 1.6 Supply Reports
- Daily Bedsheet issue log
- Daily Water Bottle issue log
- Bus-wise supply consumption summary
- Weekly supply deductions (by Bus Number)
- Monthly supply deductions (by Bus Number)
- Total supply amount by period and item

## 2. Management Dashboard KPIs (**PROPOSED**)

The initial private management dashboard (single **Admin** dashboard at `/dashboard`, with staff/accounts dashboards deferred until future multi-user activation per `DEC-U01`) displays date-range-filtered KPIs:
- Total bookings
- Gross ticket sales
- Total customer collections (Office vs Direct Owner)
- Outstanding customer payments
- Agency commission earned
- Owner payable
- Supply deductions (Bedsheet + Water Bottle)
- Pending owner settlements

*(All financial figures displayed must come from real database records — never placeholder/dummy business totals.)*
