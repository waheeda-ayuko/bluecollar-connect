# BlueCollar Connect – Web-Based Multi-Service Blue-Collar Request System

Prototype developed for the Diploma in Information Technology project (Waheeda Andere, 171387).
PHP 8 + MySQL/MariaDB, no frameworks. Implements the design in Chapter 4.

## Folder structure

| Folder | Contents |
|---|---|
| `public/` | Web root: one PHP page per screen, `assets/style.css` |
| `app/config.php` | Database connection, sessions, CSRF, upload checks, layout, notifications |
| `app/lib/MatchingService.php` | Matching module (filtering and weighted match score) |
| `app/lib/RequestController.php` | Subscription rules, requests, assignments, ratings |
| `database/schema.sql` | The 14 tables of Figure 4.4 |
| `database/seed.php` | Reference data and fictional demo accounts (`--bulk=5000` adds test providers) |
| `storage/uploads/` | Uploaded CVs, certificates and photos (outside the web root) |
| `tests/` | Automated tests, last results (`results.json`, `results_nfr.json`, `final_run.log`) |

## Running on XAMPP (Windows)

1. Copy the `bluecollar` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open http://localhost/phpmyadmin → **New** → database name `bluecollar` → collation `utf8mb4_general_ci` → **Create**.
4. With `bluecollar` selected: **Import** → choose `database/bluecollar_demo.sql` → **Import**.
5. Browse to http://localhost/bluecollar/

`app/config.php` already uses XAMPP's defaults (host `localhost`, user `root`, empty password).
On a web host, change the four `DB_` lines at the top of that file.
The `.htaccess` files block web access to `app/`, `database/`, `storage/` and `tests/`.

## Demo accounts (all fictional)

| Role | Email | Password |
|---|---|---|
| Administrator | admin@bluecollar.test | Admin@2026 |
| Client (Basic plan) | jane@example.com | Demo@2026 |
| Client (Premium awaiting confirmation) | ahmed@example.com | Demo@2026 |
| Service provider (plumber) | peter@example.com | Demo@2026 |
| Service provider (house help) | mary@example.com | Demo@2026 |

All demo providers use `Demo@2026`. Kevin Ouma (kevin@example.com) is awaiting verification.

## Running the tests

With the app served on port 8080 and a freshly seeded database:

```
php database/seed.php
php tests/run_tests.php http://127.0.0.1:8080
```

Non-functional tests need two more servers: one with `SESSION_TIMEOUT=5`, and one using a
database seeded with `--bulk=5000` (set `DB_DSN`). See `tests/nfr_tests.php`.

Before deployment: change all demo passwords, serve over HTTPS and schedule a daily
database backup (`mysqldump`).
