# Reporting & Analytics Requirements

**Primary Grouping Requirement:** All core operational and financial reports **must support Bus-Number-based grouping**, while preserving Route Name as classification/filter metadata (**APPROVED**).

---

## 1. Required Report Suites (**APPROVED**)

### 1.1 Booking Reports
- **Bus-wise booking report** (primary operational view)
- Date-wise booking report
- Route-wise booking report (using historical route snapshots)
- Booking source report (`Direct Customer` vs `Travel Agent`)

### 1.2 Collection Reports
- Office Cash collection
- Office UPI collection (with provider breakdown where recorded)
- Other office collections (Bank Transfer, Card, Other)
- Direct owner collections (by bus/owner)
- Total customer collection (`Office + Direct Owner`)
- Customer outstanding balances

### 1.3 Commission Reports
- Agency commission earned (Direct `10%` + Agent-booking agency share `5%`, or configured rate)
- Travel Agent commission payable/earned (`10%` default)
- Bus-wise commission report
- Owner-wise commission report

### 1.4 Owner Reports
- Bus-wise owner payable summary
- **Weekly Voucher** (grouped by Bus Number)
- **Monthly Voucher** (grouped by Bus Number)
- Owner settlement history
- Remaining owner payable balance (and Agency Commission Receivable where applicable)

### 1.5 Supply Reports
- Daily Bedsheet issue log
- Daily Water Bottle issue log
- Bus-wise supply consumption summary
- Weekly supply deductions (by Bus Number)
- Monthly supply deductions (by Bus Number)
- Total supply amount by period and item

## 2. Management Dashboard KPIs (**PROPOSED**)

The future private management dashboard (`/admin/dashboard`, `/staff/dashboard`, `/accounts/dashboard` as designed in Phase 1+) may display date-range-filtered KPIs:
- Total bookings
- Gross ticket sales
- Total customer collections (Office vs Direct Owner)
- Outstanding customer payments
- Agency commission earned
- Owner payable
- Supply deductions (Bedsheet + Water Bottle)
- Pending owner settlements

*(All financial figures displayed must come from real database records — never placeholder/dummy business totals.)*
