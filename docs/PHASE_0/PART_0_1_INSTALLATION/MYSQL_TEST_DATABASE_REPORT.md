# MySQL Test Database Report — Part 0.1.2

**Test Database:** `ldr_travels_test`  
**Host / Port:** `127.0.0.1:3308` (MySQL `9.1.0`)  
**Charset / Collation:** `utf8mb4` / `utf8mb4_unicode_ci`

## 1. Creation & Privilege Verification

- Checked `SHOW GRANTS FOR CURRENT_USER()` → `root@localhost` has full `CREATE` and administrative privileges.
- Checked `SHOW DATABASES LIKE 'ldr_travels_test'` → did not previously exist.
- Created isolated test database:
  ```sql
  CREATE DATABASE ldr_travels_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  ```

## 2. Isolation Configuration

- **`.env` (unchanged):** Remains pointed at `ldr_travels` (`127.0.0.1:3308`).
- **`.env.testing` (gitignored):** `APP_ENV=testing`, `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3308`, `DB_DATABASE=ldr_travels_test`.
- **`phpunit.mysql.xml`:** Dedicated PHPUnit configuration with `force="true"` overrides forcing `APP_ENV=testing`, `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3308`, and `DB_DATABASE=ldr_travels_test` for the `MySQL` and `Feature` test suites.
- **`phpunit.xml` (default):** Kept on SQLite `:memory:` for offline/fast unit checks (`php artisan test`), clearly separated from MySQL integration tests (`php artisan test --configuration=phpunit.mysql.xml`).
- **Runtime Safety Guard:** `Tests\MySQL\MySqlIntegrationTest::setUp()` asserts `driver === 'mysql'` and `database === 'ldr_travels_test'`, failing immediately if any other database is targeted.

## 3. Migration & Post-Test Verification

- All 6 active migrations executed cleanly on `ldr_travels_test` (`15` tables created; `email_otps` absent).
- Post-test check on original `ldr_travels` confirmed `users=0`, `roles=3`, `migrations=7`, `email_otps` intact — zero modifications to `ldr_travels`.
- `ldr_travels_test` is retained for ongoing automated MySQL testing.
