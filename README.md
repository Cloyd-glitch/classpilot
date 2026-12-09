# ClassPilot

Multi-tenant school management SaaS built with **Laravel 13**, **PostgreSQL 16**, **Redis 7**, **Livewire 4**, **Alpine.js**, and **Tailwind CSS v4**.

## Milestone Progress

| Milestone | Scope                                                                                                                                                                                                                                            | Status |
| :-------- | :----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | :----- |
| **M0**    | Repo setup, Docker Compose, GitHub Actions CI, Postgres/Redis connected, base theme tokens                                                                                                                                                       | Done   |
| **M1**    | Tenancy core (`SchoolScope`, `ResolveTenant`), school sign-up, auth, rate limits, queued invitations, role policies, isolation tests                                                                                                             | Done   |
| **M2**    | Academic structure (`SchoolYear`, `Term`, `GradeLevel`, `Section`, `Subject`, `SchoolClass`, `Enrollment`), student/guardian records, queued CSV import (preview + error report)                                                                 | Done   |
| **M3**    | Attendance quick-mark (`present`/`late`/`absent`/`excused`), summaries, queued guardian absence notifications, weighted gradebook, configurable term-grade engine, audit log, integration + Playwright browser tests, multi-job CI/CD            | Done   |
| **M4**    | Calendar & recurring events (`daily`/`weekly`/`monthly`), scheduled reminders, audience-scoped announcements, queued email alerts                                                                                                                | Done   |
| **M5**    | Student & parent read-only portals (`/portal`, multi-child switcher, published grade breakdowns, attendance logs)                                                                                                                                | Done   |
| **M6**    | Reports (`/reports`): queued report card PDFs per student or section, attendance summary PDFs per class and date range, private storage with authorized downloads, portal report cards                                                           | Done   |
| **M7**    | Stripe billing via Cashier: per-school subscription, `/settings/billing` page, Stripe Checkout + customer portal, signed webhooks, warn-only access                                                                                              | Done   |
| **M8**    | AI quiz generator: teachers/admins generate MCQ/true-false/short-answer quizzes per class via Claude, queued generation, printable sheets with answer keys                                                                                       | Done   |
| **M9**    | AI essay review: teachers paste an essay per class and get Claude-powered rubric scores (grammar, organization, ideas, voice), strengths, and improvements — synchronous, nothing stored                                                         | Done   |
| **M10**   | Launch hardening: security headers middleware (nosniff, frame, referrer, permissions-policy, HSTS over HTTPS), secure session cookies by default in production, Docker runtime runs migrations + queue worker + scheduler, container healthcheck | Done   |

## Documentation

- [Architecture & Multi-Tenancy Guide](docs/architecture.md)
- [Database Schema Overview](docs/database-schema.md)

## Prerequisites

- PHP 8.3+ (`pdo_pgsql`, `pgsql`, `intl`, `zip`, `gd`, `mbstring`, `bcmath`)
- Composer 2.x
- Node.js 22+ and npm
- Docker Desktop (for local PostgreSQL 16, Redis 7, and Mailpit)

## Local Setup

1. Start Docker Desktop, then start local infrastructure (PostgreSQL, Redis, Mailpit):

```powershell
docker desktop start
docker compose up -d --wait
```

2. Install PHP and JavaScript dependencies and compile frontend assets:

```powershell
composer install
npm install
npm run build
```

3. Configure environment, migrate, and seed demo data:

```powershell
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
```

4. Start the local server and queue worker:

```powershell
php artisan serve
php artisan queue:work
```

- App: `http://127.0.0.1:8000`
- Health check: `http://127.0.0.1:8000/health`
- Mailpit UI (captured emails): `http://127.0.0.1:8025`

### Seeded Demo Accounts (Password: `password`)

- Platform Super Admin: `superadmin@classpilot.test` (`/admin/schools`)
- Lincoln Academy School Admin: `admin@lincoln.test`
- Lincoln Academy Teacher: `teacher@lincoln.test`
- Lincoln Academy Student: `student@lincoln.test`
- Lincoln Academy Parent: `parent@lincoln.test`

## Running Tests & Linter

Tests execute against the separate `classpilot_test` PostgreSQL database configured in `phpunit.xml`. `npm run test:e2e` automatically refreshes/seeds `classpilot_test` and boots an isolated server on `http://127.0.0.1:8099`:

```powershell
php artisan test --compact
npm run test:e2e
./vendor/bin/pint --format agent
```
