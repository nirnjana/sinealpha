# Raw Order Data Ingestion & Processing Engine

This project imports a raw JSON order dump into MySQL using PHP. It validates each record, applies the required business rules, stores clean records in the `orders` table, and logs rejected records in `import_errors`.

## Features

- Reads raw order data from `orders_raw.json`
- Skips and logs invalid records
- Updates duplicate `order_id` rows using MySQL upsert logic
- Capitalizes customer names before saving
- Calculates delivery fee by weight
- Calculates 18% tax and final total

## Business Rules

Delivery fee:

- Less than 5 kg: `$5`
- 5 kg to 15 kg: `$12`
- More than 15 kg: `$25`

Final total:

```text
final_total = purchase_amount + 18% tax + delivery_fee
```

## Requirements

- PHP 8.0 or newer
- MySQL or MariaDB
- Local server stack such as XAMPP, WAMP, MAMP, or standalone PHP/MySQL

## Setup

1. Start MySQL from your local server stack.

2. Create the database and tables:

```bash
mysql -u root -p < schema.sql
```

If your MySQL root user has no password, press Enter when asked for the password.

3. Set database connection values.

On Windows PowerShell:

```powershell
$env:DB_HOST="127.0.0.1"
$env:DB_PORT="3306"
$env:DB_NAME="order_ingestion"
$env:DB_USER="root"
$env:DB_PASS=""
```

On Windows Command Prompt:

```cmd
set DB_HOST=127.0.0.1
set DB_PORT=3306
set DB_NAME=order_ingestion
set DB_USER=root
set DB_PASS=
```

4. Run the importer:

```bash
php import_orders.php
```

You can also pass a different JSON file:

```bash
php import_orders.php path/to/orders_raw.json
```

## Expected Result

The provided JSON contains 15 records:

- 12 valid records are processed as import attempts
- 11 unique rows appear in `orders` because one valid record is a duplicate
- 3 invalid records are logged as failed
- 1 duplicate `order_id` updates the existing row

Check successful rows:

```sql
SELECT * FROM orders;
```

Check rejected rows:

```sql
SELECT * FROM import_errors;
```

## XAMPP MySQL Port Fix

If XAMPP shows `MySQL shutdown unexpectedly` and the MySQL log says port `3306` is already in use, change XAMPP MySQL to another port such as `3307`.

1. In XAMPP Control Panel, click **Config** next to MySQL.
2. Open `my.ini`.
3. Change both `port=3306` lines to:

```ini
port=3307
```

4. Open `C:\xampp\phpMyAdmin\config.inc.php`.
5. Add this line after the host line:

```php
$cfg['Servers'][$i]['port'] = '3307';
```

6. Restart XAMPP, then start Apache and MySQL again.
7. Run the importer with the matching port.

PowerShell:

```powershell
$env:DB_PORT="3307"
C:\xampp\php\php.exe import_orders.php
```

Command Prompt:

```cmd
set DB_PORT=3307
C:\xampp\php\php.exe import_orders.php
```

## Project Structure

```text
.
|-- import_orders.php
|-- orders_raw.json
|-- schema.sql
|-- src/
|   `-- OrderImporter.php
`-- README.md
```

## Git Workflow for Submission

Use a feature branch, not `main`.

Suggested commits:

```text
Created database schema
Added raw order dataset
Implemented PHP import logic
Added setup documentation
```

Final submission should be pushed to GitHub or GitLab as a pull request or merge request.
