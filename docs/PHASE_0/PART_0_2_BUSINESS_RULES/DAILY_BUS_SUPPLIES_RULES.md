# Daily Bus Supplies Management Rules

---

## 1. Module Origin & Master Integration (**APPROVED**)

- Based on the user's existing `Bus Kit Entry.html` UI prototype (comprising Date selection, `Today` shortcut, Bus list, Bedsheet status, Water bottle status, `Both given together` quick action, `All given` / `Reset` bulk actions, Daily counts & progress bar, Completion status, Past entry history, and local bus management).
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

## 7. Reference UI Audit Findings (`Bus Kit Entry.html`)

Inspected from the user-supplied `Bus Kit Entry.html` prototype (`Tailwind CDN`, inline Lucide SVG icons, `localStorage` key `busKitV3`):

### 7.1 Prototype UX Elements to Retain (**PROPOSED**)
- **Mobile-first per-bus cards** showing `Complete` (green), `Partial` (amber), and `Pending` (neutral) visual states.
- **One-tap item toggles** for `Bedsheet`, `Water bottle`, and `Both given together`.
- **Hero date & summary header** with date picker, `Today` button, live counters (`Both given x/N`, `Bedsheets x/N`, `Bottles x/N`), percentage progress bar, and `Last entry` timestamp.
- **Past entries summary** showing recent dates, item counts, and missing items per bus.

### 7.2 Mandatory Alignments for Laravel Backend Integration
1. **Bus Number Primary Identity (**APPROVED**):** The prototype treats route name (`newname`) as the required card heading and `plate` (`RJ19 ...`) as optional secondary metadata. The Laravel UI **must** display **Bus Number** from the central Bus Master as the primary identifier and show the active directional Route Name (for the selected date from Bus-Route Assignment History) as secondary context.
2. **Central Bus Master Integration (**APPROVED**):** The prototype's `#manage` / `#chips` local add/delete list (which also alters past-entry totals `b / S.routes.length` retroactively when buses are added or removed) **must** be replaced by the central Bus Master.
3. **Destructive Action & Snapshot Protections (**APPROVED**):** The prototype allows one-tap untoggling and one-tap `Reset` without confirmation or finalized-voucher awareness. The Laravel UI adds confirmation prompts on bulk `All given` / `Reset` actions, enforces `(issue_date, bus_id, supply_item)` uniqueness on the server, allows **Admin** to edit/delete supplies anytime without a separate approval workflow or separate before/after history table (`DEC-SP01`–`DEC-SP03`), and preserves finalized Owner Voucher snapshots unless Admin explicitly reopens the voucher (`DEC-SP04` Option A).
4. **Rate & Deduction Visibility (**PROPOSED**):** Beyond boolean toggles, display the approved fixed rates (**Bedsheet Set: ₹400**, **Water Bottle Kit: ₹150**) and calculated daily deduction totals per bus/date.
5. **Server Persistence & Portal Theme (**APPROVED** / **PROPOSED**):** Replace browser-only `localStorage` (`busKitV3`) and the 4 hardcoded sample buses with MySQL database persistence (`issued_by`, server timestamps) inside `layouts/app.blade.php` (Navy `#0F2744` + Gold `#D4A574`, retaining clear item-status color accents).

## 8. Supply Edit & Finalized Voucher Snapshot Rules (**APPROVED** — Resolved in Part 0.2.3)

- **`DEC-SP01` (Post-Issue Supply Edits — Resolved):** **Admin** can edit or delete daily supply entries at any time, including after voucher finalization.
- **`DEC-SP02` (Supply Correction Approval — Resolved):** Admin-only edits/deletions; **no separate supply correction approval workflow** is required.
- **`DEC-SP03` (Historical Supply Correction Log — Resolved):** **No separate before/after supply correction history table** is required.
- **`DEC-SP04` (Finalized Voucher Snapshot Protection — Option A Resolved):**
  1. A finalized Owner Voucher **preserves its original financial snapshot**.
  2. Later supply edits/deletions affect **current ledger calculations** immediately.
  3. Existing finalized vouchers **must not automatically recalculate** (e.g., if a `₹400` Bedsheet entry is later edited to `₹300`, current ledger uses `₹300`, while the finalized voucher continues displaying `₹400`).
  4. If the finalized voucher itself needs updating, **Admin must reopen it first** to recalculate and refinalize; previously recorded Owner payments remain intact and are never duplicated.
