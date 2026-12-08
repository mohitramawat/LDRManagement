# Phase 0 — Part 0.3.3: Database Implementation Blueprint & Migration Planning

**Project:** Shri L.D. Ramawat Travels Management System (`ldr-travels`)  
**Phase:** Phase 0 — Planning & Architecture  
**Part:** 0.3.3 — Database Implementation Blueprint & Migration Planning  
**Task Type:** Documentation Only *(Zero Laravel migration PHP files created, zero SQL executed, zero DB or code changes)*  
**Status:** **`READY FOR BUSINESS-OWNER REVIEW`** *(Stopped strictly before Part 0.3.4, Part 0.4, or implementation)*

---

## 1. Purpose & Scope

This directory converts the formally approved Part 0.3.1 architecture strategy and Part 0.3.2 physical database blueprint into an **implementation-ready Laravel `13` & MySQL `9.1.0` migration, seeder, transaction, rollback, and verification blueprint**.

### Authoritative Approved Dependencies
- [Part 0.3.1 — Database Architecture Strategy & Design Principles](../PART_0_3_1_HANDOVER.md) *(Formally Approved)*
- [Part 0.3.2 — Physical ERD, Table Specifications & Column Mapping](../PART_0_3_2_PHYSICAL_DATABASE_DESIGN/PART_0_3_2_HANDOVER.md) *(Formally Approved — `18` proposed new tables + existing `users`, `39` FKs, `20` unique indexes across `19` constraints, `29` lookup/composite indexes, `2` MySQL `CHECK` constraints)*

---

## 2. Deliverables (`PART_0_3_3_DATABASE_IMPLEMENTATION_BLUEPRINT/` — 8 Documents)

1. [README.md](README.md) — Part purpose, dependencies, deliverables, exclusions, and readiness status
2. [MIGRATION_EXECUTION_PLAN.md](MIGRATION_EXECUTION_PLAN.md) — Complete topological execution order (`01`–`18`), dependencies, FKs, indexes, `CHECK` constraints, and MySQL `9.1.0` compatibility notes
3. [LARAVEL_MIGRATION_SPECIFICATIONS.md](LARAVEL_MIGRATION_SPECIFICATIONS.md) — Exact Laravel 13 Blueprint column mappings, composite FK & self-FK syntax rules, `CHECK` constraints, SQLite vs MySQL test notes, and DB vs framework enforcement boundaries
4. [SEEDER_AND_INITIAL_MASTER_DATA_PLAN.md](SEEDER_AND_INITIAL_MASTER_DATA_PLAN.md) — Idempotent seeder design for `supply_items` (`₹400`/`₹150`), `office_expense_categories` (`8` categories), and existing Spatie/Fortify `Admin` role compatibility (strictly zero fake transactional or master data)
5. [DATABASE_TRANSACTION_AND_INTEGRITY_PLAN.md](DATABASE_TRANSACTION_AND_INTEGRITY_PLAN.md) — Concurrency locking (`FOR UPDATE`), `DB::transaction(...)` boundaries, and DB vs service-layer validations across all `7` financial & operational workflows
6. [DATABASE_ROLLBACK_AND_RECOVERY_STRATEGY.md](DATABASE_ROLLBACK_AND_RECOVERY_STRATEGY.md) — Reverse rollback sequence, `MySQL 9.1` non-transactional DDL precautions, backup prerequisites, partial-deploy recovery, and strict prohibition against destructive financial rollback
7. [DATABASE_SCHEMA_VERIFICATION_CHECKLIST.md](DATABASE_SCHEMA_VERIFICATION_CHECKLIST.md) — Pre-deployment implementation test checklist & expected scenarios covering all tables, constraints, ledgers, vouchers, and deletions *(unexecuted planning checklist)*
8. [PART_0_3_3_HANDOVER.md](PART_0_3_3_HANDOVER.md) — Completion audit, migration summary, compatibility notes, pending approvals, and readiness status

---

## 3. Exclusions (Strictly Out of Scope in Part 0.3.3)

- Creating or editing actual `.php` migration files, Eloquent models, controllers, services, seeders, routes, or Blade templates
- Executing SQL statements or running `php artisan migrate` / `php artisan db:seed`
- Altering `.env`, `.env.testing`, Composer/NPM packages, or authentication setup
- Touching/deleting retained `email_otps` (`PDR-02`: **CONFIRMED RETAIN UNTOUCHED**)
- Starting Part 0.3.4, Part 0.4, or any application coding phase

---

## 4. Implementation-Readiness Status, Decisions & Technical Verification Scope

- **Documentation & Blueprint Status:** **`READY FOR BUSINESS-OWNER REVIEW`** (all initial-release physical schemas, migration sequences, seeders, transactions, and rollbacks are aligned with approved Parts 0.3.1 & 0.3.2).
- **Approved Design Decisions Carried Forward (`Part 0.3.2`):** Includes **`PDR-05`** (4-column composite parent FK on `booking_seats`), **`PDR-09`** (3-self-FK payment reversal/replacement chain + per-row `CHECK` + transaction cross-row validation), **`PDR-11`** (exact duplicate blocking + non-blocking custom overlap advisory), `PDR-07` (`bookings.bus_id NOT NULL`, `owner_id NULL` for `other_office`), and non-computational `other_offices.is_settled`.
- **Pending Phase 1 Implementation Verification:** Live MySQL `9.1.0` DDL execution, `CHECK`/FK behavior, `DB::transaction` / `lockForUpdate()` service-layer enforcement, and integration tests for `PDR-05`, `PDR-09`, and `PDR-11` remain **pending Phase 1 verification** (not yet tested).
- **Confirmed Business-Owner Final Decisions (`PDR-02` & `PDR-06`):**
  1. **`PDR-02` (`ADR-DB-16`):** **Retain** existing `email_otps` table and its migration untouched; do not delete, clean up, or modify it.
  2. **`PDR-06` (`passenger_notes`):** **Excluded** — do not include `passenger_notes` in the new schema and do not create, use, or expose it in the application.
- **Future Scope (Deferred):** `DEC-U02` / `DEC-U03` (staff lifecycle), `DEC-C01` (custom commission overrides), `DEC-V01` (multi-bus consolidated vouchers), Other Office PDF, and online booking.
