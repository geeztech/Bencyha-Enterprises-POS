# Bencyha Enterprises

Daily stock and money tracking for **Bencyha Enterprises**: a POS for selling Coca-Cola beverages, intended for depots.

**Author:** Cynthia Akhangwa (techCynthia)
**Contact:** [milliecynthia518@gmail.com](mailto:milliecynthia518@gmail.com)
**Version:** 1.3.0

## What it does

- **Owner and employee logins.** The owner creates employee accounts, resets passwords and can deactivate an account.
- **Login history.** The owner sees who logged in and out, at what time, and for how long.
- **Daily stock sheet.** Each day, staff key in stock received and the closing stock of every product. Opening stock carries over from the previous day (typed in on the first day only).
- **Stock received.** Invoice number and delivery number of each delivery, plus the empty crates collected by the supplier.
- **Automatic sales calculation.** `sold = (opening + received) - closing`, `value = sold x price`.
- **Empties (crates).** Glass bottles (200ml, 300ml, 500ml): `empties = all glass crates sold`, and empties in store = opening empties + empties - empties collected.
- **Daily expenses.** Fuel, lunch, offloading, M-Pesa transaction costs and others.
- **Money received.** `money received = sales value - expenses`, calculated automatically per day and per month.
- **Products and prices.** The owner manages the product list, selling prices and pack details (bottles per case, ml per bottle, margin per case).
- **Printable Daily Sale Out.** One click prints the day's report with signature lines.
- **Monthly Profit & Loss.** Built automatically from the daily sheets (cases sold, revenue, margin, daily expenses) plus the costs keyed in once a month (salaries, rent, discounts, vehicle replacement...). Download it as an editable Excel workbook whose formulas recalculate.

## Requirements

- PHP 7.4 or newer (tested on 8.1) with `mysqli`
- MySQL 5.7 or 8
- Nginx or Apache (Laragon works out of the box)

## Installation (Laragon)

1. Put the project in `C:\laragon\www\bencyha-enterprises`.
2. Create the database and import the schema (existing databases: run the files in `installation/updates/` in order instead):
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

## Sharing a link (phones, WhatsApp)

To open the app from other phones while it runs on this PC, start a Cloudflare quick tunnel:

```
C:\laragon\bin\cloudflared\cloudflared.exe tunnel --url http://localhost:80
```

It prints a link like `https://random-words.trycloudflare.com` - send that link. The Nginx site already answers
for `*.trycloudflare.com`. The link works only while this PC is on with Laragon running, and changes each time the
tunnel restarts. For a permanent address, host the app on a web host.

Settings are in `application/config/app.php` (business name, currency, expense types, how many days back
employees may edit). Database credentials come from the environment variables `DB_HOST`, `DB_USERNAME`,
`DB_PASSWORD`, `DB_DATABASE` (defaults: localhost, root, no password, bencyha). In production also set
`APP_URL`, `APP_KEY` and `CI_ENV=production`.

## Licence

Copyright © 2026 Cynthia Akhangwa (techCynthia). All rights reserved. See [LICENSE](LICENSE) and [NOTICE.md](NOTICE.md).
