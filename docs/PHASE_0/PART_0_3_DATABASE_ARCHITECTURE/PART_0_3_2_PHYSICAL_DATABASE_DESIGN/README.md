# Phase 0 — Part 0.3.2: Physical ERD, Table Specifications & Column Mapping

**Project:** Shri L.D. Ramawat Travels Management System (`ldr-travels`)  
**Phase:** Phase 0 — Planning & Architecture  
**Part:** 0.3.2 — Physical ERD, Table Specifications & Column Mapping  
**Task Type:** Physical Database Design Documentation Only *(Zero migrations, SQL execution, Eloquent models, or code changes)*  
**Status:** **`READY FOR FINAL BUSINESS-OWNER REVIEW`** *(Technical integrity corrections applied; stopped strictly before Part 0.3.3)*

---

## 1. Purpose & Scope

Following conditional business-owner approval of **Part 0.3.2** (including explicit confirmation that every `Other Office` booking must select a Bus from the existing LDR Bus Master while staying completely isolated from Owner Ledger), this updated specification locks the physical **MySQL `9.1.0` (`InnoDB`, `utf8mb4_unicode_ci`) database blueprint** for final review.

### Scope Discipline (`Initial Release` vs `Future Scope`)
- **In Scope:**
  - `18` new proposed physical tables integrated with the existing Laravel 13 `users` and Spatie Permission foundation (`19` domain entities in the physical ERD)
  - `39` explicit foreign key relationships (`38` single-column FKs + `1` 4-column InnoDB composite FK `fk_booking_seats_parent_scope`) with MySQL `9.1.0` `CHECK` constraints on `booking_payments` chains
  - Mandatory Bus Master linkage (`bookings.bus_id NOT NULL`) across **all** booking types (`direct_office`, `agent`, `other_office`), with `bookings.owner_id = NULL` enforcing Owner Ledger isolation for `other_office` bookings
  - Composite seat uniqueness (`bus_id + travel_date + route_id + seat_number`) guaranteed consistent with parent `bookings` across **all** booking types, alongside supply uniqueness (`bus_id + issue_date + supply_item_id`)
  - Strict ledger isolation between `Bus Owner` (`Direct Office` + `Agent` bookings) and `Other Office` (`90%` share, retained payments, isolated credit)
  - Transaction-time financial snapshots, frozen `Finalized` Owner Voucher snapshots (`DEC-SP04` Option A), separate Unallocated Customer Credit (`DEC-P05`), and non-financial booking deletion logging (`DEC-B05-log`)
- **Out of Scope / Deferred (`FUTURE SCOPE`):**
  - Reusable Customer Master table (`DEC-B02`), Customer Refund workflow (`DEC-P01`), multi-booking payment allocation pivot (`DEC-P04`), active custom commission override calculation engine (`DEC-C01`), Bus Ownership History table (`DEC-R02`), before/after Supply Correction diff-history table (`DEC-SP03`), Multi-Bus Consolidated Owner Vouchers (`DEC-V01`), Other Office Voucher/PDF, online customer self-booking, and staff account lifecycle UI (`DEC-U02`).

---

## 2. Document Index (`PART_0_3_2_PHYSICAL_DATABASE_DESIGN/` — 8 Files)

1. [README.md](README.md) — Scope, purpose, document map, and review gate
2. [PHYSICAL_DATABASE_ERD.md](PHYSICAL_DATABASE_ERD.md) — Complete Mermaid physical ERD (`19` tables, `39` FKs), high-level logical relationship diagram, and ledger isolation boundaries
3. [TABLE_SPECIFICATIONS.md](TABLE_SPECIFICATIONS.md) — Exact column-level specifications across all `18` proposed new tables plus inspected `users` reference
4. [FOREIGN_KEY_AND_REFERENTIAL_INTEGRITY.md](FOREIGN_KEY_AND_REFERENTIAL_INTEGRITY.md) — Complete `39`-FK inventory (`ON DELETE` / `ON UPDATE`), permanent booking deletion protocol, and integrity risk controls
5. [INDEX_AND_CONSTRAINT_STRATEGY.md](INDEX_AND_CONSTRAINT_STRATEGY.md) — Every `PK`, `UNIQUE` constraint, and composite reporting/lookup index with left-most prefix query reasoning
6. [FINANCIAL_SNAPSHOT_AND_SOURCE_OF_TRUTH.md](FINANCIAL_SNAPSHOT_AND_SOURCE_OF_TRUTH.md) — Exact snapshot field mapping, authoritative source of truth matrix across `6` accounting contexts, `DEC-SP04` lifecycle, and reversal/credit traceability
7. [PHYSICAL_DATABASE_DECISION_REGISTER.md](PHYSICAL_DATABASE_DECISION_REGISTER.md) — Physical schema decisions (`PDR-01`–`PDR-18`) linked to Part 0.2.3 business decisions & Part 0.3.1 ADRs, plus carried-forward pending items
8. [PART_0_3_2_HANDOVER.md](PART_0_3_2_HANDOVER.md) — Complete schema metrics (`18` tables, `39` FKs), quality verification, unresolved approvals, and safety confirmations

---

## 3. Approval Status

- **Current Status:** **`READY FOR FINAL BUSINESS-OWNER REVIEW`**
- Do **not** begin Part 0.3.3, create Laravel migrations, or run SQL until explicit final business-owner approval is received.
