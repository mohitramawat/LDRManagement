# Authentication & Role Setup — Part 0.1

## 1. Authentication Method (Updated 2026-12-08)

- **Standard Laravel Fortify authentication** using email/username and password is used across the application.
- **Optional Email OTP was removed by user decision** (see Change Request: Remove Email OTP Authentication). All OTP-specific config, service, controller, middleware, mailable, views, routes, environment variables, and tests have been removed.

## 2. Laravel Fortify Configuration

- **Config file:** `config/fortify.php`
- **Provider:** `App\Providers\FortifyServiceProvider`
- **Home redirect:** `/dashboard` (direct redirect after successful login)
- **Public registration:** **Disabled** (`Features::registration()` removed; `/register` returns `404`).
- **Enabled features:**
  - Username/email & password login and logout (session-based, CSRF-protected, bcrypt password hashing, session regeneration)
  - Forgot password & password reset (`Features::resetPasswords()`)
  - Email verification (`Features::emailVerification()`, `User implements MustVerifyEmail`)
  - Profile information & password update
- **Rate Limiting:**
  - `login`: 5 attempts per minute per `email|IP`
- **Views (`resources/views/auth/`):**
  - `login.blade.php`
  - `forgot-password.blade.php`
  - `reset-password.blade.php`
  - `verify-email.blade.php`

## 3. Role Management (Spatie Laravel Permission)

- `App\Models\User` uses `Spatie\Permission\Traits\HasRoles`.
- Middleware aliases registered in `bootstrap/app.php`:
  - `role`, `permission`, `role_or_permission`
- Seeded roles via `Database\Seeders\RoleSeeder`:
  1. `Admin`
  2. `Booking Staff`
  3. `Accounts Staff`
- No detailed business permissions or separate role dashboards are created in Part 0.1.
