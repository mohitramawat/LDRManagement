# Database Design Principles — Part 0.3.1

---

## 1. Engine, Charset & SQL Mode Standards (**CONFIRMED** Platform Baseline)

Already established in `config/database.php` (verified in Part 0.1.2):
- **Storage Engine:** **`InnoDB`** for every business table (required for ACID transactions, row-level locking, and foreign key enforcement).
- **Charset & Collation:** `utf8mb4` / `utf8mb4_unicode_ci`.
- **SQL Strict Mode:** Enabled (`'strict' => true`) — prevents silent truncation, invalid zero dates, or malformed numeric coercion.
- **Time Consistency:** Explicit `DATE` columns for business accounting dates (`travel_date`, `issue_date`, `payment_date`, `expense_date`, `period_start_date`, `period_end_date`) separated from audit `TIMESTAMP` columns (`created_at`, `updated_at`) so timezone shifts never move a booking or expense into the wrong accounting month or sequential voucher period.

---

## 2. Normalization vs Snapshot Strategy

- **3NF for Master & Configuration Entities:** `Owners`, `Buses`, `Routes`, `Agents`, `Other Offices`, and `Expense Categories` follow Third Normal Form so contact details, active statuses, and current assignments live in a single canonical row.
- **Controlled Denormalization via Snapshots for Financial & Event Records:** Once a booking, supply entry, commission split, or finalized voucher occurs, business attributes that may change later (`bus_number`, `owner_id` / `owner_name`, `route_name`, `commission_%` / `commission_₹`, `supply_unit_rate`, and finalized voucher aggregates) are stored as **point-in-time snapshot columns/records**.
- **Rule of Precedence:** Historical financial reports and finalized PDFs **always read transaction snapshots**, whereas new booking/supply creation forms read current Master tables.

---

## 3. Stable Surrogate Internal IDs vs Mutable Business Keys

- **Surrogate Primary Keys (`BIGINT UNSIGNED AUTO_INCREMENT`):** Every entity uses an immutable internal numeric `id` as its primary key and foreign key target. Natural business keys (`Bus Number`, `Route Name`, `Voucher Number`) must **never** serve as foreign key targets.
- **Why This Matters for `DEC-R03` & `DEC-R02`:**
  - **Bus Number Changes (`DEC-R03`):** **Bus Number** is the primary operational and financial reporting label, yet Admin can edit it if a vehicle is re-registered or a typo is corrected. Because child tables link via `bus_id` (and also preserve `bus_number_snapshot`), editing `Bus Number` on Bus Master updates the label for future transactions cleanly while every past booking, supply entry, and voucher retains its historical `bus_number_snapshot` without breaking any FK join.
  - **Ownership Transfers (`DEC-R02`):** A bus has one current `owner_id` on Bus Master. When a bus transfers to a new owner, updating `owner_id` on the Bus Master row preserves the same stable `bus_id`, while historical bookings, supplies, and finalized vouchers keep their snapshotted `owner_id` / `owner_name`—eliminating any need for a separate Bus Ownership History table in the initial release.

---

## 4. Foreign Key & Referential Integrity Principles

1. **Protect Historical Masters from Hard Deletion (`ON DELETE RESTRICT`):** Master records (`Bus`, `Owner`, `Route`, `Agent`, `Other Office`) linked to historical bookings, supplies, payments, or vouchers must use `RESTRICT` (or `inactive` status toggling) rather than `CASCADE` deletion, preventing accidental destruction of ledger history.
2. **Isolate Ledger Foreign Keys:**
   - Bus Owner payouts link to Owner/Bus (and optional Owner Voucher), never to `Other Office`.
   - Other Office payouts link to `Other Office`, independent of individual deleted Booking rows (`DEC-O01`).
   - Booking Payments link to exactly one Booking (`1 payment = 1 booking` per `DEC-P04`) using `RESTRICT` or application-guarded atomic deletion (`DEC-B05`), **never** cascading past a Finalized Voucher guard.
3. **Finalized Voucher Immutability Guard:** Even when underlying booking/supply rows carry FKs, any mutation against records covered by a `Finalized` voucher is blocked at the transaction boundary (`Bookings` & `Payments`) or bypassed safely via frozen voucher snapshot (`Daily Bus Supplies` per `DEC-SP04` Option A).

---

## 5. Historical Snapshot Principles (Where Required & Why)

| Record Type | What Must Be Snapshotted | Why Snapshot Is Mandatory |
|---|---|---|
| **Booking** | `Bus ID` + **`Bus Number`**, `Owner ID` + **`Owner Name`**, `Route ID` + **`Route Name`**, `Booking Type`, `Agent/Other Office Name`, `Seats`, `Fare/Seat`, `Total Fare`, and **Commission `%` & `₹` splits**. | Ensures Bus renumbering (`DEC-R03`), Ownership transfer (`DEC-R02`), Route rewording, or future commission rate changes never rewrite past bookings. |
| **Daily Bus Supplies** | `Bus ID` + **`Bus Number`**, **`Owner ID`**, **`Applied Unit Rate`** (`₹400` or `₹150`), `Quantity (1)`, `Total Amount`. | Future rate revisions cannot retroactively change past daily charges or prior period deductions. |
| **Finalized Owner Voucher (`DEC-SP04` Option A)** | Frozen period totals & itemized snapshot lines (`Gross Fare`, `Net Owner Payable`, `Trip Count`, `Total Seats`, itemized `Bedsheet` & `Water Bottle` quantities/amounts, `Direct Receipts`, itemized `Prior Owner Payments` list, `Final Remaining Payable`). | Guarantees later Admin supply edits/deletions update the **current live Owner Ledger** immediately without altering any already-`Finalized` voucher PDF until Admin explicitly reopens it. |
| **Payment Corrections & Reversals (`DEC-P06`)** | `Original Payment Reference`, `Reversal` contra link + `Replacement` link, `Channel` (`Office` vs `Direct Owner`), `Mode`, `Actor`, `Timestamp`. | Preserves chronological traceability on post-finalization edits after voucher reopening without erasing the original finalized payment reference. |

---

## 6. Financial Data Integrity Principles

1. **Exact Fixed-Point Precision:** Store all monetary amounts (`₹`) and commission percentages (`%`) in `DECIMAL` columns (e.g., `DECIMAL(12,2)` for currency and `DECIMAL(5,2)` for rates) — **never** `FLOAT` or `DOUBLE`.
2. **Authoritative Calculation Storage + Reproducible Inputs:** Store both atomic inputs (`number_of_seats`, `fare_per_seat`, `commission_rate`) and verified results (`total_fare`, `ldr_commission_amount`, `agent_commission_amount`, `other_office_share_amount`) computed server-side inside transactions so queries stay fast and deterministic.
3. **Zero Double-Counting Rule:** Keep `Office / Agency` receipts and `Direct Owner / Driver` receipts distinct on every payment record (`collection_channel`) so SQL aggregations never count `Direct Owner` cash as `Office Collection` while counting both toward `Total Received from Customer`.
4. **Excess Credit Isolation:** Never allow `SUM(allocated_booking_payments)` to silently overflow `Booking.total_fare`; overflow confirmed by Admin (`DEC-P05`) writes a separate `Customer Credit` entry.

---

## 7. Deletion & Data Lifecycle Principles (`DEC-B04`–`DEC-B06`, `DEC-B05-log`, `DEC-O01`)

| Domain Record | Deletion Policy | Integrity & Audit Rule |
|---|---|---|
| **Master Records** (`Bus`, `Owner`, `Route`, `Agent`, `Other Office`) | Deactivate (`status = inactive`) instead of deleting once referenced by transactions. | Protects historical FKs; allows deactivation cleanly. |
| **Cancelled Bookings (`Direct` / `Agent`)** | **Permanent Deletion** by **Admin only** (`DEC-B04`, `DEC-B05`, `DEC-B06`). | Blocked if inside a `Finalized` Owner Voucher (Admin must reopen voucher first). Atomically deletes Booking, its `Booking Seats`, and linked `Booking Payments`, and writes a **non-financial `DEC-B05-log` activity entry** (`deleted_by`, `deleted_at`, `booking_reference` — zero fare/payment data). Seat slots (`Bus+Date+Route+Seat`) are immediately freed for rebooking. |
| **Cancelled Bookings (`Other Office`)** | **Permanent Deletion** by **Admin only** (`DEC-B06`). | Deletes booking & seat rows and writes `DEC-B05-log`, while **Other Office settlement payments remain intact (`DEC-O01`)** so payable recalculates cleanly and any overpayment surfaces as isolated credit in that Other Office Ledger. |
| **Customer Payments** | Pre-finalization: direct Admin edit allowed (`DEC-P02`). Post-finalization: **never silently deleted/edited**. | Must reopen voucher first, then insert contra reversal + replacement entries (`DEC-P06`). *(Linked payments are permanently removed only during authorized permanent Booking deletion on Direct/Agent bookings per `DEC-B05`.)* |
| **Daily Bus Supplies & Office Expenses** | **Admin can edit/delete anytime** (`DEC-SP01`–`DEC-SP03`, `DEC-E02`). | No separate approval workflow or before/after correction log table. Because Finalized Vouchers store snapshots (`DEC-SP04`), deleting/editing a supply updates live Ledger without breaking Finalized Vouchers. |

---

## 8. Transaction Safety & Concurrency Control

Execute all multi-record or invariant-critical mutations inside **`DB::transaction(...)`** with targeted row locks (`lockForUpdate()`):
- **Booking Creation & Multi-Seat Uniqueness:** Validate `(bus_id, travel_date, route_id, seat_number)` inside transaction + rely on database unique index on active seat rows so concurrent booking submissions for the same seat fail safely at commit time instead of double-booking.
- **Booking Permanent Deletion:** Lock Booking + check whether covered by any `Finalized` Owner Voucher -> abort if Finalized -> delete seats, delete linked Direct/Agent customer payments, insert non-financial `DEC-B05-log` entry -> commit atomically.
- **Owner Voucher Finalization / Reopening:** Lock Bus bookings, active supply entries, and period payouts -> snapshot itemized totals into Voucher (`Finalized`) -> reject duplicate `(bus_id, period_start_date, period_end_date)` in normal creation (`DEC-V02`). On Admin `Reopen`, transition status cleanly without re-inserting or duplicating `owner_payments` links.
- **Customer Payment + Excess Credit:** Lock parent Booking row -> calculate `Remaining Outstanding` -> if `amount > remaining`, halt until explicit Admin confirmation -> write Booking Payment (`remaining` portion) and separate Customer Credit (`excess` portion) atomically.

---

## 9. Indexing, Uniqueness & Scalability Strategy

### 9.1 Recommended Key & Unique Constraints (Conceptual)
1. **Seat Uniqueness (`DEC-B01`):** Active per-seat rows must carry a **composite unique constraint on `(bus_id, travel_date, route_id, seat_number)`**. Because cancelled bookings are permanently deleted (releasing the row physically), this database-level unique index enforces `DEC-B01` without soft-delete NULL headaches!
2. **Daily Supply Uniqueness:** Composite unique constraint on **`(issue_date, bus_id, supply_item)`** enforces the hard cap of `1` Bedsheet Set and `1` Water Bottle Kit per bus per day.
3. **Sequential Voucher Range Uniqueness (`DEC-V02`):** Composite unique index on **`(bus_id, period_start_date, period_end_date)`** *(or active voucher key)* prevents recreating the exact same date range through normal workflow while preserving Admin flexibility (since complex arbitrary interval overlap locking is intentionally omitted).
4. **Master Natural Keys:** Unique index on active `Bus Number`, unique index on directional `Route Name` *(or `(origin, destination)`)*.

### 9.2 Composite Query & Reporting Indexes
Design targeted composite B-Tree indexes around real LDR-TMS access paths:
- **Bus-Wise Reporting & Vouchers:** `(bus_id, travel_date)`, `(bus_id, booking_type, travel_date)`
- **Owner Ledger Queries:** `(owner_id_snapshot, travel_date)`, `(owner_id, bus_id, payment_date)` on Owner Payments
- **Other Office Ledger & Filtering:** `(other_office_id, travel_date)` on bookings; `(other_office_id, payment_date)` on Other Office Payments
- **Booking Search & Analytics:** `booking_reference` (unique), `customer_mobile`, `(travel_date, route_id)`, `(booking_type, created_at)`
- **Daily Supplies & Monthly Expenses:** `(bus_id, issue_date)` on supplies; `(expense_date, category)` on Office Expenses
- **Payment Collections:** `(booking_id, payment_date)`, `(collection_channel, payment_date)`
