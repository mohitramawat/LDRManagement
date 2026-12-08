# Brand Identity & Color System — Part 0.2.2

All values below were directly inspected from the existing repository files:
- Public Website: `resources/views/layouts/public.blade.php`, `resources/views/components/public/{navbar,footer,top-bar}.blade.php`, `resources/views/public/{home,about}.blade.php`, `public/assets/css/styles.css`
- Portal Scaffold (Part 0.1): `resources/css/app.css`, `resources/views/layouts/{app,auth}.blade.php`
- Supply Prototype: `C:\Users\ramaw\Downloads\Bus Kit Entry.html`

---

## 1. Logo, Wordmark & Brand Elements (Inspected)

- **Brand Name:** `Shri L.D. Ramawat Travels` (Public site renders `Shree L.D.Ramawat` / `Shree LD.Ramawat` + `TRAVELS`, `Est. 1962`).
- **Brand Mark:** Typographic monogram badge **`LD`** inside a rounded square or circle (`w-12 h-12 rounded-full` on public navbar; `w-14 h-14 rounded-xl bg-gradient-to-br` on public footer; `w-9 h-9 rounded-lg` / `w-12 h-12 rounded-xl` on portal header/auth card). No raster/SVG logo image file exists in `public/assets/` (`To Be Confirmed` if an official vector logo file will be supplied later).

---

## 2. Exact Brand Color Reference Table

### 2.1 Existing Original Public Website Brand Colors (Observed)
| Role / Token in Source | Exact HEX | RGB | Source Reference | Status |
|---|---|---|---|---|
| **Primary Brand Dark / Plum** (`travel-dark`, `travel-blue`) | `#442E3A` | `rgb(68, 46, 58)` | `public.blade.php` inline `tailwind.config` | **Existing Brand** |
| **Primary Gold / Warm Accent** (`travel-orange`, `travel-gold`) | `#D4A574` | `rgb(212, 165, 116)` | `public.blade.php` inline `tailwind.config` | **Existing Brand** |
| **Secondary Muted Mauve** (`travel-teal`) | `#8B6F7E` | `rgb(139, 111, 126)` | `public.blade.php` inline `tailwind.config` | **Existing Brand** |
| **Tertiary Soft Bronze** (`travel-cyan`) | `#B8967D` | `rgb(184, 150, 125)` | `public.blade.php` inline `tailwind.config` | **Existing Brand** |
| **Light Neutral Surface** (`travel-light`) | `#F5F5F5` | `rgb(245, 245, 245)` | `public.blade.php` inline `tailwind.config` | **Existing Brand** |
| **Footer Dark Gradient** | `#1A202C` → `#0F1419` | `rgb(26, 32, 44)` → `rgb(15, 20, 25)` | `public/assets/css/styles.css` (`footer::before`) | **Existing Brand** |
| **Footer Watermark Gold** | `#D4A574` (`rgba(212,165,116,0.08)` / `0.12`) | `rgba(212, 165, 116, 0.08–0.12)` | `public/assets/css/styles.css` (`footer::after`) | **Existing Brand** |

*(Note: `styles.css` also contains legacy unused template CSS variables `#2AC7A1`, `#229980`, `#FF8C42`, `#0066CC`, `#004499`, `#FF6B35`, `#1A9988`, `#FFA500` which are overridden on the live public pages by the inline `tailwind.config` `#442E3A` / `#D4A574` palette.)*

### 2.2 Existing Management Portal Scaffold Colors (Observed in `resources/css/app.css`)
| Token (`@theme`) | Exact HEX | RGB | Usage in Part 0.1 Scaffold | Status |
|---|---|---|---|---|
| `--color-ldr-navy` | `#0F2744` | `rgb(15, 39, 68)` | Header bar, auth card header, primary buttons | **Existing Portal Scaffold** |
| `--color-ldr-navy-dark` | `#091A30` | `rgb(9, 26, 48)` | Primary button hover state | **Existing Portal Scaffold** |
| `--color-ldr-gold` | `#D4A574` | `rgb(212, 165, 116)` | Brand accent border, `LD` badge, highlights *(matches original site `#D4A574`)* | **Existing Brand + Portal** |
| `--color-ldr-gold-dark` | `#B6844E` | `rgb(182, 132, 78)` | Secondary gold label & link hover | **Existing Portal Scaffold** |
| `--color-ldr-surface` | `#F4F6F9` | `rgb(244, 246, 249)` | Main page background surface | **Existing Portal Scaffold** |

> **Design Note (`To Be Confirmed`):** The original public website uses **Deep Plum `#442E3A`** with **Gold `#D4A574`**, whereas the Part 0.1 portal scaffold uses **Deep Navy `#0F2744`** with **Gold `#D4A574`** (from Part 0.1 prompt guidelines). Both anchor on **`#D4A574` Gold**. Confirm whether the management portal keeps **`#0F2744` Navy + `#D4A574` Gold** (recommended for enterprise BI contrast) or adopts **`#442E3A` Plum + `#D4A574` Gold** as the primary dark surface.

### 2.3 Proposed Futuristic Dashboard & Operational Variations (**PROPOSED**)
| Token / Role | Proposed HEX / Value | RGB | Purpose |
|---|---|---|---|
| **Command Center Canvas (Dashboard Hero/KPI Zone)** | `#091A30` → `#0F2744` *(with subtle `#442E3A` plum/gold radial accent)* | `rgb(9, 26, 48)` → `rgb(15, 39, 68)` | Futuristic dark command header & KPI card surfaces |
| **Command Card Surface (Dark Zone)** | `#132E52` (`border: rgba(212,165,116,0.28)`) | `rgb(19, 46, 82)` | Elevated telemetry KPI/chart containers with subtle gold edge |
| **Glow / Highlight Border** | `rgba(212, 165, 116, 0.35)` | `rgba(212, 165, 116, 0.35)` | Active KPI focus & futuristic hairline glow |
| **Operational Surface (Forms & Tables)** | `#F4F6F9` (canvas) / `#FFFFFF` (card) | `rgb(244, 246, 249)` / `rgb(255, 255, 255)` | High-legibility compact workspace |
| **Primary Text / Muted Text (Light Mode)** | `#0F172A` (`slate-900`) / `#64748B` (`slate-500`) | `rgb(15, 23, 42)` / `rgb(100, 116, 139)` | Sharp contrast for forms and tables |
| **Primary Text / Muted Text (Dark Command Zone)** | `#F8FAFC` / `#CBD5E1` | `rgb(248, 250, 252)` / `rgb(203, 213, 225)` | High-contrast dashboard typography |
| **Border & Divider (Light Mode)** | `#E2E8F0` (`slate-200`) | `rgb(226, 232, 240)` | Crisp table rows & card borders |
| **Primary Button / Hover** | `#0F2744` / `#091A30` (or `#D4A574` gold CTA on dark) | `rgb(15, 39, 68)` / `rgb(9, 26, 48)` | Primary save/generate actions |
| **Secondary / Neutral Button** | `#FFFFFF` (`border: #CBD5E1`, text `#334155`) | `rgb(255, 255, 255)` | Cancel, filter reset, export |

### 2.4 Semantic Status Colors (**PROPOSED** — aligned with `auth.blade.php` & `Bus Kit Entry.html`)
| State | Text / Icon HEX | Background HEX | Border HEX | Usage |
|---|---|---|---|---|
| **Success** (`Finalized`, `Settled / Cleared`, `Complete`) | `#15803D` (`#16A34A` dark-on-light / `#22C55E` on dark) | `#ECFDF5` / `#E8F9EE` | `#86EFAC` | Paid/Settled/Both supplies given |
| **Warning** (`Partial`, `Pending`, `Reopened`, `Voucher Exists`) | `#B45309` (`#D97706` / `#FBBF24` on dark) | `#FFFBEB` / `#FFF6E5` | `#FCD34D` | Partial payment, pending settlement, duplicate range notice |
| **Danger** (`Validation Error`, `Negative Payable Alert`, `Delete`) | `#B91C1C` (`#DC2626`) | `#FEF2F2` | `#FECACA` | Errors, negative owner payable alert, permanent delete action |
| **Info** (`Draft`, `Active Filter`, `Water Kit`) | `#0369A1` (`#0284C7` / `#38BDF8` on dark) | `#F0F9FF` / `#E3F4FD` | `#BAE6FD` | Informational notices & water bottle kit accent |
| **Bedsheet Accent** *(from `Bus Kit Entry.html`)* | `#7C3AED` | `#F1EAFF` | `#DDD6FE` | Dedicated Bedsheet toggle accent in Daily Bus Supplies |

---

## 3. Typography & Visual Effects

- **Public Website Fonts (Observed):** `Montserrat` (headings, weights `400, 600, 700, 800, 900`) and `Open Sans` (body, weights `400, 600, 700`).
- **Portal Scaffold Font (Observed in `app.css` & `vite.config.js`):** `Instrument Sans` (`400, 500, 600`) bundled via Vite.
- **Proposed Dashboard Typography:** Retain `Instrument Sans` (or pair `Montserrat` for dashboard display headings/KPI numerals with `Instrument Sans` for compact form/table UI) + `font-variant-numeric: tabular-nums` on all currency and numeric columns.
- **Existing Gradients & Effects (Observed):**
  - Public: `linear-gradient(to right, #442E3A, #8B6F7E)` and `#D4A574` gold gradient accents, `backdrop-blur-sm` navbar/cards.
  - Portal Auth (`auth.blade.php`): `bg-gradient-to-r from-ldr-navy via-ldr-gold to-ldr-navy` hairline top bar (`h-1.5`).
  - Futuristic Dashboard Recommendation: Subtle `#091A30` → `#0F2744` command backdrop, `1px solid rgba(212,165,116,0.28)` borders, soft gold accent badges—avoiding heavy neon clutter on forms and tables.
