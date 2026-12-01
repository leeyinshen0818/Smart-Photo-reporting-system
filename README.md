# Smart Photo Sales Management System

A small internal sales system for **Smart Photo and Watches** (Johor, Malaysia): print receipts, record sales, and see daily, monthly and yearly reports.

Built for shop staff, so it is kept simple and runs locally on the shop PC.

## Features

- **Generate Receipt**: add items to a cart (with Quick Add shortcuts), choose Cash or QR, print the receipt from Chrome
- **Sales History**: view receipts, edit a saved sale (the receipt number never changes), delete with confirmation
- **Products**: manage categories and products
- **Reports**: daily / monthly / yearly totals (Total, Cash, QR), sales trend chart, "What was sold", category summary, PDF download

## Tech

PHP 8 (plain MVC), MySQL / MariaDB, vanilla JS, Chart.js (bundled), TCPDF (bundled).

## Run locally

1. Start MySQL (XAMPP or Laragon) and create a database named `SmartPhoto`.
2. Import your database structure (the shop's real data is not in this repo).
3. From the project folder:
   ```
   php -S localhost:8000 -t public
   ```
4. Open http://localhost:8000 in Chrome.

## Database settings

Defaults are in `app/core/Model.php` (host `localhost`, database `SmartPhoto`, user `root`, empty password).
To override on one machine without touching the code, copy `config.local.example.php` to `config.local.php` and edit it. `config.local.php` is git-ignored.

## Notes

- Receipt number = order ID. IDs are never changed or reused, to keep the accountant's records in sequence.
- Print layout (`receipt.php`) is tuned for the shop's printer. Do not change it casually.
- No real sales data, backups or exports are stored in this repo.
