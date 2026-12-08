# ClassPilot Architecture

ClassPilot is a multi-tenant school management SaaS built with Laravel 13, PostgreSQL, Redis, Livewire, Alpine.js, and Tailwind CSS.

## Multi-Tenancy Model

ClassPilot uses a **single shared database** where every tenant-owned table includes a `school_id` foreign key.

### Request Lifecycle & Isolation

1. **Authentication before Tenant Binding (`TenantUserProvider`)**:
   - [`App\Auth\TenantUserProvider`](../app/Auth/TenantUserProvider.php) extends Laravel's `EloquentUserProvider` and removes `SchoolScope` solely during credential lookup and session user hydration so users can log in on either the central domain or a school subdomain.
2. **Tenant Resolution (`ResolveTenant`)**:
   - [`App\Http\Middleware\ResolveTenant`](../app/Http/Middleware/ResolveTenant.php) runs on every `web` request **after** `StartSession`/`Authenticate` and **before** `SubstituteBindings` (enforced via `prependToPriorityList` in [`bootstrap/app.php`](../bootstrap/app.php)).
   - It clears any previous request's [`TenantContext`](../app/Services/TenantContext.php), resolves a school from the subdomain (`{slug}.{APP_DOMAIN}`) or falls back to the authenticated user's `school_id`, rejects inactive users/schools, and aborts with `403` if a logged-in user attempts to visit another school's subdomain.
3. **Fail-Closed Query Scope (`BelongsToSchool` & `SchoolScope`)**:
   - Every tenant-owned model uses [`App\Models\Concerns\BelongsToSchool`](../app/Models/Concerns/BelongsToSchool.php), which attaches [`SchoolScope`](../app/Models/Scopes/SchoolScope.php).
   - When `TenantContext` holds a school, queries automatically filter `where school_id = ?` and newly created models auto-stamp `school_id`.
   - When no school is set and tenancy has not been explicitly bypassed via `TenantContext::withoutTenancy()`, `SchoolScope` applies `whereRaw('1 = 0')` so unscoped queries return zero records rather than leaking across schools.
4. **Belt-and-Suspenders Authorization**:
   - All authorization rules live in Laravel Policies (`app/Policies/`) — never scattered inline role checks.
   - Policies re-verify `$user->school_id === $model->school_id` in addition to role and ownership checks (e.g., teachers only access assigned classes; parents only access linked children).

## Roles

Defined in [`App\Enums\UserRole`](../app/Enums/UserRole.php):

| Role | Scope | Capabilities |
| :--- | :--- | :--- |
| `super_admin` | Platform (`school_id = null`) | Views and activates/deactivates tenant schools on `/admin/schools` |
| `school_admin` | Single School | Full tenant administration (settings, team, invitations, academics, students, imports) |
| `teacher` | Single School | Accesses assigned classes, students in those classes, attendance, and gradebook |
| `student` | Single School | Read-only student portal (`/portal`: attendance logs, published grades, calendar, announcements) |
| `parent` | Single School | Read-only family portal (`/portal`: linked children switcher, attendance logs, published grades, calendar, announcements) |

## Queues & Background Work

Slow or external work (invitation emails, CSV import preview parsing, CSV commits, future PDF generation, notifications, AI calls) runs on **Redis** via `predis/predis` (`QUEUE_CONNECTION=redis` in `.env`, `sync` in `phpunit.xml` or `Queue::fake()` in feature tests). Queued jobs receive scalar IDs (`studentImportId`, `schoolId`) and restore context explicitly using `TenantContext::runForSchool($school, ...)` so `SerializesModels` never collides with `SchoolScope`.

## Security Controls

- **Hashed Invitation Tokens**: Raw 64-character invitation tokens are sent only in queued emails and stored as SHA-256 digests (`token_hash`). Acceptance runs inside a row-locked transaction (`lockForUpdate`).
- **Rate Limiting**: `login` (5/min per email + IP), `register-school` (5/min per IP), and `invitations-accept` (10/min per IP) configured in [`AppServiceProvider`](../app/Providers/AppServiceProvider.php).
- **Same-Tenant Foreign Keys**: Form requests validate referenced foreign keys with `Rule::exists(...)->where('school_id', ...)` via [`TenantFormRequest`](../app/Http/Requests/Concerns/TenantFormRequest.php) so forged IDs from another school fail validation (`422`).
- **CSV Upload & Export Hardening**: Imported CSV files are stored on the private disk (`storage/app/private/imports/{school_id}`), and downloadable error reports neutralize spreadsheet formula prefixes (`=`, `+`, `-`, `@`, tab, CR).
- **Soft Deletes & Immutable Audit Logging**: Attendance records, attendance sessions, grading formulas, assessment categories, assessments, and assessment scores use `SoftDeletes` plus the [`Auditable`](../app/Models/Concerns/Auditable.php) trait writing old/new diffs to `audit_logs`.
- **Accessible Attendance Indicators**: Attendance statuses (`present`, `late`, `absent`, `excused`) always render icon + label + semantic token color via [`attendance-badge.blade.php`](../resources/views/components/attendance-badge.blade.php).
- **Design Tokens**: Light and dark themes use CSS custom properties (`--cp-*`) in [`resources/css/app.css`](../resources/css/app.css) with WCAG AA contrast, visible `:focus-visible` states, `16px+` base text, and `prefers-reduced-motion` support.

## Term-Grade Computation

[`TermGradeCalculator`](../app/Services/Grades/TermGradeCalculator.php) resolves each class's active [`TermGradeFormula`](../app/Models/TermGradeFormula.php) (per-class override → school default → built-in default):
- **Weighted Categories**: Computes points-weighted percentages inside each category (applying optional `drop_lowest` when graded count exceeds `drop_lowest`), then divides the weighted sum by the sum of weights of categories that have countable items so mid-term partial grades scale accurately.
- **Total Points**: Sums earned and max points across all countable assessments.
- **Missing Score Policies**: `exclude` omits ungraded assessments; `zero` counts ungraded assessments as `0`, while `is_excused` assessments are always omitted under both policies.

## Calendar, Announcements & Scheduled Reminders

- **Recurrence Expansion**: [`EventRecurrenceExpander`](../app/Services/Calendar/EventRecurrenceExpander.php) expands `SchoolEvent` rules (`none`, `daily`, `weekly`, `monthly` with interval, `recurrence_until`, and `recurrence_count`) dynamically inside the visible date window in each school's configured timezone (`$school->timezone`).
- **Audience Scoping & Deduplication**: [`TenantScopeVisibility`](../app/Services/Communication/TenantScopeVisibility.php) enforces school-wide, staff-only, student/parent, section, and class visibility in policies, views, and dashboard widgets; [`AudienceRecipientResolver`](../app/Services/Communication/AudienceRecipientResolver.php) compiles deduplicated active user, student, and guardian emails for queued delivery via `SendAnnouncementEmailJob` and `DispatchUpcomingEventRemindersJob`.
- **Scheduled Reminders**: [`classpilot:send-event-reminders`](../app/Console/Commands/SendUpcomingEventRemindersCommand.php) runs every 15 minutes via [`routes/console.php`](../routes/console.php) and records idempotent rows in `event_reminder_dispatches`.

## Testing & CI/CD

- **Pest Suites** (`phpunit.xml`): `tests/Unit` (pure domain math), `tests/Feature` (HTTP, Livewire, policies, multi-tenant isolation), and `tests/Integration` (end-to-end pipelines including real Redis queue worker execution).
- **Browser E2E** (`tests/Browser`): Playwright Chromium tests against live `php artisan serve` + PostgreSQL + Redis.
- **GitHub Actions**: [`.github/workflows/ci.yml`](../.github/workflows/ci.yml) runs `Validate application`, `Feature & integration tests (postgres + redis)`, `Browser tests (chromium)`, `Docker container build`, and optional deploy webhook; [`.github/workflows/security.yml`](../.github/workflows/security.yml) runs `composer audit` and `npm audit`.
