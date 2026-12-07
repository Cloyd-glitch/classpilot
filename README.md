# ClassPilot

Multi-tenant school management SaaS built with Laravel, PostgreSQL, Redis, Livewire, Alpine.js, and Tailwind CSS.

## Prerequisites

- PHP 8.3+ (`pdo_pgsql`, `pgsql`, `intl`, `zip`, `gd`, `mbstring`, `bcmath`)
- Composer 2.x
- Node.js 22+ and npm
- Docker Desktop (for local PostgreSQL 16, Redis 7, and Mailpit)

## Local Setup

1. Start local infrastructure (PostgreSQL, Redis, Mailpit):

```bash
docker compose up -d --wait
```

2. Install PHP and JavaScript dependencies:

```bash
composer install
npm install
npm run build
```

3. Configure environment and run database migrations:

```bash
cp .env.example .env
php artisan key:generate
php artisan migrate
```

4. Start the local server:

```bash
php artisan serve
```

- App: `http://127.0.0.1:8000`
- Health check: `http://127.0.0.1:8000/health`
- Mailpit UI: `http://127.0.0.1:8025`

## Running Tests & Linter

Tests run against the separate `classpilot_test` PostgreSQL database configured in `phpunit.xml`:

```bash
php artisan test
./vendor/bin/pint --test
```
