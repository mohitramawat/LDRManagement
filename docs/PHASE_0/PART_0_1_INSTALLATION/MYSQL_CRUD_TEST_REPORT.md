# MySQL CRUD, Transaction & Integration Test Report — Part 0.1.2

**Target Database:** `ldr_travels_test` ONLY (MySQL `9.1.0`, `127.0.0.1:3308`, `InnoDB`)  
**Test Command:** `php artisan test --configuration=phpunit.mysql.xml`  
**Result:** **PASS — 18 passed, 0 failed (87 assertions, 3,290 ms)**

## 1. MySQL Integration Suite (`tests/MySQL/MySqlIntegrationTest.php`)

| Test Case | Verified Operations | Result |
|---|---|---|
| `test_mysql_server_version_port_and_charset_are_verified` | Confirmed MySQL `9.1.0`, port `3308`, `ldr_travels_test`, `utf8mb4`, `utf8mb4_unicode_ci` | **PASS** |
| `test_crud_operations_on_mysql` | **CREATE** temp user + role assignment, **READ** via Eloquent `with('roles')`, **UPDATE** `name`, **DELETE** temp user & role pivot | **PASS** |
| `test_unique_and_foreign_key_constraints_are_enforced_by_innodb` | Confirmed `users.email` unique constraint rejects duplicates, `model_has_roles.role_id` FK rejects invalid `role_id`, and `ON DELETE CASCADE` removes pivot rows | **PASS** |
| `test_transaction_commit_and_rollback_on_mysql` | Confirmed `DB::transaction` commits valid inserts and rolls back prior inserts when an exception occurs | **PASS** |
| `test_json_column_and_timestamps_work_on_mysql` | Confirmed MySQL `json` column (`passkeys.credential`) and timestamps insert/query cleanly | **PASS** |

## 2. Feature Suite Executed Against MySQL (`ldr_travels_test`)

- `Tests\Feature\ExampleTest` (1 test): **PASS**
- `Tests\Feature\PublicWebsiteTest` (4 tests): **PASS**
- `Tests\Feature\AuthenticationTest` (8 tests): **PASS** — login, logout, invalid credential rejection, forgot/reset password, disabled registration (`404`), `/dashboard` auth guard, Spatie `role:Admin` authorization (`403`/`200`), and absence of OTP routes/middleware.

## 3. Separate SQLite Default Suite (`php artisan test`)

- Executed separately with `phpunit.xml` (`sqlite :memory:`): **14 passed, 0 failed (68 assertions, 1,746 ms)**. Not counted as MySQL verification.
