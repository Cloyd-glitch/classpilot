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

| Role           | Scope                         | Capabilities                                                                                                              |
| :------------- | :---------------------------- | :------------------------------------------------------------------------------------------------------------------------ |
| `super_admin`  | Platform (`school_id = null`) | Views and activates/deactivates tenant schools on `/admin/schools`                                                        |
| `school_admin` | Single School                 | Full tenant administration (settings, team, invitations, academics, students, imports)                                    |
| `teacher`      | Single School                 | Accesses assigned classes, students in those classes, attendance, and gradebook                                           |
| `student`      | Single School                 | Read-only student portal (`/portal`: attendance logs, published grades, calendar, announcements)                          |
| `parent`       | Single School                 | Read-only family portal (`/portal`: linked children switcher, attendance logs, published grades, calendar, announcements) |

## Queues & Background Work

Slow or external work (invitation emails, CSV import preview parsing, CSV commits, report PDF generation, notifications, AI calls) runs on **Redis** via `predis/predis` (`QUEUE_CONNECTION=redis` in `.env`, `sync` in `phpunit.xml` or `Queue::fake()` in feature tests). Queued jobs receive scalar IDs (`studentImportId`, `schoolId`) and restore context explicitly using `TenantContext::runForSchool($school, ...)` so `SerializesModels` never collides with `SchoolScope`.

## Security Controls

- **Hashed Invitation Tokens**: Raw 64-character invitation tokens are sent only in queued emails and stored as SHA-256 digests (`token_hash`). Acceptance runs inside a row-locked transaction (`lockForUpdate`).
- **Rate Limiting**: `login` (5/min per email + IP), `register-school` (5/min per IP), `invitations-accept` (10/min per IP), and `report-exports` (10/min per user) configured in [`AppServiceProvider`](../app/Providers/AppServiceProvider.php).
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

## Reports (M6)

- **Request → Queue → Download**: [`ReportExportRequester`](../app/Services/Reports/ReportExportRequester.php) writes a `report_exports` row (`pending`) and dispatches [`GenerateReportExportJob`](../app/Jobs/GenerateReportExportJob.php) with scalar `reportExportId` + `schoolId`. The job restores the tenant with `TenantContext::runForSchool()`, so an export whose `school_id` does not match the job's school is never found. Failures are reported to the log and stored as a generic `failed` message; exception text is never shown to users.
- **Report Cards**: [`ReportCardBuilder`](../app/Services/Reports/ReportCardBuilder.php) reuses `TermGradeCalculator` with `onlyPublished: true` (the same numbers the portal shows) for every class the student is enrolled in for the term, plus term attendance from `AttendanceSummaryService`. One export covers a single student or a whole section (one page per student).
- **Attendance Summaries**: [`AttendanceSummaryReportBuilder`](../app/Services/Reports/AttendanceSummaryReportBuilder.php) lists per-student counts and rates for one class, optionally limited to an inclusive date range, with a class total.
- **PDF Rendering**: [`ReportPdfRenderer`](../app/Services/Reports/ReportPdfRenderer.php) renders Blade views in `resources/views/reports/pdf` with `dompdf/dompdf`. Remote resources, embedded PHP and JavaScript are disabled and Dompdf is chrooted to its cache directory.
- **Storage & Retention**: PDFs are written to the private disk (`config/reports.php`, `reports/{school_id}/{uuid}.pdf`) and streamed only through `reports.download` after the policy check. Deleting an export deletes its file; `model:prune` removes exports older than `REPORTS_RETENTION_DAYS` (default 30) daily.
- **Authorization** ([`ReportExportPolicy`](../app/Policies/ReportExportPolicy.php), [`ReportAccess`](../app/Services/Reports/ReportAccess.php)): school admins may report on anything in their school and see every export. Teachers may create attendance summaries for classes they teach and report cards for sections they advise. Students and parents may create report cards from `/portal` for themselves or a linked child. Non-admins only see exports they requested, and lose access when they lose access to the underlying class, section or student. Requests are rate limited (`report-exports`, 10/min per user).

## Billing (M7)

- **Per-School Subscription**: [`School`](../app/Models/School.php) is the Cashier billable (`Billable` trait, `Cashier::useCustomerModel(School::class)` in [`AppServiceProvider`](../app/Providers/AppServiceProvider.php)). Each school has at most one `default` subscription backed by `subscriptions`/`subscription_items` tables and Stripe customer columns on `schools`. The plan is a single Stripe price configured via `STRIPE_PRICE_ID`/`STRIPE_PLAN_NAME` ([`config/billing.php`](../config/billing.php)).
- **Billing UI**: [`BillingController`](../app/Http/Controllers/Billing/BillingController.php) serves `/settings/billing` (status, plan, invoices) plus `checkout` (Stripe Checkout session) and `portal` (Stripe billing portal) actions. Every route requires `manageBilling` on the [`SchoolPolicy`](../app/Policies/SchoolPolicy.php) — school admins only, same school.
- **Webhooks**: Cashier's `/stripe/webhook` endpoint (signature-verified with `STRIPE_WEBHOOK_SECRET`) syncs `customer.subscription.*` events into local `stripe_status`, so `School::hasActiveSubscription()` reflects Stripe without polling.
- **Warn-Only Enforcement**: billing does not gate any feature yet. School admins see a banner on every page while `billing.price_id` is configured and the school has no active subscription.
- **Stripe Keys**: `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET`, `STRIPE_PRICE_ID`, `STRIPE_PLAN_NAME` in `.env` (`.env.example` documents them).

## AI Quiz Generation (M8)

- **Request → Queue → Questions**: teachers and admins open `/classes/{schoolClass}/quizzes`, pick a topic, question count, and types, and [`QuizController::store`](../app/Http/Controllers/Quizzes/QuizController.php) writes a `quizzes` row (`pending`) plus dispatches [`GenerateQuizJob`](../app/Jobs/GenerateQuizJob.php) (scalar IDs, `TenantContext::runForSchool`, `tries = 1`, 120s timeout). Requests are rate limited (`quiz-generation`, 5/min per user).
- **Generation**: [`QuizGeneratorService`](../app/Services/Quizzes/QuizGeneratorService.php) builds a subject/grade-level-aware prompt and calls the [`QuizAiClient`](../app/Services/Quizzes/Contracts/QuizAiClient.php) contract — implemented by [`AnthropicQuizAiClient`](../app/Services/Quizzes/AnthropicQuizAiClient.php) via `anthropic-ai/sdk`. The JSON response is parsed defensively (fences stripped, malformed items dropped, results capped at the requested count) and stored as `quiz_questions` rows inside a transaction. Any failure marks the quiz `failed` with a generic message.
- **Access**: quiz pages authorize through `SchoolClassPolicy::view`, so only the class's teacher or a school admin can generate, view, print, or delete quizzes. `SchoolScope` keeps quizzes isolated per school.
- **Output**: `/quizzes/{quiz}` shows questions with the answer key; `/quizzes/{quiz}/print` renders a print-friendly student sheet (no answers) followed by a separate answer-key page.
- **Config**: `ANTHROPIC_API_KEY`, `ANTHROPIC_MODEL` (default `claude-haiku-4-5`), `ANTHROPIC_MAX_TOKENS` in `.env` ([`config/ai.php`](../config/ai.php)). Without a key, generation fails gracefully.

## AI Essay Review (M9)

- **Synchronous review**: teachers and admins open `/classes/{schoolClass}/essay-review` from the class page, paste an essay (optionally with focus instructions), and [`EssayReviewController::store`](../app/Http/Controllers/Essays/EssayReviewController.php) returns the review inline — nothing is persisted. Requests are rate limited (`essay-reviews`, 10/min per user).
- **Shared AI client**: both quizzes and essay review depend on the [`TextCompletionClient`](../app/Services/AI/TextCompletionClient.php) contract, implemented by [`AnthropicTextClient`](../app/Services/AI/AnthropicTextClient.php) (`anthropic-ai/sdk`). In tests it is swapped for a fake via `app()->instance(TextCompletionClient::class, ...)`.
- **Review**: [`EssayReviewService`](../app/Services/Essays/EssayReviewService.php) sends the essay plus subject/grade-level context to Claude, which returns JSON with an overall 1–5 score, summary, strengths, improvements, and four rubric dimensions. The response is parsed defensively (fences stripped, scores clamped to 1–5, malformed dimensions dropped); unparseable responses redirect back with an error.
- **Access**: same `SchoolClassPolicy::view` authorization as quizzes — the class's teacher or a school admin only; `SchoolScope` keeps classes isolated per school.

## Launch Hardening (M10)

- **Security headers**: [`SecurityHeaders`](../app/Http/Middleware/SecurityHeaders.php) is appended globally and sets `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, and a restrictive `Permissions-Policy`. `Strict-Transport-Security` is added only when the request is secure.
- **Session cookies**: `SESSION_SECURE_COOKIE` defaults to `true` when `APP_ENV=production` ([`config/session.php`](../config/session.php)); `SESSION_HTTP_ONLY` and `SameSite=lax` are already enforced.
- **Docker runtime**: [`docker/start.sh`](../docker/start.sh) runs `php artisan migrate --force`, caches config/routes/views, starts a self-restarting `queue:work` loop (report exports, quiz generation, notifications), and `schedule:work` for recurring commands. The image declares a `HEALTHCHECK` against `/health` (DB-aware), and nginx already hides `X-Powered-By` and denies dotfiles.
- **Rate limits**: login/register/invitations/report-exports/quiz-generation/essay-reviews are all limited per user or IP in [`AppServiceProvider`](../app/Providers/AppServiceProvider.php).

## Testing & CI/CD

- **Pest Suites** (`phpunit.xml`): `tests/Unit` (pure domain math), `tests/Feature` (HTTP, Livewire, policies, multi-tenant isolation), and `tests/Integration` (end-to-end pipelines including real Redis queue worker execution).
- **Browser E2E** (`tests/Browser`): Playwright Chromium tests against live `php artisan serve` + PostgreSQL + Redis.
- **GitHub Actions**: [`.github/workflows/ci.yml`](../.github/workflows/ci.yml) runs `Validate application`, `Feature & integration tests (postgres + redis)`, `Browser tests (chromium)`, `Docker container build`, and optional deploy webhook; [`.github/workflows/security.yml`](../.github/workflows/security.yml) runs `composer audit` and `npm audit`.
