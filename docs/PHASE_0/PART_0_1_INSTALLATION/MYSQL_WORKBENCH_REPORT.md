# MySQL Workbench Compatibility Report — Part 0.1.2

## 1. Workbench Installation Check

- **Installed Binary:** `C:\Program Files\MySQL\MySQL Workbench 8.0 CE\MySQLWorkbench.exe` (**Present**)
- **GUI Connection Test:** **NOT TESTED** from CLI (desktop GUI cannot be driven directly from terminal; connection parameters verified via `mysql.exe` and Laravel PDO over TCP `127.0.0.1:3308`).
- **Workbench Settings:** Not modified.

## 2. Verified Connection Details for MySQL Workbench

Use these exact parameters to connect in MySQL Workbench (do **not** use port `3306`, which is WAMP's MariaDB `11.5.2` instance):

| Field | Value |
|---|---|
| **Connection Name** | `LDR Travels Local` |
| **Connection Method** | `Standard (TCP/IP)` |
| **Hostname** | `127.0.0.1` |
| **Port** | `3308` |
| **Username** | `root` |
| **Password** | *(Use your local WAMP MySQL `root` password — blank by default on this machine; never store passwords in docs)* |
| **Default Schema** | `ldr_travels` |

## 3. Manual Verification Steps in MySQL Workbench

1. Open **MySQL Workbench 8.0 CE**.
2. Click **+** next to *MySQL Connections*.
3. Enter the connection details above (`127.0.0.1`, port `3308`, username `root`, default schema `ldr_travels`).
4. Click **Test Connection** — confirm it reports MySQL `9.1.0` connection succeeded.
5. Open the connection and run:
   ```sql
   SELECT VERSION(), DATABASE(), @@port;
   SHOW TABLES;
   ```
   Confirm all 16 tables in `ldr_travels` (or 15 tables in `ldr_travels_test`) are visible.
