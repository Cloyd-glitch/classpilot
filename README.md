# ClassPilot

![ClassPilot school management platform poster](docs/classpilot-poster.png)

**A multi-tenant school management platform** for administrators, teachers, students and parents. Manage academic operations, attendance, grades and family communication in a shared application with school-scoped access.

[Live site](https://classpilot-gilt.vercel.app) · [Architecture](docs/system-architecture.md) · [Database schema](docs/database-schema.md) · [Deployment runbook](docs/deploy-runbook.md)

## Features

| Area                  | Capabilities                                                                                                                |
| --------------------- | --------------------------------------------------------------------------------------------------------------------------- |
| School administration | School registration, team invitations, role management, academic years, terms, grade levels, sections, subjects and classes |
| Student records       | Student and guardian profiles, enrollments, CSV preview and queued imports with error reporting                             |
| Teaching              | Attendance with present, late, absent and excused statuses, weighted gradebooks and configurable term-grade formulas        |
| Communication         | Recurring calendar events, reminders, audience-specific announcements and email notifications                               |
| Portals and reports   | Student and parent portals, linked-child switching, published grades, attendance and authorized PDF exports                 |
| Billing               | Per-school Stripe subscriptions, Checkout and customer portal                                                               |
| AI tools              | Claude-powered quiz generation with printable answer keys and rubric-based essay feedback                                   |
| Platform operations   | School administration for super admins, audit logs, security headers and health checks                                      |

The poster contains an illustrative dashboard. Access to features depends on role and school configuration. AI and billing require external credentials.

## Roles and data isolation

- **Platform super admin** manages school accounts.
- **School admin** manages school settings, academics, members and records.
- **Teacher** works with assigned classes, attendance, grades and teaching tools.
- **Student** views their published academic information.
- **Parent** views information for linked children.

A shared PostgreSQL database uses school identifiers, tenant resolution, Eloquent scopes and authorization policies to separate school data. Isolation tests cover cross-school access.

## Technology

- **Backend** — PHP 8.3, Laravel 13, Laravel Cashier
- **Frontend** — React, TypeScript, Inertia, Vite, Tailwind CSS 4
- **Data and jobs** — PostgreSQL, Redis, Laravel queues and scheduler
- **Integrations** — Stripe, Anthropic Claude, email and optional Sentry
- **Quality** — Pest, Playwright, Vitest, PHPStan, Pint, ESLint and Prettier
- **Delivery** — Docker Compose and GitHub Actions

## Local setup

Install PHP 8.3 with PostgreSQL, intl, zip, gd, mbstring and bcmath extensions, Composer 2, Node.js 22 and Docker Desktop.

```powershell
docker compose up -d --wait
composer install
npm ci
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
npm run build
```

Copy the environment example only for a fresh setup. Preserve an existing configured `.env`. Run these processes in separate terminals:

```powershell
php artisan serve
php artisan queue:work
php artisan schedule:work
```

For a second checkout or worktree, reuse the running PostgreSQL and Redis services if their ports are already in use. Create a separate local database and set `DB_DATABASE` in that worktree's `.env` before running migrations or seeders. Use a different port when starting `php artisan serve`, such as `--port=8011`.

Open `http://127.0.0.1:8000`. Mailpit is available at `http://127.0.0.1:8025`. The health endpoint is `/health`.

### Optional 3D preview

After signing in, open the dashboard and select **View 3D campus**. Select **Hide 3D campus** to close it. The public landing page also offers **Show 3D illustration**. Static alternatives remain available when interactive rendering is unavailable or reduced motion is preferred.

See the [UI implementation roadmap](docs/classpilot-ui-roadmap.md) for rollout status and measured performance.

### Demo accounts

After seeding a local database, use password `password` with the following accounts. Never seed demo credentials into production.

| Role                 | Email                      |
| -------------------- | -------------------------- |
| Platform super admin | superadmin@classpilot.test |
| School admin         | admin@lincoln.test         |
| Teacher              | teacher@lincoln.test       |
| Student              | student@lincoln.test       |
| Parent               | parent@lincoln.test        |

### Configuration

Set database, Redis and mail settings in `.env`. For billing, configure `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET` and `STRIPE_PRICE_ID`. For AI, configure `ANTHROPIC_API_KEY` and optionally `ANTHROPIC_MODEL`. Keep secrets out of Git. Configure a persistent queue worker, scheduler and private report storage in production.

## Testing

```powershell
php artisan test --compact
npm run test
npm run typecheck
npm run lint
npm run format:check
npm run build
npx playwright install chromium
npm run test:e2e
```

The PHP and browser tests use the separate `classpilot_test` PostgreSQL database. Browser setup refreshes and seeds it. Never point tests at production or a database containing data you need.

## Deployment and readiness

GitHub Actions validates the application, runs tests and builds the Docker image. The deployment runbook describes the Vercel and Neon setup, rollback, backups and monitoring. Check production environment settings, email delivery, Stripe webhooks, queue processing and scheduled tasks before onboarding a pilot school.

The implemented feature set covers the core school workflows. Production readiness still depends on deployment verification and school acceptance testing.

## Further reading

- [UI implementation roadmap](docs/classpilot-ui-roadmap.md) and [printable PDF](docs/classpilot-ui-roadmap.pdf)
- [Multi-tenancy architecture](docs/architecture.md)
- [Database schema](docs/database-schema.md)
- [System architecture](docs/system-architecture.md)
- [Development log](docs/development-log.md)
- [Deployment and launch runbook](docs/deploy-runbook.md)
