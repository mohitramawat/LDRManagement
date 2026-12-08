# Phase 0 — Part 0.2: Business Rules, Requirements & Scope Documentation

**Project:** Shri L.D. Ramawat Travels Management System (LDR-TMS)  
**Phase:** Phase 0 — Planning & Architecture  
**Part:** 0.2 — Business Rules & Requirements Documentation  
**Status:** Ready for Review (**PENDING APPROVAL** for unresolved items in `PENDING_DECISIONS.md`)

---

## 1. Purpose

This directory defines the formal business rules, functional scope, financial calculation models, operational controls, and unresolved business decisions for **Shri L.D. Ramawat Travels Management System (`ldr-travels`)**. It serves as the single authoritative reference before database architecture (Part 0.3), system architecture (Part 0.4), and module implementation (Phases 1–6).

## 2. Status Labels Used Across Documents

| Label | Meaning |
|---|---|
| **APPROVED** | Confirmed business rule ready for Part 0.3 database design and implementation. |
| **PROPOSED** | Suggested structure or starter definition requiring confirmation before implementation. |
| **PENDING APPROVAL** | Open business decision with unresolved rules/edge cases tracked in [PENDING_DECISIONS.md](PENDING_DECISIONS.md). |
| **OUT OF SCOPE** | Explicitly excluded from the initial system release (or reserved for future phases). |

## 3. Document Index

1. [BUSINESS_OVERVIEW.md](BUSINESS_OVERVIEW.md) — Business model, operational flow, and core Bus Number principle
2. [SYSTEM_SCOPE.md](SYSTEM_SCOPE.md) — Unified application scope, Phase 0.1 baseline, offline booking scope, and future extensions
3. [BUS_AND_ROUTE_RULES.md](BUS_AND_ROUTE_RULES.md) — Directional routes, Bus Master, assignment history, and historical snapshots
4. [OWNER_AND_AGENT_RULES.md](OWNER_AND_AGENT_RULES.md) — Bus Owners and Travel Agents business rules
5. [BOOKING_RULES.md](BOOKING_RULES.md) — Offline booking scope, manual seat entry, and multi-payment linkage
6. [PAYMENT_RULES.md](PAYMENT_RULES.md) — Payment modes, collection channels, split payments, and outstanding balance
7. [COMMISSION_RULES.md](COMMISSION_RULES.md) — Direct vs Travel Agent commission rules and full-fare calculation base
8. [OWNER_ACCOUNTING_RULES.md](OWNER_ACCOUNTING_RULES.md) — Owner entitlement, direct owner receipts, office transfer due, and settlements
9. [VOUCHER_RULES.md](VOUCHER_RULES.md) — Bus-number-wise weekly and monthly vouchers and historical immutability
10. [DAILY_BUS_SUPPLIES_RULES.md](DAILY_BUS_SUPPLIES_RULES.md) — Daily Bedsheet (₹400) and Water Bottle (₹150) kit tracking & deductions
11. [REPORTING_REQUIREMENTS.md](REPORTING_REQUIREMENTS.md) — Bus-number-first booking, collection, commission, owner, supply, and dashboard reports
12. [USER_ROLES_AND_ACCESS.md](USER_ROLES_AND_ACCESS.md) — `Admin`, `Booking Staff`, `Accounts Staff` responsibilities and proposed matrix
13. [FINANCIAL_SAFETY_RULES.md](FINANCIAL_SAFETY_RULES.md) — Non-destructive accounting, snapshots, atomic transactions, and auditability
14. [PENDING_DECISIONS.md](PENDING_DECISIONS.md) — Formal register of unresolved business decisions
15. [BUSINESS_RULES_MASTER.md](BUSINESS_RULES_MASTER.md) — Consolidated end-to-end rule & formula reference
16. [ACCEPTANCE_CRITERIA.md](ACCEPTANCE_CRITERIA.md) — Part 0.2 completion checklist and cross-document verification criteria
17. [PART_0_2_HANDOVER.md](PART_0_2_HANDOVER.md) — Part 0.2 completion handover summary
