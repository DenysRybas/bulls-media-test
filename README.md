# Sheets Importer

A Laravel + MySQL app that imports data from several Google Sheets into database tables once a day. The sheets look alike but can differ in detail. A configuration stored in the database (and managed through a web UI) says which spreadsheets, tabs, and columns to read, and which tables and columns they go to. If the configuration names a column that doesn't exist yet, the importer adds it to the table automatically.

> 🚧 Work in progress. The sections below are filled in as the features land.

## Stack

- Laravel 13, PHP 8.5, MySQL 8
- Inertia v3 + React 19 + Tailwind CSS 4
- Google Sheets API v4 (`google/apiclient`, service account auth)

## Quick start (Docker / Laravel Sail)

```bash
cp .env.example .env
composer install
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail npm install && ./vendor/bin/sail npm run build
```

Open http://localhost and log in as **admin@example.com** / **password**. Public registration is turned off.

## Ubuntu setup script

_TODO: `setup.sh`_

## Google API credentials

_TODO: step-by-step service account guide_

## Configuration model

_TODO_

## Running imports

_TODO: scheduler, `sheets:import` command, "Run now" in the UI_

## Design decisions

_TODO: write modes (upsert / append / replace), identifier safety, schema sync, value casting_

## Tests

Tests run against a MySQL `testing` database (Sail creates it automatically):

```bash
./vendor/bin/sail artisan test
```
