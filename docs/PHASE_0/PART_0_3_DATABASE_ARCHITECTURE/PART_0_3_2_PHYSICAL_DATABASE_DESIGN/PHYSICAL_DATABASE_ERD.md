# Physical Database ERD & Relationship Overview — Part 0.3.2

Covers all **`18` proposed new application tables** alongside existing **`users`** (`19` connected tables total; existing Spatie `roles`, `permissions`, `passkeys`, `sessions`, `password_reset_tokens`, and legacy `email_otps` safety hold remain untouched). Every table and FK below matches [TABLE_SPECIFICATIONS.md](TABLE_SPECIFICATIONS.md) and [FOREIGN_KEY_AND_REFERENTIAL_INTEGRITY.md](FOREIGN_KEY_AND_REFERENTIAL_INTEGRITY.md) **1:1**.

---

## 1. High-Level Logical Relationship & Ledger Isolation Diagram

```mermaid
flowchart LR
    subgraph Masters["Master Data (3NF)"]
        OWN["bus_owners"]
        BUS["buses (bus_number editable, id stable)"]
        RTE["routes (directional)"]
        AGT["travel_agents"]
        OTH["other_offices (is_settled toggle)"]
        SUPC["supply_items (₹400 / ₹150)"]
        EXPC["office_expense_categories (8)"]
    end

    subgraph BookingCore["Booking & Collections Core"]
        BKG["bookings (+ inline customer + snapshots)"]
        SEAT["booking_seats (UNIQUE bus+date+route+seat)"]
        BPAY["booking_payments (1:1 booking, Office vs Direct Owner)"]
        CRED["customer_credits (excess unallocated credit)"]
        DLOG["booking_deletion_logs (non-financial DEC-B05-log)"]
    end

    subgraph OwnerAccounting["Bus Owner Domain (Direct + Agent Only)"]
        SUP["daily_bus_supplies"]
        OVCH["owner_vouchers (DEC-SP04 frozen snapshot)"]
        OVB["owner_voucher_bookings (finalized guard)"]
        OPAY["owner_payments (pre-voucher partial payouts)"]
    end

    subgraph OtherOfficeAccounting["Other Office Domain (Isolated 90% Share)"]
        OOPAY["other_office_payments (retained on delete DEC-O01)"]
    end

    subgraph AgencyIncome["LDR Agency Expenses & Net Income"]
        EXP["office_expenses (month by expense_date)"]
    end

    OWN --> BUS
    BUS --> BKG
    RTE --> BKG
    AGT -. "Agent booking" .-> BKG
    OTH -. "Other Office booking" .-> BKG
    BKG --> SEAT
    BKG --> BPAY
    BKG -. "Admin-confirmed excess" .-> CRED
    BKG --> OVB
    BUS --> SUP
    SUPC --> SUP
    SUP --> OVCH
    OVCH --> OVB
    OWN --> OPAY
    BUS --> OPAY
    OVCH -. "Optional voucher link" .-> OPAY
    OTH --> OOPAY
    EXPC --> EXP
```

---

## 2. Complete Physical Entity Relationship Diagram (`19` Connected Tables, `39` FKs)

```mermaid
erDiagram
    users {
        bigint id PK
        varchar name
        varchar email UK
    }

    bus_owners {
        bigint id PK
        varchar name
        tinyint is_active
    }

    buses {
        bigint id PK
        bigint owner_id FK
        varchar bus_number UK
        tinyint is_active
    }

    routes {
        bigint id PK
        varchar route_name UK
        varchar origin_city
        varchar destination_city
        tinyint is_active
    }

    travel_agents {
        bigint id PK
        varchar name
        tinyint is_active
    }

    other_offices {
        bigint id PK
        varchar office_name UK
        tinyint is_settled
        tinyint is_active
    }

    bookings {
        bigint id PK
        varchar booking_reference UK
        enum booking_type
        date travel_date
        bigint bus_id FK
        bigint route_id FK
        bigint owner_id FK
        bigint travel_agent_id FK
        bigint other_office_id FK
        varchar customer_name
        varchar customer_mobile
        smallint number_of_seats
        decimal fare_per_seat
        decimal total_fare
        decimal ldr_commission_amount
        decimal agent_commission_amount
        decimal other_office_share_amount
        decimal owner_payable_before_supplies
        bigint created_by FK
        bigint updated_by FK
    }

    booking_seats {
        bigint id PK
        bigint booking_id FK
        bigint bus_id FK
        date travel_date FK
        bigint route_id FK
        varchar seat_number
    }

    booking_payments {
        bigint id PK
        varchar payment_reference UK
        bigint booking_id FK
        enum entry_type
        bigint reversed_payment_id FK
        bigint replacement_for_reversal_id FK
        bigint root_payment_id FK
        varchar original_payment_reference_snapshot
        varchar correction_reason
        date payment_date
        decimal amount
        enum payment_mode
        enum collection_channel
        bigint recorded_by FK
        bigint updated_by FK
    }

    customer_credits {
        bigint id PK
        varchar credit_reference UK
        bigint source_booking_id FK
        varchar source_booking_reference_snapshot
        varchar customer_name
        varchar customer_mobile
        date credit_date
        decimal credit_amount
        bigint admin_confirmed_by FK
    }

    owner_vouchers {
        bigint id PK
        varchar voucher_number UK
        bigint bus_id FK
        bigint owner_id FK
        enum period_type
        date period_start_date
        date period_end_date
        enum workflow_status
        enum settlement_status
        decimal net_owner_payable
        decimal bedsheet_deduction_total
        decimal water_bottle_deduction_total
        decimal final_owner_payable
        decimal remaining_payable
        bigint finalized_by FK
        bigint reopened_by FK
        bigint created_by FK
    }

    owner_voucher_bookings {
        bigint id PK
        bigint owner_voucher_id FK
        bigint booking_id FK
        decimal gross_fare_snapshot
        decimal net_owner_payable_snapshot
    }

    owner_payments {
        bigint id PK
        varchar payment_reference UK
        bigint owner_id FK
        bigint bus_id FK
        bigint owner_voucher_id FK
        date payment_date
        decimal amount
        enum payment_mode
        bigint recorded_by FK
    }

    other_office_payments {
        bigint id PK
        varchar payment_reference UK
        bigint other_office_id FK
        date payment_date
        decimal amount
        enum payment_mode
        bigint recorded_by FK
    }

    supply_items {
        bigint id PK
        varchar code UK
        varchar name
        decimal default_rate
        tinyint daily_limit
    }

    daily_bus_supplies {
        bigint id PK
        date issue_date
        bigint bus_id FK
        bigint owner_id FK
        bigint supply_item_id FK
        tinyint quantity
        decimal applied_rate
        decimal total_amount
        bigint issued_by FK
        bigint updated_by FK
    }

    office_expense_categories {
        bigint id PK
        varchar name UK
        varchar slug UK
    }

    office_expenses {
        bigint id PK
        date expense_date
        bigint category_id FK
        varchar description
        decimal amount
        enum payment_mode
        bigint created_by FK
        bigint updated_by FK
    }

    booking_deletion_logs {
        bigint id PK
        varchar booking_reference
        bigint deleted_by FK
        timestamp deleted_at
    }

    bus_owners ||--o{ buses : "owns current"
    buses ||--o{ bookings : "carries all booking types (NOT NULL)"
    routes ||--o{ bookings : "classifies"
    bus_owners |o--o{ bookings : "direct/agent owner snapshot"
    travel_agents |o--o{ bookings : "refers"
    other_offices |o--o{ bookings : "passes 90% share"
    users ||--o{ bookings : "created_by"
    users |o--o{ bookings : "updated_by"

    bookings ||--|{ booking_seats : "composite FK (booking_id, bus_id, travel_date, route_id)"

    bookings ||--o{ booking_payments : "1:N installments (1:1 per payment)"
    booking_payments |o--o| booking_payments : "reverses (reversed_payment_id)"
    booking_payments |o--o| booking_payments : "replaces reversal (replacement_for_reversal_id)"
    booking_payments |o--o{ booking_payments : "chain root (root_payment_id)"
    users ||--o{ booking_payments : "recorded_by"
    users |o--o{ booking_payments : "updated_by"

    bookings |o--o{ customer_credits : "excess source (SET NULL)"
    users ||--o{ customer_credits : "admin_confirmed_by"

    buses ||--o{ owner_vouchers : "per-bus voucher"
    bus_owners ||--o{ owner_vouchers : "owner at generation"
    users |o--o{ owner_vouchers : "finalized_by"
    users |o--o{ owner_vouchers : "reopened_by"
    users ||--o{ owner_vouchers : "created_by"

    owner_vouchers ||--o{ owner_voucher_bookings : "snapshots"
    bookings ||--o{ owner_voucher_bookings : "guarded by"

    bus_owners ||--o{ owner_payments : "receives payout"
    buses ||--o{ owner_payments : "bus context"
    owner_vouchers |o--o{ owner_payments : "optional voucher link"
    users ||--o{ owner_payments : "recorded_by"

    other_offices ||--o{ other_office_payments : "receives 90% payout"
    users ||--o{ other_office_payments : "recorded_by"

    buses ||--o{ daily_bus_supplies : "issued to bus"
    bus_owners ||--o{ daily_bus_supplies : "owner snapshot"
    supply_items ||--o{ daily_bus_supplies : "catalog item"
    users ||--o{ daily_bus_supplies : "issued_by"
    users |o--o{ daily_bus_supplies : "updated_by"

    office_expense_categories ||--o{ office_expenses : "categorizes"
    users ||--o{ office_expenses : "created_by"
    users |o--o{ office_expenses : "updated_by"

    users ||--o{ booking_deletion_logs : "deleted_by"
```

---

## 3. Ledger Isolation & Cardinality Verification Notes

1. **Mandatory Bus Master Linkage & Strict Ledger Boundary (`CONFIRMED` Correction):**
   - **Every booking — including `other_office` bookings — MUST select a Bus from `buses` (`bookings.bus_id NOT NULL` FK → `buses.id`).**
   - `bus_owners` ↔ `owner_vouchers` / `owner_voucher_bookings` / `owner_payments` / `daily_bus_supplies` operate exclusively on **`direct_office`** and **`agent`** bookings (`bookings.owner_id IS NOT NULL`).
   - `other_offices` ↔ `other_office_payments` operate exclusively on **`other_office`** bookings (`bookings.other_office_id IS NOT NULL`), where **`bookings.owner_id` MUST remain `NULL`**, ensuring zero Bus Owner Ledger or Owner Voucher involvement even though `bookings.bus_id` references `buses.id`.
   - Zero FKs connect `other_office_payments` to `bus_owners`, `owner_vouchers`, or `owner_payments`.
2. **Seat Parent Consistency & Uniqueness Across All Booking Types (`DEC-B01` + Composite FK):** `booking_seats` uses a **4-column composite FK `(booking_id, bus_id, travel_date, route_id) REFERENCES bookings (id, bus_id, travel_date, route_id)`** (backed by `UNIQUE(id, bus_id, travel_date, route_id)` on `bookings`), guaranteeing child seat Bus/Date/Route values can **never** drift from their parent booking, automatically cascading valid Bus/Date/Route edits (`ON UPDATE CASCADE`), and physically enforcing `UNIQUE (bus_id, travel_date, route_id, seat_number)` across **`direct_office`**, **`agent`**, and **`other_office`** bookings uniformly.
3. **Why Current Ledgers Have No Redundant Mirror Table:** **Current Owner Ledger** and **Other Office Ledger** financial arithmetic derive exclusively from monetary rows (`bookings`, `daily_bus_supplies`, `booking_payments`, `owner_payments`, `other_office_payments`), while `other_offices.is_settled` remains strictly an independent manual settlement-status indicator—eliminating dual-source-of-truth drift under permanent deletion (`DEC-B05`) and post-finalization supply edits (`DEC-SP04`).
