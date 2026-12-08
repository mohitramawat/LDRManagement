# Issues and Resolutions — Part 0.1

| # | Issue Encountered | Root Cause | Resolution |
|---|---|---|---|
| 1 | Missing `contact.html`, `packages.html`, and `booking.html` in `Shree-LD-Ramawat-TravelsWeb/` | Files were not present in the provided website directory or its Git history. | Documented in `EXISTING_WEBSITE_AUDIT.md`. Per user approval, created `public.contact` matching the existing header/footer/theme and routed `Tour Packages` / `Book Now` links to `/#destinations` and `/#booking` to avoid 404s. |
| 2 | PHP `intl` extension disabled | `;extension=intl` is commented out in `C:\php\php.ini` (`C:\php\ext\php_intl.dll` exists). | Per user decision, left `C:\php\php.ini` untouched and documented in `ENVIRONMENT_AUDIT.md`. All installed Composer packages passed `composer check-platform-reqs`. |
| 3 | Port `3306` returned MariaDB `mysql_native_password` error instead of MySQL `9.1.0` | WAMPServer runs MariaDB `11.5.2` on port `3306` and MySQL `9.1.0` on port `3308`. | Configured `.env` with `DB_PORT=3308` to target WAMP's MySQL `9.1.0` server directly without altering WAMP configuration. |
| 4 | Migration `0001_01_01_000000_create_users_table` failed with SQLSTATE `1071 Specified key was too long; max key length is 1000 bytes` | WAMP MySQL `9.1.0` defaults to `MyISAM` storage engine (1000-byte key limit). | Explicitly set `'engine' => 'InnoDB'` in `config/database.php` for `mysql` and `mariadb`, then ran `php artisan migrate:fresh --seed`. |
| 5 | `npm run build` failed in network-isolated sandbox | `vite.config.js` `laravel:fonts` plugin fetches `Instrument Sans` from `fonts.bunny.net` at build time. | Executed `npm run build` with network access; compiled fonts and assets cached/bundled into `public/build/`. |
