# Foreign Key & Referential Integrity Policy — Part 0.3.2

All **`39` Foreign Keys** (`38` single-column FKs + `1` 4-column InnoDB composite FK) across the **`18` proposed new tables** and existing **`users`** table enforce `InnoDB` referential integrity against valid `PRIMARY` or `UNIQUE` keys.

> **Core Financial Rule:** Never use unchecked `ON DELETE CASCADE` on financial settlement or voucher-locked tables. Permanent deletion policies (`DEC-B05`, `DEC-O01`) are executed explicitly inside `DB::transaction(...)` gated by `Finalized` Owner Voucher protections.

---

## 1. Complete Foreign Key Inventory (`39` Relationships)

| # | Referencing Table & Column(s) | Referenced Table & Column(s) | Cardinality | Mandatory? | `ON DELETE` | `ON UPDATE` | Reasoning & Integrity Protection |
|---|---|---|---|---|---|---|---|
| 1 | `buses.owner_id` | `bus_owners.id` | `N : 1` | Yes | `RESTRICT` | `CASCADE` | Prevents deleting an Owner holding assigned buses; ownership transfers update `owner_id` safely (`DEC-R02`). |
| 2 | `bookings.bus_id` | `buses.id` | `N : 1` | Yes | `RESTRICT` | `CASCADE` | Mandatory (`NOT NULL`) across ALL 3 booking types (`direct_office`, `agent`, `other_office`); protects Bus Master (`DEC-R03`). |
| 3 | `bookings.route_id` | `routes.id` | `N : 1` | Yes | `RESTRICT` | `CASCADE` | Prevents deleting Route Master rows referenced by bookings. |
| 4 | `bookings.owner_id` | `bus_owners.id` | `N : 1` | Optional (`NULL` for `other_office`) | `RESTRICT` | `CASCADE` | Isolates `direct_office`/`agent` bookings to Bus Owner while keeping `other_office` strictly `NULL`. |
| 5 | `bookings.travel_agent_id` | `travel_agents.id` | `N : 1` | Optional (`agent` only) | `RESTRICT` | `CASCADE` | Prevents deleting Agents with active booking history. |
| 6 | `bookings.other_office_id` | `other_offices.id` | `N : 1` | Optional (`other_office` only) | `RESTRICT` | `CASCADE` | Prevents deleting Other Offices with active bookings. |
| 7 | `bookings.created_by` | `users.id` | `N : 1` | Yes | `RESTRICT` | `CASCADE` | Preserves Admin attribution across historical bookings. |
| 8 | `bookings.updated_by` | `users.id` | `N : 1` | Optional | `RESTRICT` | `CASCADE` | Preserves editor attribution (`DEC-U02` safe). |
| 9 | **`booking_seats (booking_id, bus_id, travel_date, route_id)`** *(4-Column Composite FK)* | **`bookings (id, bus_id, travel_date, route_id)`** *(Backed by `uq_bookings_identity_scope`)* | `N : 1` | Yes (`NOT NULL`) | `CASCADE` | `CASCADE` | **Parent-Child Consistency (`Correction A`):** Replaces standalone `booking_id`/`bus_id`/`route_id` child FKs via MySQL 9.1 InnoDB composite FK. Guarantees `booking_seats` Bus/Date/Route can never diverge from `bookings`, transitively enforces `buses.id` & `routes.id`, atomically cascades parent Bus/Date/Route edits (`ON UPDATE CASCADE` checked against `uq_booking_seats_slot`), and safely cascades deletion ONLY after upstream `RESTRICT` financial guards (`#22` & `#10`) clear inside `DB::transaction`. |
| 10 | `booking_payments.booking_id` | `bookings.id` | `N : 1` | Yes | `RESTRICT` | `CASCADE` | Blocks accidental orphaned or cascade deletes; authorized Booking permanent delete (`DEC-B05`) removes `booking_payments` explicitly inside Finalized-Voucher-guarded `DB::transaction`. |
| 11 | `booking_payments.reversed_payment_id` | `booking_payments.id` | `1 : 1` (sparse) | Optional (`reversal` only) | `RESTRICT` | `RESTRICT` | Points `reversal` -> superseded `payment`/`replacement` (`UNIQUE` blocks double-reversal). Uses `ON UPDATE RESTRICT` specifically so MySQL `9.1.0` permits `CHECK (chk_bp_entry_semantics)` without Error `3823` (PK `id` never changes). |
| 12 | `booking_payments.replacement_for_reversal_id` | `booking_payments.id` | `1 : 1` (sparse) | Optional (`replacement` only) | `RESTRICT` | `RESTRICT` | Points `replacement` -> paired `reversal` row cleanly without overloading `reversed_payment_id`; `ON UPDATE RESTRICT` supports MySQL `CHECK` rules cleanly. |
| 13 | `booking_payments.root_payment_id` | `booking_payments.id` | `N : 1` (sparse) | Optional (`reversal`/`replacement`) | `RESTRICT` | `RESTRICT` | Points every correction row directly to root `entry_type = 'payment'` row for O(1) multi-step chain lookup; `ON UPDATE RESTRICT` supports MySQL `CHECK` cleanly. |
| 14 | `booking_payments.recorded_by` | `users.id` | `N : 1` | Yes | `RESTRICT` | `CASCADE` | Preserves collector attribution. |
| 15 | `booking_payments.updated_by` | `users.id` | `N : 1` | Optional | `RESTRICT` | `CASCADE` | Preserves pre-finalization edit attribution. |
| 16 | `customer_credits.source_booking_id` | `bookings.id` | `N : 1` | Optional (`SET NULL`) | `SET NULL` | `CASCADE` | Unallocated Customer Credit (`DEC-P05`) survives independently if source Booking is later deleted; `source_booking_reference_snapshot` retains context. |
| 17 | `customer_credits.admin_confirmed_by` | `users.id` | `N : 1` | Yes | `RESTRICT` | `CASCADE` | Preserves mandatory Admin excess confirmation attribution (`DEC-P05`). |
| 18 | `owner_vouchers.bus_id` | `buses.id` | `N : 1` | Yes | `RESTRICT` | `CASCADE` | Protects Buses referenced by Owner Vouchers (`DEC-V01` per-bus initially). |
| 19 | `owner_vouchers.owner_id` | `bus_owners.id` | `N : 1` | Yes | `RESTRICT` | `CASCADE` | Protects Owner Master rows linked to historical vouchers. |
| 20 | `owner_vouchers.finalized_by` | `users.id` | `N : 1` | Optional | `RESTRICT` | `CASCADE` | Preserves voucher finalization actor. |
| 21 | `owner_vouchers.reopened_by` | `users.id` | `N : 1` | Optional | `RESTRICT` | `CASCADE` | Preserves Admin reopen actor (`DEC-S05`). |
| 22 | `owner_vouchers.created_by` | `users.id` | `N : 1` | Yes | `RESTRICT` | `CASCADE` | Preserves creator attribution. |
| 23 | `owner_voucher_bookings.owner_voucher_id` | `owner_vouchers.id` | `N : 1` | Yes | `RESTRICT` | `CASCADE` | Protects finalized voucher detail snapshots from accidental partial removal. |
| 24 | `owner_voucher_bookings.booking_id` | `bookings.id` | `N : 1` | Yes | `RESTRICT` | `CASCADE` | **Hardware-enforces `DEC-B05` Finalized Voucher guard:** `bookings` cannot be permanently deleted while referenced here unless Admin first reopens the voucher and detaches `Reopened`/`Draft` voucher detail rows. |
| 25 | `owner_payments.owner_id` | `bus_owners.id` | `N : 1` | Yes | `RESTRICT` | `CASCADE` | Protects historical Owner settlement trail. |
| 26 | `owner_payments.bus_id` | `buses.id` | `N : 1` | Yes | `RESTRICT` | `CASCADE` | Preserves Bus-wise Owner settlement history. |
| 27 | `owner_payments.owner_voucher_id` | `owner_vouchers.id` | `N : 1` | Optional | `RESTRICT` | `CASCADE` | Pre-voucher partial payouts (`DEC-S02`) start `NULL`; once linked, `RESTRICT` prevents unsafe deletion and reopening never duplicates payouts (`DEC-S05`). |
| 28 | `owner_payments.recorded_by` | `users.id` | `N : 1` | Yes | `RESTRICT` | `CASCADE` | Preserves payout actor attribution. |
| 29 | `other_office_payments.other_office_id` | `other_offices.id` | `N : 1` | Yes | `RESTRICT` | `CASCADE` | **`DEC-O01` Isolation:** Anchors payouts strictly to `other_offices.id` (zero Booking FK), retaining payments cleanly if bookings delete. |
| 30 | `other_office_payments.recorded_by` | `users.id` | `N : 1` | Yes | `RESTRICT` | `CASCADE` | Preserves settlement actor attribution. |
| 31 | `daily_bus_supplies.bus_id` | `buses.id` | `N : 1` | Yes | `RESTRICT` | `CASCADE` | Protects Bus Master referenced by supply issues. |
| 32 | `daily_bus_supplies.owner_id` | `bus_owners.id` | `N : 1` | Yes | `RESTRICT` | `CASCADE` | Protects Owner snapshot attribution on daily supply entries. |
| 33 | `daily_bus_supplies.supply_item_id` | `supply_items.id` | `N : 1` | Yes | `RESTRICT` | `CASCADE` | Protects supply item catalog integrity (`₹400` / `₹150`). |
| 34 | `daily_bus_supplies.issued_by` | `users.id` | `N : 1` | Yes | `RESTRICT` | `CASCADE` | Preserves issuer attribution. |
| 35 | `daily_bus_supplies.updated_by` | `users.id` | `N : 1` | Optional | `RESTRICT` | `CASCADE` | Preserves editor attribution (`DEC-SP01`). |
| 36 | `office_expenses.category_id` | `office_expense_categories.id` | `N : 1` | Yes | `RESTRICT` | `CASCADE` | Prevents deleting expense categories referenced by expenses. |
| 37 | `office_expenses.created_by` | `users.id` | `N : 1` | Yes | `RESTRICT` | `CASCADE` | Preserves Admin attribution. |
| 38 | `office_expenses.updated_by` | `users.id` | `N : 1` | Optional | `RESTRICT` | `CASCADE` | Preserves editor attribution (`DEC-E02`). |
| 39 | `booking_deletion_logs.deleted_by` | `users.id` | `N : 1` | Yes | `RESTRICT` | `CASCADE` | Preserves Admin attribution on non-financial booking deletion record (`DEC-B05-log`). |

---

## 2. Composite FK Evaluation vs Simpler Alternative (`Correction A`)

| Aspect | **Recommended: 4-Column Composite FK (`fk_booking_seats_parent_scope`)** | Simpler Alternative: Single-Column FK (`booking_id -> bookings.id`) + App Sync |
|---|---|---|
| **DB-Enforced Parent-Child Parity** | **Guaranteed at storage engine level:** impossible for `booking_seats.(bus_id, travel_date, route_id)` to mismatch `bookings`. | Depends purely on application code keeping duplicated columns in sync; raw SQL edits could desync them. |
| **MySQL 9.1 InnoDB Support** | **Full native support** via candidate `UNIQUE(id, bus_id, travel_date, route_id)` on `bookings` and matching column types/order. | Native support without extra composite index on `bookings`. |
| **Parent Edit Behavior** | `ON UPDATE CASCADE` atomically propagates `bus_id`/`travel_date`/`route_id` edits to `booking_seats` and aborts if `uq_booking_seats_slot` collides. | Requires manual sibling `UPDATE booking_seats` query inside transaction. |
| **Complexity Trade-Off** | Adds one 4-column `UNIQUE` index on `bookings` and triggers InnoDB child cascade on Booking route/bus/date edits. | Marginally smaller `bookings` index footprint, **higher drift risk** — hence Composite FK is **recommended & technically safer** for strict seat uniqueness across all booking types. |

---

## 3. Approved Deletion Workflows & Referential Integrity Safeguards

### 3.1 Permanent Deletion of `Direct Office` / `Agent` Booking (`DEC-B04`, `DEC-B05`, `DEC-B05-log`)
Executed by **Admin only** inside a single `DB::transaction(...)`:
1. **Lock & Finalized Voucher Guard (`owner_voucher_bookings.booking_id ON DELETE RESTRICT`):**
   - Lock target `bookings` row (`FOR UPDATE`).
   - Check `owner_voucher_bookings` joined to `owner_vouchers`. If any linked voucher has `workflow_status = 'finalized'`, **ABORT immediately** — Admin must reopen that voucher first (`DEC-B05`). Any unsafe direct SQL delete is also blocked physically by FKs `#24` and `#10` (`ON DELETE RESTRICT`).
2. **Reopened / Draft Voucher Detail Refresh (Preserving Owner Payments):**
   - If belonging only to a `draft` or `reopened` voucher, delete its `owner_voucher_bookings` detail row(s) and recalculate that draft/reopened voucher cleanly. **`owner_payments` rows remain intact and never duplicate (`DEC-S05`).**
3. **Self-Referencing `booking_payments` Cleanup (Reverse-Chain Delete Order):**
   - Because all `3` self-FKs (`reversed_payment_id`, `replacement_for_reversal_id`, `root_payment_id`) enforce `ON DELETE RESTRICT`, delete payments belonging to `booking_id` in strict reverse dependency order:
     1. Delete all **`entry_type = 'replacement'`** rows for `booking_id` first (clears `replacement_for_reversal_id` & `root_payment_id` references).
     2. Delete all **`entry_type = 'reversal'`** rows for `booking_id` ordered by **`id DESC`** (clears nested `reversed_payment_id` & `root_payment_id` references from newest correction back to oldest).
     3. Delete remaining root **`entry_type = 'payment'`** rows for `booking_id`.
   - Zero MySQL `1451` FK errors and zero premature deletion prior to voucher checks!
4. **Booking & Seat Removal + Non-Financial Deletion Log:**
   - `customer_credits.source_booking_id` updates cleanly to `NULL` (`ON DELETE SET NULL`), preserving unallocated Customer Credit with `source_booking_reference_snapshot`.
   - Delete the `bookings` row; **`booking_seats` cascades automatically via `fk_booking_seats_parent_scope` (`ON DELETE CASCADE`)**, leaving zero orphan seat rows and immediately freeing `UNIQUE(bus_id, travel_date, route_id, seat_number)`.
   - Insert 1 non-financial row into `booking_deletion_logs` (`booking_reference`, `deleted_by`, `deleted_at` ONLY per `DEC-B05-log`).

### 3.2 Permanent Deletion of `Other Office` Booking (`DEC-B06`, `DEC-O01`)
1. Lock target `bookings` row and verify `booking_type = 'other_office'` (`owner_id IS NULL`, zero `owner_voucher_bookings` rows).
2. Remove customer `booking_payments` (if any) using the exact Step 3.1 reverse-chain sequence, and retain `customer_credits` via `ON DELETE SET NULL` if present.
3. Delete `bookings` (`booking_seats` cascades cleanly) and insert `booking_deletion_logs`.
4. **`other_office_payments` are NEVER modified or deleted** (`other_office_id` anchor, zero Booking FK); live Other Office Ledger recalculates `Total Payable (90%) - SUM(other_office_payments.amount)` cleanly, showing any excess as isolated Credit Balance for that `other_office_id` only (`DEC-O01`).
