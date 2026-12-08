# Forms & Tables Design Guidelines — Part 0.2.2

**Visual Mode:** Clean, compact, minimal, high-contrast operational workspace (`#FFFFFF` cards on `#F4F6F9` canvas). Avoid heavy dashboard glows or decorative clutter inside daily data-entry screens (**APPROVED** Direction).

---

## 1. Universal Form Guidelines (**PROPOSED**)

- **Layout:** Single-column or 2-column logical field groups (`max-w-4xl`), `14px` labels (`font-medium text-slate-700`), compact `40px` (`py-2 px-3`) inputs with clear focus rings (`focus:border-ldr-navy focus:ring-ldr-navy/20`).
- **Required Indicators:** Red asterisk (`*`) on required fields; optional fields clearly left unmarked or tagged `(Optional)`.
- **Validation & Feedback:** Inline field-level validation messages directly under inputs (`text-xs text-red-600`) + summary alert banner on top; preserve entered values on validation failure (`old()`).
- **Actions:** Sticky or clear bottom footer with primary `Save` button (`#0F2744` navy) and secondary `Cancel` link/button; destructive actions (permanent booking delete, payment reversal, voucher reopen) require explicit confirmation modal/dialog.

---

## 2. Operational Form Specifications

### 2.1 Direct / Agent Booking Form (**APPROVED** Rules)
- **Section A — Booking Type & Source:**
  - Booking Type selector: `Direct Office Booking (10% LDR)` vs `Agent Booking (5% LDR + 10% Agent)`.
  - When `Agent Booking` is selected: show **Agent Dropdown** (searchable) + inline **`+ Add New Agent`** modal/quick-add trigger.
- **Section B — Bus & Route Selection:**
  - **Route** dropdown (directional routes from Route Master, selected independently).
  - **Bus Number** dropdown (from Bus Master, selected independently).
  - **Owner Name** read-only auto-populated display immediately upon selecting Bus Number.
  - Travel Date (`date` input).
- **Section C — Customer & Multi-Seat Fare Calculation:**
  - **Mandatory Customer Fields (`DEC-B02`, `DEC-B03` Resolved):** **`Customer Name`** and **`Mobile Number`** stored directly on each booking (no reusable Customer Master table initially; other demographic fields optional).
  - **Multiple Seat Numbers** input (e.g., `S1, S2, S3` or `12, 13`), checked against **`Bus + Travel Date + Route + Seat Number` uniqueness** (`DEC-B01` **Resolved**; no visual seat map initially).
  - **Number of Seats** (numeric integer `>= 1`).
  - **Fare per Seat** (`₹` decimal input).
  - **Total Booking Fare** (`Number of Seats × Fare per Seat` — auto-calculated live via Alpine.js and verified server-side).
  - Read-only Commission Preview: shows `LDR Commission` (and `Agent Commission` if Agent booking) calculated strictly on **Total Booking Fare** using active standard rules (`DEC-C01` custom overrides disabled initially).
- **Section D — Initial Payment (Optional / Multi-Installment Ready):**
  - Supports recording `0`, `1`, or initial partial payment (`Amount`, `Mode`: Cash/UPI [GPay/PhonePe/Paytm]/Bank Transfer/Card/Other, `Receiver`: Office/Agency vs Direct Owner/Driver, Reference/Notes). Additional installments can be added anytime on Booking Detail.
  - **Strict Cardinality (`DEC-P04` Resolved):** One payment belongs to **one booking only** (no multi-booking payment allocation pivot initially).
  - **Excess Payment (`DEC-P05` Resolved):** If amount exceeds Remaining Outstanding, require **Admin confirmation** and store excess separately as **unallocated Customer Credit** (never auto-allocate to another booking).

### 2.2 Other Office Booking Form (**APPROVED** Rules)
- Selects Booking Type `Other Office Booking (10% LDR / 90% Other Office)`.
- **Other Office** dropdown (from Other Office Master) + quick **`+ Add New Other Office`**.
- Separate Route & Bus/Travel Date selection, mandatory **`Customer Name`** & **`Mobile Number`**, Multi-Seat entry (`Seat Numbers`, `Number of Seats`, `Fare per Seat`, auto `Total Fare`, `Bus + Travel Date + Route + Seat Number` uniqueness).
- Read-only preview: `LDR Commission (10%)` and `Other Office Share (90%)` — explicitly notes `No Bus Owner Ledger impact`.
- Initial customer payment section (`Mode` & `Receiver`; 1 payment = 1 booking; excess credit confirmation).

### 2.3 Payment Entry & Correction Forms (**APPROVED** — Resolved in Part 0.2.3)
- **Customer Payment Entry:** Booking Ref (read-only), Remaining Outstanding banner, Payment Date, Amount, Mode (`Cash`, `UPI` + GPay/PhonePe/Paytm note, `Bank Transfer`, `Card`, `Other`), Receiver (`Office / Agency` vs `Direct Owner / Driver`), Reference, Notes. Excess > Remaining Outstanding prompts **Admin confirmation** to record separate **unallocated Customer Credit**.
- **Edit / Reversal Form (**Admin-Only**):** Before voucher finalization → direct Admin edits permitted; After voucher finalization → blocks direct mutation until **Admin reopens the associated voucher**, then executes traceable **reversal + replacement entries** keeping the original payment reference (`DEC-P02`, `DEC-P03`, `DEC-P06` **Resolved**).

### 2.4 Owner Payment Entry Form (**APPROVED**)
- Supports recording partial payouts **before** a voucher period ends without generating a new voucher.
- Fields: Owner selector, Bus Number selector *(filtered to Owner's buses)*, optional Voucher reference, Payment Date, Amount, Mode, Reference, Notes.
- Live helper panel showing Owner's current Bus-wise Net Payable, Already Paid, and Remaining Payable.

### 2.5 Other Office Ledger & Payment Entry (**APPROVED** — Separate Ledger Only)
- **Ledger View:** Office-wise dropdown filter, Date-wise range filter, summary strip (`Total Payable 90%`, `Paid Amount`, `Remaining Balance`, plus isolated **Credit Balance** from any deleted paid Other Office booking per `DEC-O01`), `Settled / Cleared` status badge, and **Manual Settlement Toggle** to mark an office account as settled.
- **Payment Entry Modal/Drawer:** Payment Date, Amount, Mode, Reference, Notes + payment history table. *(No Other Office Voucher/PDF in initial release; `DEC-O01` credit offsets future payable for that same Other Office only and never transfers to an Owner Ledger.)*

### 2.6 Master & Expense Forms
- **Bus Master:** Bus Number (`unique`, **Admin-editable** while historical transaction snapshots retain the old Bus Number per `DEC-R03`), Owner selector (ownership changes update Bus Master for future transactions keeping historical Owner snapshots per `DEC-R02`; no Ownership History table initially), Status (`Active`/`Inactive`) — no fixed route field.
- **Route Master:** Directional Route Name (`Origin – Destination`), Status (`Active`/`Inactive`).
- **Owner Master:** Owner Name, Contact details, Status, read-only list of assigned buses *(initial Owner ledgers start at `₹0` per `DEC-S03`; prior unpaid balances shown separately per `DEC-S04`)*.
- **Agent Master:** Agent Name, Contact details, Status *(standard `10%` Agent + `5%` LDR split active initially; custom overrides disabled per `DEC-C01`)*.
- **Other Office Master:** Office Name, Contact details, Status, Notes.
- **Daily Bus Supplies (`Bus Kit Entry`):** Retains audited mobile-first card UX from `Bus Kit Entry.html` wired to central Bus Master (`Bus Number` primary heading, active route secondary, `Bedsheet ₹400`, `Water Bottle ₹150`, confirmation on `All given` / `Reset`, server-side `(date, bus, item)` uniqueness). **Admin** can edit/delete supply entries anytime (`DEC-SP01`–`DEC-SP03`); UI displays notice when editing supplies in an already-finalized voucher period (**`DEC-SP04` Option A:** finalized voucher snapshot stays preserved until Admin explicitly reopens it).
- **Office Expenses:** Expense Date (determines reporting month), Category (`Office Rent`, `Electricity`, `Tea / Pantry`, `Internet / Phone`, `Stationery`, `Inventory`, `Cleaning Materials`, `Other Office Expenses`), Description, Amount, Payment Mode, Paid To / Vendor, optional Receipt / Bill reference/upload, Notes (**Admin** can edit/delete per `DEC-E02`).

### 2.7 Owner Voucher Generation UI (**APPROVED**)
- **Single-Bus Per Voucher Initially:** Select Bus Number *(Owner auto-identified)* + Period Preset (`Last 7 Days`, `Last 10 Days`, `One Month`, `Custom From/To Date`).
- **Sequential Period Indicator:** Immediately checks and displays a warning/status banner if a voucher **already exists** for the selected `(Bus Number, Start Date, End Date)` range, blocking normal duplicate creation.
- **Status Badges:** Tracks **`Draft / Pending`**, **`Finalized`** *(locked snapshot per `DEC-SP04`)*, **`Reopened`** *(**Admin-only** reopening; preserves all prior payments intact without duplication)*, and **`Settled / Not Settled`**.
- **Two Separate Action Views:**
  1. `View Internal Details` (Admin full view: Gross Fare, LDR Commission, Supplies, Net Payable, Previous Payments with dates, Remaining Balance, Trip Count = `distinct Bus + Travel Date + Route` per `DEC-V03`, Total Seats = `SUM(number_of_seats)`).
  2. `Export / Print Owner PDF` (**Confidential external PDF**: excludes LDR commission `%`, `₹`, and profit; displays Net Owner Payable, actual Trip Count & Total Seats, actual Bedsheet & Water Bottle deductions, previous payments with dates & amounts, and Final Remaining Payable).

---

## 3. Standard Table Guidelines (**PROPOSED**)

| Feature | Standard Specification |
|---|---|
| **Density & Spacing** | Compact rows (`py-2.5 px-3`), `13px` (`text-sm`) body text, `11px–12px` uppercase `font-semibold` headers (`bg-slate-50 text-slate-600`). |
| **Alignment** | Text/names left-aligned; dates & status badges center/left-aligned; `₹` currency & seat counts right-aligned with `tabular-nums`. |
| **Search & Filters** | Single clean toolbar above table: keyword search box + Date From/To + contextual dropdowns (`Bus`, `Route`, `Type`, `Status`) + `Reset` link. |
| **Sorting & Pagination** | Clickable column headers with sort direction arrows; `15 / 25 / 50` rows per page pagination footer with record count summary. |
| **Status Indicators** | Compact pill badges using semantic tokens (`Finalized`, `Settled / Cleared`, `Not Settled`, `Partial`, `Pending`, `Reopened`). |
| **Action Menus** | Rightmost column with concise icon/text buttons or Alpine dropdown (`View`, `Edit`, `Add Payment`, `PDF`, `Cancel / Delete` with red warning). |
| **Empty & Loading States** | Clear icon + helpful text + primary CTA on empty state (e.g., *"No expenses recorded for this month"*); subtle skeleton or disabled spinner state during server fetch. |
