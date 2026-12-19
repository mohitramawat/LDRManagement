# 02 — Implemented Database Schema, Models & Enums Master

**Current Milestone:** **Phase 1 Tasks 01 & 02 COMPLETE & VERIFIED**  
**Database Engine:** MySQL `9.1.0` (`InnoDB`, `utf8mb4_unicode_ci`, port `3308`)  
**Databases:**
- **`ldr_travels` (`.env`):** Main dev DB — **`35` tables** (`migrations = 26`), **migrated & seeded cleanly** (`52` cities, `8` expense categories, `2` supply items, `3` roles, `email_otps = 0` preserved). **NEVER run `migrate:fresh` or destructive commands on `ldr_travels`.**
- **`ldr_travels_test` (`.env.testing`, `phpunit.mysql.xml`):** Isolated MySQL test DB — **`34` tables** (`migrations = 25`), used by automated tests with `RefreshDatabase`.

---

## 1. Migrations Inventory (`database/migrations/` — `25` Files)

- **`6` Original Phase 0 Migrations (Untouched):**
  - `0001_01_01_000000_create_users_table` (`users`, `password_reset_tokens`, `sessions`)
  - `0001_01_01_000001_create_cache_table` (`cache`, `cache_locks`)
  - `0001_01_01_000002_create_jobs_table` (`jobs`, `job_batches`, `failed_jobs`)
  - `2026_12_08_064642_add_two_factor_columns_to_users_table`
  - `2026_12_08_064643_create_passkeys_table`
  - `2026_12_08_064720_create_permission_tables` (Spatie `roles`, `permissions`, pivots)
  - *(Legacy `email_otps` table + its #7 migration record in `ldr_travels` are permanently retained untouched per `PDR-02`.)*
- **`19` Phase 1 Migrations (Topological Order `2026_12_19_000101` – `000119`):**
  - `000101` `bus_owners` | `000102` `routes` (`uq_routes_route_name`, `uq_routes_origin_dest`) | `000103` `travel_agents`
  - `000104` `other_offices` (`is_settled`, `settled_at`) | `000105` `supply_items` (`uq_supply_items_code`) | `000106` `office_expense_categories` (`uq_expense_categories_name/slug`)
  - `000107` `buses` (`owner_id` FK, `uq_buses_bus_number`, NO `route_id`) | `000108` `office_expenses` | `000109` `daily_bus_supplies` (`uq_daily_bus_supplies_slot`)
  - `000110` `bookings` (`bus_id NOT NULL`, `owner_id NULL`, `uq_bookings_reference`, `uq_bookings_identity_scope(id, bus_id, travel_date, route_id)`, NO `passenger_notes`)
  - `000111` `owner_vouchers` (`uq_owner_vouchers_number`, `uq_owner_vouchers_bus_period`)
  - `000112` `booking_seats` (`fk_booking_seats_parent_scope` 4-col composite FK `CASCADE/CASCADE` → `bookings`, `uq_booking_seats_slot`)
  - `000113` `booking_payments` (`3` `RESTRICT/RESTRICT` self-FKs + MySQL `CHECK`s `chk_bp_amount_nonzero`, `chk_bp_entry_semantics`)
  - `000114` `customer_credits` (`source_booking_id ON DELETE SET NULL`)
  - `000115` `owner_voucher_bookings` (`booking_id ON DELETE RESTRICT`)
  - `000116` `owner_payments` (`owner_voucher_id` nullable) | `000117` `other_office_payments` (`other_office_id` only) | `000118` `booking_deletion_logs` (`$timestamps = false`)
  - `000119` `cities` (`name VARCHAR(80)` `uq_cities_name`, `is_active`, `idx_cities_active_name`)

---

## 2. Implemented Eloquent Models (`app/Models/` — `User.php` + `19` New Models)

| Model | Table | Key Relations & Notes |
|---|---|---|
| `User` *(Original)* | `users` | `HasFactory`, `HasRoles`, `Notifiable`, `MustVerifyEmail` |
| `BusOwner` | `bus_owners` | `buses()`, `bookings()`, `dailyBusSupplies()`, `ownerVouchers()`, `ownerPayments()` |
| `City` | `cities` | `originRoutes()` (`origin_city -> name`), `destinationRoutes()` (`destination_city -> name`) |
| `Route` | `routes` | `originCity()` (`origin_city -> name`), `destinationCity()` (`destination_city -> name`), `bookings()`, `bookingSeats()` |
| `TravelAgent` | `travel_agents` | `bookings()` |
| `OtherOffice` | `other_offices` | `bookings()`, `otherOfficePayments()`, `is_settled` bool, `settled_at` datetime |
| `SupplyItem` | `supply_items` | `code` → `SupplyItemCode`, `default_rate` decimal:2, `daily_limit` int, `dailyBusSupplies()` |
| `OfficeExpenseCategory` | `office_expense_categories` | `slug` → `OfficeExpenseCategorySlug`, `officeExpenses()` |
| `Bus` | `buses` | `owner()`, `bookings()`, `bookingSeats()`, `dailyBusSupplies()`, `ownerVouchers()`, `ownerPayments()` |
| `OfficeExpense` | `office_expenses` | `category()`, `createdBy()`, `updatedBy()`, `expense_date` date, `amount` decimal:2 |
| `DailyBusSupply` | `daily_bus_supplies` | `bus()`, `owner()`, `supplyItem()`, `issuedBy()`, `updatedBy()` |
| `Booking` | `bookings` | `bus()`, `route()`, `owner()`, `travelAgent()`, `otherOffice()`, `seats()`, `payments()`, `customerCredits()`, `ownerVoucherBookings()`, `scopeOnlyDirectAndAgent()`, `scopeOnlyOtherOffice()` |
| `BookingSeat` | `booking_seats` | `booking()`, `bus()`, `route()` |
| `BookingPayment` | `booking_payments` | `booking()`, `reversedPayment()`, `reversal()`, `replacementForReversal()`, `replacement()`, `rootPayment()`, `chainEntries()`, `recordedBy()`, `updatedBy()` |
| `CustomerCredit` | `customer_credits` | `sourceBooking()`, `adminConfirmedBy()` |
| `OwnerVoucher` | `owner_vouchers` | `bus()`, `owner()`, `voucherBookings()`, `ownerPayments()`, `finalizedBy()`, `reopenedBy()`, `createdBy()` |
| `OwnerVoucherBooking` | `owner_voucher_bookings` | `ownerVoucher()`, `booking()` |
| `OwnerPayment` | `owner_payments` | `owner()`, `bus()`, `ownerVoucher()`, `recordedBy()` |
| `OtherOfficePayment` | `other_office_payments` | `otherOffice()`, `recordedBy()` *(STRICTLY zero BusOwner/Voucher/Booking methods)* |
| `BookingDeletionLog` | `booking_deletion_logs` | `$timestamps = false`, `deletedBy()`, `deleted_at` datetime |

---

## 3. Implemented Backed Enums (`app/Enums/` — `11` Enums) & Seeders (`database/seeders/`)

- **Enums:** `BookingType`, `BookingPaymentMode`, `UpiProvider`, `BookingCollectionChannel`, `BookingPaymentEntryType`, `CustomerCreditStatus`, `OwnerVoucherStatus`, `OwnerVoucherSettlementStatus`, `OwnerVoucherPeriod`, `SupplyItemCode`, `OfficeExpenseCategorySlug`.
- **Seeders (`DatabaseSeeder.php`):** `RoleSeeder` (`3` roles), `SupplyItemSeeder` (`Bedsheet Set ₹400`, `Water Bottle Kit ₹150`), `OfficeExpenseCategorySeeder` (`8` categories), and `CitySeeder` (`52` deduplicated approved locations). All seeders are strictly idempotent (`no duplicate rows`, never overwrite modified rates).
