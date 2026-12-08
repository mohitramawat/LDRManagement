# Part 0.4.1 — Application, Module & Role Architecture

**Project:** Shri L.D. Ramawat Travels Management System (`ldr-travels`)  
**Stage:** Phase 0 — Part 0.4.1 *(Stage 1 of 4)*  
**Task Type:** Architecture Documentation Only *(Zero code, migrations, SQL, or Git changes)*  
**Status:** **`READY FOR BUSINESS-OWNER REVIEW`** *(Stopped strictly before Part 0.4.2)*

---

## 1. Purpose & Scope

Part 0.4.1 establishes the foundational software organization of **LDR-TMS**:
- Monolithic unified Laravel `13.45` application architecture uniting the public site and private Admin management portal
- Layered application responsibilities and request lifecycle
- Clear business module boundaries, data ownership (`18` approved Part 0.3.2 tables + existing `users`/Spatie tables), and cross-module financial isolation rules
- Role & permission architecture honoring **single-Admin initial access (`DEC-U01`)** while keeping existing **Fortify + Spatie Permission** structures ready for deferred multi-user expansion (`DEC-U02`, `DEC-U03`)
- Proposed Laravel `13` folder/namespace structure building directly on Part 0.1 files

---

## 2. Document Index (`PART_0_4_1_APPLICATION_MODULE_ROLE_ARCHITECTURE/` — `6` Files)

1. [README.md](README.md) — Stage scope, approved dependencies, document index, and review gate
2. [APPLICATION_ARCHITECTURE.md](APPLICATION_ARCHITECTURE.md) — Unified application model, frontend/backend split, 5-layer architecture, request lifecycle, shared services, and Mermaid application diagram
3. [MODULE_ARCHITECTURE.md](MODULE_ARCHITECTURE.md) — `11` business modules, responsibilities, table ownership, financial isolation boundaries, and Mermaid module dependency diagram
4. [ROLE_AND_PERMISSION_ARCHITECTURE.md](ROLE_AND_PERMISSION_ARCHITECTURE.md) — Initial single-Admin authorization, Fortify + Spatie middleware (`role`, `permission`, `role_or_permission`), complete initial vs future Permission Matrix, public vs private route boundaries, and Mermaid role/access diagram
5. [LARAVEL_APPLICATION_STRUCTURE.md](LARAVEL_APPLICATION_STRUCTURE.md) — Proposed Laravel `13` folder, namespace, route group, FormRequest, Service, Policy, DTO, and Blade view organization
6. [PART_0_4_1_HANDOVER.md](PART_0_4_1_HANDOVER.md) — Architecture decisions (`ADR-SYS-01`–`ADR-SYS-10`), inspected files, business-rule check, unresolved/deferred items, safety verification, and handover report

---

## 3. Out of Scope in Part 0.4.1

- Detailed workflow sequence algorithms (`Part 0.4.2`), deep backend controller/UI/security/reporting contracts (`Part 0.4.3`), and final full-system integration audit (`Part 0.4.4`)
- Activating `Booking Staff` / `Accounts Staff` dashboards (`DEC-U02` deferred)
- Any PHP, Blade, JS, CSS, SQL, or migration implementation
