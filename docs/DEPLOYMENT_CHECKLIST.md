# SLDR Travels — Production Deployment Checklist

**Application:** Shri L.D. Ramawat Travels Management System (`ldr-travels`)  
**Stack:** Laravel 13 • PHP 8.4 • MySQL 9.1 / 8.0+ • Tailwind CSS 4 • Alpine.js • DomPDF 3.1

---

## 1. Server Requirements
- PHP `>= 8.3` (tested on `8.4.11`) with extensions: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `gd`, `fileinfo`.
- MySQL `8.0+` / `9.1` with InnoDB and `utf8mb4_unicode_ci`.
- Web server (Nginx or Apache) pointing document root strictly to **`public/`** (never the repo root).
- HTTPS/SSL certificate enabled (Let's Encrypt / host SSL).

## 2. Production `.env` Settings (NEVER commit `.env`)
```env
APP_NAME="Shri L.D. Ramawat Travels"
APP_ENV=production
APP_KEY=base64:...   # generate once with php artisan key:generate
APP_DEBUG=false
APP_URL=https://yourdomain.com
APP_TIMEZONE=Asia/Kolkata

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_DAILY_DAYS=14
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ldr_travels
DB_USERNAME=strong_app_user
DB_PASSWORD=strong_random_password

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

MAIL_MAILER=smtp
MAIL_HOST=your-smtp-host
MAIL_PORT=587
MAIL_USERNAME=your-smtp-user
MAIL_PASSWORD=your-smtp-password
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME="Shri L.D. Ramawat Travels"
```

> **Note:** Configure real SMTP before relying on Forgot Password or Email Verification emails.

## 3. Build, Migrate & Optimize Commands
```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan db:seed --force   # Safe/idempotent master seeders only
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

Set writable permissions on `storage/` and `bootstrap/cache/`.

## 4. Security & Admin Account Hygiene
- Set a strong unique password for the Admin account (avoid default/test passwords).
- Do **not** use MySQL `root` with an empty password in production.
- Keep `email_otps` untouched (approved Business Owner decision PDR-02) and never add `passenger_notes` (PDR-06).
- Confirm `GET /up` returns HTTP 200 for uptime monitoring.
- Confirm security headers (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `HSTS` on HTTPS) are returned on live responses.

## 5. Backups (Mandatory Before Real Money Entry)
Schedule a daily cron job on the server:
```bash
0 2 * * * mysqldump --single-transaction -u strong_app_user -p'...' ldr_travels | gzip > /backups/ldr_travels_$(date +\%F).sql.gz
```
Retain at least 30 days of encrypted off-server backups (test restore monthly).

## 6. Known Non-Blocking Pre-Launch Notes
- Public website `/contact` form and homepage newsletter form are currently static HTML (no backend email/storage handler yet).
- Social media icons and Privacy/Terms/Refund links in public footer/top-bar currently point to `#`.
- `public/assets/images/SLDRLogo.png` (3.28 MB) and `public/assets/images/VoucherPgTopBar.png` (2.88 MB) are high-res originals; runtime UI and PDFs already use optimized `sldr-logo-web.png` and `VoucherPgTopBar-pdf.jpg`.
- If running behind a reverse proxy (Cloudflare / Nginx LB), configure `$middleware->trustProxies(at: ...)` in `bootstrap/app.php`.
