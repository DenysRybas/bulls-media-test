# Sheets Importer

A Laravel + MySQL app that imports data from several Google Sheets into database tables once a day. The sheets look alike but can differ in detail (column order, header spelling, extra columns). A configuration stored in the database and managed through a web UI says which spreadsheets, tabs and columns to read, and which tables and columns they go to. If the configuration names a table or column that doesn't exist yet, the importer creates it.

## Contents

- [Stack](#stack)
- [Quick start with Laravel Sail (Docker)](#quick-start-with-laravel-sail-docker)
- [Running on Ubuntu 24.04 without Docker](#running-on-ubuntu-2404-without-docker)
- [Google API credentials](#google-api-credentials)
- [Demo spreadsheets](#demo-spreadsheets)
- [Configuration model](#configuration-model)
- [Running imports](#running-imports)
- [Design decisions](#design-decisions)
- [Tests](#tests)
- [Possible improvements](#possible-improvements)

## Stack

- Laravel 13, PHP 8.5, MySQL 8
- Inertia v3 + React 19 + Tailwind CSS 4
- Google Sheets API v4 (`google/apiclient`, service account auth)
- PHPUnit 12, Pint, PHPStan

## Quick start with Laravel Sail (Docker)

Works on macOS, Windows (WSL2) and Linux. You need Docker; PHP and Node on the host are **not** required.

On Ubuntu, install Docker Engine first and let your user run it without `sudo`:

```bash
curl -fsSL https://get.docker.com | sh
sudo usermod -aG docker "$USER"   # log out and back in afterwards
```

Then, from the project root:

```bash
cp .env.example .env

# Install PHP dependencies with a throwaway Composer container (no PHP needed on the host)
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/app" -w /app \
    composer:2 composer install --ignore-platform-reqs

./vendor/bin/sail up -d                 # first run builds the image, takes a few minutes
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail npm ci
./vendor/bin/sail npm run build
```

Open http://localhost and log in as **admin@example.com** / **password**. Public registration is turned off.

Before the first import:

1. Put a Google service account key at `storage/app/private/google/credentials.json` (see [Google API credentials](#google-api-credentials)).
2. The demo config already points at public sample sheets, so nothing else is needed for a first run (see [Demo spreadsheets](#demo-spreadsheets)).
3. Start a queue worker, so **Run now** in the UI is picked up:

   ```bash
   ./vendor/bin/sail artisan queue:work
   ```

Optional: `./vendor/bin/sail artisan schedule:work` runs the scheduler in the foreground, so the daily import fires as it would in production.

Notes:

- Port 80 or 3306 already taken? Set `APP_PORT` / `FORWARD_DB_PORT` in `.env`.
- The web server runs `artisan serve --no-reload`, so after editing `.env` run `./vendor/bin/sail restart`.
- Inside the container MySQL is reachable as `mysql`; `compose.yaml` overrides `DB_HOST` for that. On the host, `.env` keeps `127.0.0.1`.
- Tip: `alias sail='./vendor/bin/sail'`.

## Running on Ubuntu 24.04 without Docker

A native install: PHP-FPM + Nginx + MySQL, cron for the scheduler and Supervisor for the queue worker.

### With `setup.sh`

[`setup.sh`](setup.sh) does all the steps below. Run it as a regular user with sudo rights (not root), from a clone under `/var/www` so that `www-data` can read it:

```bash
sudo git clone <repository-url> /var/www/sheets-importer
sudo chown -R "$USER":www-data /var/www/sheets-importer
cd /var/www/sheets-importer
./setup.sh                                  # or: APP_URL=http://example.test ./setup.sh
```

It's safe to run again: it keeps an existing `.env` and only seeds an empty database. On first run it writes a production `.env` with a generated database password. It also creates a `testing` database, so `php artisan test` works on the server.

Afterwards add the Google key (see [Google API credentials](#google-api-credentials)) and try `php artisan sheets:import`.

### By hand

The same steps, if you'd rather run them yourself. The app is assumed to live in `/var/www/sheets-importer`.

#### 1. System packages

```bash
sudo apt update
sudo apt install -y software-properties-common curl git unzip nginx mysql-server supervisor

# PHP 8.5 from the ondrej/php PPA
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update
sudo apt install -y php8.5-cli php8.5-fpm php8.5-mysql php8.5-mbstring php8.5-xml \
    php8.5-curl php8.5-zip php8.5-bcmath php8.5-intl

# Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Node 22
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
sudo apt install -y nodejs
```

#### 2. Database

```bash
sudo mysql <<'SQL'
CREATE DATABASE sheets_importer CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'sheets'@'localhost' IDENTIFIED BY 'change-me';
GRANT ALL PRIVILEGES ON sheets_importer.* TO 'sheets'@'localhost';
SQL
```

The importer creates and alters target tables, so the app user needs DDL rights on its database (`ALL PRIVILEGES` on that one schema).

#### 3. Application

```bash
sudo mkdir -p /var/www/sheets-importer
sudo chown "$USER":www-data /var/www/sheets-importer
git clone <repository-url> /var/www/sheets-importer
cd /var/www/sheets-importer

cp .env.example .env
# Edit .env: APP_ENV=production, APP_DEBUG=false, APP_URL=http://your-host,
# DB_USERNAME=sheets, DB_PASSWORD=change-me

composer install --optimize-autoloader   # dev packages too: the demo seeder uses Faker
php artisan key:generate
php artisan migrate --seed --force
npm ci && npm run build

sudo chown -R "$USER":www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
php artisan optimize
```

Then copy the Google key to `storage/app/private/google/credentials.json` and make it readable by `www-data` only:

```bash
sudo chown www-data:www-data storage/app/private/google/credentials.json
sudo chmod 640 storage/app/private/google/credentials.json
```

#### 4. Nginx

`/etc/nginx/sites-available/sheets-importer`:

```nginx
server {
    listen 80;
    server_name _;
    root /var/www/sheets-importer/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.5-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    }

    location ~ /\.(?!well-known) {
        deny all;
    }
}
```

```bash
sudo ln -s /etc/nginx/sites-available/sheets-importer /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
```

#### 5. Scheduler (cron)

```bash
echo '* * * * * www-data cd /var/www/sheets-importer && php artisan schedule:run >> /dev/null 2>&1' \
    | sudo tee /etc/cron.d/sheets-importer
```

#### 6. Queue worker (Supervisor)

`/etc/supervisor/conf.d/sheets-importer-worker.conf`:

```ini
[program:sheets-importer-worker]
command=php /var/www/sheets-importer/artisan queue:work --sleep=3 --tries=1 --max-time=3600
user=www-data
autostart=true
autorestart=true
stopwaitsecs=3600
redirect_stderr=true
stdout_logfile=/var/www/sheets-importer/storage/logs/worker.log
```

```bash
sudo supervisorctl reread && sudo supervisorctl update
```

After a deploy, run `php artisan optimize && php artisan queue:restart`.

## Google API credentials

The app reads sheets with a **service account**, not a personal OAuth token. A service account is a robot Google account with its own email and a JSON key, so nobody has to log in for the nightly run.

**For the demo you only need the key (steps 1–2).** The seeded config reads the [demo spreadsheets](#demo-spreadsheets), which are shared as "Anyone with the link: Viewer", so any service account can read them and there is nothing to share or configure.

### 1. Create a project and enable the Sheets API

1. Open the [Google Cloud Console](https://console.cloud.google.com/) and create a project (top bar → project picker → **New project**).
2. Go to **APIs & Services → Library**, search for **Google Sheets API** and click **Enable**. The Drive API is not needed.

### 2. Create a service account and a JSON key

1. **IAM & Admin → Service Accounts → Create service account**. Any name, e.g. `sheets-importer`. Skip the optional role and user-access steps: reading a shared sheet needs no project roles.
2. Open the new service account → **Keys → Add key → Create new key → JSON**. A `.json` file downloads.
3. Save it as `storage/app/private/google/credentials.json`. That folder is git-ignored. To keep the key elsewhere, set an absolute path in `.env`:

   ```dotenv
   GOOGLE_SHEETS_CREDENTIALS=/absolute/path/to/credentials.json
   ```

   With Sail the path must be visible inside the container, so keep it under the project directory.

> If key creation is blocked with *"Service account key creation is disabled"*, your Google Workspace organisation enforces the `iam.disableServiceAccountKeyCreation` policy. Use a personal Google account, or ask an admin to allow keys for this project.

### 3. Check that it works

```bash
./vendor/bin/sail artisan sheets:import      # or: php artisan sheets:import
```

Each spreadsheet should print a line like `Kyiv Store succeeded: N read, N written, 0 skipped (run #1)`. The runs also appear under **Import runs** in the UI.

If it fails:

| Message | Cause |
|---|---|
| *Could not load the Google credentials* | The key is missing or unreadable at the configured path. |
| *Google Sheets API has not been used in project … or it is disabled* | Step 1.2 was skipped, or the API was enabled in a different project than the key's. |
| *The caller does not have permission* | The sheet is not shared with the service account (only relevant for [your own sheets](#using-your-own-copies)). |

## Demo spreadsheets

`php artisan migrate --seed` creates an admin user and a ready-made configuration (`DemoConfigSeeder`) for three prepared spreadsheets. Open them to see the source data:

| Spreadsheet | Tab | Target table(s) | What it shows |
|---|---|---|---|
| [Kyiv Store](https://docs.google.com/spreadsheets/d/1nh480FGtk2tHCjNRJfGZuxyOAHJRa8WbKalzPewojAs/edit) | `Sales` | `sales` | Baseline layout |
| [Lviv Store](https://docs.google.com/spreadsheets/d/1fPJMYWglf9NWWcmxBKyWC6rf8i8tgweiAc8oXYpLPJY/edit) | `Sales` | `sales` | Different column order, header casing and spacing, an extra `Discount` column |
| [Online Shop](https://docs.google.com/spreadsheets/d/14IMZvYNFr3cmd4cvxwoaf9-PrQCaSzytiwNes4p3rNQ/edit) | `Orders` | `sales`, `products` | One tab feeding two tables, different header names (`Qty`, `Unit Price`, …) |
| [Online Shop](https://docs.google.com/spreadsheets/d/14IMZvYNFr3cmd4cvxwoaf9-PrQCaSzytiwNes4p3rNQ/edit) | `Customers` | `customers` | A second tab of the same spreadsheet, boolean values |

With the key in place, click **Run all now** in the UI (with a queue worker running) or run `sheets:import`. The tables `sales`, `products` and `customers` don't exist until the first import creates them.

Things worth trying after the first import:

- Add a column mapping (e.g. `Discount → discount` on Kyiv) and import again: the column is added to the existing table and filled, without duplicate rows.

The demo sheets are read-only. To also try the cases below, which change the sheet itself, use [your own copies](#using-your-own-copies):

- Put text into a number cell: that row is skipped and logged on the import run, the rest is imported.
- Rename a header: the mapping for it is skipped with a warning.
- Add a column to the sheet, then map it in the UI.

### Using your own copies

The source files are in [`docs/sample-sheets/`](docs/sample-sheets): `Kyiv Store.xlsx`, `Lviv Store.xlsx` and `Online Shop.xlsx`. (Or use **File → Make a copy** on the demo sheets above.)

1. **Upload and convert.** The Sheets API only reads native Google Sheets; an `.xlsx` that stays an Excel file fails with *"This operation is not supported for this document"*. In [Google Drive](https://drive.google.com/) open **Settings (gear) → General** and tick **Convert uploaded files to Google Docs editor format**, then **New → File upload** and pick the three files. Each should open with no `.XLSX` badge next to the title. If one still has it, use **File → Save as Google Sheets** and work with the converted copy. Tab names stay as in the source: `Sales`, `Sales`, and `Orders` + `Customers`.
2. **Share with the service account.** Copy `client_email` from your JSON key (`…@….iam.gserviceaccount.com`). For each sheet: **Share** → paste the email → role **Viewer** → untick **Notify people** → **Share**.
3. **Point the config at your sheets.** The spreadsheet ID is the part of the URL between `/d/` and `/edit`:

   ```
   https://docs.google.com/spreadsheets/d/1nh480FGtk2tHCjNRJfGZuxyOAHJRa8WbKalzPewojAs/edit#gid=0
                                          └──────────────── spreadsheet ID ────────────────┘
   ```

   In the UI open **Spreadsheets → (spreadsheet) → Edit** and paste it as the **Google spreadsheet ID**, for each of the three.

## Configuration model

```
spreadsheets → sheet_tabs → table_mappings → column_mappings
import_runs (one per spreadsheet per import)
```

- **Spreadsheet**: a name, the Google spreadsheet ID, an active flag.
- **Sheet tab**: a tab name and the header row number (default 1).
- **Table mapping**: target table, write mode (`upsert` or `append`) and, for `upsert`, the key columns. One tab can feed several tables.
- **Column mapping**: source header → target column, plus a data type (`string`, `text`, `integer`, `decimal`, `date`, `datetime`, `boolean`).
- **Import run**: trigger (schedule, manual, CLI), status, rows read / written / skipped, and the warnings and errors.

Everything is edited in the UI; nothing about the sheets is hard-coded.

## Running imports

| How | What happens |
|---|---|
| **Daily schedule** | `sheets:import --scheduled` at 02:00 (`routes/console.php`), `withoutOverlapping`. Needs cron + `schedule:run` (or `schedule:work` locally). |
| **Run now / Run all now** (UI) | Dispatches one `ImportSpreadsheetJob` per spreadsheet to the `database` queue. Needs a queue worker. |
| **CLI** | `php artisan sheets:import` imports all active spreadsheets synchronously; `--spreadsheet=ID` imports one, even if inactive. |

Each import fetches all active tabs of a spreadsheet in one `values.batchGet` call. Results are listed under **Import runs** in the UI, with the per-row messages on the detail page.

## Design decisions

- **Columns are matched by header name, never by position.** Headers are normalised first (trim, lowercase, collapse whitespace), so `Product  name` matches `Product Name`.
- **Write modes.** `upsert` updates by key columns, backed by a unique index on them; the key is global, not per spreadsheet, so the demo order IDs carry a per-store prefix. `append` always inserts.
- **Schema sync.** Missing tables and columns are created; new columns are always nullable. Existing column types are never altered.
- **DDL before data.** MySQL commits DDL implicitly, so all schema changes run first, then each table mapping is written in its own transaction in chunks of 500 rows.
- **Bad rows are skipped, not fatal.** A row that can't be cast to the mapped type is skipped and logged on the import run; the rest of the import continues.
- **Identifier safety.** Target table and column names must match `^[a-z_][a-z0-9_]{0,63}$`, can't be a protected table (`users`, `migrations`, `jobs`, `sessions`, `cache*`, the config tables, …) or a reserved column (`id`, `created_at`, `updated_at`). Checked in form requests and again at import time.
- **Google behind an interface.** `SheetsClient` wraps `google/apiclient`; tests bind a fake and never call Google. Credential and network errors mark the run as failed instead of crashing the worker.
- **Auth.** Fortify trimmed to login, logout and password confirmation. Registration, password reset, email verification and 2FA are removed on purpose.

## Tests

Tests run against a MySQL `testing` database, not SQLite, because schema sync depends on real MySQL DDL behaviour. Sail creates that database the first time the MySQL volume is initialised.

```bash
./vendor/bin/sail artisan test           # tests only
./vendor/bin/sail composer test          # Pint check + PHPStan + tests
```

On a native install, create a `testing` database the app user can access and run `php artisan test`.

CI (`.github/workflows/tests.yml`) runs the same checks against a MySQL 8.4 service.

## Possible improvements

Left out to keep the scope to the 1–3 day estimate:

- A `replace` write mode (delete the tab's rows, then insert).
- Schema-drift warnings when an existing column's type differs from the mapping.
- Cross-mapping checks: different key columns or data types for the same target table, two mappings of one tab to one table.
- `--dry-run`, unique jobs, live polling of running imports, a data preview page, dashboard stats.
- A source-column dropdown filled from the live sheet headers, a "Test connection" button, accepting a full sheet URL instead of the ID.
