# Existing Website Audit — Part 0.1

**Source Directory:** `C:\Users\ramaw\Desktop\New folder\LDRManage\Shree-LD-Ramawat-TravelsWeb`  
**Archive Status:** No `.zip` archive found; website source was provided as an extracted directory (containing a `.git` repository with 2 commits from 2025-11-01 and local edits from 2026-02-02).

---

## 1. File Inventory

### Present Files
| File | Size | Purpose / Findings |
|---|---|---|
| `index.html` | 126,705 bytes (2,047 lines) | Home page for **Shree L.D.Ramawat Travels** |
| `about.html` | 28,065 bytes (484 lines) | About Us page (Founder Late. Lal Das Ramawat, Core Values, Stats) |
| `styles.css` | 15,714 bytes (775 lines) | Lines 1–541: leftover BookHaven template CSS (uses Tailwind `@apply` rules); Lines 542–775: custom travel site CSS (`--travel-*` vars, `.swiper` customization, footer parallax + watermark) |
| `script.js` | 4,125 bytes (116 lines) | Navbar/top-bar scroll hide, mobile menu toggle, `.tourSwiper` init, form submit alert handler, `input[type="date"]` min-today guard, footer parallax & `.reveal-text` toggle |
| `packages.js` | 6,483 bytes (181 lines) | Category tab filters, destination/budget/duration filters, wishlist heart toggle, IntersectionObserver fade-in (intended for `packages.html`) |
| `README.md` | 10,057 bytes | Leftover BookHaven template README (not part of travel site UI) |
| `assets/PLACE-IMAGES-HERE.txt` | 1,107 bytes | Leftover BookHaven image checklist (not used by travel site) |

### Image Assets (`assets/`)
| File | Size | Usage in Source |
|---|---|---|
| `Screenshot 2025-10-30 173827.jpg` | 157,251 bytes | Home Gallery Slide 1 — *Luxury Coaches* |
| `Screenshot 2025-10-30 174305.jpg` | 151,839 bytes | Home Gallery Slide 2 — *Premium Interiors* |
| `Screenshot 2025-10-30 174327.jpg` | 102,598 bytes | Home Gallery Slide 3 — *24/7 Operations* |
| `Screenshot 2025-10-30 174348.jpg` | 153,348 bytes | Home Gallery Slide 4 — *Hill Special* |
| `Screenshot 2025-10-30 174409.jpg` | 144,585 bytes | Home Gallery Slide 5 — *Corporate Solutions* |
| `Screenshot 2025-10-30 180245.png` | 221,607 bytes | Home Gallery Slide 6 — *Complete Fleet* |

### Missing / Unprovided Source Files
The navigation bar, footer, and call-to-action buttons reference the following pages that **do not exist** in `Shree-LD-Ramawat-TravelsWeb/` (and were never committed in its Git history):

1. **`contact.html`** — Linked from desktop nav, mobile nav, and footer `Quick Links` on both `index.html` and `about.html`.
   - **Resolution (User Approved):** Create `resources/views/public/contact.blade.php` matching the exact existing header, footer, typography, and color palette for the `/contact` route.
2. **`packages.html`** — Linked from desktop nav, mobile nav, and footer `Quick Links` (`packages.js` exists in source for this page).
   - **Resolution:** Preserved `packages.js` under `public/assets/js/packages.js`; link in nav points safely to `/#destinations` or `#` / disabled notice, or documented as pending until `packages.html` is provided (avoiding broken 404 links).
3. **`booking.html`** — Linked from `Book Now` nav CTA and `Start Booking Now` button on `index.html`.
   - **Resolution:** Points to `/#booking` on the Home page so visitors land cleanly on the Find Bus / Destination widget without a 404 error.

---

## 2. External Libraries & CDN Dependencies

| Dependency | Source / Version | Used On |
|---|---|---|
| **Tailwind CSS Play CDN** | `https://cdn.tailwindcss.com` | `index.html`, `about.html` (with inline `tailwind.config` defining `travel-*` colors) |
| **Swiper.js** | `https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css` & `swiper-bundle.min.js` | `index.html` (`testimonialsSwiper`, `gallerySwiper`) |
| **Font Awesome** | `https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css` | `index.html`, `about.html` (all UI icons) |
| **Google Fonts** | `Montserrat` (400,600,700,800,900) & `Open Sans` (400,600,700); `Inter` imported in `styles.css` | `index.html`, `about.html`, `styles.css` |

### External Image URLs Referenced in Source HTML
- `https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?w=700&h=500&fit=crop` (Hero bus image on `index.html`)
- `https://mrtravelsonline.in/mrtravels/images/site/bannerbg.webp` (About section background on `index.html`)
- `https://images.jdmagicbox.com/v2/comp/jodhpur/dc/0291px291.x291.1230720190p5h3y5.dc/catalogue/l-d-ramawat-tour-and-travels-masuria-jodhpur-bus-on-hire-tnhwivqbj6.jpg` (About section photo on `index.html`)
- `https://images.unsplash.com/photo-1560250097-0b93528c311a?w=600&h=700&fit=crop` (Founder portrait on `about.html`)

---

## 3. Branding, Colors & Contact Details

- **Brand Name:** `Shree L.D.Ramawat Travels` / `Shree LD.Ramawat Travels` (Established `1962`, Founder: `Late. Lal Das Ramawat`)
- **Color Palette (from inline `tailwind.config`):**
  - `travel-blue` / `travel-dark`: `#442E3A` (deep plum/burgundy)
  - `travel-orange` / `travel-gold`: `#D4A574` (warm gold/tan)
  - `travel-teal`: `#8B6F7E` (muted mauve)
  - `travel-cyan`: `#B8967D` (soft bronze)
  - `travel-light`: `#F5F5F5`
- **Contact Information:**
  - Phone: `+91 98765 43210` (`tel:+919876543210`)
  - Email: `info@ldramawat.com` (`mailto:info@ldramawat.com`)
- **Featured Routes:** `Surat ⇄ Jaipur`, `Barmer ⇄ Bangalore`, `Bangalore ⇄ Surat`, `Biaora ⇄ Jaipur`
- **Copyright:** `© 2024 Shree LD.Ramawat Travels. All rights reserved.`

---

## 4. Navigation, Forms, Animations & Breakpoints

- **Navigation Links:** `Home` (`index.html`), `Tour Packages` (`packages.html`), `About Us` (`about.html`), `Contact` (`contact.html`), `Book Now` (`booking.html`), plus Top Bar phone/email & social links.
  - **Planned Migration Addition:** Add a clean `Staff Login` / `Login` link to `/login` in the desktop and mobile navigation (and footer) without altering the existing layout proportions.
- **Forms:**
  1. `Find Your Destination` booking search bar (`index.html` lines 381–448): inputs for Source, Swap button, Destination, Departure Date, Return Date, and `FIND BUS NOW` button (currently static HTML without `<form>` submission).
  2. `Newsletter Subscription` (`index.html` lines 1695–1766): Full Name, Email, optional Phone, Terms checkbox, Submit button — handled by `script.js` (`e.preventDefault()` + alert).
- **Interactive Elements & Animations:**
  - Top bar hide-on-scroll (`#topBar`)
  - Sticky blurred navbar (`#navbar`) + mobile hamburger toggle (`#mobileMenuBtn` / `#mobileMenu`)
  - Dual CSS marquees (`.marquee` for Top Destinations with pause-on-hover, `.animate-marquee` for `TRUSTED • RELIABLE • COMFORTABLE`)
  - `testimonialsSwiper` (loop, autoplay 4s, responsive 1/2/3 slides)
  - `gallerySwiper` (coverflow 3D effect, custom prev/next buttons, dynamic bullets, entrance & slide-change image animations)
  - Footer parallax + `L.D. RAMAWAT TRAVELS` background watermark (`footer::after` / `.reveal-text`)
- **Responsive Breakpoints:**
  - Mobile-first Tailwind breakpoints (`sm: 640px`, `md: 768px`, `lg: 1024px`, `xl: 1280px`)
  - Mobile content reordering in `index.html`: Hero (`order-1 md:order-2`) appears above Booking bar (`order-2 md:order-1`) on mobile, and vice versa on desktop
  - Custom CSS media queries at `max-width: 768px` and `max-width: 420px`.

---

## 5. Planned Migration Strategy

1. Copy all existing image assets (`Shree-LD-Ramawat-TravelsWeb/assets/Screenshot *`), CSS (`styles.css`), and JS (`script.js`, `packages.js`) into `ldr-travels/public/assets/{images,css,js}/` without modifying the original `Shree-LD-Ramawat-TravelsWeb` directory.
2. Create `resources/views/layouts/public.blade.php` using the exact Play CDN + `tailwind.config` + Font Awesome + Swiper + `styles.css` + `script.js` setup so the public website preserves 100% visual fidelity and remains completely isolated from the private management dashboard's compiled Tailwind v4 (`@vite(['resources/css/app.css', 'resources/js/app.js'])`).
3. Extract shared `<x-public.top-bar />`, `<x-public.navbar />`, and `<x-public.footer />` Blade components with named Laravel routes (`route('home')`, `route('about')`, `route('contact')`, `route('login')`).
4. Migrate `index.html` → `resources/views/public/home.blade.php` and `about.html` → `resources/views/public/about.blade.php`, preserving every section, class, image, and script.
5. Build `resources/views/public/contact.blade.php` using the same layout, color palette, typography, and contact details (`+91 98765 43210`, `info@ldramawat.com`).
