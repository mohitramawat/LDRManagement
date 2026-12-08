# Proposed Laravel 13 Application Structure — Part 0.4.1

**Status:** **`PROPOSED ARCHITECTURE ONLY`** *(Zero new PHP, Blade, Policy, Enum, DTO, Service, or route files have been created in Part 0.4.1. All items marked `[PROPOSED]` do **not** exist in the repository yet.)*

Builds directly onto the existing Part 0.1 directory scaffold (`app/Actions/Fortify/`, `app/Http/`, `app/Models/`, `app/Services/`, `resources/views/`, `routes/web.php`).

---

## 1. Proposed Directory & Namespace Organization

```text
ldr-travels/
├── app/
│   ├── Actions/
│   │   └── Fortify/                     [EXISTING — Keep untouched]
│   ├── DTOs/                            [PROPOSED — Typed data carriers]
│   │   └── OwnerVoucherPdfDto.php       (Strictly excludes LDR commission %/₹ & profit)
│   ├── Enums/                           [PROPOSED — Backed string enums matching SQL ENUMs]
│   │   ├── BookingType.php              (direct_office | agent | other_office)
│   │   ├── CollectionChannel.php        (office_agency | direct_owner_driver)
│   │   ├── PaymentEntryType.php         (payment | reversal | replacement)
│   │   ├── PaymentMode.php              (cash | upi | bank_transfer | card | other)
│   │   ├── VoucherWorkflowStatus.php    (draft | finalized | reopened)
│   │   └── VoucherSettlementStatus.php  (not_settled | settled)
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Controller.php           [EXISTING]
│   │   │   └── Admin/                   [PROPOSED — Thin HTTP controllers]
│   │   │       ├── DashboardController.php
│   │   │       ├── AnalyticsController.php
│   │   │       ├── BusOwnerController.php
│   │   │       ├── BusController.php
│   │   │       ├── RouteController.php
│   │   │       ├── TravelAgentController.php
│   │   │       ├── OtherOfficeController.php
│   │   │       ├── BookingController.php
│   │   │       ├── BookingPaymentController.php
│   │   │       ├── CustomerCreditController.php
│   │   │       ├── DailyBusSupplyController.php
│   │   │       ├── OwnerLedgerController.php
│   │   │       ├── OwnerVoucherController.php
│   │   │       ├── OwnerPaymentController.php
│   │   │       ├── OtherOfficeLedgerController.php
│   │   │       ├── OfficeExpenseController.php
│   │   │       └── NotificationController.php
│   │   ├── Middleware/                  [EXISTING directory — Spatie aliases in bootstrap/app.php]
│   │   └── Requests/                    [PROPOSED — Dedicated FormRequests per entity/action]
│   │       └── Admin/
│   │           ├── StoreBookingRequest.php / UpdateBookingRequest.php
│   │           ├── StoreBookingPaymentRequest.php / ReverseBookingPaymentRequest.php
│   │           ├── StoreOwnerVoucherRequest.php
│   │           ├── StoreOwnerPaymentRequest.php / StoreOtherOfficePaymentRequest.php
│   │           ├── StoreDailySupplyRequest.php / UpdateDailySupplyRequest.php
│   │           └── StoreOfficeExpenseRequest.php / ...MasterRequests
│   ├── Models/
│   │   ├── User.php                     [EXISTING — Keeps HasRoles + MustVerifyEmail]
│   │   ├── BusOwner.php                 [PROPOSED — Matches 18 Part 0.3.2 tables]
│   │   ├── Bus.php
│   │   ├── Route.php
│   │   ├── TravelAgent.php
│   │   ├── OtherOffice.php
│   │   ├── Booking.php
│   │   ├── BookingSeat.php
│   │   ├── BookingPayment.php
│   │   ├── CustomerCredit.php
│   │   ├── OwnerVoucher.php
│   │   ├── OwnerVoucherBooking.php
│   │   ├── OwnerPayment.php
│   │   ├── OtherOfficePayment.php
│   │   ├── SupplyItem.php
│   │   ├── DailyBusSupply.php
│   │   ├── OfficeExpenseCategory.php
│   │   ├── OfficeExpense.php
│   │   └── BookingDeletionLog.php       (Non-financial DEC-B05-log only)
│   ├── Policies/                        [PROPOSED — Action-level authorization]
│   │   ├── BookingPolicy.php
│   │   ├── BookingPaymentPolicy.php
│   │   ├── OwnerVoucherPolicy.php
│   │   ├── DailyBusSupplyPolicy.php
│   │   └── OfficeExpensePolicy.php
│   └── Services/                        [EXISTING empty dir — Business/Financial Transaction Core; classes below are PROPOSED]
│       ├── Support/                     [PROPOSED]
│       │   ├── ReferenceNumberGenerator.php [PROPOSED]
│       │   └── MonetaryCalculator.php       [PROPOSED]
│       ├── BookingService.php           [PROPOSED] (Atomic create/update/seat sync/permanent delete + DEC-B05-log)
│       ├── BookingPaymentService.php    [PROPOSED] (Installments, excess credit confirmation, PDR-09 reversal chain)
│       ├── DailyBusSupplyService.php    [PROPOSED] (1/bus/day cap, rate snapshots, Admin edits)
│       ├── OwnerLedgerService.php       [PROPOSED] (Monetary ledger projections & unpaid balance separation)
│       ├── OwnerVoucherService.php      [PROPOSED] (Sequential check, overlap advisory, finalize snapshot DEC-SP04, Admin reopen, PDF DTO)
│       ├── OtherOfficeLedgerService.php [PROPOSED] (Isolated 90% payable, payments, DEC-O01 credit, manual is_settled status)
│       ├── OfficeExpenseService.php     [PROPOSED] (Month-based aggregation & Net Office Income)
│       └── DashboardAnalyticsService.php [PROPOSED]
├── routes/
│   └── web.php                          [EXISTING public + /dashboard, extended with auth + role:Admin groups]
└── resources/
    └── views/
        ├── layouts/                     [EXISTING — public.blade.php, auth.blade.php, app.blade.php]
        ├── components/                  [EXISTING public/ + PROPOSED portal UI primitives]
        ├── public/                      [EXISTING — home, about, contact]
        ├── auth/                        [EXISTING — Fortify views]
        ├── dashboard.blade.php          [EXISTING — Upgraded to Admin Command Center]
        └── admin/                       [PROPOSED — Clean Blade views per module + Confidential Owner PDF view]
```

---

## 2. Route Organization Blueprint (`routes/web.php`)

1. **Public Website Group *(Untouched Existing Routes)*:**
   - `GET /` → `home`, `GET /about` → `about`, `GET /contact` → `contact`
2. **Fortify Authentication Routes *(Existing Managed by Package)*:**
   - `/login`, `/logout`, `/forgot-password`, `/reset-password`, `/email/verify` (`/register` disabled)
3. **Private Admin Management Portal Group (`middleware(['auth', 'role:Admin'])`):**
   - `/dashboard` (`dashboard`) & `/analytics` (`admin.analytics`)
   - `/admin/masters/{buses,owners,routes,agents,other-offices}`
   - `/admin/bookings` (Direct/Agent, Other Office, Booking History, Edit, Permanent Delete, Independent Rebook)
   - `/admin/payments` & `/admin/customer-credits`
   - `/admin/supplies` (`Bus Kit Entry`, Past History, Supply Reports)
   - `/admin/owner-ledger`, `/admin/owner-payments`, `/admin/owner-vouchers` (including `export-pdf` using `OwnerVoucherPdfDto` ONLY)
   - `/admin/other-office-ledger` (Ledger, Payment Entry, Manual `is_settled` toggle — zero Voucher/PDF routes initially)
   - `/admin/office-expenses`
   - `/admin/notifications` & `/admin/deletion-logs` (`DEC-B05-log`)

---

## 3. Proposed Architectural Design Decisions (`ADR-SYS-01` – `ADR-SYS-10`)

> **Review Status Note:** Every architectural design decision (`ADR-SYS-01` through `ADR-SYS-10`) below is a **`PROPOSED ARCHITECTURE DECISION — AWAITING BUSINESS-OWNER REVIEW`**. None of them alters or reopens already-approved Part 0.2/0.3 business rules or physical database design (`Preserved Alignment` column).

| ADR ID | Review Status | Proposed Architectural Decision | Rationale | Preserved Business / DB Alignment |
|---|---|---|---|---|
| **`ADR-SYS-01`** | `PROPOSED — AWAITING BUSINESS-OWNER REVIEW` | Keep single unified Laravel `13.45` modular monolith (`Blade` + `Alpine.js 3.17.6` + `Tailwind 4.3.5`). | Matches single-office offline operations, eliminates SPA/API sync overhead, guarantees ACID multi-table writes. | `BR-SYS-01`, `BR-SYS-04` *(Approved)* |
| **`ADR-SYS-02`** | `PROPOSED — AWAITING BUSINESS-OWNER REVIEW` | Enforce `5` strict application layers with thin Controllers and transactional `Services`. | Isolates `DB::transaction`, `lockForUpdate()`, `bcmath` calculations, and `PDR-09` cross-row checks from HTTP transport and Blade views. | `PART_0_3_3/DATABASE_TRANSACTION_AND_INTEGRITY_PLAN.md` *(Approved)* |
| **`ADR-SYS-03`** | `PROPOSED — AWAITING BUSINESS-OWNER REVIEW` | Separate the system into `11` cohesive modules with 1:1 non-overlapping table ownership. | Prevents cross-domain leakage between Owner Ledger (`Direct`+`Agent`) and Other Office (`90%`). | `PART_0_3_1` & `PART_0_3_2` *(Approved)* |
| **`ADR-SYS-04`** | `PROPOSED — AWAITING BUSINESS-OWNER REVIEW` | Enforce route-level `auth` + `role:Admin` gate initially while keeping Fortify auth/2FA/passkeys intact, dormant Spatie roles zero-access, and proposed Policies. | Satisfies single-Admin release (`DEC-U01`) without disabling existing auth capabilities or rebuilding code when future staff roles (`DEC-U02`) are activated. | `DEC-U01`, `DEC-U02`, `DEC-U03` *(Approved)* |
| **`ADR-SYS-05`** | `PROPOSED — AWAITING BUSINESS-OWNER REVIEW` | Project `Owner Ledger` and `Other Office Ledger` exclusively from services over canonical tables (zero mirror ledger tables). | Prevents dual-source-of-truth bugs during booking deletes (`DEC-B05`) and supply edits (`DEC-SP04` Option A). | `PDR-12` *(Approved)* |
| **`ADR-SYS-06`** | `PROPOSED — AWAITING BUSINESS-OWNER REVIEW` | Isolate Confidential Owner PDF rendering behind dedicated `OwnerVoucherPdfDto`. | Physically prevents internal `gross_fare_total`, `ldr_commission_total`, or `agent_commission_total` from reaching the Owner PDF Blade template. | `BR-VCH-01`, `UPDATED_VOUCHER_REQUIREMENTS` *(Approved)* |
| **`ADR-SYS-07`** | `PROPOSED — AWAITING BUSINESS-OWNER REVIEW` | Route `Bus Kit Entry` UI through `DailyBusSupplyService` wired to central `Bus` model. | Retains audited mobile-first Alpine card UX while enforcing server `(bus_id, issue_date, supply_item_id)` uniqueness & `DEC-SP04` snapshot safety. | `DAILY_BUS_SUPPLIES_RULES` §7 *(Approved)* |
| **`ADR-SYS-08`** | `PROPOSED — AWAITING BUSINESS-OWNER REVIEW` | Represent `booking_deletion_logs` through dedicated Module `11` rejecting monetary attributes. | Strictly enforces non-financial deletion logging (`who`, `when`, `booking_reference` only). | `DEC-B05-log`, `PDR-16` *(Approved)* |
| **`ADR-SYS-09`** | `PROPOSED — AWAITING BUSINESS-OWNER REVIEW` | Keep `other_offices.is_settled` inside Master/Status updates, completely outside financial ledger formulas. | Honors `other_offices.is_settled` as purely an independent manual status indicator. | Part 0.3.2 Final Correction #1 *(Approved)* |
| **`ADR-SYS-10`** | `PROPOSED — AWAITING BUSINESS-OWNER REVIEW` | Group backed PHP `Enums` cleanly matching MySQL `9.1` `ENUM` columns across FormRequests, Models, and Blade. | Eliminates magic-string bugs across `BookingType`, `CollectionChannel`, `PaymentEntryType`, and voucher statuses. | `LARAVEL_MIGRATION_SPECIFICATIONS` *(Approved)* |
