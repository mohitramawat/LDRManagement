# MySQL Issues and Resolutions — Part 0.1.2

| # | Issue Observed | Root Cause | Status / Resolution |
|---|---|---|---|
| 1 | `php artisan db:show` and `php artisan db:table users` threw `RuntimeException: The "intl" PHP extension is required to use the [format] method.` | Laravel 13 uses `Illuminate\Support\Number::format()` to format table metrics in `db:show`/`db:table`, while `;extension=intl` is disabled in `C:\php\php.ini`. | Documented without altering `C:\php\php.ini` (per prior user decision). Direct MySQL PDO and `mysql.exe` queries verified all server, table, column, index, and FK metadata instead. Recommend enabling `extension=intl` in `C:\php\php.ini` when ready. |
| 2 | `php artisan test` default `phpunit.xml` targets SQLite `:memory:` rather than MySQL | Default Laravel `phpunit.xml` sets `DB_CONNECTION=sqlite` and `DB_DATABASE=:memory:`. | Kept `phpunit.xml` separate and created dedicated `.env.testing` + `phpunit.mysql.xml` + `tests/MySQL/MySqlIntegrationTest.php` targeting isolated `ldr_travels_test` exclusively (`18/18` MySQL tests passed). |
| 3 | Unused `email_otps` table exists in `ldr_travels` (`migrations` row #7) | Initial Part 0.1 migration ran before Email OTP was removed by user Change Request. | Kept `ldr_travels` strictly read-only; did not drop `email_otps` or reset `ldr_travels`. Reported for future approved cleanup. |
| 4 | WAMP hosts MariaDB `11.5.2` on port `3306` and MySQL `9.1.0` on port `3308` | Default WAMPServer dual-database configuration. | Verified both `.env` and MySQL Workbench instructions point explicitly to port `3308`. |
