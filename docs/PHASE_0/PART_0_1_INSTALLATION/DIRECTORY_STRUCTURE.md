# Directory Structure — Part 0.1

```text
ldr-travels/
├── app/
│   ├── Actions/Fortify/              # Fortify action classes
│   ├── Http/
│   │   ├── Controllers/Auth/
│   │   │   └── EmailOtpController.php
│   │   ├── Middleware/
│   │   │   └── EnsureEmailOtpVerified.php
│   │   └── Responses/
│   │       └── LoginResponse.php
│   ├── Mail/
│   │   └── LoginOtpMail.php
│   ├── Models/
│   │   ├── EmailOtp.php
│   │   └── User.php                  # Implements MustVerifyEmail, uses HasRoles
│   ├── Providers/
│   │   ├── AppServiceProvider.php
│   │   └── FortifyServiceProvider.php
│   └── Services/
│       └── EmailOtpService.php
├── bootstrap/
│   ├── app.php                       # Middleware aliases (otp.verified, role, permission)
│   └── providers.php
├── config/
│   ├── database.php                  # InnoDB engine configured
│   ├── fortify.php                   # Registration disabled; reset & verification enabled
│   ├── otp.php                       # Optional Email OTP configuration
│   └── permission.php                # Spatie Permission configuration
├── database/
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table.php
│   │   ├── 0001_01_01_000001_create_cache_table.php
│   │   ├── 0001_01_01_000002_create_jobs_table.php
│   │   ├── 2026_12_08_064642_add_two_factor_columns_to_users_table.php
│   │   ├── 2026_12_08_064643_create_passkeys_table.php
│   │   ├── 2026_12_08_064720_create_permission_tables.php
│   │   └── 2026_12_08_070000_create_email_otps_table.php
│   └── seeders/
│       ├── DatabaseSeeder.php
│       └── RoleSeeder.php
├── docs/                             # Phase 0-6 & cross-cutting documentation
├── public/
│   ├── assets/
│   │   ├── css/styles.css
│   │   ├── fonts/
│   │   ├── icons/
│   │   ├── images/                   # Migrated Screenshot * fleet images
│   │   └── js/
│   │       ├── packages.js
│   │       └── script.js
│   └── build/                        # Compiled Vite output (gitignored)
├── resources/
│   ├── css/app.css                   # Tailwind v4 + LDR Navy/Gold theme tokens
│   ├── js/app.js                     # Alpine.js initialization
│   └── views/
│       ├── auth/
│       │   ├── forgot-password.blade.php
│       │   ├── login.blade.php
│       │   ├── reset-password.blade.php
│       │   ├── verify-email.blade.php
│       │   └── verify-otp.blade.php
│       ├── components/public/
│       │   ├── footer.blade.php
│       │   ├── navbar.blade.php
│       │   └── top-bar.blade.php
│       ├── emails/
│       │   └── login-otp.blade.php
│       ├── layouts/
│       │   ├── app.blade.php         # Private management layout
│       │   ├── auth.blade.php        # Authentication card layout
│       │   └── public.blade.php      # Existing public website layout
│       ├── public/
│       │   ├── about.blade.php
│       │   ├── contact.blade.php
│       │   └── home.blade.php
│       └── dashboard.blade.php       # Minimal authenticated landing view
├── routes/
│   └── web.php
└── tests/
    └── Feature/
        ├── AuthenticationTest.php
        ├── EmailOtpTest.php
        └── PublicWebsiteTest.php
```
