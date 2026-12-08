# Authentication & Optional Email OTP Setup — Part 0.1

## 1. Laravel Fortify Configuration

- **Config file:** `config/fortify.php`
- **Provider:** `App\Providers\FortifyServiceProvider`
- **Home redirect:** `/dashboard`
- **Public registration:** **Disabled** (`Features::registration()` removed; `/register` returns `404`).
- **Enabled features:**
  - Login & Logout (session-based, CSRF-protected, bcrypt password hashing)
  - Password Reset (`Features::resetPasswords()`)
  - Email Verification (`Features::emailVerification()`, `User implements MustVerifyEmail`)
  - Profile Information & Password Update
- **Rate Limiting:**
  - `login`: 5 attempts per minute per `email|IP`
  - `otp-verify`: 10 attempts per minute per `user_id|IP`
  - `otp-resend`: 3 attempts per minute per `user_id|IP`

## 2. Role Foundation (Spatie Laravel Permission)

- `App\Models\User` uses `Spatie\Permission\Traits\HasRoles`.
- Middleware aliases registered in `bootstrap/app.php`:
  - `role`, `permission`, `role_or_permission`, `otp.verified`
- Seeded roles via `Database\Seeders\RoleSeeder`:
  1. `Admin`
  2. `Booking Staff`
  3. `Accounts Staff`
- No detailed business permissions or separate role dashboards are created in Part 0.1.

## 3. Optional Email OTP Verification

- **Separate from Email Verification:** `MustVerifyEmail` (`users.email_verified_at`) and Optional Login OTP (`email_otps` + `session('otp_verified')`) are independent systems.
- **Configuration (`config/otp.php` & `.env`):**
  ```env
  EMAIL_OTP_ENABLED=false
  EMAIL_OTP_EXPIRY_MINUTES=5
  EMAIL_OTP_LENGTH=6
  EMAIL_OTP_MAX_ATTEMPTS=5
  EMAIL_OTP_RESEND_COOLDOWN_SECONDS=60
  ```
- **Security Controls:**
  - 6-digit numeric code generated via `random_int()`
  - Stored hashed with `Hash::make()` in `email_otps.code_hash` (never plaintext)
  - Single-use (`used_at` timestamp; previous active codes invalidated on reissue)
  - Configurable expiration (`expires_at`) and max verification attempts (`attempts` / `max_attempts`)
  - Resend cooldown (`last_sent_at`) + route rate limiting
- **Mail Delivery:** Uses `App\Mail\LoginOtpMail` and `resources/views/emails/login-otp.blade.php` via Laravel Mail (`MAIL_MAILER=log` locally; no hardcoded SMTP credentials). Real SMTP email delivery has **not** been tested because SMTP credentials are not configured.
