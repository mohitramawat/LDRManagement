# Seeder & Initial Master Data Plan — Part 0.3.3

Defines the strict, idempotent initial data seeding strategy compatible with the existing Part 0.1 `RoleSeeder` & `DatabaseSeeder` without inventing operational records or overwriting existing authentication credentials.

---

## 1. Existing Spatie Permission & Authentication Foundation

Inspected `database/seeders/RoleSeeder.php` & `database/seeders/DatabaseSeeder.php`:
- `RoleSeeder` already seeds idempotently (`Role::firstOrCreate(['name' => ..., 'guard_name' => 'web'])`) the three base roles:
  1. `Admin`
  2. `Booking Staff`
  3. `Accounts Staff`
- **Initial Release Rule (`DEC-U01`):** Only the **single `Admin` account** operates initially with full access across all modules.
  - Retain `Booking Staff` and `Accounts Staff` rows in `roles` untouched (dormant for future `DEC-U02` activation; do not delete them or build staff dashboards initially).
  - Wait until granular permission slugs are finalized alongside `RoleSeeder` / future `PermissionSeeder` without creating duplicate `(name, guard_name)` rows (`roles_name_guard_name_unique`, `permissions_name_guard_name_unique`). Call `app(PermissionRegistrar::class)->forgetCachedPermissions()` before/after permission sync.
  - **Strict Admin Credential Protection:** Never overwrite existing `users` passwords, emails, or `model_has_roles` assignments inside seeders. Provision initial Admin safely via `firstOrCreate` ONLY if no Admin user exists (or via secure Artisan setup/tinker workflow), never resetting existing production Admin credentials.

---

## 2. Initial System Catalog Seeders Required (`Idempotent`)

### 2.1 `SupplyItemSeeder` → Table `supply_items`
Seeds the exact `2` approved daily supply items using `firstOrCreate(['code' => ...], [...])` so re-running never duplicates rows AND never overwrites future Admin rate adjustments (`apply only on missing code`):

| `code` *(Unique Key)* | `name` | `default_rate` (`₹`) | `daily_limit` | `is_active` |
|---|---|---:|---:|---|
| `bedsheet_set` | `Bedsheet Set` | `400.00` | `1` | `1` |
| `water_bottle_kit` | `Water Bottle Kit` | `150.00` | `1` | `1` |

*(Daily issue records in `daily_bus_supplies` still snapshot `applied_rate` independently at creation time.)*

### 2.2 `OfficeExpenseCategorySeeder` → Table `office_expense_categories`
Seeds the exact `8` approved categories (`DEC-E01`) using `firstOrCreate(['slug' => ...], [...])`:

| # | `slug` *(Unique Key)* | `name` | `is_active` |
|---:|---|---|---|
| 1 | `office_rent` | `Office Rent` | `1` |
| 2 | `electricity` | `Electricity` | `1` |
| 3 | `tea_pantry` | `Tea / Pantry` | `1` |
| 4 | `internet_phone` | `Internet / Phone` | `1` |
| 5 | `stationery` | `Stationery` | `1` |
| 6 | `inventory` | `Inventory` | `1` |
| 7 | `cleaning_materials` | `Cleaning Materials` | `1` |
| 8 | `other_office_expenses` | `Other Office Expenses` | `1` |

---

## 3. Operational Tables Explicitly Excluded from Initial Seeding

Per strict scope rules, production/initial seeders **MUST NEVER invent or insert**:
- Fake or sample **Bus Owners** (`bus_owners`)
- Fake or sample **Buses** (`buses`) — *(do not seed hardcoded sample plates from legacy `Bus Kit Entry.html`!)*
- Fake or sample **Routes** (`routes`)
- Fake or sample **Travel Agents** (`travel_agents`)
- Fake or sample **Other Offices** (`other_offices`)
- Synthetic **Bookings**, **Payments**, **Vouchers**, **Daily Supplies**, or **Office Expenses**
- Historical **Opening Balances** (`DEC-S03`: all Owner ledgers start at `₹0`)

*(Real business masters are entered manually by the Admin through the UI once deployed; automated tests use ephemeral Laravel Factories restricted strictly to the isolated test database `ldr_travels_test` / SQLite `:memory:`.)*

---

## 4. `DatabaseSeeder` Execution & Idempotency Guarantees

1. **Order inside `DatabaseSeeder::run()`:**
   - `RoleSeeder::class` (existing — `Admin`, `Booking Staff`, `Accounts Staff`)
   - *(Future permission sync seeder for `Admin` role when Phase 1 RBAC permissions are defined)*
   - `SupplyItemSeeder::class` (`bedsheet_set`, `water_bottle_kit`)
   - `OfficeExpenseCategorySeeder::class` (`8` categories)
2. **Safe Re-Run Rules:**
   - Every seeder uses `firstOrCreate` keyed by immutable unique identifiers (`name`+`guard_name`, `code`, `slug`).
   - **No `truncate()`, `DB::table(...)->delete()`, or `updateOrCreate()` that overwrites modified production values.**
   - Re-running `php artisan db:seed` on a live production database must be a **safe zero-diff no-op** for existing records.
