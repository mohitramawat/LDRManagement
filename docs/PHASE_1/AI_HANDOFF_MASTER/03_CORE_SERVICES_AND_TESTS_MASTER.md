# 03 — Implemented Core Business Services & Tests Master

**Current Milestone:** **Phase 1 Task 03 COMPLETE & VERIFIED**  
**Test Status:**
- **SQLite Suite (`phpunit.xml`):** **`23 passed / 23 total (310 assertions)`**
- **MySQL `9.1.0` Suite (`phpunit.mysql.xml` on `ldr_travels_test`):** **`29 passed / 29 total (284 assertions)`**

---

## 1. Support Utilities & Confidential DTO (`Implemented`)

- **`App\Services\Support\MonetaryCalculator`:** Exact base-10 `bcmath` arithmetic with deterministic 2-decimal half-up rounding (`normalize`, `add`, `sub`, `mul`, `negate`, `percent`, `cmp`, `maxZero`, `isPositive`). Never uses PHP floats for financial totals.
- **`App\Services\Support\ReferenceNumberGenerator`:** Collision-safe unique references inside active transactions (`BK-`, `PAY-`, `CRD-`, `VCH-`, `OP-`, `OOP-YYYYMMDD-XXXXXX`).
- **`App\DTOs\OwnerVoucherPdfDto`:** Immutable readonly DTO constructed via `OwnerVoucherPdfDto::fromVoucher($voucher)`. **Physically excludes `gross_fare_total`, `ldr_commission_total`, and `agent_commission_total`** so Owner PDF views can never leak agency margins.

---

## 2. Implemented Core Transactional Services (`app/Services/` — `8` Services)

| Service | Key Implemented Public Methods | Key Enforced Invariants |
|---|---|---|
| **`BookingService`** | `create($data, $actor)`, `update($bookingId, $data, $actor)`, `permanentDelete($bookingId, $actor)`, `getOccupiedSeats($busId, $travelDate, $routeId)` | Supports `from_city_id`/`to_city_id`, `origin_city`/`destination_city`, or active `route_id` validated strictly against active `City` master (auto-creates directional `Route` if missing; blocks inactive/same-city). Enforces mandatory `bus_id`, inline customer fields, `other_office` `owner_id = null`, `uq_booking_seats_slot`, Admin-only `update`/`permanentDelete`, Finalized Voucher lock guard, reverse-ID payment deletion (`ORDER BY id DESC`), and non-financial `BookingDeletionLog`. |
| **`BookingPaymentService`** | `recordPayment($bookingId, $data, $actor, $confirmExcessCredit = false)`, `updateDirect($paymentId, $data, $actor)`, `reverseAndReplace($supersededId, $data, $actor)`, `resolveCustomerCredit($creditId, $admin, $notes = null)`, `getBookingPaymentSummary($bookingId)` | Enforces `1 payment = 1 booking`, locks parent `Booking` (`lockForUpdate()`), separates `office_agency` vs `direct_owner_driver`, halts excess above outstanding unless explicit Admin confirmation (`CustomerCredit`), blocks `updateDirect`/`reverseAndReplace` if booking belongs to a `finalized` voucher, and enforces `PDR-09` (`reversal = -superseded`, matching `collection_channel`, `1:1` replacement, true `payment` root). |
| **`DailyBusSupplyService`** | `issue($data, $actor)`, `issueBatch($busId, $issueDate, $itemCodes, $actor, $notes = null)`, `update($supplyId, $data, $actor)`, `delete($supplyId, $actor)` | Enforces `1`/bus/day cap (`Bedsheet ₹400`, `Water Bottle ₹150`), rate snapshots, Admin edits/deletes anytime (`DEC-SP01`–`SP04`), and returns overlapping finalized vouchers as advisory metadata without altering finalized voucher snapshots. |
| **`OwnerLedgerService`** | `getOwnerSummary($ownerId, $fromDate = null, $toDate = null, $busId = null)`, `recordPayment($data, $actor)` | Aggregates `Booking::onlyDirectAndAgent()` ONLY (`other_office` excluded), live `DailyBusSupply`, `direct_owner_driver` receipts, pre-voucher & voucher-linked `OwnerPayment`s, negative payable flag, `Agency Commission Receivable`, and separate `prior_unpaid_voucher_balance` (`DEC-S04`). Refreshes voucher `remaining_payable` & `settlement_status` when `owner_voucher_id` is provided. |
| **`OwnerVoucherService`** | `resolvePeriodDates($periodType, $startDate = null, $endDate = null, $anchorDate = null)`, `preview(...)`, `createDraft($data, $actor)`, `finalize($voucherId, $admin)`, `reopen($voucherId, $admin, $reason = null)`, `toPdfDto($voucher)` | Enforces per-bus vouchers (`last_7_days`, `last_10_days`, `one_month`, `custom`), blocks exact duplicate `(bus_id, start, end)` (`DEC-V02`), returns non-blocking custom overlap warnings (`ADR-DB-12`), computes `DEC-V03` distinct trip/seat counts, freezes snapshot + attaches unlinked `owner_payments` on `finalize` (`DEC-SP04` Option A), preserves payments without duplication on Admin-only `reopen` (`DEC-S05`). |
| **`OtherOfficeLedgerService`** | `getLedgerSummary($otherOfficeId, $fromDate = null, $toDate = null)`, `recordPayment($otherOfficeId, $data, $actor)`, `toggleSettled($otherOfficeId, $isSettled)` | Computes monetary `Payable`, `Paid`, `Remaining = max(Payable - Paid, 0)`, and `Credit = max(Paid - Payable, 0)` independently of `is_settled` and surviving deleted bookings (`DEC-O01`). Zero Bus Owner linkage. |
| **`OfficeExpenseService`** | `create($data, $actor)`, `update($expenseId, $data, $actor)`, `delete($expenseId, $actor)`, `getMonthlySummary($year, $month)` | Enforces active category from `8` approved categories, Admin edit/delete, and `expense_date`-driven monthly category sums (`DEC-E02`). |
| **`DashboardAnalyticsService`** | `getSummary($fromDate = null, $toDate = null)` | Computes `total_bookings`, `total_seats_sold`, `gross_ticket_sales`, `ldr_commission_income` (Direct `10%` + Agent `5%` + Other Office `10%` ONLY), distinct `agent_commission_total` & `other_office_share_total`, `office_collection` (`office_agency` only; Cash/UPI/Other modes), `direct_owner_receipts`, `office_expenses`, `net_office_income = ldr_commission_income - office_expenses`, cumulative `pending_owner_payable`, `pending_other_office_payable` (ignores `is_settled`), and `unallocated_customer_credits`. |

---

## 3. Existing Verification Test Suite (`tests/`)

- `tests/Unit/DomainModelFoundationTest.php` + `ExampleTest.php`: `19`-model table/PK/timestamps parity, backed Enum values, `OtherOfficePayment` isolation, `MonetaryCalculator` precision.
- `tests/Feature/AuthenticationTest.php`, `PublicWebsiteTest.php`, `EloquentDomainRelationshipsTest.php`, `CoreBusinessServicesTest.php`: Public website, Fortify auth, all model relationships, all `3` booking types, seat conflicts, installments/channels/credits/`PDR-09` chains, supplies/`DEC-SP04` voucher immutability/reopen/PDF DTO, Other Office `DEC-O01` credit, expenses, and dashboard metrics.
- `tests/MySQL/MySqlIntegrationTest.php`, `DatabaseFoundationSchemaTest.php`: MySQL `9.1.0` `CHECK` constraints, `fk_booking_seats_parent_scope`, unique constraints, FK delete actions, idempotent seeders, absent `passenger_notes`.
