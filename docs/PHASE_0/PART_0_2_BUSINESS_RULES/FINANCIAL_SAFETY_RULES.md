# Technical & Financial Safety Rules

**Status:** **APPROVED** (Database column types, constraints, and migration definitions deferred to Part 0.3)

---

## 1. Financial & Data Integrity Principles (**APPROVED**)

1. **Historical Transaction Snapshots:** Bookings, supply records, and finalized vouchers must store point-in-time Bus Number, Route, Owner, Commission rate/amount, and Supply rate/amount snapshots so later master-data edits never corrupt history.
2. **No Silent Deletion of Financial Records:** Payments, commissions, supply deductions, vouchers, and settlements must never be silently deleted or overwritten. Corrections must be traceable.
3. **No Double-Counting of Payments:** Office collections and Direct Owner receipts must be cleanly separated in accounting totals while combined only for total customer paid / customer outstanding.
4. **No Duplicate Supply Deductions:** Enforced both at daily issue entry (`1 Bedsheet + 1 Water Bottle per bus per day`) and at voucher aggregation (a supply record cannot be deducted on multiple vouchers).
5. **Atomic Database Transactions:** All multi-step financial writes (booking + initial payment + commission snapshot, voucher generation + supply linking, owner settlement recording, payment reversals) must execute inside database transactions so partial failures roll back cleanly.
6. **Traceable Corrections & Audit Trail:** Significant financial mutations, reversals, and administrative overrides must record actor (`user_id`), timestamp, and reason in an audit trail.
7. **Exact Monetary Precision:** All monetary amounts and percentages must use exact decimal arithmetic (never binary floating-point types).
8. **Role-Based Access Control:** All private endpoints must enforce authentication and role/permission middleware (`Admin`, `Booking Staff`, `Accounts Staff`).
9. **Date-Range-Aware Reporting:** All financial and operational reports must evaluate transactions within explicit period boundaries using historical snapshots.
10. **Bus-Number-Based Grouping:** Financial settlements, supply deductions, and vouchers must always anchor to **Bus Number** as the primary reporting key.
11. **Negative Payable Anomaly Flagging:** If exceptional supply charges exceed net owner payable for a period, the system must flag the voucher/record for review instead of silently generating a negative payable.
