# Installation Report — Part 0.1

**Project:** Shri L.D. Ramawat Travels Management System (`ldr-travels`)  
**Path:** `C:\Users\ramaw\Desktop\New folder\LDRManage\ldr-travels`  
**Date:** 2026-12-08

## 1. Core Stack Installed

| Component | Version | Notes |
|---|---|---|
| Laravel Framework | `13.45.0` (`laravel/laravel v13.11.0`) | Installed via `composer create-project` |
| PHP | `8.4.11` | `C:\php\php.exe` |
| Laravel Fortify | `1.44.0` | Authentication scaffolding, login/reset/verification |
| Spatie Laravel Permission | `8.6.0` | Role foundation (`Admin`, `Booking Staff`, `Accounts Staff`) |
| Tailwind CSS | `4.3.5` (`@tailwindcss/vite` `4.3.5`) | Used for authentication & private management UI |
| Vite | `8.4.1` (`laravel-vite-plugin` `3.2.1`) | Production asset build verified |
| Alpine.js | `3.17.6` | Initialized in `resources/js/app.js` |

## 2. Frontend Build Verification

- `npm run build` executed cleanly (`✓ built in 767ms`):
  - `public/build/manifest.json` (1.47 kB)
  - `public/build/fonts-manifest.json` (5.74 kB)
  - `public/build/assets/app-BLM9DqDg.css` (75.95 kB)
  - `public/build/assets/app-DlcUhtFJ.js` (54.35 kB)

## 3. Local Run Commands

Start the Laravel application server:
```powershell
cd C:\Users\ramaw\Desktop\New folder\LDRManage\ldr-travels
php artisan serve --host=127.0.0.1 --port=8000
```

In a separate terminal for frontend development:
```powershell
cd C:\Users\ramaw\Desktop\New folder\LDRManage\ldr-travels
npm run dev
```

For production frontend compilation:
```powershell
npm run build
```

Local URL: `http://127.0.0.1:8000`
