# Environment Audit — Part 0.1

**Date:** 2026-12-08  
**OS:** Windows  
**Workspace:** `C:\Users\ramaw\Desktop\New folder\LDRManage`  
**Project Path:** `C:\Users\ramaw\Desktop\New folder\LDRManage\ldr-travels`

## 1. CLI & Runtime Verification

| Tool | Version / Status | Path / Notes |
|---|---|---|
| PHP | `8.4.11` (CLI, ZTS Visual C++ 2022 x64) | `C:\php\php.exe` |
| PHP Config | Loaded | `C:\php\php.ini` (no additional `.ini` files) |
| Composer | `2.8.10` (2025-07-10) | Global CLI |
| Node.js | `v22.17.1` | Global CLI |
| NPM | `10.9.2` | Global CLI |
| Git | `2.50.1.windows.1` | Global CLI |
| WAMPServer | Installed at `C:\wamp64` | `C:\wamp64\www` verified; bundled PHP (`7.4.33`–`8.4.0`), MariaDB `11.5.2` (port `3306`), and MySQL `9.1.0` (port `3308`) |
| MySQL Server | `9.1.0` running on `127.0.0.1:3308` | `C:\wamp64\bin\mysql\mysql9.1.0\bin\mysql.exe`; verified with `root` (no password). Note: WAMP's default engine is `MyISAM`, so Laravel `config/database.php` explicitly sets `'engine' => 'InnoDB'`. |

## 2. PHP Extensions Audit (`php -m`)

| Required Extension | Status | Notes |
|---|---|---|
| `openssl` | Enabled | — |
| `pdo` | Enabled | — |
| `pdo_mysql` | Enabled | — |
| `mbstring` | Enabled | — |
| `tokenizer` | Enabled | — |
| `xml` | Enabled | — |
| `ctype` | Enabled | — |
| `json` | Enabled | — |
| `curl` | Enabled | — |
| `fileinfo` | Enabled | — |
| `zip` | Enabled | — |
| `bcmath` | Enabled | — |
| `intl` | **Disabled** | `;extension=intl` is commented out at line 924 of `C:\php\php.ini` (`C:\php\ext\php_intl.dll` exists). Per decision, left untouched in Part 0.1 and documented here. |

Other loaded modules: `calendar`, `Core`, `date`, `dom`, `exif`, `filter`, `gd`, `hash`, `iconv`, `libxml`, `mysqli`, `mysqlnd`, `pcre`, `pdo_sqlite`, `Phar`, `random`, `readline`, `Reflection`, `session`, `SimpleXML`, `SPL`, `standard`, `xmlreader`, `xmlwriter`, `zlib`.

## 3. Project Location Note

- WAMP `C:\wamp64\www` was verified as available and empty of any `ldr-travels` folder.
- Per explicit user confirmation, the Laravel application was initialized inside the active workspace at `C:\Users\ramaw\Desktop\New folder\LDRManage\ldr-travels`.
- Local development uses `php artisan serve --host=127.0.0.1 --port=8000` paired with `npm run dev` (or `npm run build`).
