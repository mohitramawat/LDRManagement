# Technical & Financial Safety Rules

**Status:** **APPROVED** (Database column types, constraints, and migration definitions deferred to Part 0.3)

---

## 1. Financial & Data Integrity Principles (**APPROVED**)

1. **Historical Transaction Snapshots:** Bookings, supply records, and finalized vouchers must store point-in-time Bus Number, Route, Owner, Commission rate/amount, and Supply rate/amount snapshots so later master-data edits never corrupt history.
2. **No Silent Deletion of Financial History vs Booking Cancellation Policy:** Customer payments on active/finalized bookings (after finalization, reversible only via voucher reopen + contra reversal & replacement per `DEC-P02`, `DEC-P06`), commissions, and finalized vouchers (`DEC-SP04`) are protected against silent mutation. Cancelled bookings are permanently deleted (with linked payments on Direct/Agent bookings per `DEC-B05`) only by **Admin** after reopening any finalized voucher, leaving a non-financial deletion activity record (`DEC-B05-log`: actor, timestamp, booking reference — no financial/payment data).
3. **No Double-Counting of Payments:** Office collections and Direct Owner receipts must be cleanly separated in accounting totals while combined only for total customer paid / customer outstanding.
4. **No Duplicate Supply Deductions:** Enforced both at daily issue entry (`1 Bedsheet + 1 Water Bottle per bus per day`) and at voucher aggregation (a supply record cannot be deducted on multiple vouchers).
5. **Atomic Database Transactions:** All multi-step financial writes (booking + initial payment + commission snapshot, voucher generation + supply linking, owner settlement recording, payment reversals) must execute inside database transactions so partial failures roll back cleanly.
6. **Traceable Corrections & Audit Scope:** Post-finalization payment corrections require voucher reopen plus traceable reversal and replacement records keeping the original payment reference (`DEC-P06`). Permanent booking deletion records a non-financial activity log (`DEC-B05-log`). Daily bus supply edits (`DEC-SP01`–`DEC-SP03`) and office expense edits (`DEC-E02`) are Admin-only without a separate before/after correction log table.
7. **Exact Monetary Precision:** All monetary amounts and percentages must use exact decimal arithmetic (never binary floating-point types).
8. **Single-Admin Initial Access & Role Foundation:** All private endpoints enforce Laravel Fortify authentication. The initial release operates with one **Admin** account holding full access (`DEC-U01`), while Spatie Laravel Permission foundations (`Admin`, `Booking Staff`, `Accounts Staff`) remain ready for future expansion (`DEC-U02`).
9. **Date-Range-Aware Reporting:** All financial and operational reports must evaluate transactions within explicit period boundaries using historical snapshots.
10. **Bus-Number-Based Grouping:** Financial settlements, supply deductions, and vouchers must always anchor to **Bus Number** as the primary reporting key.
11. **Negative Payable Anomaly Flagging:** If exceptional supply charges exceed net owner payable for a period, the system must flag the voucher/record for review instead of silently generating a negative payable.
12. **Owner PDF Confidentiality:** Owner-facing Voucher PDFs must strictly exclude LDR Office commission percentages, amounts, and internal profit figures.
13. **Ledger Isolation:** Other Office Bookings (`90%` Other Office Ledger) and Bus Owner Ledgers (`Direct Office` / `Agent` bookings on LDR buses) must remain strictly isolated.
14. **Voucher Reopening Payment Preservation:** Reopening a finalized voucher must never lose or duplicate previously recorded payments.
15. **Cancellation Hard-Delete & Finalized Voucher Guard (`DEC-B05`, `DEC-B05-log`, `DEC-O01` Resolved):** Bookings inside a Finalized Owner Voucher require **Admin** to reopen the voucher first before permanent deletion proceeds; Direct/Agent booking deletion permanently removes linked payments while retaining only a non-financial activity log (`DEC-B05-log`), whereas Other Office deletion after payment preserves the payment record as isolated credit in that Other Office Ledger (`DEC-O01`).
