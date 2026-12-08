# MySQL Schema Report (`ldr_travels`) — Part 0.1.2

**Database:** `ldr_travels` (`127.0.0.1:3308`, MySQL `9.1.0`)  
**Audit Mode:** Strictly READ-ONLY (`SHOW TABLES`, `information_schema`, `SHOW CREATE TABLE`)  
**Total Tables:** 16 (15 active tables + 1 unused legacy table `email_otps`)

## 1. Table Overview

| Table | Engine | Collation | Rows | Primary Key | Notes |
|---|---|---|---|---|---|
| `users` | `InnoDB` | `utf8mb4_unicode_ci` | 0 | `id` | Core authentication users |
| `password_reset_tokens` | `InnoDB` | `utf8mb4_unicode_ci` | 0 | `email` | Password reset tokens |
| `sessions` | `InnoDB` | `utf8mb4_unicode_ci` | 6 | `id` | Database session store |
| `roles` | `InnoDB` | `utf8mb4_unicode_ci` | 3 | `id` | Spatie roles (`Admin`, `Booking Staff`, `Accounts Staff`) |
| `permissions` | `InnoDB` | `utf8mb4_unicode_ci` | 0 | `id` | Spatie permissions (empty in Phase 0) |
| `model_has_roles` | `InnoDB` | `utf8mb4_unicode_ci` | 0 | `(role_id, model_id, model_type)` | User-role pivot |
| `model_has_permissions` | `InnoDB` | `utf8mb4_unicode_ci` | 0 | `(permission_id, model_id, model_type)` | Direct model permissions pivot |
| `role_has_permissions` | `InnoDB` | `utf8mb4_unicode_ci` | 0 | `(permission_id, role_id)` | Role-permission pivot |
| `passkeys` | `InnoDB` | `utf8mb4_unicode_ci` | 0 | `id` | Fortify passkeys scaffold (`json` column) |
| `cache` | `InnoDB` | `utf8mb4_unicode_ci` | 0 | `key` | Laravel cache store |
| `cache_locks` | `InnoDB` | `utf8mb4_unicode_ci` | 0 | `key` | Laravel cache locks |
| `jobs` | `InnoDB` | `utf8mb4_unicode_ci` | 0 | `id` | Queue jobs |
| `job_batches` | `InnoDB` | `utf8mb4_unicode_ci` | 0 | `id` | Queue batches |
| `failed_jobs` | `InnoDB` | `utf8mb4_unicode_ci` | 0 | `id` | Failed queue jobs |
| `migrations` | `InnoDB` | `utf8mb4_unicode_ci` | 7 | `id` | Migration history |
| `email_otps` | `InnoDB` | `utf8mb4_unicode_ci` | 0 | `id` | **Unused legacy table** (retained pending approval) |

## 2. Key Columns, Unique Constraints, Indexes & Foreign Keys

### `users`
- **Columns:** `id` (`bigint unsigned`, PK, AI), `name` (`varchar(255)` NOT NULL), `email` (`varchar(255)` NOT NULL), `email_verified_at` (`timestamp` NULL), `password` (`varchar(255)` NOT NULL), `two_factor_secret` (`text` NULL), `two_factor_recovery_codes` (`text` NULL), `two_factor_confirmed_at` (`timestamp` NULL), `remember_token` (`varchar(100)` NULL), `created_at` (`timestamp` NULL), `updated_at` (`timestamp` NULL).
- **Unique Constraints:** `users_email_unique` (`email`).

### `password_reset_tokens`
- **Columns:** `email` (`varchar(255)`, PK), `token` (`varchar(255)` NOT NULL), `created_at` (`timestamp` NULL).

### `sessions`
- **Columns:** `id` (`varchar(255)`, PK), `user_id` (`bigint unsigned` NULL), `ip_address` (`varchar(45)` NULL), `user_agent` (`text` NULL), `payload` (`longtext` NOT NULL), `last_activity` (`int` NOT NULL).
- **Indexes:** `sessions_user_id_index` (`user_id`), `sessions_last_activity_index` (`last_activity`).

### `roles` & `permissions`
- **`roles` Columns:** `id` (`bigint unsigned`, PK, AI), `name` (`varchar(255)` NOT NULL), `guard_name` (`varchar(255)` NOT NULL), `created_at`, `updated_at`.
  - **Unique:** `roles_name_guard_name_unique` (`name`, `guard_name`).
- **`permissions` Columns:** `id` (`bigint unsigned`, PK, AI), `name` (`varchar(255)` NOT NULL), `guard_name` (`varchar(255)` NOT NULL), `created_at`, `updated_at`.
  - **Unique:** `permissions_name_guard_name_unique` (`name`, `guard_name`).

### Spatie Pivot Tables (`model_has_roles`, `model_has_permissions`, `role_has_permissions`)
- **`model_has_roles`:** `role_id` (`bigint unsigned`), `model_type` (`varchar(255)`), `model_id` (`bigint unsigned`).
  - Index: `model_has_roles_model_id_model_type_index` (`model_id`, `model_type`).
  - FK: `model_has_roles_role_id_foreign` (`role_id` → `roles.id` `ON DELETE CASCADE`).
- **`model_has_permissions`:** `permission_id` (`bigint unsigned`), `model_type` (`varchar(255)`), `model_id` (`bigint unsigned`).
  - Index: `model_has_permissions_model_id_model_type_index` (`model_id`, `model_type`).
  - FK: `model_has_permissions_permission_id_foreign` (`permission_id` → `permissions.id` `ON DELETE CASCADE`).
- **`role_has_permissions`:** `permission_id` (`bigint unsigned`), `role_id` (`bigint unsigned`).
  - Index: `role_has_permissions_role_id_foreign` (`role_id`).
  - FKs: `role_has_permissions_permission_id_foreign` (`permission_id` → `permissions.id` `ON DELETE CASCADE`), `role_has_permissions_role_id_foreign` (`role_id` → `roles.id` `ON DELETE CASCADE`).

### `passkeys`
- **Columns:** `id` (`bigint unsigned`, PK, AI), `user_id` (`bigint unsigned`), `name` (`varchar(255)`), `credential_id` (`varchar(255)`), `credential` (`json` NOT NULL), `last_used_at` (`timestamp` NULL), `created_at`, `updated_at`.
- **Unique:** `passkeys_credential_id_unique` (`credential_id`).
- **Index:** `passkeys_user_id_index` (`user_id`).
- **FK:** `passkeys_user_id_foreign` (`user_id` → `users.id` `ON DELETE CASCADE`).

### `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`
- Standard Laravel 13 `InnoDB` schemas with expected primary keys (`key` / `id`), indexes (`cache_expiration_index`, `cache_locks_expiration_index`, `jobs_queue_index`, `failed_jobs_connection_queue_failed_at_index`), and unique key (`failed_jobs_uuid_unique`).

### `email_otps` (Unused Legacy Table)
- **Columns:** `id` (`bigint unsigned`, PK, AI), `user_id` (`bigint unsigned`), `code_hash` (`varchar(255)`), `attempts` (`tinyint unsigned` DEFAULT `0`), `expires_at` (`timestamp`), `used_at` (`timestamp` NULL), `last_sent_at` (`timestamp` NULL), `created_at`, `updated_at`.
- **Index:** `email_otps_user_id_used_at_expires_at_index`.
- **FK:** `email_otps_user_id_foreign` (`user_id` → `users.id` `ON DELETE CASCADE`).
- **Status:** Intentionally retained untouched after OTP removal; awaiting explicit user approval before dropping.

## 3. Role & Permission Data Audit (Read-Only)

- **`roles` count:** `3` (`id=1: Admin`, `id=2: Booking Staff`, `id=3: Accounts Staff`; all `guard_name='web'`).
- **Duplicate role check:** `0` duplicates (`GROUP BY name, guard_name HAVING COUNT(*) > 1` returned empty).
- **`permissions` count:** `0` (expected in Phase 0 Part 0.1).
