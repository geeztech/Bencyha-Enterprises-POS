# Bencyha Enterprises

Daily stock and money tracking for **Bencyha Enterprises**.

**Author:** Cynthia Akhangwa (techCynthia)
**Contact:** [milliecynthia518@gmail.com](mailto:milliecynthia518@gmail.com)
**Version:** 1.1.0

## What it does

- **Owner and employee logins.** The owner creates employee accounts, resets passwords and can deactivate an account.
- **Login history.** The owner sees who logged in and out, at what time, and for how long.
- **Daily stock sheet.** Each day, staff key in the closing stock of every product and any stock received. The date is recorded with the sheet.
- **Automatic sales calculation.** Units sold are worked out from the previous day's count: `sold = yesterday's closing + received today - today's closing`.
- **Daily expenses.** Fuel, lunch, offloading, M-Pesa transaction costs and others.
- **Money received.** `money received = sales value - expenses`, calculated automatically per day and per month.
- **Products and prices.** The owner manages the product list and selling prices.

## Requirements

- PHP 7.4 or newer (tested on 8.1) with `mysqli`
- MySQL 5.7 or 8
- Nginx or Apache (Laragon works out of the box)

## Installation (Laragon)

1. Put the project in `C:\laragon\www\bencyha-enterprises`.
2. Create the database and import the schema:
   ```
   mysql -uroot -e "CREATE DATABASE bencyha CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   mysql -uroot bencyha < installation/schema.sql
   ```
3. Nginx: copy `installation/nginx/localhost-alias.conf` to `C:\laragon\etc\nginx\alias\bencyha-enterprises.conf`
   (site at `http://localhost/bencyha-enterprises/`), and/or `installation/nginx/bencyha-enterprises.com.conf`
   to `C:\laragon\etc\nginx\sites-enabled\` (site at `http://bencyha-enterprises.com/` after Laragon > Reload). Reload Nginx.
   Apache uses the included `.htaccess`.
4. Open the site. The first visit shows **Set up**: create the owner account there.
5. As the owner, set the selling prices under **Products & Prices**, then add employees under **Employees**.

Settings are in `application/config/app.php` (business name, currency, expense types, how many days back
employees may edit). Database credentials come from the environment variables `DB_HOST`, `DB_USERNAME`,
`DB_PASSWORD`, `DB_DATABASE` (defaults: localhost, root, no password, bencyha). In production also set
`APP_URL`, `APP_KEY` and `CI_ENV=production`.

## Licence

Copyright © 2026 Cynthia Akhangwa (techCynthia). All rights reserved. See [LICENSE](LICENSE) and [NOTICE.md](NOTICE.md).
