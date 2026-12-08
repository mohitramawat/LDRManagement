# Business Overview — Shri L.D. Ramawat Travels (LDR-TMS)

**Status:** **APPROVED** (unless explicitly noted as **PENDING APPROVAL** or **PROPOSED**)

---

## 1. Organization Context

**Shri L.D. Ramawat Travels** operates as a bus ticket booking and travel agency. Rather than necessarily owning all vehicles on its routes, the agency acts as a booking, customer collection, operational coordination, and settlement intermediary for buses operated by external bus owners/operators.

## 2. Core Business Operations (**APPROVED**)

The management system supports the complete operational and accounting lifecycle of the agency:

1. **Master Data Governance:** Managing directional routes, bus vehicles (no permanently fixed route), bus owners, travel agents, and partner other offices.
2. **Offline Booking Management:** Recording customer bookings across three booking types (`Direct Office`, `Agent`, `Other Office`) with separate Route and Bus Number selection and manual seat/ticket entry.
3. **Multi-Channel Payment Tracking:** Capturing split/partial/installment payments across Office collections (`Cash`, `UPI`, `Bank Transfer`, `Card`, `Other`) and Direct Owner collections without double-counting, plus independent Owner partial payouts and Other Office settlements.
4. **Commission & Expense Accounting:** Computing agency/agent/other-office shares on the full ticket fare, tracking monthly Office Expenses, and calculating `Net Office Income`.
5. **Daily Bus Supplies Tracking:** Recording actual daily issues of Bedsheet Sets (₹400) and Water Bottle Kits (₹150) per bus.
6. **Owner Accounting & Settlements:** Determining net owner entitlement (excluding Other Office bookings), deducting actual supply charges, accounting for direct owner receipts and pre-voucher partial payouts, and recording owner settlements.
7. **Bus-Number-Wise Vouchers:** Generating sequential per-bus settlement vouchers (`Last 7 Days`, `Last 10 Days`, `One Month`, `Custom Date Range`) grouped by **Bus Number**, with confidential Owner-facing PDFs *(multi-bus consolidated vouchers & Other Office PDFs are Future Enhancements)*.
8. **Operational & Financial Reporting:** Producing bus-wise, date-wise, route-wise, owner-wise, agent-wise, other-office, expense/net-income, and supply reports.

## 3. Core Business Principle (**APPROVED**)

> **Bus Number is the primary operational and financial reporting reference.**

- **Route Name** remains essential master data for classification, scheduling context, filtering, and route-wise reporting.
- Because a bus may be reassigned across routes over time, **vouchers, owner settlements, supply deductions, and historical financial reports must be grouped and generated primarily by Bus Number**, while preserving the historical route snapshot in effect at the time of each transaction.

## 4. Operational Mode & Evolution (**APPROVED**)

- **Initial Operational Scope:** **Manual / Offline Entry Only** — a single **Admin** account holds full access in the initial release (`DEC-U01`), with Spatie role foundations preserved for future `Booking Staff` / `Accounts Staff` expansion (`DEC-U02` deferred).
- **Future Extension (`OUT OF SCOPE` for initial release):** Online customer self-booking may be introduced in a later phase; the system architecture must not preclude future online booking integration.
