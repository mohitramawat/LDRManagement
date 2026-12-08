# Business Overview — Shri L.D. Ramawat Travels (LDR-TMS)

**Status:** **APPROVED** (unless explicitly noted as **PENDING APPROVAL** or **PROPOSED**)

---

## 1. Organization Context

**Shri L.D. Ramawat Travels** operates as a bus ticket booking and travel agency. Rather than necessarily owning all vehicles on its routes, the agency acts as a booking, customer collection, operational coordination, and settlement intermediary for buses operated by external bus owners/operators.

## 2. Core Business Operations (**APPROVED**)

The management system supports the complete operational and accounting lifecycle of the agency:

1. **Master Data Governance:** Managing directional routes, bus vehicles, bus owners, and travel agents.
2. **Offline Booking Management:** Recording customer bookings (direct or via travel agents) with manual seat/ticket entry.
3. **Multi-Channel Payment Tracking:** Capturing split/partial/installment payments across Office collections (Cash, UPI, Bank, Card, etc.) and Direct Owner collections without double-counting.
4. **Commission Accounting:** Computing agency and travel agent commissions on the full ticket fare.
5. **Daily Bus Supplies Tracking:** Recording actual daily issues of Bedsheet Sets (₹400) and Water Bottle Kits (₹150) per bus.
6. **Owner Accounting & Settlements:** Determining net owner entitlement, deducting actual supply charges, accounting for direct owner receipts, and recording owner settlement payments.
7. **Bus-Number-Wise Vouchers:** Generating weekly and monthly settlement vouchers grouped primarily by **Bus Number**.
8. **Operational & Financial Reporting:** Producing bus-wise, date-wise, route-wise, owner-wise, agent-wise, and supply reports.

## 3. Core Business Principle (**APPROVED**)

> **Bus Number is the primary operational and financial reporting reference.**

- **Route Name** remains essential master data for classification, scheduling context, filtering, and route-wise reporting.
- Because a bus may be reassigned across routes over time, **vouchers, owner settlements, supply deductions, and historical financial reports must be grouped and generated primarily by Bus Number**, while preserving the historical route snapshot in effect at the time of each transaction.

## 4. Operational Mode & Evolution (**APPROVED**)

- **Initial Operational Scope:** **Offline Booking Only** — authorized internal staff (`Admin`, `Booking Staff`, `Accounts Staff`) enter and manage bookings, payments, supplies, and settlements.
- **Future Extension (`OUT OF SCOPE` for initial release):** Online customer self-booking may be introduced in a later phase; the system architecture must not preclude future online booking integration.
