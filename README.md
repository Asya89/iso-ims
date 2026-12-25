# ISO IMS

ISO IMS is an Integrated Management System and Compliance Automation Platform.

The platform will initially support:

- ISO 22000 — Food Safety Management System
- ISO/IEC 27001 — Information Security Management System

The architecture is prepared for additional ISO standards, multiple organizations, shared and standard-specific modules, role-based access control, and future API integrations.

This repository currently contains the project foundation only. ISO business modules and database models are not implemented yet.

## Technology stack

- Backend: Laravel
- Frontend: React + TypeScript
- Integration: Inertia.js
- Database: PostgreSQL
- ORM: Laravel Eloquent
- Styling: Tailwind CSS

## Requirements

- PHP 8.3 or newer
- Composer
- Node.js and npm
- PostgreSQL, when database features are used
- PHP extensions: `pdo_pgsql` and `pgsql`

## Local setup

```bash
cp .env.example .env
php artisan key:generate
npm install
npm run build
```

Configure PostgreSQL credentials in `.env` using environment variables. Do not commit `.env`.

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=iso_ims
DB_USERNAME=iso_ims
DB_PASSWORD=
```

Until PostgreSQL and `pdo_pgsql` are available, keep:

```env
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

Do not run migrations until the PostgreSQL connection has been verified.

## Run the application

```bash
composer run dev
```

The application is available at [http://localhost:8000](http://localhost:8000).

Alternatively:

```bash
php artisan serve
npm run dev
```

## Tests

```bash
php artisan test
npm run typecheck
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
