# Bencyha Enterprises
Author: Cynthia Akhangwa (techCynthia), milliecynthia518@gmail.com

Daily stock and money tracking for Bencyha Enterprises. CodeIgniter 3.1.11 on PHP 8.1, MySQL database `bencyha`,
served by Laragon's Nginx at `http://localhost/bencyha-enterprises/` (alias) or `http://bencyha-enterprises.com/`.
Separate from the Becycha Stores project: own database, own users, own git history.

## Commands

```
# lint (Laragon PHP; -n skips php.ini)
/c/laragon/bin/php/php-8.1.10-Win32-vs16-x64/php.exe -n -l <file>
# database
/c/laragon/bin/mysql/mysql-8.0.30-winx64/bin/mysql.exe -uroot bencyha
# reload Nginx after changing installation/nginx/* copies
cd /c/laragon/bin/nginx/nginx-1.22.0 && ./nginx.exe -t -p . && ./nginx.exe -s reload -p .
```

## Architecture

```
application/
  config/app.php            business name, currency, expense categories, employee_days_back
  core/MY_Controller.php    flash redirects, posted(), render(view, title, data, layout)
       Authenticated_Controller  login guard ($allowed_roles), require_owner()
       Owner_Controller          owner-only pages
       MY_Model.php              table, fillable whitelist, all/find/find_by/create/update/delete/value_taken
  libraries/Auth.php        login (username + password_hash), logout, login history, roles owner|employee
  libraries/Daily_stock_calculator.php   the money rules, pure PHP (no DB)
  libraries/Daily_stock_service.php      report(date), summary(from, to), period_totals(from, to), save(), delete()
  libraries/Pnl_statement.php            monthly P&L as a grid of cells (value + style + Excel formula)
  libraries/Xlsx_writer.php              writes that grid as an editable .xlsx (ZipArchive, no dependencies)
  config/pnl.php                         P&L cost lines, which daily expense feeds each line, vehicles
  models/                   User, Login_history, Product, Sheet (stock_sheets + stock_counts + sheet_expenses)
  controllers/              Login (login, logout, first-run setup), Dashboard, Daily_stock, Products,
                            Employees, Login_history, Account
  helpers/app_helper.php    e(), money(), long_date(), is_current(), partial(), is_valid_date()
  views/layouts/            app (signed in) and guest (login, setup)
  views/partials/           reusable pieces rendered with partial() in an isolated scope
  views/pages/<controller>/ page views
assets/app.css, app.js      all styles and behaviour (no frameworks; js-* classes + data-* attributes)
installation/schema.sql     full schema + starting products (idempotent)
installation/nginx/         Nginx configs (Nginx ignores .htaccess)
```

## Business rules

- `sold = (opening + received) - closing`; `value = sold x price`; `money received = value of sales - expenses`.
- Opening = previous sheet's closing; on the very first sheet opening stock and opening empties are typed in.
- Returnable products (`products.returnable`, glass 200ml/300ml/500ml): `empties = all glass crates sold`,
  `empties in store = opening empties + empties - empties collected by the supplier` (balance carried day to day).
- Stock received is documented per day in `sheet_deliveries` (invoice number, delivery number, note).
- Only what staff key in is stored; `Daily_stock_service::calculate_days()` walks all sheets in date order
  (bulk queries), so fixing an earlier day fixes every later day.
- Test against a copy: `DB_DATABASE=bencyha_test php -S 127.0.0.1:8091 index.php` (never test on the live `bencyha` data).
- Each count stores the product price at save time; re-saving a day applies current prices.
- Quantities may be halves (DECIMAL(10,2), validated as N or N.5), e.g. half a pack of 500ml Dasani.
- Existing databases: run `installation/updates/*.sql` in order after updating the code.
- Employees may edit today and `employee_days_back` days before; the owner any past date; only the owner deletes.
- Products used on a sheet are hidden, never deleted. There must always be one active owner.
- Dates use Africa/Nairobi (set in `index.php`), not the PC clock.
- Monthly P&L (`pnl`, owner only): volume = cases sold in the month; gross revenue = sales value; gross margin =
  cases x `products.margin_per_case`; COGS = gross revenue - gross margin; total rev = gross revenue - discounts;
  net margin = (total rev - COGS) - operating expenses; EBIT = net margin - directors salaries. Monthly figures live in
  `monthly_costs` (one row per line key); lines linked to a daily expense category add that month's daily total.
  The page and the Excel download come from the same `Pnl_statement` rows, so they always match.

## Conventions

- Thin controllers; rules in libraries/models. No database access in views.
- Escape all output with `e()`. Every state change is a POST with CSRF (`form_open()` adds the token).
- No inline scripts in views. Schema changes: add a new file in `installation/` and keep `schema.sql` in sync.

## Git

Commit as the repository-local identity (Techcynthia Akhangwa <milliecynthia518@gmail.com>). Never use the global identity.
