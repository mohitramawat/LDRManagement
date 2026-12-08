# Database Architecture Strategy — Part 0.3.1

---

## 1. Inspected Platform & Current Database Baseline

Verified against existing project configuration and Part 0.1.2 MySQL audit (no modifications made):
- **RDBMS:** MySQL `9.1.0` (`127.0.0.1:3308` via `config/database.php`), `utf8mb4` / `utf8mb4_unicode_ci`, `'strict' => true`, `'engine' => 'InnoDB'`.
- **Existing Migrated Foundation (`16` tables in `ldr_travels`):**
  - Auth & Session: `users`, `password_reset_tokens`, `sessions`, `passkeys` (Fortify scaffold, OTP disabled, public signup disabled).
  - Roles & Permissions: Spatie Laravel Permission (`roles` seeded with `Admin`, `Booking Staff`, `Accounts Staff`; `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`).
  - Framework & Legacy Hold: `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations`, plus unused legacy `email_otps` table (explicitly retained on safety hold pending user cleanup approval).
- **Initial Runtime Access:** One `Admin` user (`User` model with `HasRoles`) holds full access (`DEC-U01`).

---

## 2. Recommended Architecture & Design Philosophy

The recommended architecture for **LDR-TMS** is a **Normalized Relational Transactional Core Paired with Immutable Historical Snapshots and Strict Double-Ledger Isolation** inside a single `InnoDB` MySQL database:

1. **Normalized Master Core:** Master records (`Bus`, `Owner`, `Route`, `Agent`, `Other Office`) live once in canonical reference entities linked by stable surrogate primary keys (`BIGINT UNSIGNED`), eliminating redundant updates and preserving relational integrity.
2. **Event-Time Immutable Snapshots:** Financial and operational event records (`Booking`, `Daily Bus Supplies`, `Owner Voucher`, `Customer Payment` reversals) capture point-in-time textual labels, ownership links, commission rules, and unit rates at creation/finalization time. Later master edits never corrupt historical accounts (`DEC-R02`, `DEC-R03`, `DEC-SP04`).
3. **Separated Accounting Ledgers:** Customer receivables, `Bus Owner` settlements (`Direct Office` & `Agent`), `Other Office` settlements (`90%` share), `Customer Credit`, and `LDR Monthly Net Income` operate in distinct entity boundaries rather than overloaded polymorphic "Catch-All" money tables.
4. **Snapshot Freeze vs Live Ledger Separation:** Per **`DEC-SP04` (Option A)**, live Owner Ledger calculations dynamically read active bookings, direct receipts, owner payouts, and current supplies, while **Finalized Owner Vouchers** store a frozen point-in-time snapshot until **Admin** explicitly reopens them.
5. **Conservative Scope Discipline:** Only entities required by approved Part 0.2.3 business rules are designed for the initial release. Speculative tables explicitly deferred or excluded (`Customer Master`, `Bus Ownership History`, `Custom Commission Precedence Engine`, `Multi-Booking Payment Pivot`, `Before/After Supply Edit Log`, `Other Office Voucher`, `Multi-Bus Consolidated Voucher`, `Staff Lifecycle UI`) are **not** built initially.

---

## 3. Conceptual Entity Boundaries (`19` Entities + Customer Credit)

The conceptual boundary map below groups the business entities without pre-locking physical table/column names (final schema naming is deferred to subsequent Part 0.3 deliverables):

### 3.1 Identity, Governance & Activity Boundary
| Conceptual Entity | Responsibility & Ownership Boundary | Key Relationships & Rules |
|---|---|---|
| **Admin / User** | Existing Laravel `users` + Spatie `roles` (`Admin` active initially; `Booking Staff` / `Accounts Staff` roles dormant per `DEC-U01`, `DEC-U02`). | Records `actor / created_by` attribution on bookings, payments, vouchers, supplies, and expenses for seamless future multi-user auditing. |
| **Audit / Activity Records** | Minimal operational safety records: specifically **`DEC-B05-log` Non-Financial Booking Deletion Activity Record** (`who deleted`, `when`, `booking reference`) plus payment reversal/replacement traceability links (`DEC-P06`). | Strictly **non-financial** on booking deletions (never retains deleted fare/payment figures). **No separate before/after supply correction history table** required initially (`DEC-SP03`). |

### 3.2 Operational Master Data Boundary
| Conceptual Entity | Responsibility & Ownership Boundary | Key Relationships & Rules |
|---|---|---|
| **Owner** | Bus Owner master profile (name, contact info, active status). Can own `1..N` buses. | Current association only via `Bus`; historical financial attribution preserved via snapshots on operational entities (`DEC-R02`). Zero opening balance at go-live (`DEC-S03`). |
| **Bus** | Central physical vehicle registry anchored by **`Bus Number`** (primary operational/financial reporting reference) with stable internal surrogate `ID` and link to current **Owner**. | No permanently fixed route (`DEC-R01`). Admin can edit `Bus Number` (`DEC-R03`) or reassign `Owner` (`DEC-R02`) safely because internal FK IDs do not shift and historical transactions keep text/ID snapshots. |
| **Route** | Directional corridor definitions (`Origin – Destination`). Opposite directions are distinct Route records (`Jodhpur – Jaipur` vs `Jaipur – Jodhpur`). | Active/inactive status; referenced independently per Booking alongside Bus. |
| **Agent** | External Travel Agent master (name, contact, status). Quick-addable during booking entry. | Linked only to `Agent Booking` type. Standard `10% Agent + 5% LDR` applies initially; future custom rates dormant (`DEC-C01`). |
| **Other Office** | External partner travel office master (e.g., `Jain Travels`; name, contact, status, notes). | Linked strictly to `Other Office Booking` (`10% LDR + 90% Other Office`) and **Other Office Ledger / Payments**. Zero relationship to Bus Owner Ledger. |

### 3.3 Booking, Seat & Customer Boundary
| Conceptual Entity | Responsibility & Ownership Boundary | Key Relationships & Rules |
|---|---|---|
| **Booking** | Central commercial event for `Direct Office`, `Agent`, or `Other Office`. Independently references **Bus**, **Route**, optional **Agent** or **Other Office**, `Travel Date`, multi-seat aggregate counts/fares, and snapshots (`Bus Number`, `Owner`, `Route`, `Booking Type`, commission rates/amounts). | Admin-only edit and **permanent deletion** (`DEC-B04`–`DEC-B06`), gated behind Finalized Voucher reopen protection. Separate rebooking creates a wholly independent Booking row. |
| **Booking Seats** | Dedicated per-seat records under a parent `Booking` (`1..N` seats per booking) storing individual **`Seat Number`** alongside booking context needed to enforce uniqueness. | Conceptually separated from `Booking` (rather than comma-separated text alone) so **`Bus + Travel Date + Route + Seat Number`** uniqueness (`DEC-B01`) can be enforced deterministically by MySQL. *(No visual seat map required initially.)* |
| **Customer Details** | Inline passenger contact attributes on **Booking**: mandatory **`Customer Name`** and **`Mobile Number`** (optional additional demographic metadata not mandatory per `DEC-B03`). | **Not** a separate reusable `customers` master table initially (`DEC-B02`). Repeated travelers hold independent booking records. |
| **Commission Records** | Snapshotted commission calculation per Booking: LDR `%` & `₹`, Agent `%` & `₹` (where Agent booking), Other Office `%` & `₹` (where Other Office booking), computed strictly on `Total Booking Fare = Number of Seats × Fare per Seat`. | Can reside atomically on Booking snapshot or 1:1 financial snapshot child — never recomputed dynamically from mutable master tables after booking creation (`DEC-C01`, `DEC-C02`). |

### 3.4 Customer Collections, Credits & Accounting Ledgers Boundary
| Conceptual Entity | Responsibility & Ownership Boundary | Key Relationships & Rules |
|---|---|---|
| **Booking Payments** *(Customer Payments)* | Separate installment payment events (`Cash`, `UPI` + provider metadata, `Bank Transfer`, `Card`, `Other`) explicitly tagged by channel (`Office / Agency` vs `Direct Owner / Driver`). | Strictly **`1 Payment -> 1 Booking`** (`DEC-P04`); **`1 Booking -> 0..N Payments`**. Direct edits allowed before voucher finalization; post-finalization requires voucher reopen + traceable contra reversal & replacement entry keeping original reference (`DEC-P02`, `DEC-P06`). |
| **Unallocated Customer Credit** *(Derived from Excess Payment `DEC-P05`)* | Distinct record/ledger line created **only after Admin confirmation** when customer payment exceeds `Remaining Outstanding`. | Stored separately from allocated Booking Payments so Booking Paid never exceeds Total Fare and credit never auto-applies to another booking (`DEC-P05`). |
| **Owner Ledger** *(Accounting Projection / Aggregate Boundary)* | Real-time Bus-Number-wise and Owner-wise running payable statement combining `Direct` & `Agent` booking net entitlements, `Direct Owner` receipts, `Daily Bus Supplies`, and `Owner Payments`. | Strictly scoped to LDR-managed buses (`Direct` + `Agent` bookings). Excludes `Other Office` completely. Starts at `₹0` (`DEC-S03`); shows prior unpaid voucher balances separately (`DEC-S04`). Immediately reflects supply edits (`DEC-SP04`). |
| **Owner Voucher** | Sequential per-bus settlement statement for `Last 7 Days`, `Last 10 Days`, `One Month`, or `Custom Date Range` (`Draft / Pending`, `Finalized`, `Reopened`, `Settled / Not Settled`). | Single `Bus Number` per voucher initially (`DEC-V01`). Enforces exact `(Bus, Start Date, End Date)` duplicate indicator (`DEC-V02`). Once **`Finalized`**, freezes financial/supply/trip/seat snapshots (`DEC-SP04` Option A). Reopenable by **Admin only** without losing/duplicating prior payouts (`DEC-S05`). External PDF omits LDR commission/profit. |
| **Owner Payments** | Independent payouts made by LDR Office to a Bus Owner (for a Bus / Owner, optionally associated with a Voucher period), allowed before voucher period ends without creating a voucher (`DEC-S01`, `DEC-S02`). | Listed with exact dates and amounts on vouchers. Separated from Customer Payments and survives voucher reopening cleanly. |
| **Other Office Ledger** *(Accounting Projection + Balance State)* | Per-Other-Office isolated ledger tracking `90%` share of `Other Office Bookings`, `Paid Amount`, `Remaining Balance`, isolated **Credit Balance** from cancelled/deleted bookings (`DEC-O01`), and `Settled / Cleared` toggle. | No Voucher/PDF module in initial release. Completely isolated from Bus Owner Ledger. |
| **Other Office Payments** | Independent settlement payouts to external travel offices (`Date`, `Amount`, `Mode`, `Reference`, `Notes`) without approval workflow (`DEC-S01`, `DEC-S02`). | **Retained even if an underlying Other Office booking is permanently deleted (`DEC-O01`)**, so recalculated overpayment surfaces cleanly as credit for that same office. |

### 3.5 Operations & Agency Expense Boundary
| Conceptual Entity | Responsibility & Ownership Boundary | Key Relationships & Rules |
|---|---|---|
| **Daily Bus Supplies** | Daily per-bus issue entries for `Bedsheet Set` (`₹400`, max `1`/bus/day) and `Water Bottle Kit` (`₹150`, max `1`/bus/day), snapshotting applied rate at issue date. | Links to central `Bus` master by `ID` (preserving `Bus Number` & current `Owner` context). Prevents duplicate `(Date, Bus, Item)`. Admin can edit/delete anytime (`DEC-SP01`–`DEC-SP03`) without mutating finalized vouchers (`DEC-SP04`). |
| **Office Expenses** | Agency operational expense entries (`Expense Date`, `8` approved categories, `Description`, `Amount`, `Mode`, `Paid To`, optional Receipt/Bill attachment, `Notes`). | `Expense Date` governs reporting month (`DEC-E01`, `DEC-E02`). Editable/deletable by Admin; feeds `Net Office Income = LDR Commission Income - Monthly Office Expenses`. |

---

## 4. Database Responsibilities vs Application Service Responsibilities

| Layer | Assigned Responsibilities |
|---|---|
| **MySQL 9.1 (`InnoDB`) Responsibility** | Primary key identity (`id`), foreign key integrity, hard uniqueness invariants (`Seat` uniqueness on active bookings, `(Date, Bus, Supply Item)`, active `Bus Number` / `Route Name`), `DECIMAL` precision storage, atomic multi-write ACID transactions (`DB::transaction`), row locking (`FOR UPDATE`) during voucher finalization or deletion checks, fast date/bus/owner/office composite index scans. |
| **Laravel Application / Domain Service Responsibility** | Commission percentage calculation (`Total Fare × Rate`), multi-seat aggregate verification (`Seats × Fare/Seat = Total Fare`), sequential period `"already exists"` guidance (`DEC-V02`), Finalized Voucher reopen-before-delete / reopen-before-reverse guards (`DEC-B05`, `DEC-P06`), Admin excess-payment confirmation flow (`DEC-P05`), Confidential Owner PDF DTO projection (omitting LDR commissions), `DEC-V03` distinct `(Bus + Travel Date + Route)` trip count formatting, and negative payable warning flags. |
