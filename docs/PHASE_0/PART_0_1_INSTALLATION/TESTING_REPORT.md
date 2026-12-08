# Testing & Verification Report — Part 0.1

**Date:** 2026-12-08  
**Environment:** Windows, PHP `8.4.11`, Laravel `13.45.0`, MySQL `9.1.0` (`127.0.0.1:3308`)

## 1. CLI & Build Checks

| Check | Command | Result |
|---|---|---|
| Composer validation | `composer validate` | **Passed** (`./composer.json is valid`) |
| Platform requirements | `composer check-platform-reqs` | **Passed** (all required extensions satisfied) |
| Framework version | `php artisan --version` | **Passed** (`Laravel Framework 13.45.0`) |
| Environment summary | `php artisan about` | **Passed** (Drivers: `mysql`, `database` session/cache/queue, `log` mail) |
| Route registration | `php artisan route:list` | **Passed** (25 routes registered; `/register` absent) |
| Migration status | `php artisan migrate:status` | **Passed** (7/7 migrations `[1] Ran` on `ldr_travels`) |
| Frontend build | `npm run build` | **Passed** (Vite v8.4.1 built in `767ms`) |

## 2. Automated PHPUnit Test Suite (`php artisan test`)

- **Command:** `php artisan test` (uses in-memory SQLite per `phpunit.xml` and `Mail::fake()` for OTP email assertions)
- **Result:** **16 passed, 0 failed (88 assertions, 1,875 ms)**

### Test Suites & Coverage
- `Tests\Unit\ExampleTest` (1 test): Basic unit assertion passed.
- `Tests\Feature\ExampleTest` (1 test): Root route returns HTTP 200.
- `Tests\Feature\PublicWebsiteTest` (4 tests):
  - Home `/` loads with branding, routes, CSS/JS, and migrated images.
  - About `/about` loads with Founder & legacy content.
  - Contact `/contact` loads with verified contact info & form.
  - All migrated CSS, JS, and 6 image files exist in `public/assets/`.
- `Tests\Feature\AuthenticationTest` (7 tests):
  - Login page loads.
  - Public registration (`GET/POST /register`) returns `404`.
  - `/dashboard` redirects unauthenticated users to `/login`.
  - Valid login & logout flow works when `EMAIL_OTP_ENABLED=false`.
  - Invalid credentials are rejected.
  - Forgot password view loads and stores password reset token.
  - `RoleSeeder` creates `Admin`, `Booking Staff`, and `Accounts Staff` and assigns roles.
- `Tests\Feature\EmailOtpTest` (3 tests):
  - Login with `otp.enabled=true` dispatches `LoginOtpMail`, stores hashed OTP, blocks `/dashboard` until verified, and grants access once verified.
  - Expired OTPs and OTPs exceeding `max_attempts` are rejected and invalidated.
  - Resend enforces cooldown and invalidates previous OTP codes.

## 3. Live HTTP Server Smoke Check (`php artisan serve --host=127.0.0.1 --port=8000`)

| Endpoint | HTTP Status |
|---|---|
| `GET /` | `200` |
| `GET /about` | `200` |
| `GET /contact` | `200` |
| `GET /login` | `200` |
| `GET /forgot-password` | `200` |
| `GET /assets/css/styles.css` | `200` |
| `GET /assets/js/script.js` | `200` |
| `GET /assets/images/Screenshot%202025-10-30%20173827.jpg` | `200` |
| `GET /dashboard` (unauthenticated) | `302` -> `/login` |

## 4. Untested / Pending Verification

- **Real SMTP email delivery:** Not tested (`MAIL_MAILER=log` is active; no SMTP credentials configured).
- **Live browser visual/JS rendering:** Interactive Swiper/marquee animations and responsive breakpoints were verified at HTML/asset-serving level; visual inspection in a live browser should be performed by opening `http://127.0.0.1:8000`.
