# System Architecture: ClassPilot

Version 0.2 (Draft) · 2026-12-10

## 1. Architectural style

A **modular monolith**: one Laravel application with clear internal modules, one database, and background workers. It is the simplest design a solo developer can build, test, and deploy, and it scales well past the first few dozen schools. Split into services only if measured load demands it.

## 2. Component overview

```mermaid
flowchart LR
  B[Browser: React and TypeScript UI] -->|Inertia pages| W[Laravel app: controllers, policies, jobs]
  W --> DB[(Relational database)]
  W --> R[(Redis: cache and queues)]
  W --> S[(Object storage)]
  R --> Q[Queue workers]
  Q --> E[Email provider]
  Q --> L[LLM API]
  Q --> P[Plagiarism API]
  W --> ST[Stripe]
  ST -->|webhooks| W
  W --> SE[Sentry]
```

| Component                          | Responsibility                                                                                        |
| ---------------------------------- | ----------------------------------------------------------------------------------------------------- |
| Web app (Laravel + Inertia)        | Routing, validation, authorization, business logic, and the page props sent to the browser            |
| React front end (TypeScript, Vite) | Pages, layouts, components, forms, and client-side interaction, built into assets served with the app |
| Database                           | System of record for all tenant data                                                                  |
| Redis                              | Cache, rate limiting, queue backend, scheduled job locks                                              |
| Queue workers                      | Imports, PDFs, notifications, AI and plagiarism calls                                                 |
| Scheduler                          | Reminders, nightly recalculation, cleanups, backups                                                   |
| Object storage                     | Uploaded files, generated PDFs, school logos (private by default)                                     |
| External services                  | Stripe, email, LLM, plagiarism, error monitoring (see `software-and-apis.md`)                         |

## 3. Multi-tenancy design

**Model:** shared database, shared schema, `school_id` on every tenant-owned table. This is the simplest to build, migrate, and operate. Alternatives (schema per tenant, database per tenant) give stronger isolation but cost far more to operate (see `decisions.md` D-001).

**How isolation is enforced (defense in depth):**

1. **Tenant resolution:** middleware determines the current school from the subdomain (for example `school.example.com`) or the authenticated user, and stores it for the request and queued jobs.
2. **Global scope:** a trait applied to every tenant-owned model adds `where school_id = current_school` to all queries and sets `school_id` automatically on create. Cross-tenant queries are only possible through an explicit, audited escape hatch used by the super admin.
3. **Policies:** every action is authorized by a policy that also checks role and assignment (teacher to class, parent to child).
4. **Database constraints:** composite foreign keys or checks where practical so a record cannot reference another school's record.
5. **Row-level security (optional):** if PostgreSQL is chosen, enable RLS as a second net.
6. **Tests:** an automated isolation suite attempts cross-tenant access on every route and fails the build if any succeeds.
7. **Queued jobs** carry the school ID and restore the tenant context before running.

## 4. Module map

| Module               | Main entities                                                     | Notes                                                    |
| -------------------- | ----------------------------------------------------------------- | -------------------------------------------------------- |
| Tenancy and accounts | School, User, Invitation                                          | Roles, settings                                          |
| Academic structure   | SchoolYear, Term, GradeLevel, Section, Subject, Class, Enrollment | Classes tie subject, section, teacher, and term together |
| People               | Student, GuardianStudent                                          | CSV import service                                       |
| Attendance           | AttendanceRecord                                                  | Unique per student, class, date                          |
| Gradebook            | AssessmentCategory, Assessment, Grade, GradeCalculator            | Calculator is a pure, heavily tested service             |
| Scheduling           | ScheduleEvent, RecurrenceRule, EventException                     | Store rules, expand on demand                            |
| Communication        | Announcement, Notification                                        | Audience resolution service                              |
| Reporting            | ReportJob, generated files                                        | PDF generation on queue                                  |
| Billing              | Subscription, Plan, UsageCounter                                  | Stripe is the source of truth for payment state          |
| AI                   | Quiz, Question, Submission, ReviewResult                          | Provider access behind an interface                      |
| Audit                | AuditLog                                                          | Append-only                                              |

### Front-end structure

```
resources/js/
  app.tsx             Inertia setup, theme provider
  pages/              one file per Inertia page, grouped by module
    auth/  dashboard/  students/  attendance/  gradebook/  calendar/
    announcements/  portal/  reports/  billing/  quizzes/  essays/
    settings/  errors/  marketing/
  layouts/            AppShellLayout (sidebar, topbar), AuthLayout, PortalLayout, MarketingLayout
  components/
    ui/               shadcn/ui primitives
    app/              shared pieces: DataTable, ScoreGrid, StatCard, AttendanceRow
    marketing/        landing sections; the 3D scene lives in its own lazy-loaded folder
  hooks/  lib/  types/
  styles/             design tokens (CSS variables) and Tailwind config
```

Conventions:

- **Data flow:** a controller authorizes the request, loads data through the tenant scope, and returns an Inertia page with typed props. Forms submit back to controllers, and validation errors return to the same page.
- **Shared props:** the signed-in user, current school, role, a small set of permission flags, flash messages, and theme. Nothing else is shared globally.
- **Permissions:** flags in props only decide what the UI shows. The server enforces every action.
- **Performance:** pages are code-split; heavy libraries (charts, calendar, 3D) are lazy-imported.
- **Landing page:** the 3D scene is loaded only after first paint, only when supported, with a static fallback (D-016).
- **Server rendering:** Inertia SSR is optional and can be added later if public pages need it.

## 5. Data model (simplified)

```mermaid
erDiagram
  SCHOOL ||--o{ USER : has
  SCHOOL ||--o{ STUDENT : has
  SCHOOL ||--o{ SCHOOL_YEAR : has
  SCHOOL_YEAR ||--o{ TERM : contains
  SCHOOL ||--o{ SECTION : has
  SCHOOL ||--o{ SUBJECT : has
  SECTION ||--o{ CLASS : "taught as"
  SUBJECT ||--o{ CLASS : "is"
  TERM ||--o{ CLASS : "runs in"
  USER ||--o{ CLASS : teaches
  CLASS ||--o{ ENROLLMENT : has
  STUDENT ||--o{ ENROLLMENT : "enrolled via"
  USER ||--o{ GUARDIAN_STUDENT : "parent in"
  STUDENT ||--o{ GUARDIAN_STUDENT : "linked via"
  CLASS ||--o{ ATTENDANCE_RECORD : records
  STUDENT ||--o{ ATTENDANCE_RECORD : has
  ASSESSMENT_CATEGORY ||--o{ ASSESSMENT : groups
  CLASS ||--o{ ASSESSMENT : has
  ASSESSMENT ||--o{ GRADE : has
  STUDENT ||--o{ GRADE : receives
  CLASS ||--o{ SCHEDULE_EVENT : schedules
  SCHOOL ||--o{ ANNOUNCEMENT : posts
  CLASS ||--o{ QUIZ : has
  QUIZ ||--o{ QUESTION : contains
  CLASS ||--o{ SUBMISSION : receives
  SUBMISSION ||--o| REVIEW_RESULT : has
  SCHOOL ||--o| SUBSCRIPTION : has
  SCHOOL ||--o{ AUDIT_LOG : records
```

**Conventions**

- Every tenant-owned table has `school_id` (indexed, first column in composite indexes).
- Use unique constraints to protect invariants: `(school_id, student_number)`, `(student_id, class_id, date)` for attendance, `(student_id, assessment_id)` for grades.
- Timestamps in UTC; soft deletes for people and academic records.
- Never store grades or student names in logs.

## 6. Grade calculation design

- A single `GradeCalculator` service takes scores, category weights, and school settings (rounding rule, drop-lowest, excused/missing handling, grading scale) and returns term grades.
- It has no database or framework dependencies, so it is easy to unit test against hand-computed examples from real schools.
- Term grades are computed on demand and cached; the cache is invalidated when a score or setting changes.

## 7. Recurring events design

- Store one recurrence rule per series and compute occurrences for the requested date range.
- Store per-occurrence exceptions (edited or cancelled dates).
- Store times in UTC with the school time zone, and test daylight saving transitions.

## 8. Background processing

| Job                | Trigger                          | Notes                                                          |
| ------------------ | -------------------------------- | -------------------------------------------------------------- |
| Import students    | CSV confirm                      | Chunked, transactional, produces error report                  |
| Send notifications | Absence, announcement, reminders | Retry with backoff; respects per-school settings               |
| Generate PDFs      | Report request                   | Stored privately, short-lived download link                    |
| AI quiz generation | Teacher request                  | Limit check, schema validation, one retry                      |
| Essay review       | Teacher request                  | Calls external providers; results stored                       |
| Nightly tasks      | Scheduler                        | Recalculate caches, clean expired invitations, prune old files |

Jobs are idempotent where possible and always carry the school context.

## 9. File storage

- Private object storage by default; files are served through short-lived signed URLs.
- Paths are namespaced by school ID.
- Virus scanning and size limits for uploads; allowed types are whitelisted.

## 10. Environments and deployment

| Environment                | Purpose                                                            |
| -------------------------- | ------------------------------------------------------------------ |
| Local (Laragon on Windows) | Development                                                        |
| Staging                    | Production-like, test data only, used for isolation and load tests |
| Production                 | Real schools                                                       |

- CI (GitHub Actions) runs formatting, static analysis, TypeScript checks, back-end and front-end tests, the production asset build, and dependency audits on every push. Assets are built in CI or the deploy step, so the production server does not need a Node toolchain.
- Deployment is automated from the main branch after tests pass, with database migrations run safely and a rollback plan.
- Configuration and secrets come from environment variables.
- Hosting options are listed in `software-and-apis.md`; the choice is tracked as `decisions.md` D-011.

## 11. Observability

- Sentry for exceptions with school and user identifiers only.
- Structured application logs without sensitive data.
- Uptime monitor on a health endpoint; queue-depth and failed-job alerts.

## 12. Scalability path

1. Start with one app instance, one worker, managed database and Redis.
2. Add more web instances behind a load balancer and more workers as load grows (the app is stateless; sessions and cache live in Redis).
3. Add a database read replica for heavy reports.
4. Partition very large tables (for example attendance or audit logs) by date if needed.
5. Consider per-tenant isolation only for a very large customer with special needs.

## 13. Key trade-offs

| Choice                                 | Benefit                                                                      | Cost                                                               |
| -------------------------------------- | ---------------------------------------------------------------------------- | ------------------------------------------------------------------ |
| Shared schema multi-tenancy            | Simple, cheap, easy migrations                                               | Needs strict scoping and tests                                     |
| Modular monolith                       | Fast to build, one deploy                                                    | Must keep module boundaries disciplined                            |
| Inertia with React and TypeScript      | Rich interactive UI (grade grid, command palette), one repo, no separate API | Node build step, larger JavaScript, props must be shaped carefully |
| Third-party AI and plagiarism services | No model to host                                                             | Ongoing cost, vendor dependence, privacy review                    |
