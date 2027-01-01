# Fieldstock Grocery Shop Management System

Fieldstock is a PHP and MySQL grocery shop management system for products, categories, suppliers, sales, purchases, stock, payments, and reports.

The product **Delete** action permanently removes products with no transaction history. Products referenced by sales, purchases, or stock movements are archived instead to preserve those records.

The Reports page displays daily, Monday-start weekly, and monthly sales bar charts together for the selected date range.

## Requirements

- Windows with XAMPP (Apache, PHP, and MySQL/MariaDB), or an equivalent PHP/MySQL setup
- PHP 8.2 or newer with `mysqli`
- MySQL or MariaDB

## Install with XAMPP

1. Place the project folder in `C:\xampp\htdocs\grocery_shop`.
2. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
3. Open [phpMyAdmin](http://localhost/phpmyadmin).
4. Import `database/schema.sql` into a **new, empty** installation. It creates the `grocery_shop_db` database and its 10 empty tables. It contains no business/sample records and does not drop existing tables.
5. Check `config/database.php`. Its defaults are `localhost`, database `grocery_shop_db`, username `root`, and a blank password, which are common local XAMPP defaults. Update them if your MySQL credentials differ.
6. To enable the demo login, import `database/seeds/demo_user.sql` into `grocery_shop_db` in phpMyAdmin.
7. Open [http://localhost/grocery_shop/](http://localhost/grocery_shop/).

The demo database starts without products, categories, suppliers, sales, or purchases. Add the shop's genuine records through the application.

### Demo login

- **Username:** `demo`
- **Password:** `FieldstockDemo2027!`
- **Role:** Admin

This published demo credential is for a local demonstration only. Do not expose the application with this account on a public server; remove or replace it before deployment. Import the demo seed only once. If you do not import it, an empty users table can be initialized locally at `http://localhost/grocery_shop/index.php?page=setup` by creating your own administrator username and password (minimum 12 characters).

## Run without Apache

From PowerShell, run:

```powershell
Set-Location C:\xampp\htdocs\grocery_shop
C:\xampp\php\php.exe -S 127.0.0.1:8080
```

Then open [http://127.0.0.1:8080/](http://127.0.0.1:8080/). Keep the PHP development server bound to localhost; it is not intended for public hosting.
Leave the PowerShell window running while using Fieldstock. Closing it stops the server and makes the URL unavailable; start the command again to bring it back.

## Existing database and migration notes

Do not import `database/schema.sql` into a populated database. It is a schema-only installer for a new, empty database; it does not back up, migrate, or merge existing records. Back up a populated database before any database changes.

The existing local `grocery_shop_db` used with this project already contains shop records and the demo account. To run that copy, leave the database as-is and start the application; use the schema and seed imports only for a separate, new database.

Files in `database/migrations` are historical, one-time updates for particular earlier database states, not fresh-install steps. Some modify or delete transaction/product data. Do not run them on a new installation or an existing database unless the specific migration has been reviewed for that database.

## Troubleshooting

- If the database setup page appears, make sure MySQL is running, `grocery_shop_db` exists, and the credentials in `config/database.php` are correct.
- If login fails on a new database, confirm that `database/seeds/demo_user.sql` was imported. Alternatively, when `users` is empty, use the local first-admin setup link on the login page.
- If using a folder name other than `grocery_shop`, open the corresponding URL under `http://localhost/`.