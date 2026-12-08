# Part 0.3.2 Handover Report — Physical ERD, Table Specifications & Column Mapping

**Project:** Shri L.D. Ramawat Travels Management System (`ldr-travels`)  
**Phase / Part:** Phase 0 — Part 0.3.2 (Physical ERD, Table Specifications & Column Mapping — **Final Technical Integrity Corrections Applied**)  
**Date:** 2026-12-08  
**Task Type:** Physical Database Design Documentation Only  
**Status:** **`READY FOR FINAL BUSINESS-OWNER REVIEW`** *(Stopped strictly before Part 0.3.3 — Do NOT create migrations or run SQL)*

---

## 1. Final Technical Integrity Corrections Completed (`Correction A`, `Correction B`, `Route Observation`)

All prior conditional-approval corrections (`1`–`6`) plus both technical integrity audit corrections (`A` & `B`) and the route collation observation are now locked consistently across all `8` existing Part 0.3.2 documents:

1. **Correction A — Composite FK for Booking Seat Parent Consistency (`PDR-05`):**
   - Added candidate composite unique key `uq_bookings_identity_scope (id, bus_id, travel_date, route_id)` on `bookings`.
   - Replaced the `3` standalone `booking_seats` FKs (`booking_id`, `bus_id`, `route_id`) with **one InnoDB 4-column composite FK `fk_booking_seats_parent_scope`: `(booking_id, bus_id, travel_date, route_id) -> bookings(id, bus_id, travel_date, route_id) ON DELETE CASCADE ON UPDATE CASCADE`**, backed by `idx_booking_seats_parent_scope (booking_id, bus_id, travel_date, route_id)`.
   - Retains `uq_booking_seats_slot (bus_id, travel_date, route_id, seat_number)` across **all `3` booking types** while guaranteeing at the MySQL `9.1.0` InnoDB engine layer that child seats can never diverge from parent Booking Bus/Date/Route, automatically propagating parent Booking Bus/Date/Route edits (`ON UPDATE CASCADE` checked atomically against `uq_booking_seats_slot`), and preserving upstream `RESTRICT` Finalized-Voucher deletion guards (`owner_voucher_bookings.booking_id` & `booking_payments.booking_id`). Evaluated the simpler single-FK alternative in `FOREIGN_KEY_AND_REFERENTIAL_INTEGRITY.md` §2 and documented why the composite FK is technically safer.
2. **Correction B — Unambiguous Payment Reversal & Replacement Chain (`PDR-09`):**
   - Evaluated `1` overloaded `reversed_payment_id` vs `3` dedicated self-FKs and adopted **`reversed_payment_id`** (`reversal` → superseded `payment`/`replacement`, `UNIQUE` prevents double-reversal), **`replacement_for_reversal_id`** (`replacement` → paired `reversal`, `UNIQUE` enforces `1:1` pairing), and **`root_payment_id`** (every correction row → root `payment` `id` for flat `O(1)` full-chain retrieval), paired with `original_payment_reference_snapshot` and `correction_reason`.
   - Set **`ON DELETE RESTRICT ON UPDATE RESTRICT`** on all `3` self-FKs so MySQL `9.1.0` supports `CHECK` constraints (`chk_bp_amount_nonzero`, `chk_bp_entry_semantics`) without Error `3823`.
   - Verified worked chain (`₹1,000` → `-₹1,000` → `+₹900` = `₹900`; `2nd correction` `-₹900` → `+₹950` = `₹950`), `1 payment = 1 booking` invariance (`DEC-P04`), and reverse-order deletion (`replacement` → `reversal ORDER BY id DESC` → `payment` roots) inside permanent deletion transactions.
3. **Minor Route Constraint Observation (`routes` under `utf8mb4_unicode_ci`):**
   - Documented case-insensitive collision handling across `UNIQUE(route_name)` and `UNIQUE(origin_city, destination_city)`, preserved directional route pairs, and noted whitespace/separator normalization in Laravel without adding new route business rules.

- **Final Surgical Corrections (`Other Office is_settled` & `Payment Reversal Cross-Row Validation`):**
  1. **`other_offices.is_settled` Separated from Financial Arithmetic:** Removed `is_settled` from Other Office Ledger monetary aggregation; kept `Total Payable`, `Paid Amount`, `Remaining Balance`, and `Credit Balance` strictly monetary, defining `is_settled` solely as an independent manual settlement-status indicator (`FINANCIAL_SNAPSHOT_AND_SOURCE_OF_TRUTH.md` §1 Row #5, `TABLE_SPECIFICATIONS.md`, `PHYSICAL_DATABASE_ERD.md`, `PHYSICAL_DATABASE_DECISION_REGISTER.md`).
  2. **Database Constraints vs Mandatory Transaction Cross-Row Validation (`PDR-09`):** Documented explicit separation between DB per-row constraints (`CHECK`, `UNIQUE`, `RESTRICT` FKs) and mandatory service-layer validation inside a single `DB::transaction(...)` (`same booking_id`, `reversal.amount === -(superseded.amount)`, matching `collection_channel`, true `entry_type = 'payment'` root on `root_payment_id`, paired `replacement -> reversal`, and atomic rollback on any invalid, duplicate, or cross-booking chain).
- **Carried-Over Integrity Baseline:** `PDR-05` 4-column composite FK `fk_booking_seats_parent_scope` (`uq_bookings_identity_scope`), `PDR-07` `bookings.bus_id NOT NULL` across all booking types (`owner_id NULL` for `other_office`), **`PDR-06` final decision excluding `passenger_notes`**, `ADR-DB-12` non-blocking overlap advisory, `routes` `utf8mb4_unicode_ci` observation, and **`PDR-02` final decision retaining `email_otps` + its migration untouched**.

---

## 2. Files Updated In Place (`PART_0_3_2_PHYSICAL_DATABASE_DESIGN/` — All `8` Existing Files, Zero Extra Files Created)

1. [README.md](README.md)
2. [PHYSICAL_DATABASE_ERD.md](PHYSICAL_DATABASE_ERD.md)
3. [TABLE_SPECIFICATIONS.md](TABLE_SPECIFICATIONS.md)
4. [FOREIGN_KEY_AND_REFERENTIAL_INTEGRITY.md](FOREIGN_KEY_AND_REFERENTIAL_INTEGRITY.md)
5. [INDEX_AND_CONSTRAINT_STRATEGY.md](INDEX_AND_CONSTRAINT_STRATEGY.md)
6. [FINANCIAL_SNAPSHOT_AND_SOURCE_OF_TRUTH.md](FINANCIAL_SNAPSHOT_AND_SOURCE_OF_TRUTH.md)
7. [PHYSICAL_DATABASE_DECISION_REGISTER.md](PHYSICAL_DATABASE_DECISION_REGISTER.md)
8. [PART_0_3_2_HANDOVER.md](PART_0_3_2_HANDOVER.md)

---

## 3. Updated Schema Metrics

- **Proposed New Tables:** **`18`** *(unchanged; `19` ERD-connected entities including existing `users`)*
- **Foreign Key Relationships:** **`39`** explicit `InnoDB` FKs *(net change `0`: `-3` standalone `booking_seats` FKs + `+1` composite 4-column `fk_booking_seats_parent_scope` + `+2` `booking_payments` self-FKs `replacement_for_reversal_id` & `root_payment_id` = `39` total; `37` `ON DELETE RESTRICT`, `1` `ON DELETE SET NULL`, `1` downstream `ON DELETE CASCADE` protected by upstream financial `RESTRICT` guards)*
- **Unique Constraints:** **`20`** physical unique indexes across **`19`** table constraints *(`+3` from `17`: `uq_bookings_identity_scope`, `uq_bp_reversed_payment`, `uq_bp_replacement_for_reversal`)*
- **Composite & Lookup Indexes:** **`29`** targeted B-Tree indexes *(`idx_booking_seats_booking` upgraded to `idx_booking_seats_parent_scope`; `idx_bp_reversed_payment` replaced by `uq_bp_reversed_payment` + `idx_bp_root_payment`)*
- **Database `CHECK` Constraints:** **`2`** MySQL `9.1.0` integrity checks on `booking_payments` (`chk_bp_amount_nonzero`, `chk_bp_entry_semantics`)

---

## 4. Final Governance Separation

- **Business-Owner Confirmed Decisions:** `Other Office Bus Master Decision: YES` (`PDR-07` — `bookings.bus_id NOT NULL`, `owner_id NULL`), **`PDR-02` retain `email_otps` + its migration untouched**, **`PDR-06` exclude `passenger_notes` from schema and application**, and all locked Part 0.2.3 & Part 0.3.1 business rules (`DEC-SP04` Option A, `DEC-O01`, `DEC-P04`, `DEC-P05`, `DEC-P06`, `DEC-B01`–`DEC-B06`, `DEC-B05-log`, `DEC-V02`, `DEC-V03`, `DEC-S01`–`DEC-S05`, `DEC-E01`–`DEC-E02`, `DEC-R01`–`DEC-R03`, `DEC-U01`).
- **Architectural Recommendations:** `PDR-05` 4-column composite FK `(booking_id, bus_id, travel_date, route_id)`, `PDR-08` inline booking commission snapshots, `PDR-09` 3-self-FK payment reversal chain + MySQL `CHECK` constraints, `PDR-11` non-blocking custom overlap advisory warning, and `PDR-12` live Owner/Other Office ledger projections.
- **Pending Approvals:** Confirmation of recommended `PDR-05` composite FK, `PDR-09` 3-self-FK + `CHECK` design (any multi-replacement or non-`DEC-P06` variation `PENDING BUSINESS-OWNER APPROVAL`), and `PDR-11` overlap advisory UX. *(Both `PDR-02` retain `email_otps` and `PDR-06` exclude `passenger_notes` were explicitly confirmed by the Business Owner at Phase 0 closure.)*
- **Future Scope:** `DEC-U02` / `DEC-U03` (staff lifecycle), `DEC-C01` (custom commission overrides), `DEC-V01` (multi-bus vouchers), Other Office PDF, and online customer booking.

---

## 5. Required Technical Quality Audit Results (`11/11 PASS`)

| # | Technical Quality Verification Criterion | Result |
|---|---|---|
| 1 | Every `booking_seats` row physically guaranteed to match parent `bookings` `(bus_id, travel_date, route_id)` | **PASS** |
| 2 | Composite FK `fk_booking_seats_parent_scope` & `uq_booking_seats_slot` verified compatible with MySQL `9.1.0` InnoDB (`uq_bookings_identity_scope` exact prefix & types) | **PASS** |
| 3 | Seat uniqueness applies across all `3` booking types (`direct_office`, `agent`, `other_office`) | **PASS** |
| 4 | `other_office` bookings retain `owner_id = NULL` with strict Owner Ledger isolation | **PASS** |
| 5 | Original payment history preserved (`payment_reference`, `original_payment_reference_snapshot`, `root_payment_id`) | **PASS** |
| 6 | Reversal (`reversed_payment_id`) & replacement (`replacement_for_reversal_id`) chains unambiguous + MySQL `CHECK` vs transaction cross-row validation boundary enforced | **PASS** |
| 7 | Net collection exact across single and multiple chained corrections (`+1000 - 1000 + 900 - 900 + 950 = 950`) and Other Office arithmetic purely monetary (`is_settled` status-only) | **PASS** |
| 8 | Payment references remain unique (`uq_booking_payments_ref`) | **PASS** |
| 9 | Permanent booking deletion safely removes self-referencing chains (`replacement` → `reversal ORDER BY id DESC` → `payment`) without MySQL `1451` errors | **PASS** |
| 10 | Finalized Owner Voucher guards (`owner_voucher_bookings.booking_id RESTRICT`, `DEC-SP04` snapshots, `owner_payments` preservation) intact | **PASS** |
| 11 | Zero approved business rules altered and zero unapproved scope introduced | **PASS** |

---

## 6. Strict Safety Confirmation

- **Zero SQL statements executed and zero database changes made.**
- **Zero migrations created or modified.**
- **Zero Eloquent models, controllers, services, routes, Blade views, `.env` files, packages, or Git commits modified.**

---

**Final Status:** **`READY FOR FINAL BUSINESS-OWNER REVIEW`**  
Do **not** begin Part 0.3.3 or implementation until explicit final approval is granted.
