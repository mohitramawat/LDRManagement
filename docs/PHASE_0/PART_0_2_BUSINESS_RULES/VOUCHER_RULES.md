# Bus-Number-Wise Voucher Rules

**Critical Approved Rule:** **Vouchers MUST be generated primarily on Bus Number, NOT on static Route Name.** (**APPROVED**)

---

## 1. Voucher Grouping & Frequency (**APPROVED**)

### 1.1 Supported Frequencies
- **Weekly Voucher**
- **Monthly Voucher**

### 1.2 Primary Grouping Key
Every voucher is generated from:
- **Bus Number** (primary grouping key)
- **Selected Period** (`period_start_date` to `period_end_date`)
- Relevant confirmed booking & payment records for that Bus Number within the period
- Applicable snapshotted commissions
- Actual daily supply issue records (`Bedsheet`, `Water Bottle`) for that Bus Number within the period

**Route Name Role:** Route Name(s) operated by the bus during the voucher period may appear as **supporting classification metadata**, but must never replace Bus Number as the grouping anchor.

## 2. Required Voucher Contents (**APPROVED**)

Each Bus-Number-Wise voucher must clearly display:
1. Voucher Number
2. **Bus Number**
3. Bus Owner (as associated for the period/transactions)
4. Route classification (supporting info from period snapshots)
5. Period Start Date & Period End Date
6. Gross Ticket Fare
7. Commission details (Agency Commission, Agent Commission where applicable, Total Commission)
8. Net Owner Payable before supply deductions
9. Bedsheet quantity (actual sets issued)
10. Bedsheet rate (`₹400` historical rate)
11. Bedsheet deduction (`qty × rate`)
12. Water Bottle quantity (actual kits issued)
13. Water Bottle rate (`₹150` historical rate)
14. Water Bottle deduction (`qty × rate`)
15. Final Owner Payable
16. Previous settlements / direct owner receipts within the relevant accounting process (where applicable — treatment of opening balances and prior settlements `PENDING APPROVAL` in `DEC-S03`, `DEC-S04`)
17. Remaining payable amount
18. Voucher generation date

## 3. Approved Voucher Calculation Example (**APPROVED**)

- **Bus Number:** Sample Bus (Weekly/Monthly Period)
- **Gross Ticket Fare:** `₹50,000`
- **Office / Applicable Commission:** `₹5,000`
- **Net Owner Payable (before supplies):** `₹50,000 - ₹5,000 =` **`₹45,000`**
- **Actual Supply Deductions (shown separately):**
  - Bedsheet Usage: `5 sets × ₹400 =` **`₹2,000`**
  - Water Bottle Usage: `5 kits × ₹150 =` **`₹750`**
- **Final Owner Payable:** `₹45,000 - ₹2,000 - ₹750 =` **`₹42,250`**

## 4. Historical Voucher Immutability (**APPROVED**)

Once a voucher is finalized, its figures **must never silently change** due to:
- Later bus-to-route reassignments
- Future commission rate changes
- Future supply rate changes
- Later Bus Owner Master edits

Any post-finalization correction must follow a **traceable correction/reopening workflow** (`DEC-S05` **PENDING APPROVAL**).
