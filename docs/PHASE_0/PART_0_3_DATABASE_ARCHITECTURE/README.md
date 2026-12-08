# Phase 0 — Part 0.3.1: Database Architecture Strategy & Design Principles

**Project:** Shri L.D. Ramawat Travels Management System (`ldr-travels`)  
**Phase:** Phase 0 — Planning & Architecture  
**Part:** 0.3.1 — Database Architecture Strategy & Design Principles  
**Task Type:** Architecture Design & Documentation Only *(Zero SQL execution, migrations, Eloquent models, or code changes)*  
**Status:** **Part 0.3.1 & Part 0.3.2 Approved; Part 0.3.3 `READY FOR BUSINESS-OWNER REVIEW`** *(Documentation-only — stopped strictly before Part 0.3.4 / Part 0.4)*

---

## 1. Overview & Purpose

This directory defines the relational database architecture strategy, conceptual entity boundaries, snapshot rules, financial ledger isolation model, deletion lifecycle, and performance indexing principles for **LDR-TMS** (`ldr-travels`). All architectural decisions align strictly with the locked business baseline in [PART_0_2_3_FINAL_BUSINESS_DECISIONS](../PART_0_2_3_FINAL_BUSINESS_DECISIONS/README.md) and the verified Part 0.1 / 0.1.2 MySQL `9.1.0` setup in [PART_0_1_INSTALLATION](../PART_0_1_INSTALLATION/HANDOVER.md).

> **Important Boundary:** Part 0.3.1 defines **architecture strategy and design principles only**. Final table definitions, exact column types, ERDs, and Laravel migrations belong to subsequent approved Part 0.3 steps and must **not** begin until business-owner review and approval of Part 0.3.1.

---

## 2. Scope Boundaries (`Initial Release` vs `Future Scope`)

- **In Scope for Initial Architecture Strategy:**
  - Single unified Laravel 13 + MySQL `9.1.0` (`InnoDB`, `utf8mb4_unicode_ci`) database
  - Single-Admin initial operational access (`DEC-U01`) on existing Fortify + Spatie Permission foundations (`users`, `roles`, `permissions`)
  - Manual/offline multi-seat bookings (`Direct Office`, `Agent`, `Other Office`) with independent Bus & Route selection and `Bus + Travel Date + Route + Seat Number` uniqueness
  - Installment-based customer payments (`1 payment = 1 booking`), collection channel separation (`Office / Agency` vs `Direct Owner / Driver`), excess **Customer Credit**, and Admin payment edit/reversal workflows
  - Strictly isolated **Bus Owner Ledger** (`₹0` initial opening balance, pre-voucher partial payouts, separate prior unpaid display) and **Other Office Ledger** (ledger-only with `Settled / Cleared` toggle and `DEC-O01` deletion overpayment credit)
  - Sequential **per-bus** Owner Vouchers, `Finalized` snapshot preservation (`DEC-SP04` Option A), Admin-only reopening preserving prior payments, and confidential external PDF projection
  - Daily Bus Supplies (`Bedsheet ₹400`, `Water Bottle ₹150`), Office Expenses (`8` categories), `Net Office Income`, and non-financial booking deletion logging (`DEC-B05-log`)
- **Explicitly Excluded / Deferred (`OUT OF SCOPE` Initially):**
  - Reusable Customer Master table (`DEC-B02`), visual bus seat map, Customer Refund workflow (`DEC-P01`), multi-booking payment allocation pivot (`DEC-P04`), separate Bus Ownership History table (`DEC-R02`), separate supply correction diff-history table (`DEC-SP03`), active custom commission override calculations (`DEC-C01`), Multiple-Bus Consolidated Owner Vouchers (`DEC-V01`), Other Office Voucher/PDF module, online booking, and staff dashboards/account lifecycle (`DEC-U02`).

---

## 3. Document Index (`docs/PHASE_0/PART_0_3_DATABASE_ARCHITECTURE/`)

1. [README.md](README.md) — Part 0.3.1 overview, scope boundaries, document map, and status
2. [DATABASE_ARCHITECTURE_STRATEGY.md](DATABASE_ARCHITECTURE_STRATEGY.md) — MySQL `9.1.0` relational strategy, design philosophy, conceptual entity boundaries (`19` domain entities + Customer Credit), data ownership, and initial-vs-future boundaries
3. [DATABASE_DESIGN_PRINCIPLES.md](DATABASE_DESIGN_PRINCIPLES.md) — Normalization + snapshot balance, stable internal surrogate IDs, FK/referential integrity, financial precision, deletion lifecycle, transaction/concurrency safety, and indexing strategy
4. [FINANCIAL_DATA_ARCHITECTURE.md](FINANCIAL_DATA_ARCHITECTURE.md) — Financial domain isolation, all `12` payment/ledger/accounting scenarios, Owner Voucher snapshot lifecycle (`DEC-SP04` Option A), credit handling (`Customer Credit` & `DEC-O01`), and consistency risk mitigations
5. [DATABASE_ARCHITECTURE_DECISIONS.md](DATABASE_ARCHITECTURE_DECISIONS.md) — Architectural Decision Records (`ADR-DB-01`–`ADR-DB-16`) mapped to business decision IDs, observations, pending items (`DEC-U02`, `email_otps`), and future scope hooks
6. [PART_0_3_1_HANDOVER.md](PART_0_3_1_HANDOVER.md) — Part 0.3.1 completion audit, quality checklist, risk summary, zero-modification confirmation, and review handover
7. [PART_0_3_2_PHYSICAL_DATABASE_DESIGN/README.md](PART_0_3_2_PHYSICAL_DATABASE_DESIGN/README.md) — **Part 0.3.2 (Approved):** Complete physical ERD (`18` new tables, `39` FKs), column specs, constraints, FK matrix, snapshot mapping, and `PDR-01`–`PDR-18`
8. [PART_0_3_3_DATABASE_IMPLEMENTATION_BLUEPRINT/README.md](PART_0_3_3_DATABASE_IMPLEMENTATION_BLUEPRINT/README.md) — **Part 0.3.3 (`READY FOR BUSINESS-OWNER REVIEW`):** Laravel 13 migration execution order (`01`–`18`), Blueprint specs, idempotent seeders, transaction integrity plan, rollback/recovery, and schema verification checklist
