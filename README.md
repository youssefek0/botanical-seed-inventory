# Botanical Seed Inventory Management

A PHP + MySQL web application for botanical gardens, small nurseries and seed-collection
managers. Anyone can browse and search the seed collection; only a signed-in **inventory
manager** can add, edit or delete records.

CSE362c / CSE5531 Web Design · Fall 2026 · Team: Youssef Emad, Mahmoud Farid

## Features

| Journey | What it does |
|---|---|
| **J1 Browse / discover** | Responsive inventory page, server-side search (`GET index.php?search=basil`), type and category filters, no-results state, low-stock indicators (< 5 packets), category bar chart, summary figures, CSV export |
| **J2 Create** | Manager-only Add Seed form; server-side validation with field-specific errors; prepared-statement `INSERT` |
| **J3 Update** | Manager-only edit page; session checked on both GET and POST; record-existence check (404); validated `UPDATE`; low-stock badge refreshes |
| Security | `password_hash` / `password_verify`, session regeneration on login, CSRF tokens on every POST, output escaping, PDO prepared statements, CSV-formula neutralising |
| UX | Botanical palette, keyboard skip link, visible focus, 44 px targets, persistent dark mode, reduced-motion support |

## Project structure

```
index.php            J1 inventory, search, filters, chart
add_seed.php         J2 create (manager)
edit_seed.php        J3 update (manager)
delete_seed.php      delete (manager, POST + CSRF)
export.php           CSV download
login.php/logout.php manager session
config/db.php        PDO connection + LOW_STOCK_THRESHOLD
includes/            auth.php (sessions, CSRF), validation.php, header/footer, seed_form.php
assets/              style.css, script.js
database/schema.sql  tables + sample data + demo manager
tests/               validation_test.php (unit), e2e_test.sh (HTTP journeys)
```

## Setup option A — XAMPP (Windows)

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.
2. Copy this folder to `C:\xampp\htdocs\botanical-seed-inventory`.
3. Open <http://localhost/phpmyadmin> → **Import** → choose `database/schema.sql` → **Go**.
4. Open <http://localhost/botanical-seed-inventory/>.

The SQL import replaces the existing `seeds` and `users` tables in `seed_inventory`. Use a fresh local database for the demo or back up existing data before importing again.

`config/db.php` defaults to XAMPP's `root` user with an empty password. Change it there if yours differs.

## Setup option B — Docker

```bash
docker compose up -d --build     # first start imports database/schema.sql
# open http://127.0.0.1:8088
docker compose down              # stop (data is kept in the dbdata volume)
```

The site listens on `127.0.0.1:8088` for local testing. To reset the demo, `docker compose down -v` deletes the database volume and all its data. The next startup recreates the sample data.

## Demo login (local testing only)

| Username | Password |
|---|---|
| `manager` | `SeedBank#2026` |

Change this password before any real deployment. To make a new hash, run
`php -r "echo password_hash('NewPassword', PASSWORD_DEFAULT);"` and update the `users` table.

## Running the tests

```bash
docker compose exec web php tests/validation_test.php   # 20 unit tests
bash tests/e2e_test.sh                                   # 29 end-to-end HTTP tests (needs Docker)
```

See the accompanying Word report for test evidence and screenshots. The Figure 17 transcript is in `docs/figure-17-verification.txt`. The fresh unit test output is in `docs/validation_results.txt`.
