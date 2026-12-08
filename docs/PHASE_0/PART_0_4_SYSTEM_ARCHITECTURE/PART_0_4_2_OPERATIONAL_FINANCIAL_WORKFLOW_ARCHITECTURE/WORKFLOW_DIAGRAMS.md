# Operational & Financial Workflow Diagrams — Part 0.4.2

Covers all **`12`** required operational and financial Mermaid diagrams for **LDR Travels Management System**, aligned strictly with approved Part 0.2.3 business rules, Part 0.3 physical database constraints, and Part 0.4.2 workflows. *(Conceptual architecture diagrams only — no code implemented yet.)*

---

## 1. Booking Lifecycle

Shows the end-to-end operational flow from Admin entry through atomic booking + seat creation, edits, finalized-voucher protection, permanent deletion (`DEC-B05`), non-financial deletion logging (`DEC-B05-log`), and independent rebooking.

```mermaid
flowchart TD
    Start(["Admin Opens New Booking"]) --> SelectInputs["Select Booking Type, Bus Master, Route, Travel Date"]
    SelectInputs --> EnterPassenger["Enter Mandatory Customer Name, Mobile, Seats, Fare/Seat"]
    EnterPassenger --> Compute["Compute Total Fare & Standard Commissions (bcmath)"]
    Compute --> CheckSeat{"Seats Free on Bus+Date+Route?"}
    CheckSeat -- "No / Collision" --> AbortSeat["Rollback & Show Seat Conflict Error"]
    CheckSeat -- "Yes" --> SaveTx["DB::transaction: Insert bookings + booking_seats + Snapshots"]
    SaveTx --> ActiveBooking(["Active Booking Saved"])

    ActiveBooking --> EditOrDelete{"Admin Edit or Permanent Delete?"}
    EditOrDelete -- "No" --> Payments["Record Installments / Voucher Inclusion"]
    EditOrDelete -- "Yes" --> CheckVoucher{"In Finalized Owner Voucher?"}
    CheckVoucher -- "Yes" --> BlockAction["ABORT: Admin Must Reopen Voucher First (DEC-B05)"]
    CheckVoucher -- "No (None / Draft / Reopened)" --> ActionBranch{"Edit or Delete?"}
    ActionBranch -- "Edit" --> UpdateBooking["Lock Row, Sync Seats/Snapshots, Refresh Draft/Reopened Voucher"]
    ActionBranch -- "Permanent Delete" --> DeleteTx["Clean Draft/Reopened Links, Reverse-Delete booking_payments, Delete Booking (Cascade Seats), SET NULL Credits, Keep other_office_payments (DEC-O01)"]
    DeleteTx --> DeletionLog["Write Non-Financial booking_deletion_logs (DEC-B05-log)"]
    DeletionLog --> RebookNote(["Done (Passenger Changes Bus via New Unlinked Booking)"])
```

---

## 2. Booking Type and Commission Decision Flow

Illustrates how `booking_type` (`direct_office`, `agent`, `other_office`) branches mandatory foreign keys (`bus_id NOT NULL` for all `3` types per `PDR-07`), calculates standard commissions on full `Total Booking Fare` (`DEC-C01`), and isolates `other_office` from Owner accounting.

```mermaid
flowchart TD
    Fare["Total Booking Fare = Seats x Fare per Seat"] --> TypeGate{"Select booking_type"}

    TypeGate -- "direct_office" --> DirectBus["Require bus_id (resolve owner_id != NULL)"]
    DirectBus --> DirectCalc["LDR 10% | Agent 0% | Owner Share Before Supplies 90%"]
    DirectCalc --> OwnerLedgerRoute["Routes to Bus Owner Ledger & Owner Vouchers + LDR Commission"]

    TypeGate -- "agent" --> AgentBus["Require bus_id (owner_id != NULL) & travel_agent_id"]
    AgentBus --> AgentCalc["LDR 5% | Agent 10% | Owner Share Before Supplies 85%"]
    AgentCalc --> OwnerAndAgent["Routes to Bus Owner Ledger + Agent Liability (10%) + LDR Commission (5%)"]

    TypeGate -- "other_office" --> OtherBus["Require bus_id (Bus Master) & other_office_id; Set owner_id = NULL"]
    OtherBus --> OtherCalc["LDR 10% | Other Office Share 90% | Owner Share INR 0"]
    OtherCalc --> OtherLedgerRoute["Routes STRICTLY to Other Office Ledger (NEVER Owner Ledger)"]
```

---

## 3. Seat Allocation Flow

Demonstrates manual seat entry normalization (`DEC-B01`), parent-child parity (`fk_booking_seats_parent_scope`, `PDR-05`), and physical duplicate prevention (`uq_booking_seats_slot`) across all `3` booking types.

```mermaid
flowchart TD
    LoadSlot["Admin Enters bus_id, travel_date, route_id"] --> QueryBooked["Read Occupied Seats: WHERE bus_id, travel_date, route_id"]
    QueryBooked --> ManualEntry["Admin Enters number_of_seats & Manual seat_numbers List"]
    ManualEntry --> Normalize["Normalize Tokens (UPPER + TRIM) & Assert Count == number_of_seats"]
    Normalize --> DupInReq{"Duplicates Inside Form?"}
    DupInReq -- "Yes" --> ErrForm["Reject Form Request Validation Error"]
    DupInReq -- "No" --> TxInsert["DB::transaction: Insert bookings (uq_bookings_identity_scope)"]
    TxInsert --> InsertSeats["Insert booking_seats via 4-Column Composite FK (fk_booking_seats_parent_scope)"]
    InsertSeats --> UniqueCheck{"uq_booking_seats_slot (bus_id, travel_date, route_id, seat_number)"}
    UniqueCheck -- "SQLSTATE 1062 Conflict" --> RollbackSeats["Rollback Entire Transaction (Zero Orphan Booking/Seats)"]
    UniqueCheck -- "OK" --> CommitSeats(["Atomic Booking + Seats Committed"])
```

---

## 4. Booking Payment and Collection-Channel Flow

Shows strict `1 payment = 1 booking` assignment (`DEC-P04`), multiple installments, modes, and channel branching (`office_agency` vs `direct_owner_driver` reducing Owner transfer due without counting in Office Collection).

```mermaid
flowchart TD
    StartPay(["Admin Records Installment (1 Payment = 1 Booking)"]) --> LockBooking["DB::transaction: lockForUpdate() on Target bookings Row"]
    LockBooking --> CalcRem["Compute Remaining = total_fare - SUM(booking_payments.amount)"]
    CalcRem --> OverCheck{"entered_amount > Remaining?"}
    OverCheck -- "Yes" --> CreditFlow["Branch to Admin Confirmation & Customer Credit Flow (DEC-P05)"]
    OverCheck -- "No" --> GenRef["Generate payment_reference + Save Mode (Cash/UPI/Bank/Card/Other)"]
    GenRef --> ChannelGate{"collection_channel?"}

    ChannelGate -- "office_agency" --> OfficeEffect["Increases Office Collection & Customer Received; Reduces Customer Outstanding"]
    ChannelGate -- "direct_owner_driver" --> DirectEffect["Reduces Customer Outstanding & Reduces Office-to-Owner Transfer Due; EXCLUDED from Office Collection"]

    OfficeEffect --> CommitPay(["Commit Payment Row"])
    DirectEffect --> CommitPay
```

---

## 5. Payment Reversal and Replacement Flow (`PDR-09`)

Illustrates pre-finalization direct edits (`DEC-P02`) versus post-finalization reopen gating (`DEC-P06`) and exact `1:1` contra `reversal` + `replacement` chain rules inside a single transaction.

```mermaid
flowchart TD
    ReqCorr(["Admin Requests Payment Correction"]) --> CheckVoucher{"Booking in Finalized Owner Voucher?"}
    CheckVoucher -- "No (Pre-Finalization / Reopened)" --> DecideMode{"Entry Already After Finalization?"}
    CheckVoucher -- "Yes (workflow_status = finalized)" --> BlockCorr["ABORT: Admin Must Reopen Voucher First (DEC-P06)"]

    DecideMode -- "Pre-Finalization Unfinalized" --> DirectEdit["Admin Direct Update on entry_type='payment' (updated_by recorded)"]

    DecideMode -- "Post-Finalization (Voucher Reopened)" --> LockChain["DB::transaction: Lock Booking, Vouchers, Superseded Row & Root Row"]
    LockChain --> ValidateChain["Validate: Unreversed payment/replacement + Same booking_id + Valid correction_reason"]
    ValidateChain --> CheckValid{"All PDR-09 Cross-Row Checks Pass?"}
    CheckValid -- "No" --> RollbackCorr["Rollback Transaction & Reject"]
    CheckValid -- "Yes" --> InsertReversal["Insert reversal: amount = -(superseded.amount), matching collection_channel, reversed_payment_id, root_payment_id, original_payment_reference_snapshot"]
    InsertReversal --> InsertReplace["Insert replacement: amount > 0, replacement_for_reversal_id = reversal.id, same booking_id & root_payment_id"]
    InsertReplace --> CommitChain(["Commit Atomic Reversal + Replacement Pair (1:1)"])
```

---

## 6. Customer Credit Flow (`DEC-P05`)

Shows excess payment detection, mandatory Admin confirmation, unallocated `customer_credits` persistence separate from allocated booking lines, and source booking deletion resilience (`ON DELETE SET NULL`).

```mermaid
flowchart TD
    ExcessDetect["entered_amount > Remaining Outstanding"] --> PromptAdmin["Halt Before DB Write: Display Excess INR & Require Admin Confirmation"]
    PromptAdmin --> AdminConfirm{"Admin Confirmed?"}
    AdminConfirm -- "No" --> CancelExcess["Cancel Submission (Zero DB Change)"]
    AdminConfirm -- "Yes" --> LockB["DB::transaction: lockForUpdate() on bookings"]
    LockB --> PostAlloc{"Remaining > 0?"}
    PostAlloc -- "Yes" --> SaveAlloc["Insert Remaining Amount into booking_payments (payment)"]
    PostAlloc -- "No" --> SaveCredit["Insert Excess into customer_credits (status='unallocated', admin_confirmed_by, source_booking_reference_snapshot)"]
    SaveAlloc --> SaveCredit
    SaveCredit --> NeverAuto["Credit Stays Separate & Never Auto-Allocates to Other Bookings"]

    NeverAuto --> LaterEvents{"Later Lifecycle Events"}
    LaterEvents -- "Source Booking Permanently Deleted" --> SetNull["source_booking_id -> NULL; Credit Preserved via Snapshots"]
    LaterEvents -- "Manual Admin Resolution" --> Resolved["status -> resolved"]
```

---

## 7. Owner Ledger Calculation Flow

Shows exclusively monetary Owner Ledger projection over `direct_office` and `agent` bookings (`other_office` excluded), starting from `₹0` (`DEC-S03`), deducting live actual supplies (`DEC-SP04`), subtracting Direct Owner receipts and prior payouts, and showing prior unpaid vouchers separately (`DEC-S04`).

```mermaid
flowchart LR
    B["Direct Office (90%) + Agent (85%) Bookings"] --> NetPay["Net Owner Payable = Gross Fare - Applicable Commission"]
    S["Live daily_bus_supplies Actuals (Bedsheet INR 400 + Water INR 150)"] --> FinalPay["Final Owner Payable = Net Owner Payable - Actual Supplies"]
    NetPay --> FinalPay
    FinalPay --> NegCheck{"Supplies > Net Payable?"}
    NegCheck -- "Yes" --> FlagNeg["Flag Negative Payable for Admin Review"]
    NegCheck -- "No" --> SubReceipts["Subtract Direct Owner Receipts & Earlier Owner Payments"]
    FlagNeg --> SubReceipts
    D["booking_payments (collection_channel = direct_owner_driver)"] --> SubReceipts
    P["owner_payments (owner_id)"] --> SubReceipts
    SubReceipts --> RemPay["Remaining Owner Payable (or Agency Commission Receivable if Direct Receipts Exceed Entitlement)"]
    PrevV["Prior Unpaid Finalized Vouchers"] -. "Displayed Separately (DEC-S04, Never Auto-Added)" .-> RemPay
```

---

## 8. Owner Voucher Lifecycle

Illustrates per-bus voucher creation (`DEC-V01`), exact duplicate blocking (`DEC-V02`), non-blocking custom overlap advisory (`ADR-DB-12`), finalization snapshot locking (`DEC-SP04` Option A), Admin-only reopening without payment duplication (`DEC-S05`), and confidential PDF projection.

```mermaid
stateDiagram-v2
    [*] --> Draft : "Create Period Draft (Exact Duplicate Blocked DEC-V02; Custom Overlap Advisory)"
    Draft --> Finalized : "Admin Finalize (Freeze Snapshots DEC-SP04; Bind Unlinked owner_payments)"
    Finalized --> Finalized : "Supply Edited Later (Updates Live Ledger Only; Voucher Snapshot Immutable)"
    Finalized --> Reopened : "Admin-Only Reopen (Preserves owner_payments Intact; Zero Duplication)"
    Reopened --> Finalized : "Admin Recalculate & Re-Finalize (Refreshes Bookings/Supplies/Sums)"

    note right of Finalized
        External Owner PDF uses OwnerVoucherPdfDto:
        Physically hides Gross Fare, LDR %, Agent %.
        settlement_status tracks Not Settled / Settled independently.
    end note
```

---

## 9. Owner Payment Flow

Shows partial and multiple Owner payouts both pre-voucher (`owner_voucher_id = NULL`, `DEC-S02`) and voucher-linked, with direct Admin posting (`DEC-S01`) and zero duplication across voucher reopening.

```mermaid
flowchart TD
    StartOP(["Admin Records Owner Payment (No Separate Approval Workflow)"]) --> SelectScope["Select Bus & Owner Snapshot (+ Optional Owner Voucher)"]
    SelectScope --> PreOrLinked{"Voucher Linked?"}
    PreOrLinked -- "Pre-Voucher Partial (NULL)" --> SaveNull["DB::transaction: Insert owner_payments (owner_voucher_id = NULL)"]
    SaveNull --> LiveReduce["Live Owner Ledger Immediately Reduces Remaining Payable"]
    LiveReduce --> LaterFinalize["Attached to owner_voucher_id Once Period Voucher Finalizes"]

    PreOrLinked -- "Voucher Selected" --> LockVoucher["DB::transaction: lockForUpdate() Voucher & Insert owner_payments"]
    LockVoucher --> RefreshSettle["Refresh earlier_owner_payments_total, remaining_payable, settlement_status (Settled / Not Settled)"]

    LaterFinalize --> PdfPrint["Listed with Exact Payment Dates & Amounts on Owner PDF (Zero Duplication on Reopen)"]
    RefreshSettle --> PdfPrint
```

---

## 10. Daily Bus Supplies Flow (`Bus Kit Entry`)

Shows central Bus Master selection, max `1` item/bus/day enforcement (`uq_daily_bus_supplies_slot`), historical rate snapshot preservation (`₹400` / `₹150`), and `DEC-SP04` Option A divergence between Live Owner Ledger and frozen finalized vouchers.

```mermaid
flowchart TD
    BusKit["Admin Opens Bus Kit Entry & Picks issue_date + Active Bus"] --> ChooseItem["Toggle Bedsheet (INR 400), Water Bottle (INR 150), or Both"]
    ChooseItem --> SlotGuard{"Existing Entry for (bus_id, issue_date, supply_item_id)?"}
    SlotGuard -- "Yes (Create Mode)" --> RejectSlot["Block Duplicate (Max 1 per Bus per Day)"]
    SlotGuard -- "No" --> InsertSupply["DB::transaction: Snapshot bus_number, owner_id, applied_rate, total_amount"]

    EditOrDel["Admin Edits Rate/Amount or Deletes Supply Anytime (DEC-SP01)"] --> SaveChange["DB::transaction: Update/Delete daily_bus_supplies (No Diff Table DEC-SP03)"]
    InsertSupply --> UpdateLive["Live Owner Ledger Updates Immediately"]
    SaveChange --> UpdateLive
    UpdateLive --> CheckFin{"Inside Finalized Voucher Period?"}
    CheckFin -- "Yes" --> KeepFrozen["Finalized Voucher Snapshot Stays Frozen (DEC-SP04 Option A); Show Informational Reopen Notice"]
    CheckFin -- "No" --> DoneSupply(["Updated Cleanly"])
```

---

## 11. Other Office Ledger and Payment Flow (`DEC-O01`)

Demonstrates strict financial isolation from Bus Owner accounting, office-level settlement payouts, surviving credit generation upon booking deletion, and strictly non-computational `other_offices.is_settled` metadata.

```mermaid
flowchart TD
    OOBook["Other Office Bookings (90% Share, bus_id NOT NULL, owner_id = NULL)"] --> CalcPay["Total Payable = SUM(other_office_share_amount)"]
    OOPay["Admin Records Office-Level Payout in other_office_payments"] --> CalcPaid["Paid = SUM(other_office_payments.amount)"]

    CalcPay --> Compare{"Compare Total Payable vs Paid"}
    CalcPaid --> Compare
    Compare -- "Total Payable >= Paid" --> RemBal["Remaining = Total Payable - Paid | Credit = INR 0"]
    Compare -- "Paid > Total Payable (e.g. Booking Deleted DEC-O01)" --> CredBal["Remaining = INR 0 | Isolated Credit Balance = Paid - Total Payable"]
    CredBal --> OffsetSame["Offsets Future Payables of SAME Other Office ONLY (NEVER Owner Ledger)"]

    ManualToggle["Admin Toggles other_offices.is_settled (Manual Metadata Only)"] -. "Zero Impact on Monetary Math" .-> Compare
```

---

## 12. Office Expense and Net Office Income Flow (`DEC-E01`, `DEC-E02`)

Shows categorized agency expense tracking (`8` categories, `expense_date` month binding, optional receipt) feeding `Monthly Net Office Income` strictly from `LDR Commission Income` (excluding Agent `10%` & Other Office `90%`).

```mermaid
flowchart LR
    ExpEntry["Admin Creates/Edits/Deletes Expense (8 Categories, expense_date, Mode, Optional Receipt)"] --> MonthExp["Monthly Office Expenses = SUM(amount) for expense_date Month M"]

    D10["Direct Office Bookings (10% LDR)"] --> LdrSum
    A5["Agent Bookings (5% LDR; Excludes 10% Agent)"] --> LdrSum
    O10["Other Office Bookings (10% LDR; Excludes 90% Other Office)"] --> LdrSum
    LdrSum["Monthly LDR Commission Income (Month M)"] --> NetCalc["Monthly Net Office Income = LDR Commission Income - Monthly Office Expenses"]
    MonthExp --> NetCalc
```
