# Index & Unique Constraint Strategy — Part 0.3.2

All indexes use MySQL `9.1.0` `InnoDB` B-Tree structures (`utf8mb4_unicode_ci` safe key prefix lengths within `3072` bytes). No redundant single-column indexes are added where a composite index already starts with that exact leftmost column.

---

## 1. Unique Constraints (`20` Physical Unique Indexes Across `19` Table Constraints)

| # | Table | Constraint Name | Column(s) | Business / Architectural Purpose |
|---|---|---|---|---|
| 1 | `buses` | `uq_buses_bus_number` | `bus_number` | Enforces unique physical Bus Number (`DEC-R03`: editable safely because `buses.id` is immutable). |
| 2 | `routes` | `uq_routes_route_name` | `route_name` | Prevents duplicate route labels (case-insensitive under `utf8mb4_unicode_ci`). |
| 3 | `routes` | `uq_routes_origin_dest` | `origin_city, destination_city` | Enforces distinct directional pairs (`Jodhpur -> Jaipur` vs `Jaipur -> Jodhpur`). |
| 4 | `other_offices` | `uq_other_offices_name` | `office_name` | Prevents duplicate external partner travel offices. |
| 5 | `bookings` | `uq_bookings_reference` | `booking_reference` | Guarantees unique booking reference lookup and deletion log audit anchor (`DEC-B05-log`). |
| 6 | `bookings` | `uq_bookings_identity_scope` | `id, bus_id, travel_date, route_id` | **Candidate composite unique key (`Correction A`):** enables InnoDB composite FK `fk_booking_seats_parent_scope` guaranteeing child seats always match parent Booking Bus/Date/Route. |
| 7 | `booking_seats` | `uq_booking_seats_slot` | `bus_id, travel_date, route_id, seat_number` | **Physically enforces `DEC-B01` across ALL booking types (`direct_office`, `agent`, `other_office`):** prevents two active bookings from claiming the same Seat Number on the same Bus (`buses.id NOT NULL`), Travel Date, and Route, even under concurrent submissions. |
| 8 | `booking_payments` | `uq_booking_payments_ref` | `payment_reference` | Guarantees unique customer payment receipt/reversal/replacement code (`DEC-P06`). |
| 9 | `booking_payments` | `uq_bp_reversed_payment` | `reversed_payment_id` | **Prevents double-reversal (`Correction B`):** only `entry_type = 'reversal'` sets `reversed_payment_id` (non-reversals are `NULL`), guaranteeing each superseded payment can be reversed at most once. |
| 10 | `booking_payments` | `uq_bp_replacement_for_reversal` | `replacement_for_reversal_id` | **1:1 reversal-to-replacement pairing (`Correction B`):** enforces one replacement per contra reversal (if multi-replacement splitting is ever requested later beyond `DEC-P06`, mark `PENDING BUSINESS-OWNER APPROVAL`). |
| 11 | `customer_credits` | `uq_customer_credits_ref` | `credit_reference` | Guarantees unique unallocated customer credit reference (`DEC-P05`). |
| 12 | `owner_vouchers` | `uq_owner_vouchers_number` | `voucher_number` | Unique printed Owner PDF voucher number. |
| 13 | `owner_vouchers` | `uq_owner_vouchers_bus_period` | `bus_id, period_start_date, period_end_date` | **Enforces `DEC-V02`:** physically blocks creating a duplicate Owner Voucher for the exact same Bus and sequential date range. |
| 14 | `owner_voucher_bookings` | `uq_ovb_voucher_booking` | `owner_voucher_id, booking_id` | Prevents linking the same booking twice into one voucher. |
| 15 | `owner_payments` | `uq_owner_payments_ref` | `payment_reference` | Unique Owner settlement reference (`DEC-S02`). |
| 16 | `other_office_payments` | `uq_other_office_payments_ref` | `payment_reference` | Unique Other Office settlement reference (`DEC-O01`). |
| 17 | `supply_items` | `uq_supply_items_code` | `code` | Enforces distinct supply item catalog codes (`bedsheet_set`, `water_bottle_kit`). |
| 18 | `daily_bus_supplies` | `uq_daily_bus_supplies_slot` | `bus_id, issue_date, supply_item_id` | **Physically enforces daily supply cap:** max `1` Bedsheet Set (`₹400`) and max `1` Water Bottle Kit (`₹150`) per bus per day. |
| 19 | `office_expense_categories` | `uq_expense_categories_name` / `slug` | `name` / `slug` | Protects the `8` canonical expense categories (`DEC-E01`). |

*(Total **`20`** physical unique indexes counting `name` and `slug` separately on `office_expense_categories`.)*

---

## 2. Composite & Lookup Indexes (Query Pattern & Left-Most Prefix Reasoning)

| # | Table | Index Name | Column Order | Primary Query Pattern Served & Left-Most Reasoning |
|---|---|---|---|---|
| 1 | `bus_owners` | `idx_bus_owners_active_name` | `is_active, name` | Active Owner dropdown lists & Owner search sorted by name. |
| 2 | `buses` | `idx_buses_owner_active` | `owner_id, is_active` | Filter Bus Master by Owner (owner detail multi-bus view) + FK join support. |
| 3 | `routes` | `idx_routes_active_name` | `is_active, route_name` | Active directional route selector on Booking form. |
| 4 | `travel_agents` | `idx_travel_agents_active_name` | `is_active, name` | Active Agent dropdown on Agent Booking form. |
| 5 | `other_offices` | `idx_other_offices_settled_active` | `is_settled, is_active` | Dashboard pending Other Office alert & unsettled office filters. |
| 6 | `bookings` | `idx_bookings_bus_date` | `bus_id, travel_date, route_id` | Bus-wise bookings, per-bus Owner Voucher aggregation, and `DEC-V03` distinct `(bus_id, travel_date, route_id)` Trip Count in a single index range scan! |
| 7 | `bookings` | `idx_bookings_owner_date` | `owner_id, travel_date, bus_id` | **Owner Ledger date-wise lookup:** fast Bus-wise & Owner-wise gross fare / commission sums (`owner_id IS NOT NULL` excludes `other_office`). |
| 8 | `bookings` | `idx_bookings_other_office_date` | `other_office_id, travel_date` | **Other Office Ledger date-wise lookup:** fast office-wise & date-filtered `90%` payable calculation (`other_office_id IS NOT NULL`). |
| 9 | `bookings` | `idx_bookings_type_date` | `booking_type, travel_date` | Dashboard & Commission Reports (`Direct Office` `10%`, `Agent` `5%+10%`, `Other Office` `10%+90%` over period). |
| 10 | `bookings` | `idx_bookings_agent_date` | `travel_agent_id, travel_date` | Agent Performance & Commission Payable report by date range. |
| 11 | `bookings` | `idx_bookings_date_route` | `travel_date, route_id` | Date-wise & Route-wise booking search and Route Analytics. |
| 12 | `bookings` | `idx_bookings_customer_mobile` | `customer_mobile, travel_date` | Booking lookup by customer phone number without a separate Customer Master (`DEC-B02`). |
| 13 | `booking_seats` | `idx_booking_seats_parent_scope` | `booking_id, bus_id, travel_date, route_id` | Backs InnoDB 4-column composite FK `fk_booking_seats_parent_scope` AND serves child seat lookup by `WHERE booking_id = ?` via leftmost prefix. *(Seat uniqueness scan uses `uq_booking_seats_slot`.)* |
| 14 | `booking_payments` | `idx_bp_booking_date` | `booking_id, payment_date` | **Booking payment lookup:** calculates net `SUM(amount)` & installment list per booking (`1:N`). |
| 15 | `booking_payments` | `idx_bp_channel_date` | `collection_channel, payment_date` | **Cash Collection Mix & Direct Owner lookup:** isolates `office_agency` cash vs `direct_owner_driver` receipts by date. |
| 16 | `booking_payments` | `idx_bp_root_payment` | `root_payment_id, created_at` | Retrieves complete multi-step correction chain (`original + reversals + replacements`) in 1 flat indexed lookup (`reversed_payment_id` & `replacement_for_reversal_id` are already indexed by their `UNIQUE` constraints!). |
| 17 | `customer_credits` | `idx_credits_mobile_status` | `customer_mobile, status` | Locate unallocated Customer Credit by mobile number (`DEC-P05`). |
| 18 | `customer_credits` | `idx_credits_source_booking` | `source_booking_id` | FK index + trace credit back to source booking (`ON DELETE SET NULL`). |
| 19 | `owner_vouchers` | `idx_ov_owner_period` | `owner_id, period_start_date, period_end_date` | **Owner voucher period lookup** across an Owner's buses & prior unpaid balance list (`DEC-S04`). |
| 20 | `owner_vouchers` | `idx_ov_status_issue` | `workflow_status, settlement_status, issue_date` | Dashboard pending/unsettled voucher alerts & flagged negative payable (`is_negative_payable_flagged` or status filters). |
| 21 | `owner_voucher_bookings` | `idx_ovb_booking` | `booking_id, owner_voucher_id` | O(1) **Finalized Voucher guard check** before Booking permanent deletion (`DEC-B05`) or Payment edit/reversal (`DEC-P06`). |
| 22 | `owner_payments` | `idx_op_owner_bus_date` | `owner_id, bus_id, payment_date` | **Owner ledger date-wise lookup** for pre-voucher partial payouts (`DEC-S02`). |
| 23 | `owner_payments` | `idx_op_voucher` | `owner_voucher_id, payment_date` | Lists prior payouts cleanly on Owner Voucher PDF & internal view without duplication (`DEC-S05`). |
| 24 | `other_office_payments` | `idx_oop_office_date` | `other_office_id, payment_date` | **Other Office ledger date-wise lookup:** fast `Paid Amount` & deletion credit balance calculation (`DEC-O01`). |
| 25 | `daily_bus_supplies` | `idx_supplies_date_bus` | `issue_date, bus_id` | Daily `Bus Kit Entry` screen load by selected date (`Bus` list left-joined to today's entries). *(`uq_daily_bus_supplies_slot` already starts with `bus_id, issue_date` for Owner Voucher period scans!)* |
| 26 | `daily_bus_supplies` | `idx_supplies_owner_date` | `owner_id, issue_date` | **Owner ledger date-wise lookup** for live supply deductions across Owner's buses (`DEC-SP04`). |
| 27 | `office_expenses` | `idx_expenses_date_category` | `expense_date, category_id` | **Expense month-wise lookup (`DEC-E02`):** fast range scan for `YEAR/MONTH(expense_date)` and Expense Breakdown chart. |
| 28 | `booking_deletion_logs` | `idx_deletion_logs_date` | `deleted_at, deleted_by` | Non-financial deletion activity log timeline (`DEC-B05-log`). |
| 29 | `booking_deletion_logs` | `idx_deletion_logs_ref` | `booking_reference` | Verify when/who deleted a specific past booking reference. |

---

## 3. Composite Column Order Decisions

1. **Why `daily_bus_supplies` has BOTH `uq(bus_id, issue_date, supply_item_id)` AND `idx(issue_date, bus_id)`:**
   - Voucher and Owner Ledger queries filter by **one Bus over a Date range** (`WHERE bus_id = ? AND issue_date BETWEEN ? AND ?`) → satisfied directly by the left-most prefix of `uq(bus_id, issue_date, supply_item_id)`.
   - The daily `Bus Kit Entry` screen filters by **one Date across all Buses** (`WHERE issue_date = ?`) → cannot use a `bus_id`-first index cleanly, so `idx(issue_date, bus_id)` provides a pure range scan.
2. **Why `booking_seats` places `(bus_id, travel_date, route_id, seat_number)` in that exact order:**
   - Queries loading booked seats for a specific trip (`WHERE bus_id = ? AND travel_date = ? AND route_id = ?`) use the exact 3-column leftmost prefix of the unique key with zero redundant secondary index needed.
3. **Why `bookings` separates `idx_bookings_owner_date` (`owner_id, travel_date, bus_id`) and `idx_bookings_other_office_date` (`other_office_id, travel_date`):**
   - Keeps **Owner Ledger** (`owner_id IS NOT NULL`) and **Other Office Ledger** (`other_office_id IS NOT NULL`) scans mutually exclusive and tiny, avoiding full scans of unrelated booking types.
4. **Why FK user attribution columns (`created_by`, `updated_by`, `finalized_by`, etc.) keep MySQL auto-generated FK indexes:**
   - `InnoDB` automatically requires/creates indexes on FK columns; explicit reporting composite indexes above handle all multi-column analytical filters without bloating write amplification.

---

## 4. Exact Duplicate Period vs Custom Overlap Advisory (`Correction 4`)

| Behavior | Enforcement Layer | Rule Basis | Exact Behavior & Boundaries |
|---|---|---|---|
| **Exact Duplicate Period Prevention** | Physical `UNIQUE(bus_id, period_start_date, period_end_date)` (`uq_owner_vouchers_bus_period`) + UI `"already exists"` indicator | **Approved Business Rule (`DEC-V02`)** | Hard-blocks recreating the exact same date range for a Bus in normal workflow (`draft`, `finalized`, or `reopened`). Modifying an existing period uses `Reopen` in place rather than inserting a duplicate row. |
| **Custom Period Overlap Advisory Warning** | Non-blocking preview query (`WHERE bus_id = ? AND period_start_date <= ? AND period_end_date >= ?`) | **Architectural Recommendation (`ADR-DB-12` / `PDR-11`)** | Scans `uq_owner_vouchers_bus_period` prefix (`bus_id, period_start_date`) when Admin enters a `custom` period, alerting Admin if dates overlap another existing voucher for that Bus. **Non-blocking:** does NOT introduce complex interval locking, does NOT silently block creation, and does NOT auto-adjust voucher dates. |

---

## 5. Minor Route Constraint Observation (`utf8mb4_unicode_ci`)

- **`UNIQUE(route_name)` vs `UNIQUE(origin_city, destination_city)`:**
  - Under `utf8mb4_unicode_ci`, comparisons are **case-insensitive (`_ci`)** and **accent-insensitive**: `'Jodhpur'`, `'jodhpur'`, and `'JODHPUR'` collide cleanly as duplicates while `'Jodhpur' -> 'Jaipur'` and `'Jaipur' -> 'Jodhpur'` remain distinct directional rows.
  - Because `utf8mb4_unicode_ci` does **not** equate an ASCII hyphen (`-`) with an en-dash (`–`) or collapse internal multiple spaces, relying solely on `UNIQUE(route_name)` could fail to catch `'Jodhpur - Jaipur'` vs `'Jodhpur – Jaipur'`. Enforcing **`UNIQUE(origin_city, destination_city)`** alongside trimmed/standardized input normalization ensures directional route uniqueness cannot be bypassed by separator formatting, without introducing any new route business rules.
