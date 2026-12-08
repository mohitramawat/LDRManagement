# Responsive Design Guidelines — Part 0.2.2

**Primary Environment:** Desktop & Laptop (`>= 1024px`) for complex financial workflows, multi-column analytics, and voucher review (**APPROVED**).  
**Secondary / Field Environment:** Tablet & Mobile (`< 1024px`) for quick executive checks, essential lookups, and daily field operations like `Daily Bus Supplies (Bus Kit Entry)`.

---

## 1. Breakpoint Strategy (Tailwind CSS v4)

| Tier | Viewport Width | Target Devices | Layout Strategy |
|---|---|---|---|
| **Desktop (XL)** | `>= 1280px` | Office monitors | Persistent left sidebar (`256px`), 4-column KPI grid, 2-column chart grid, full multi-column tables |
| **Laptop (LG)** | `1024px – 1279px` | Standard laptops | Persistent or collapsible sidebar (`224px–240px`), 4-column compact KPIs (or 2×4), 2-column charts |
| **Tablet (MD)** | `768px – 1023px` | iPads / Tablets | Slide-over drawer sidebar, 2-column KPI grid, 1–2 column forms, horizontal-scroll tables |
| **Mobile (Base/SM)** | `< 768px` | Smartphones | Slide-over drawer sidebar, single-column KPI stack (or 2-up compact), single-column forms, card-stacked or horizontal-scroll tables |

---

## 2. Component-by-Component Responsive Rules (**PROPOSED**)

| UI Component | Desktop (`>= 1280px`) | Laptop (`1024px–1279px`) | Tablet (`768px–1023px`) | Mobile (`< 768px`) |
|---|---|---|---|---|
| **Sidebar** | Fixed/sticky left rail (`w-64`), always visible | Fixed rail (`w-60`), optional collapse to icons | Off-canvas Alpine.js slide-over drawer via hamburger button | Full-height off-canvas slide-over drawer + backdrop |
| **Dashboard KPI Cards** | 4 columns × 2 rows (`grid-cols-4`) | 4 columns (`grid-cols-4`) or `2×4` | 2 columns (`grid-cols-2`) | 1 column (`grid-cols-1`) or compact `2-up` with crisp wrapping |
| **Charts** | 2-column grid (`grid-cols-2`), full legends | 2-column grid with responsive SVG canvas | 1–2 columns; simplified horizontal labels | 1 column (`grid-cols-1`); scrollable/compact tooltips |
| **Forms** | 2-column logical field groups (`max-w-4xl`) | 2-column field groups | 2-column where short, 1-column for long inputs | Single-column (`grid-cols-1`), full-width `44px` touch buttons |
| **Tables** | All columns visible (`compact py-2.5 px-3`) | Horizontal overflow wrapper if >8 columns | Horizontal scroll (`overflow-x-auto`) with sticky left identifier column | Stacked mobile summary cards OR clean horizontal scroll with priority columns |
| **Modals / Drawers** | Centered dialog (`max-w-lg` / `max-w-2xl`) | Centered dialog | Centered dialog (`max-w-lg`) | Bottom-sheet or full-width padded modal (`p-4`) |
| **Notifications / Toasts** | Top-right floating stack (`max-w-sm`) | Top-right floating stack | Top-right floating stack | Top-center full-width toast (`mx-4`) avoiding header overlap |
| **Daily Bus Supplies (`Bus Kit Entry`)** | Centered `max-w-2xl` / 2-column bus cards | Centered `max-w-2xl` | 1–2 column bus cards | Single-column mobile-first `1-tap` card layout (matching `Bus Kit Entry.html` ergonomics) |
