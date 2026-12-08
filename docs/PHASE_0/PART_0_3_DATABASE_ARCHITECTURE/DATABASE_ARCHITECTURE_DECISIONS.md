# Database Architecture Decisions — Part 0.3.1

Classifies every architectural decision cleanly:
- **`CONFIRMED STRATEGY`** — Directly required by locked Part 0.2.3 business rules.
- **`ARCHITECTURAL RECOMMENDATION`** — Technical database engineering choice implementing approved business rules cleanly in MySQL `9.1.0`.
- **`PENDING APPROVAL`** — Requires confirmation before final schema lock / cleanup.
- **`FUTURE SCOPE`** — Explicitly deferred enhancements (not implemented initially).

---

## 1. Architecture Decision Records (`ADR-DB-01` – `ADR-DB-16`)

| ADR ID | Decision Summary | Reasoning | Related Business Decision(s) | Classification |
|---|---|---|---|---|
| **`ADR-DB-01`** | Use **`InnoDB`** storage engine, `utf8mb4_unicode_ci`, `strict` SQL mode, and `BIGINT UNSIGNED` surrogate primary keys across all new tables. | Supports ACID transactions, FK enforcement, row locks, and prevents `Bus Number` (`DEC-R03`) or `Owner` edits from breaking FKs. | `DEC-R02`, `DEC-R03` | **`CONFIRMED STRATEGY`** |
| **`ADR-DB-02`** | Represent **Booking Seats** as dedicated child rows under `Booking` rather than only a comma-separated string column. | Enables deterministic MySQL `UNIQUE (bus_id, travel_date, route_id, seat_number)` enforcement (`DEC-B01`) and multi-seat validation without fragile CSV parsing in SQL. | `DEC-B01`, multi-seat `Book` rules | **`ARCHITECTURAL RECOMMENDATION`** |
| **`ADR-DB-03`** | Store `Customer Name` and `Mobile Number` inline on **Booking**; do **not** create a `customers` master table initially. | Directly follows `DEC-B02` and `DEC-B03` without adding unrequested master maintenance. | `DEC-B02`, `DEC-B03` | **`CONFIRMED STRATEGY`** |
| **`ADR-DB-04`** | Snapshot **`Bus Number`**, **`Owner ID/Name`**, **`Route Name`**, and **Commission `%` & `₹`** directly on every Booking at creation time. | Guarantees `Bus Number` edits (`DEC-R03`), Ownership transfers (`DEC-R02`), and future commission updates never alter historical records. Eliminates separate Bus Ownership History table. | `DEC-R01`, `DEC-R02`, `DEC-R03`, `DEC-C01` | **`CONFIRMED STRATEGY`** |
| **`ADR-DB-05`** | Enforce **`1 Booking Payment -> 1 Booking`** direct FK (`no multi-booking allocation pivot` initially) while allowing `0..N` installment payments per booking. | Directly matches `DEC-P04` and simplifies payment reconciliation, deletions, and outstanding math. | `DEC-P04` | **`CONFIRMED STRATEGY`** |
| **`ADR-DB-06`** | Model excess customer payment (`amount > remaining_outstanding`) in a **separate Unallocated Customer Credit entity** gated by Admin confirmation. | Prevents `Booking Paid > Total Fare` anomalies and keeps allocated payments separate from unallocated Customer Credit (`DEC-P05`). | `DEC-P05` | **`CONFIRMED STRATEGY`** |
| **`ADR-DB-07`** | Implement **Physical Hard Deletion** on cancelled bookings (deleting `Booking`, `Booking Seats`, and linked Direct/Agent `Booking Payments`) + **Non-Financial Deletion Activity Record (`DEC-B05-log`)**. | Honors permanent deletion (`DEC-B04`–`DEC-B06`), frees seat uniqueness slots immediately, and strictly avoids retaining deleted financial figures in `DEC-B05-log`. | `DEC-B04`, `DEC-B05`, `DEC-B05-log`, `DEC-B06`, `DEC-P01` | **`CONFIRMED STRATEGY`** |
| **`ADR-DB-08`** | Enforce an explicit **Reopen-Before-Delete & Reopen-Before-Post-Finalization-Payment-Correction** transaction guard against `Finalized` Owner Vouchers. | Prevents silent drift between finalized PDFs and live bookings/payments; supports contra **reversal + replacement entries** keeping original payment reference (`DEC-P02`, `DEC-P06`). | `DEC-B05`, `DEC-P02`, `DEC-P03`, `DEC-P06` | **`CONFIRMED STRATEGY`** |
| **`ADR-DB-09`** | Maintain **strictly separate settlement entities & ledgers** for **Bus Owners** (`Direct` + `Agent`) vs **Other Offices** (`Other Office` `90%` share). | Enforces accounting isolation (`DEC-O01`), supports Other Office **deletion overpayment credit** by preserving `Other Office Payments` per office, and prevents cross-ledger transfers. | `DEC-O01`, `DEC-S01`, `DEC-S02` | **`CONFIRMED STRATEGY`** |
| **`ADR-DB-10`** | Enforce **`(issue_date, bus_id, supply_item)` unique constraint** on Daily Bus Supplies, snapshotting unit rate (`₹400` / `₹150`), with Admin edit/delete allowed anytime and no separate supply diff-history table. | Matches daily 1/bus/day caps, historical rate protection, and `DEC-SP01`–`DEC-SP03` without unnecessary audit table bloat. | `DEC-SP01`, `DEC-SP02`, `DEC-SP03` | **`CONFIRMED STRATEGY`** |
| **`ADR-DB-11`** | Store **frozen itemized & summary snapshot data on `Finalized` Owner Vouchers** (`DEC-SP04` Option A) separate from live Owner Ledger queries. | Ensures later supply edits update current Owner Ledger immediately without silently recalculating existing Finalized Vouchers unless Admin explicitly reopens them. Preserves prior `Owner Payments` without duplication. | `DEC-SP04`, `DEC-S05` | **`CONFIRMED STRATEGY`** |
| **`ADR-DB-12`** | Enforce duplicate prevention on exact **`(bus_id, period_start_date, period_end_date)`** for sequential vouchers (`DEC-V02`), while surfacing an architectural warning if custom ranges overlap already-vouchered supply/booking dates. | Complies with `DEC-V02` ("no complex overlap locking initially") while mitigating accidental double-deduction risk during manual custom-range entry. | `DEC-V02`, `DEC-V01` | **`ARCHITECTURAL RECOMMENDATION`** |
| **`ADR-DB-13`** | Represent all money (`₹`) and percentages (`%`) with fixed-point **`DECIMAL`** types and anchor operational/reporting dates in **`DATE`** columns separate from `TIMESTAMP` audit columns. | Prevents floating-point rounding discrepancies and timezone month-boundary bugs on monthly Expenses (`DEC-E02`) or Voucher periods. | `DEC-E02`, Financial Safety Rules | **`ARCHITECTURAL RECOMMENDATION`** |
| **`ADR-DB-14`** | Retain existing **Fortify + Spatie Permission tables** (`users`, `roles`, `permissions`, etc.) untouched with single-Admin active access, without building staff lifecycle schema/UI yet. | Satisfies `DEC-U01` initial scope while preserving seamless upgrade path when `DEC-U02` / `DEC-U03` are later activated. | `DEC-U01`, `DEC-U02`, `DEC-U03` | **`CONFIRMED STRATEGY`** |
| **`ADR-DB-15`** | Exclude **`Custom Commission Precedence Calculations`**, **`Multiple-Bus Consolidated Vouchers`**, and **`Other Office Voucher/PDF`** from initial tables; retain nullable readiness only where natural (e.g., future custom rate readiness without active override math). | Strictly honors `DEC-C01` and `DEC-V01` **Future Enhancement** boundaries without inventing active override rules. | `DEC-C01`, `DEC-V01` | **`FUTURE SCOPE`** |
| **`ADR-DB-16`** | Retain existing **`email_otps`** table and its `migrations` row untouched (`PDR-02` Business-Owner final confirmation — do not delete, clean up, or modify it). | Honors Part 0.1 baseline & Business-Owner final decision. | `PDR-02` Final Confirmation | **`CONFIRMED — RETAIN UNTOUCHED`** |

---

## 2. Observations & Open Questions *(Reported — Not Resolved Unilaterally)*

1. **Optional Passenger Demographics (`DEC-B03` Follow-Up Observation):**
   - Part 0.2.3 confirms `Customer Name` and `Mobile Number` are mandatory and other demographic fields are optional/not mandatory in the initial release.
   - *Schema Question for Part 0.3.2:* Should optional nullable columns such as `customer_notes` / `boarding_point` be included on `Booking` for operator convenience, or strictly minimal fields (`Customer Name`, `Mobile Number`, optional `notes`)? *(Marked **`PENDING APPROVAL`** cleanly for Part 0.3.2 field list sign-off.)*
2. **Payment Reversal Storage Shape (`DEC-P02`, `DEC-P06` Implementation Choice):**
   - Part 0.2.3 requires supporting direct payment edits pre-finalization and traceable **contra reversal + replacement entries** post-finalization preserving the original payment reference.
   - *Engineering Decision for Part 0.3.2:* Confirm exact self-referencing columns (`parent_payment_id` / `reversed_payment_id`, `entry_type`: `payment | reversal | replacement`, `correction_reason`) during schema design.
3. **Custom Overlap Warning vs Pure Manual Check (`DEC-V02` Observation):**
   - `DEC-V02` excludes complex overlapping-period locking initially while noting exceptional adjustments are manually reviewed. Database-level overlap locking will **not** be built; a lightweight advisory overlap indicator (`ADR-DB-12`) is recommended so Admin cannot double-deduct a supply unknowingly.
4. **Legacy `email_otps` Table (`ADR-DB-16` / `PDR-02`):**
   - Confirmed present (`0` rows) in `ldr_travels` (`MySQL 9.1.0`). Business Owner explicitly confirmed **retaining the existing `email_otps` table and its migration untouched** (do not delete, clean up, or modify it). *(Note on item #1 above: per `PDR-06` final decision, `passenger_notes` is explicitly excluded from schema and application.)*
5. **Deferred Business Scope (`FUTURE SCOPE` — Do Not Build Initially):**
   - `DEC-U02` (Staff account provisioning & soft deactivation lifecycle) & `DEC-U03` (Admin-initiated staff password reset UX).
   - `DEC-V01` (Multiple-Bus Consolidated Owner Voucher).
   - `DEC-C01` (Active custom commission override calculation engine & precedence rules).
   - Other Office Voucher/PDF generation & online customer self-booking.
