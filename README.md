# ISO IMS

ISO IMS is an Integrated Management System and Compliance Automation Platform.

The platform will initially support:

- ISO 22000 — Food Safety Management System
- ISO/IEC 27001 — Information Security Management System

The architecture is prepared for additional ISO standards, multiple organizations, shared and standard-specific modules, role-based access control, and future API integrations.

ISO 22000 and ISO/IEC 27001 are independent business modules. Each standard has its own registers, risk or hazard analysis, audits, CAPA, documents, and reports.

The interface supports Armenian (`hy`, default) and English (`en`). Language preference is stored per user. Organization-entered records are not auto-translated. Terminology notes are in `docs/terminology-glossary.md`.

## Technology stack

- Backend: Laravel
- Frontend: React + TypeScript
- Integration: Inertia.js
- Database: PostgreSQL 16
- ORM: Laravel Eloquent
- Styling: Tailwind CSS
- Local database runtime: Docker Compose

## Prerequisites

Install these on each Linux development computer:

- PHP 8.3 or newer
- PHP extensions: `pdo_pgsql`, `pgsql`, `mbstring`, `xml`, `curl`, `zip`, `bcmath`, `intl`
- Composer
- Node.js and npm
- Docker Engine
- Docker Compose plugin (`docker compose`)

Do not commit `.env`. Docker Compose reads database settings from the local `.env` file.

## Clone the repository

```bash
git clone https://github.com/Asya89/iso-ims.git
cd iso-ims
```

## Create the local environment file

```bash
cp .env.example .env
php artisan key:generate
```

## Set a local database password

Edit `.env` and replace the placeholder password with a local-only value:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5433
DB_DATABASE=iso_ims
DB_USERNAME=iso_ims_user
DB_PASSWORD=change_me
```

Use the same `DB_*` values for Laravel and Docker Compose. Do not reuse this password in production.

## Start PostgreSQL with Docker Compose

```bash
docker compose up -d
docker compose ps
```

PostgreSQL is published only on `127.0.0.1:5433`. The container still listens on `5432` internally. Data is stored in the named volume `iso_ims_pgdata`.

Host port `5433` avoids conflicts with other local PostgreSQL services that use `5432`.

## Install dependencies

```bash
composer install
npm install
```

## Run Laravel migrations

Run migrations only after PostgreSQL is healthy:

```bash
php artisan migrate
```

## Start the development server

```bash
composer run dev
```

The application is available at [http://localhost:8000](http://localhost:8000).

Alternatively:

```bash
php artisan serve
npm run dev
```

## Stop PostgreSQL without deleting data

```bash
docker compose stop
```

To start it again later:

```bash
docker compose start
```

Do not run `docker compose down -v` unless you intend to delete the local database volume.

## Tests

```bash
php artisan test
npm run typecheck
npm run build
```

## Backup and recovery

Create a PostgreSQL custom-format dump from the ISO IMS container. Do not dump or restore the WondaCraft database.

```bash
mkdir -p storage/app/private/backups
docker exec iso-ims-postgres pg_dump -U iso_ims_user -d iso_ims -Fc > storage/app/private/backups/iso_ims_$(date +%Y%m%d_%H%M%S).dump
```

Keep dump files private. They are stored under `storage/app/private/backups` and are not web-accessible.

Restore only into the ISO IMS database, and only after confirming the target database name:

```bash
docker exec -i iso-ims-postgres pg_restore -U iso_ims_user -d iso_ims --clean --if-exists < storage/app/private/backups/<dump-file>.dump
```

Also copy `storage/app/private/organizations` with the dump. Document and register files live on the private local disk, not in PostgreSQL.

Do not run `php artisan migrate:fresh` against a database that contains business records. Do not delete `iso_ims_pgdata` unless you intend to destroy the local ISO IMS database.

## Scheduled tasks

Deadline notifications are created by `php artisan tasks:sync-notifications`. In production, run Laravel's scheduler every minute:

```bash
* * * * * php /path/to/artisan schedule:run
```

## Directory structure

```text
app/
  Domain/                 Future domain logic
    Shared/               Shared IMS capabilities
    Standards/
      Iso22000/           ISO 22000-specific logic
      Iso27001/           ISO/IEC 27001-specific logic
  Http/
    Controllers/
    Middleware/
  Models/                 Eloquent models
  Policies/               Authorization policies
  Support/                Shared application helpers
resources/js/
  components/             Reusable UI components
  layouts/                Application layouts
  modules/
    shared/               Shared frontend modules
    standards/            Standard-specific frontend modules
  pages/                  Inertia pages
  types/                  TypeScript types
routes/
  web.php                 Web / Inertia routes
  api.php                 Future API integration routes
```
