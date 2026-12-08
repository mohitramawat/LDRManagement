# Daily Bus Supplies Management Rules

---

## 1. Module Origin & Master Integration (**APPROVED**)

- Based on the user's existing Bus Kit Entry workflow (comprising Date selection, Bus list, Bedsheet status, Water bottle status, Both-given quick action, Daily counts, Completion status, Past entry history, and Bus management). *(Note: The standalone Bus Kit Entry HTML file is not currently present in the workspace; its approved functional requirements are captured below.)*
- The Laravel module **must integrate directly with the central Bus Master** rather than maintaining a separate bus list.

## 2. Approved Supply Items, Rates & Daily Limits (**APPROVED**)

| Supply Item | Fixed Rate | Daily Quantity Limit |
|---|---:|---:|
| **Bedsheet Set** | **₹400** | Maximum **1 set** per bus per day |
| **Water Bottle Kit** | **₹150** | Maximum **1 kit** per bus per day |

## 3. Item-Specific Issue Rules (**APPROVED**)

### 3.1 Bedsheet Set Rules
- Fixed rate: **₹400 per set**.
- Maximum **1 set per bus per day**.
- Only **actual issue records** count toward owner deductions.
- Bedsheets are not necessarily issued every day; if no bedsheet is issued on a given date, **no bedsheet deduction is recorded**.

### 3.2 Water Bottle Kit Rules
- Fixed rate: **₹150 per kit**.
- Maximum **1 kit per bus per day**.
- Only **actual issue records** count toward owner deductions.
- Water bottles are not necessarily issued every day; if no kit is issued on a given date, **no water bottle deduction is recorded**.

## 4. Duplicate Prevention (**APPROVED**)

- The system **must prevent duplicate supply issue records** for the same `(Date, Bus, Supply Item)` combination.
- Maximum quantity per bus per day is strictly **1** for Bedsheet Set and **1** for Water Bottle Kit.
- Providing a "Both Given" quick-action in the UI must create/mark at most one Bedsheet Set record and one Water Bottle Kit record for that bus and date without bypassing duplicate prevention.

## 5. Daily Supply Record Snapshot (**APPROVED**)

Every supply issue record must preserve:
- Issue Date
- **Bus Number**
- Supply Item (`Bedsheet Set` or `Water Bottle Kit`)
- Quantity (`1`)
- Applied Rate (`₹400` or `₹150` at issue time)
- Total Amount (`Quantity × Applied Rate`)
- Issued By (staff user)
- Entry Timestamp

**Historical Rate Protection:** Applied rates are stored historically on each supply record so any future rate update never rewrites past supply charges or past vouchers.

## 6. Voucher Deduction Integration Rules (**APPROVED**)

```text
Gross Ticket Fare - Applicable Commission = Net Owner Payable (before supplies)
Net Owner Payable - Actual Bedsheet Charges - Actual Water Bottle Charges = Final Owner Payable
```

1. **Bus-Number-Wise Grouping:** Supply deductions are aggregated by **Bus Number** for the selected weekly/monthly voucher period.
2. **Post-Commission Timing:** Supply charges are always deducted **after** commission.
3. **Actual-Only Rule:** Only actual recorded issues are deducted; no issue record = ₹0 deduction.
4. **Itemized Display:** Bedsheet deductions and Water Bottle deductions must be displayed separately on vouchers.
5. **No Carry-Forward:** Unused daily supply expectations do not accumulate and **no unused supply balance is carried forward**.
6. **No Double Deduction:** A supply record **must never be deducted twice** across overlapping or re-generated vouchers.
7. **Negative Payable Guard:** Supply deductions are expected to remain lower than Net Owner Payable (no negative owner payable is expected). If an exceptional scenario would produce a negative payable, the system **must flag it for administrative review** rather than silently producing a negative payable balance.

### 6.1 Approved Calculation Example
- Gross Ticket Fare: `₹50,000`
- Office Commission: `₹5,000`
- Net Owner Payable: `₹45,000`
- Bedsheet Usage: `5 sets × ₹400 = ₹2,000`
- Water Bottle Usage: `5 kits × ₹150 = ₹750`
- **Final Owner Payable:** `₹45,000 - ₹2,000 - ₹750 =` **`₹42,250`**

## 7. Open Decisions (`PENDING APPROVAL`)

- Whether supply entries can be edited after creation (`DEC-SP01`).
- Who can approve supply record corrections (`DEC-SP02`).
- Correction log structure for historical supply edits (`DEC-SP03`).
