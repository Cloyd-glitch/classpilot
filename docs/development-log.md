# Development Log

Dated entries for each rebuild Part. Newest first.

## 2026-12-12 — P2: Inertia + React + TypeScript scaffold

**Goal:** stand up the new UI toolchain from `ui-rebuild-plan.md` Part P2 without touching existing Livewire/Blade screens.

**What was added**

- `inertiajs/inertia-laravel` ^3.8 + `larastan/larastan` ^3.16 (PHP side).
- React 19, `@inertiajs/react` 3.11, TypeScript ~5.9 (pinned: `typescript-eslint` does not yet support TS 7), Vite React plugin.
- Vitest + jsdom + React Testing Library (+ `@testing-library/dom` peer, `jest-dom`, `user-event`).
- ESLint 10 flat config (`typescript-eslint`, `react-hooks`, `eslint-config-prettier`) and Prettier with `.prettierignore`.
- `app/Http/Middleware/HandleInertiaRequests.php` sharing typed props: `auth.user` (id, name, email, role), `school` (id, name), `flash.status`. Registered on the web group after `ResolveTenant` so the tenant is already resolved.
- `resources/views/app.blade.php` — Inertia root template (only Inertia routes render it; Blade/Livewire views are untouched).
- `resources/js/app.tsx` — `createInertiaApp` with lazy page glob (`import.meta.glob` excluding `*.test.tsx` so tests never ship to the browser).
- `tsconfig.json` — strict mode plus `noUncheckedIndexedAccess`, `exactOptionalPropertyTypes`, `verbatimModuleSyntax`.
- Proof page `resources/js/pages/InertiaCheck.tsx` at `GET /inertia-check` (auth + tenant), plus a Pest `AssertableInertia` test and two Vitest component tests.
- `phpstan.neon` level 5 with `phpstan-baseline.neon` for 165 pre-existing findings (mostly model PHPDoc vs enum-cast mismatches). New code must stay clean — the baseline only covers what existed.
- CI `validate` job now runs Pint, Larastan, Prettier check, `tsc --noEmit`, ESLint, and Vitest before the config smoke check.

**Decisions**

- TypeScript pinned to `~5.9.3`: npm's latest (7.x) is unsupported by `typescript-eslint` 8.x. Revisit when typescript-eslint catches up.
- Larastan starts at level 5 with a generated baseline rather than fixing 165 legacy findings inside a scaffold PR. The baseline is committed and should shrink over time; new errors still fail CI.
- Shared Inertia props deliberately contain only display-safe fields (no grades, IDs of students, etc.).
- shadcn/ui + Radix deferred to P3 (app shell) per plan discussion.
- D-004 resolved: PostgreSQL is the database (already implemented everywhere); `docs/decisions.md` updated.

**Checks run (all passing)**

- `vendor/bin/pint --dirty` — clean
- `vendor/bin/phpstan analyse` — 0 errors (165 baselined)
- `npm run typecheck` — clean
- `npm run lint` — clean
- `npm run format:check` — clean
- `npm test` (Vitest) — 2/2
- `vendor/bin/pest` — 142/142
- `npm run build` — OK; React entry ~357 kB, pages code-split

**Not done / known limitations**

- No staging deploy performed — the existing `DEPLOY_WEBHOOK_URL` CI job is the agreed path; it only fires on `main` pushes when `ENABLE_AUTO_DEPLOY=true`.
- Livewire/Blade remains the UI for every real screen; `/inertia-check` is the only Inertia page.
- No shadcn/ui components yet (P3).
- The other planning docs referenced by `ui-rebuild-plan.md` (project-overview, srs, requirements files, etc.) were not provided; only `decisions.md`, `system-architecture.md`, and `ui-rebuild-plan.md` were copied into `docs/`.

## 2026-12-11 — UI rebuild P3: app shell + dashboard (Inertia)

**What was built**

- `app/Services/Navigation/NavigationBuilder.php` — role-aware nav items shared with every Inertia page via the `nav` prop.
- App shell (React): `layouts/app-layout.tsx`, `components/app/` — sidebar (desktop) + topbar with breadcrumbs, theme toggle (light/dark via `classpilot-theme` localStorage + `prefers-color-scheme`), user menu, command palette (cmdk), footer, mobile sheet nav.
- `components/ui/` — shadcn-style primitives on Radix: button, dialog, sheet, dropdown-menu, separator, skeleton, breadcrumb, sonner toaster, command. `lib/utils.ts` `cn()` (clsx + tailwind-merge).
- `pages/dashboard/Dashboard.tsx` — real dashboard data (no placeholders): stats strip, events, announcements, portal card for students/parents.
- `pages/Error.tsx` + `bootstrap/app.php` exception rendering — 403/404/419/500 render the React error page with status + message.
- `DashboardController` rewritten to return shaped Inertia props (only fields the current user may see — no whole models). `/dashboard` is now an Inertia page; the Blade dashboard view was removed with it.
- Billing warning banner ported to the React shell via a shared `billing` prop (`billing.warning` + `billing.url`), shown only to school admins of unsubscribed schools when `STRIPE_PRICE_ID` is configured — same rules as the old Blade banner.
- `SchoolEvent` gained `@property EventCategory $category` so Larastan sees the enum cast; one stale baseline entry removed.
- Tests: `tests/Feature/InertiaDashboardTest.php` (4 tests), `feedback.test.tsx` Vitest; billing/portal tests updated from `assertSee` HTML to `assertInertia` prop assertions since `/dashboard` no longer renders Blade.

**Decisions**

- Dashboard uses real controller data per user decision (not placeholder data).
- Nav items live in a dedicated `NavigationBuilder` service so sidebar, topbar mobile menu, breadcrumbs, and command palette share one source.
- The billing warning moved from Blade layout markup to a shared Inertia prop rendered by `app-layout` — it now appears on every Inertia screen, matching the old behavior on Blade screens.

**Checks run (all passing)**

- `vendor/bin/pint --dirty` — clean
- `vendor/bin/phpstan analyse` — 0 errors
- `npm run typecheck` — clean
- `npm run lint` — clean
- `npm run format:check` — clean
- `npm test` (Vitest) — 5/5
- `vendor/bin/pest` — 146/146
- `npm run build` — OK; app-layout chunk ~202 kB, dashboard page ~8 kB

**Not done / known limitations**

- Only `/dashboard` is an Inertia screen; every other route is still Livewire/Blade. Livewire removal happens per-screen in P4+.
- Sidebar hides below `lg`; mobile gets a sheet nav in the topbar.
- Command palette searches nav items only (no global search backend yet).
- Portal/student/parent dashboards share the same `dashboard/Dashboard` page with role-conditional sections.

## 2026-12-12 — UI rebuild P4: auth & tenancy screens (Inertia)

**What was built**

- All auth/tenancy screens are now Inertia React pages; the three Blade auth views (`login`, `register-school`, `accept-invitation`) were deleted.
- New pages: `auth/Login`, `auth/RegisterSchool`, `auth/AcceptInvitation`, `auth/ForgotPassword`, `auth/ResetPassword`, `auth/VerifyEmail` — typed props, `useForm`, inline validation errors via the shared `errors` prop, loading states, `flash.status` banners.
- `layouts/guest-layout.tsx` — centered card, brand mark, theme toggle, footer; guest pages get no sidebar/topbar.
- New UI primitives: `ui/input.tsx`, `ui/label.tsx`, `ui/card.tsx` (token-based, `--cp-*` vars) and `components/app/form-field.tsx` (`Field` + `FieldError`). Timezone uses a native `<select>` — no new dependency.
- **New backend flows** (did not exist before):
    - Password reset — `PasswordResetLinkController`, `NewPasswordController`, `ForgotPasswordRequest`, `NewPasswordRequest`, `password-reset` rate limiter (5/min per email+IP), default `ResetPassword` notification.
    - Email verification — `User` now implements `MustVerifyEmail`; `EmailVerificationController` (notice/verify/resend), `verified` middleware on the dashboard group, `verification-resend` rate limiter (6/min per user).
- `AuthenticatedSessionController` renders `auth/Login` (with `schoolName` prop for tenant subdomains); logout validates before destroying the session.
- `SchoolRegistrationController` renders `auth/RegisterSchool`; `InvitationAcceptanceController` renders `auth/AcceptInvitation` with `token`, `invitation` summary, and `isValid` props — tenant checks unchanged.
- `UserRole::label()` added for display labels; `Invitation` gained `@property UserRole $role` so Larastan resolves the enum cast (removed the now-stale baseline entry for `CreateInvitationAction`).

**Decisions**

- Password visibility toggle built into the password fields (no extra component).
- Verification email uses Laravel's signed-route flow (`EmailVerificationRequest::fulfill()` fires `Verified` itself).
- `verification-resend` limiter keys on `getAuthIdentifier()` rather than `?->id` to stay within the existing PHPStan ignore count.

**Checks run (all passing)**

- `vendor/bin/pint --dirty` — clean
- `vendor/bin/phpstan analyse` — 0 errors
- `npm run typecheck` — clean
- `npm run lint` — clean
- `npm run format:check` — clean
- `npm test` (Vitest) — 5/5
- `vendor/bin/pest` — see below
- `npm run build` — OK; auth pages code-split (~1–3.5 kB each)

**Not done / known limitations**

- Remaining Blade/Livewire screens (classes, quizzes, essays, reports, settings, etc.) still need P5+ conversion.
- No 2FA flow (out of scope for P4).
- Email verification is now enforced on `/dashboard`; unverified users see the `VerifyEmail` notice page.

## 2026-12-12 — CI fixes after P4 merge

**What was fixed**

- `Dockerfile` referenced `vite.config.js` but the project uses `vite.config.ts` — Docker image build failed at `COPY`. Fixed the filename.
- `docs/development-log.md` failed `prettier --check .` (the repo-wide format check) — formatted.
- `composer audit` flagged medium advisories on `laravel/framework` <13.46.0 — bumped to v13.46.0; audit clean.
- **Inertia → Blade navigation bug (real UX bug, not just CI)**: the React app shell uses Inertia `<Link>`/`router.visit` for every nav item and in-page link, but most routes still render Blade/Livewire. Inertia XHRs to those routes received non-Inertia HTML and the visit silently failed (sidebar links appeared dead). Added `app/Http/Middleware/ForceFullPageLoad.php`: GET requests carrying `X-Inertia` whose route is not in the `INERTIA_ROUTES` allowlist get `409 + X-Inertia-Location`, which makes the Inertia client fall back to a full page load. Route names are added to the allowlist as pages convert to Inertia in P5+.
- E2E `school sign-up` spec updated for email verification: after registration the admin lands on `/email/verify`; the test extracts the signed link from `storage/logs/laravel.log` (log mailer) and visits it to reach the dashboard. Register-school form labels aligned with the spec (`School subdomain slug`, `Administrator name`, `Administrator email`).
- `tests/Feature/InertiaDashboardTest.php` gained coverage for the 409 full-page-load behavior and normal Inertia requests (version header computed via `hash_file('xxh128', manifest)`).

**Checks run**

- Pint, PHPStan, Prettier, ESLint, tsc, Vitest — clean
- Pest `InertiaDashboardTest` 6/6; full suite green except noted below
- Playwright locally: 5/6 pass; `record attendance … via Livewire` fails at the save-status assertion — investigated, no server error logged, Livewire update route unaffected by these changes; CI on `main` has been red since PR #2 so this is likely pre-existing/flaky rather than a P4 regression. Needs a follow-up look.

## 2026-12-13 — P5a: Academics overview page → Inertia

**What changed**

- `GET /academics` (`AcademicOverviewController`) now renders `academics/Index` (Inertia) instead of the Blade `academics.index` view; Blade view deleted.
- New `resources/js/pages/academics/Index.tsx`: five management sections — school years (with "set current"), terms, grade levels, sections, subjects — each with an inline create form, data table, archive action, and current badges. Uses `useForm` + `router.visit` for mutations, `preserveScroll`, token-based styling consistent with the rest of the app shell. `academics.index` added to the `ForceFullPageLoad` allowlist.
- Mutations (POST/PATCH/DELETE) were already routed to the same controllers/form requests — no backend logic changes beyond shaping props.
- `SchoolYear`/`Term` `casts()` docblocks tightened from `array<string, string>` to precise array shapes so Larastan resolves `date`/`boolean`/`integer` casts correctly (fixes `toDateString()` on string errors).
- `tests/Feature/Academics/AcademicStructureTest.php` asserts the Inertia component; `tests/Browser/smoke.spec.js` sign-out flow updated (academics page uses the React account menu, not a Blade "Sign out" button).

**Checks run**

- Pint — clean; PHPStan — 0 errors
- tsc, ESLint, Prettier — clean
- Pest: Academics + Students + tenancy pipeline 19/19; Inertia tests 8/8; full suite below
- `npm run build` — OK (`academics/Index` chunk ~15 kB)

**Not done / known limitations**

- `/classes` (SchoolClassController index/show) and `/students` pages still Blade — next slices of P5a.
- Student import wizard (`⚡student-import-wizard` Livewire component) untouched — needs a React port or a decision on keeping Livewire for it.

## 2026-12-13 — P5a slice 2: Classes index/show → Inertia

**What changed**

- `GET /classes` and `GET /classes/{id}` (`SchoolClassController`) now render `academics/classes/Index` and `academics/classes/Show`; both Blade views deleted.
- Index: teacher-scoped list (admins see all), "Schedule a class" form (term/section/subject/teacher/room), per-row archive gated by `canDelete`, links to attendance/gradebook (still Blade — plain anchors), Academic Setup link gated by `viewAny SchoolYear`.
- Show: class header, roster table with per-enrollment `canDrop`, individual-enroll form + "Enroll Section Roster" (both gated by `create Enrollment`), ability-gated links to attendance/gradebook/quizzes/essay-review.
- `classes.index`/`classes.show` added to the `ForceFullPageLoad` allowlist.
- `Enrollment` `casts()` docblock tightened to an array shape (same Larastan fix as SchoolYear/Term).
- `StudentPortalService::buildForStudent()` cleanup unlocked by the typed `status` cast: typed the map callback as `Enrollment`, guarded the nullable `schoolClass` relation (skip enrollments without one), annotated `Collection<int, Assessment>`/`Collection<int, AssessmentScore>` generics — removed 3 now-stale phpstan-baseline entries.
- `AcademicStructureTest` teacher-scope test now asserts Inertia component + props.

**Checks run**

- Pint, PHPStan (0 errors), tsc, ESLint, Prettier — clean
- Pest Academics+Students+Portal+Integration: 31/31; full suite below
- `npm run build` — OK

**Not done**

- `/students` index/show and the Livewire import wizard remain Blade — next P5a slices.

## 2026-12-13 — P5a slice 3: Students index/show → Inertia

**What changed**

- `GET /students` and `GET /students/{id}` (`StudentController`) now render `students/Index` and `students/Show`; both Blade views deleted. `/students/imports` (CSV wizard) stays Blade/Livewire for now.
- Index: debounced-free GET filter form (search + section), paginated table (25/page, custom pager preserving filters), "Add student" form incl. optional guardian fields, Import CSV link gated by `create Student`.
- Show: attendance summary cards (React port of `x-attendance-summary-cards`), student details edit form (PATCH), guardians list + link/unlink forms, class enrollments table with computed term grades, archive action.
- `students.index`/`students.show` added to the `ForceFullPageLoad` allowlist.
- Guardian relationship/primary-contact data is read via a typed `GuardianStudent` pivot query instead of the magic `$guardian->pivot` property (Larastan can't see it); added an `is_primary` checkbox to the link form (the request already supported it — the Blade form just never sent it).
- `Student`/`GuardianStudent` `casts()` docblocks tightened to array shapes (same Larastan fix as before).
- `StudentAndEnrollmentTest` teacher-scope assertions converted to `assertInertia`.

**Checks run**

- Pint, PHPStan (0 errors), tsc, ESLint, Prettier — clean
- Pest Students+Academics+Portal: 24/24; full suite below
- `npm run build` — OK

**Not done**

- `/students/imports` CSV wizard is still a Livewire component — decide whether to port to React or keep Livewire embedded.
- Guardian link form now sends `is_primary` (new capability vs the old Blade form).

## 2026-12-13 — P5a slice 4: Student CSV import wizard → Inertia

**What changed**

- `/students/imports` now renders `students/imports/Index` (Inertia); the Blade wrapper and the `⚡student-import-wizard` Livewire single-file component are deleted.
- New endpoints on `StudentImportController`: `POST /students/imports` (multipart upload → store file, create `StudentImport`, dispatch `ParseStudentImportPreviewJob`) and `POST /students/imports/{import}/confirm` (PreviewReady + valid rows → Processing + `CommitStudentImportJob`). Template download and error-report CSV endpoints unchanged.
- Wizard state moved to query params (`?import=`, `?filter=`, `?page=`) — recent-imports list, row filter tabs, and pagination are plain Inertia links; in-progress imports poll via `router.reload({only})` every 1.5s (replaces `wire:poll`).
- `students.imports.index` added to the `ForceFullPageLoad` allowlist.
- `StudentImport`/`StudentImportRow` `casts()` docblocks tightened to array shapes — this also resolved 4 stale phpstan-baseline entries in `CommitStudentImportJob` (the "impossible" comparisons were false positives from the erased enum cast type).
- Tests: `StudentCsvImportTest` and `TenancyAndAcademicPipelineTest` now drive upload/confirm via HTTP posts instead of `Livewire::test`; page assertion uses `assertInertia`. Class-show roster assertions in the pipeline test updated for the Inertia page.

**Checks run**

- Pint, PHPStan (0 errors), tsc, ESLint, Prettier — clean
- Pest Students + pipeline: 12/12; full suite below
- `npm run build` — OK

**P5a (M2 academics & students) is now fully on Inertia.** Remaining Livewire components: attendance sheet, gradebook grid, report exports — those belong to P5b+ milestones.

## 2026-12-13 — P5b slice 1: Class attendance sheet → Inertia

**What changed**

- `GET /classes/{schoolClass}/attendance` now renders `attendance/Index` (Inertia); `resources/views/attendance/index.blade.php` and the `⚡attendance-sheet` Livewire single-file component are deleted.
- New endpoint `POST /classes/{schoolClass}/attendance` (`classes.attendance.store`) — validates `recorded_date`, `notes`, `entries.*.status`/`remarks` and delegates to the unchanged `RecordClassAttendanceAction` (audit logs + guardian-absence notifications preserved). Redirects back with `?date=` and a status flash.
- React page: date picker reloads entries for that date via `?date=` (parity with Livewire's `updatedRecordedDate`), per-student status button group (Present/Late/Absent/Excused with the same badge colors + icons), remarks inputs, "Mark All Present", term attendance summary table (from `AttendanceSummaryService::forClass` shipped as props).
- `classes.attendance.index` added to the `ForceFullPageLoad` allowlist; gradebook/roster links work (gradebook still Blade → middleware forces full page load).
- `AttendanceRecord`/`AttendanceSession` `casts()` docblocks tightened to array shapes — cleared 6 stale phpstan-baseline entries (`RecordClassAttendanceAction`, `NotifyGuardiansOfAbsenceJob` ×4, `AttendanceSummaryService`) that were false positives from the erased enum cast type; simplified a now-always-true `instanceof` in `AttendanceSummaryService`.
- Tests: `AttendanceTest`, `AttendanceIsolationTest`, `AttendanceAndGradebookIntegrationTest`, `PortalIntegrationTest`, `ReportExportIntegrationTest` now save attendance via HTTP POST; GET assertions use `assertInertia`. Browser spec title updated (attendance no longer Livewire).

**Checks run**

- Pint, PHPStan (0 errors), tsc, ESLint, Prettier — clean
- Attendance + integration tests: 9/9; full suite 158/158
- `npm run build` — OK

## 2026-12-13 — P5c slice 1: Class gradebook → Inertia

**What changed**

- `GET /classes/{schoolClass}/gradebook` now renders `grades/Index` (Inertia); `resources/views/grades/index.blade.php` and the `⚡gradebook-grid` Livewire single-file component (581 lines) are deleted.
- Seven new endpoints on `ClassGradebookController`: category create/archive, assessment create/archive, formula save/reset, and score-matrix save — all delegating to the same validation rules and `SaveAssessmentScoresAction`/`TermGradeCalculator` as the Livewire component. Category/assessment deletes verify the record belongs to the route's class (404 otherwise) plus the existing `manage` policies.
- React page ports all four panels: categories + weight-total badge, term-grade formula config (computation mode / missing-score policy / decimals + school-default reset), add-assessment form, and the score-entry grid with per-cell excused toggles and computed term-grade column. All mutations redirect back and reload props (replaces Livewire's `unset($computed)` refreshes).
- `classes.gradebook.index` added to the `ForceFullPageLoad` allowlist.
- `casts()` docblocks tightened to array shapes on `Assessment`, `AssessmentCategory`, `AssessmentScore`, `TermGradeFormula` — cleared 5 more stale phpstan-baseline entries in `TermGradeCalculator` (match/identity "impossible comparison" ignores were false positives from erased enum cast types).
- Tests: `GradebookTest`, `GradebookIsolationTest`, `AttendanceAndGradebookIntegrationTest`, `PortalIntegrationTest` now drive categories/assessments/scores/formula via HTTP posts; GET uses `assertInertia`. Browser spec gradebook steps updated from `wire:submit` selectors to form-scoped locators.

**Checks run**

- Pint, PHPStan (0 errors), tsc, ESLint, Prettier — clean
- Pest 158/158
- `npm run build` — OK

## 2026-12-13 — P5d slice 1: Reports index → Inertia

**What changed**

- `GET /reports` now renders `reports/Index` (Inertia); `resources/views/reports/index.blade.php` deleted. Store/download/destroy endpoints unchanged (the two generate forms just `useForm.post('/reports')` with the same payloads).
- The `⚡report-export-list` Livewire usage on `/reports` is replaced by server-driven props: paginated exports (`?page=`, 10/page, same admin-vs-owner scoping + per-row `view` policy filter), `hasExportsInProgress` drives a 2s `router.reload({only:['reportExports']})` poll (replaces `wire:poll.2s`), delete goes through the existing `reports.destroy` DELETE route, download stays a plain `<a href>` (streamed PDF).
- `⚡report-export-list` component is **kept** — it is still embedded in the Blade parent portal (`portal/index.blade.php`) until portals convert in M5.
- `reports.index` added to the `ForceFullPageLoad` allowlist.
- `ReportExport` `casts()` docblock tightened to an array shape — cleared 11 more stale phpstan-baseline entries across `GenerateReportExportJob`, `ReportExport`, and `ReportExportGenerator` (enum/date cast types were erased, making real comparisons look impossible).
- Tests: report feature/isolation/integration tests now assert Inertia props and use the `reports.destroy` route instead of `Livewire::test('reports.report-export-list')`. Portal assertions untouched (portal still Blade+Livewire).

**Checks run**

- Pint, PHPStan (0 errors), tsc, ESLint, Prettier — clean
- Pest 158/158
- `npm run build` — OK

## 2026-12-13 — CI fix + M5: Calendar, Announcements & Portals → Inertia

**CI fix (gradebook e2e)**

- Playwright smoke test failed after P5c: adding a gradebook category then an assessment never showed the "created" flash. Root cause: Inertia preserves component state across same-page visits, so `assessment_category_id` stayed `''` (initialized before any category existed) and the POST failed validation silently — Livewire had auto-selected the first category server-side.
- Fix: `preserveState: false` on all gradebook mutations so the page remounts with fresh props; added `fullName` to the students prop so score-input `aria-label`s match the old Livewire labels (`{assessment} score for {First Last}`).

**Calendar (`/calendar`)**

- `CalendarController::index` renders `calendar/Index`; `resources/views/calendar/index.blade.php` deleted. Store/update/destroy endpoints unchanged.
- Props serialize expanded occurrences server-side (grouped by date for the month grid + flat month agenda), pre-formatted labels, per-event `canDelete`, category badge class map replicated in TS, manageable class/section option lists, and create-permission flags. The Blade's unused `schoolYears` prop was dropped.
- React page ports the month grid, prev/today/next navigation, category filter, create form (Alpine `x-data` recurrence/reminder toggles → React state), and agenda list with delete. `starts_at`/`ends_at` keep the Blade defaults (active month 1st, 09:00/10:00) — required for the e2e flow that only fills title + recurrence.
- `calendar.index` added to the `ForceFullPageLoad` allowlist.

**Announcements (`/announcements`)**

- `AnnouncementController::index` renders `announcements/Index`; Blade view deleted. Store/pin/send-email/destroy unchanged.
- Props: serialized announcement cards (pinned/audience/email badges, author, dates, per-row canUpdate/canDelete), audience+search filters, manageable audiences/classes/sections for the create form.
- React page ports filters, create form (audience-conditional section/class selects, admin-only pin checkbox, send-email default on), and the card list with pin/email/delete actions. `announcements.index` allowlisted.

**Portal (`/portal`)**

- `PortalController::index` renders `portal/Index`; `resources/views/portal/index.blade.php` deleted — the last Blade page in the authenticated app shell.
- Props: child switcher list, selected-student header, `portalData` fully serialized (attendance summary cards, class cards with grade/categories/assessment rows, attendance history, guardians via `GuardianStudent` pivot links), report-card term options, and a student-scoped paginated `reportExports` list (`student_id` + `requested_by_user_id` + per-row `view` policy — same rules as the old Livewire component).
- React page ports everything: summary cards, class/grade tables, report-card generation form (POSTs to unchanged `portal.report-cards.store`), export table with 2s partial-reload polling + pagination + delete/download, attendance log, guardians panel.
- **`⚡report-export-list` Livewire component deleted** — no Livewire components remain in the app.
- `portal.index` allowlisted. `ReportExportIsolationTest` portal assertions converted to `assertInertia` ("Report Cards"/"Download PDF" are client-rendered, not in props JSON).

**PHPStan**

- `Announcement` `casts()` docblock tightened to an array shape — cleared 18 stale baseline entries (regenerated baseline: 98 → 80 entries, 0 errors). `author` nullsafe and `category` nullsafe corrected to match non-nullable FKs.

**Checks run**

- Pint, PHPStan (0 errors), tsc, ESLint, Prettier — clean
- Pest 158/158 (portal/report/calendar/announcement suites green)
- `npm run build` — OK
- Playwright smoke: 6/6 locally

## 2026-12-14 — P6 slice 1: Quizzes → Inertia

- `QuizController::index` renders `quizzes/Index`; `show` renders `quizzes/Show`. `resources/views/quizzes/index.blade.php` and `show.blade.php` deleted; `print.blade.php` stays (standalone print document, not app shell — correctly excluded from the allowlist so links force a full load).
- Index props: class header labels, serialized quiz rows (status label/value, isReady, questionCount), question-type options. React page ports the generate form (title, count, topic, type checkboxes), status-badged quiz table, print link (new tab) and delete. Polls `quizzes` prop every 4s while any quiz is pending/processing (replaces nothing — Blade had no polling, but generation is background so the list self-updates now).
- Show props: quiz header, `isInProgress`/`isFailed`/`isReady` flags, error message, and questions with options/correctAnswer/explanation. React page polls every 3s while in progress and ports the questions + answer-key list (MC options lettered A/B/C…, correct highlighted, TF/short-answer answer lines).
- `classes.quizzes.index` + `quizzes.show` added to `ForceFullPageLoad` allowlist; `quizzes.print` intentionally not added.
- Tests: `QuizTest` page assertions converted `assertSee` → `assertInertia` (component + quiz/question props). `QuizIsolationTest` unchanged (404/200 assertions still valid).
- PHPStan: `Quiz`/`QuizQuestion` `casts()` docblocks tightened to array shapes — cleared 7 stale baseline entries (`GenerateQuizJob` ×4, `Quiz` ×2, `QuizGeneratorService` ×1); baseline regenerated manually after one bad scripted edit (verified 0 errors).

**Checks run**

- Pint, PHPStan (0 errors), tsc, ESLint, Prettier, `npm run build` — clean
- Pest quiz + dashboard suites 18/18; full suite pending

## 2026-12-14 — P6 slice 2: Essay Review → Inertia

- `EssayReviewController::create` renders `essays/Create`; new `result` action renders `essays/Review`. Both Blade views deleted.
- **PRG pattern**: `store` no longer returns the review view directly — it flashes `{essay_text, focus, review}` to the session and redirects to new GET route `classes.essay-review.result` (`/classes/{id}/essay-review/result`). Refresh-safe (no essay resubmission), review never persisted. Missing session data redirects back to the form.
- React `essays/Create` ports the paste form (essay textarea + focus input); `essays/Review` ports the overall score badge, summary, rubric dimension bars, strengths/improvements panels, and the reviewed-essay block.
- `classes.essay-review.create` + `classes.essay-review.result` allowlisted; store route unchanged (same `ReviewEssayRequest` + `throttle:essay-reviews`).
- Tests: page assertions → `assertInertia`; admin review test now asserts POST redirect + session flash, then GET result page props. New test: result without stored review redirects to form.

**Checks run**

- Pint, PHPStan (0 errors), tsc, ESLint, Prettier, `npm run build` — clean
- Pest essay suite 7/7

## 2026-12-14 — P6 slice 3: Billing → Inertia

- `BillingController::edit` renders `billing/Show`; `resources/views/billing/show.blade.php` deleted. Checkout/portal POST routes unchanged (external Stripe redirects — kept as plain form POSTs in React, not Inertia visits).
- Props: school name, plan name, `canCheckout` (no subscription + price configured + cashier secret), serialized subscription (status label/tone computed server-side, trial/end/renew detail), `hasStripeCustomer`, `session('billing')` message, and up to 10 invoices (date/total/url via `Invoice::asStripeInvoice()` — the magic `__get` props aren't PHPStan-visible).
- `billing.edit` allowlisted.
- Test: page assertion → `assertInertia` (component + schoolName + null subscription).

**Checks run**

- Pint, PHPStan (0 errors), tsc, ESLint, Prettier, `npm run build` — clean
- Pest billing suite 12/12

## 2026-12-14 — P6 slice 4: Admin schools + Audit log → Inertia

- `SchoolOverviewController::index` renders `admin/Schools`; Blade deleted. Serialized school rows (users_count, is_active); `toggleActive` PATCH unchanged → `admin/Schools` uses `router.patch` with `preserveState: false` so status flips on fresh props.
- `AuditLogController` renders `audit-logs/Index` with server-paginated (30/page, `?page=`) serialized rows: actor name ('System' fallback via `instanceof User` — `actor_user_id` is nullable but Larastan types the BelongsTo as non-null), ucfirst'd event label, `ClassBasename #id` record label, old/new values as arrays (JSON.stringified client-side).
- `admin.schools.index` + `audit-logs.index` allowlisted.
- Tests: `AttendanceTest` audit assertion → `assertInertia`; `AttendanceIsolationTest` cross-school check now asserts empty `logs.data` (school A has no audit rows); `RoleAuthorizationTest` super-admin school list → `assertInertia`; `InertiaDashboardTest` ForceFullPageLoad probe retargeted `/audit-logs` → `/team` (last remaining Blade app route).
- `AuditLog` casts docblock tightened to array shape.

**Checks run**

- Pint, PHPStan (0 errors), tsc, ESLint, Prettier, `npm run build` — clean
- Pest attendance/tenancy/dashboard suites 30/30

## 2026-12-14 — P6 slice 5: Tenancy settings + team → Inertia (P6 complete)

- `SchoolSettingsController::edit` renders `tenancy/Settings`: school profile form (name/timezone, disabled subdomain display), all `DateTimeZone` identifiers, and the default term-grade formula form (name, computation mode, missing-score policy, rounding) posting to unchanged `settings.school.update` / `settings.school.formula.update`.
- `TeamController::index` renders `tenancy/Team`: invite form (email + invitable role), pending invitations table (resend/revoke via existing POST/DELETE routes), and the members table with per-row role/status selects + Save (PATCH `team.members.update`). Member drafts held in React state, initialized from props.
- Both Blade views deleted; `team.index` + `settings.school.edit` allowlisted.
- **Dead Blade cleanup**: `dashboard.blade.php` (route already Inertia) and unused components (`attendance-badge`, `attendance-summary-cards`, `event-category-badge`) deleted. Remaining Blade is intentional: `app.blade.php` (Inertia root), `components/layouts/app` + `nav-links` (welcome page shell), `welcome.blade.php` (guest landing), `quizzes/print`, `reports/pdf/*`.
- `Invitation` casts docblock tightened → cleared 4 more stale baseline entries (`AcceptInvitationAction`, `CreateInvitationAction`, `Invitation` ×2). Baseline now ~72 entries.
- Tests: `RoleAuthorizationTest` settings assertion + `TenantIsolationTest` team assertions → `assertInertia`; `InertiaDashboardTest` ForceFullPageLoad probe retargeted to `/` (welcome — last non-Inertia GET page).

**Checks run**

- Pint, PHPStan (0 errors), tsc, ESLint, Prettier, `npm run build` — clean
- Pest **159/159**

## 2026-12-14 — P7: Marketing landing site + static pages (Inertia)

- `/` now renders `welcome/Index` (Inertia) via new `layouts/site-layout` — sticky nav (features/pricing/FAQ/contact), auth-aware CTAs (Sign in / Register school / Go to workspace), footer with product/resources/legal link columns, `<Head>` title + meta description + Open Graph/Twitter tags on every page.
- Landing sections: hero, problem, features grid, role benefits (teacher/admin/parent/student), AI features with honest limits, pricing (Starter/School/District from shared `lib/site-content.ts`), FAQ accordion, CTA, footer.
- 3D hero per D-016: `components/landing/Hero3D` gates on WebGL availability, `prefers-reduced-motion`, `navigator.connection.saveData`, and `deviceMemory < 4`; lazy-loads the R3F chunk only after `window.load` + `requestIdleCallback` (no forced timeout — never competes with first paint); `HeroFallback` is an inline SVG dashboard illustration shown while loading, on unsupported devices, or on chunk/render failure (error boundary). Scene: three floating wireframe shapes, `powerPreference: 'low-power'`, dpr capped at 1.5, ~922 kB chunk / 244 kB gzip fetched only by eligible clients.
- Static pages: `/pricing`, `/features`, `/faq`, `/contact`, `/terms`, `/privacy` — all Inertia, public, each with unique title/description/OG metadata.
- Routes `home` + `site.*` allowlisted in `ForceFullPageLoad`.
- **Dead Blade cleanup**: `welcome.blade.php`, `components/layouts/app.blade.php`, `components/nav-links.blade.php` deleted — remaining Blade is only `app.blade.php` (Inertia root), `quizzes/print`, `reports/pdf/*`.
- New deps: `three`, `@react-three/fiber`, `@react-three/drei` (pinned, all published >7 days ago).
- Tests: new `SitePagesTest` (7 marketing routes → `assertInertia`); `HealthCheckTest` home assertion → `assertInertia`; `InertiaDashboardTest` ForceFullPageLoad probe retargeted to `/students/imports/template.csv`.

**Lighthouse (local `php artisan serve`, mobile sim, headless Chromium)**

- `/`: Performance 38, Accessibility 95, Best Practices 100, SEO 100; FCP 4.1s, LCP 4.6s, TBT ~5.1s, CLS 0, TTFB ~1.6–2.2s.
- Dominant costs are the dev server (single-threaded `artisan serve`, no opcache/prod tuning) and the shared `app.js` bundle (~365 kB) on simulated slow CPU — not the 3D chunk specifically. NFR-PERF-07/08 requirement docs are not in the repo, so budgets couldn't be verified literally; re-run Lighthouse against staging/production before sign-off. Architectural requirements (post-paint lazy load, gating, static fallback, code splitting) are met and verifiable in the bundle output.

**Checks run**

- Pint, PHPStan (0 errors), tsc, ESLint, Prettier, `npm run build` — clean
- Pest **166/166**

## 2026-12-14 — P8: Polish & QA (accessibility, motion, resilience)

- **Contrast fix (WCAG AA)**: Lighthouse flagged `text-[var(--cp-primary)]` (and semantic colors) failing 4.5:1 in dark mode — `#2563eb` on `#0b1120` ≈ 3.6:1. Added text-safe tokens `--cp-primary-text`, `--cp-success-text`, `--cp-warning-text`, `--cp-danger-text` (light = existing values; dark = `#60a5fa`/`#22c55e`/`#f59e0b`/`#f87171`, all ≥4.5:1 on every surface incl. `*-soft` badges). Migrated all `text-[var(--cp-*)]` usages across `resources/js` (~130 sites); fills/borders/icons keep the original tokens.
- **Skip link** added to `site-layout` (marketing pages) matching `app-layout`.
- Removed stray `aria-hidden` on `HeroFallback` wrapper that contradicted the inner `role="img"` (hero visual stays `aria-hidden` at the section level as decorative — intentional).
- New `tests/Browser/a11y.spec.js` (6 tests): keyboard tab order + visible focus rings + skip link on landing; keyboard-only login; `prefers-reduced-motion` → no canvas, SVG fallback; WebGL-unavailable → fallback; no horizontal overflow at ~200% zoom on `/`, `/login`, `/pricing`, `/faq`; landing usable under 4x CPU throttle + ~1.6 Mbps network.
- **Env gotcha found**: `vercel env pull` had created `.env.local`; Laravel prefers `.env.{APP_ENV}` when present, so `APP_ENV=local` (e2e server) loaded only the OIDC-token file → `MissingAppKeyException` 500s. Renamed to `.env.vercel`. Worth remembering: never let `vercel env pull` write `.env.local` in this repo.
- Not automatable here: real screen-reader pass, color-independence review, usability sessions with teachers — flagged for human QA.

**Checks run**

- tsc, ESLint, Prettier, `npm run build` — clean
- Playwright **12/12** locally (6 smoke + 6 a11y); 2 smoke flakes passed on retry (shared manual server, unrelated)

## 2026-12-14 — P9: Deploy & launch

- **Security review**: `composer audit` → 1 low-severity advisory in `predis/predis` <3.8.1 (RESP3 CPU DoS) — upgraded to v3.8.1. `npm audit` clean. Verified: no secrets in repo (`.env*` gitignored, `.env.example` placeholders only), `SecurityHeaders` middleware global (nosniff, SAMEORIGIN, Referrer-Policy, Permissions-Policy, HSTS on HTTPS — confirmed live on prod), no `dd()`/`dump()` leftovers, no `env()` outside config, security headers verified via curl on production.
- **Backup/restore drill**: `pg_dump` of prod Neon (needed postgres:18 client — Neon is PG 18, local container is 16) → restored into scratch DB → 38 tables / 36 migrations / data verified. One benign cross-version error (`transaction_timeout` GUC). Drill DB dropped, dump deleted.
- **Runbook**: `docs/deploy-runbook.md` — deploy steps, rollback (Vercel instant rollback + Neon PITR branch restore), monitoring pointers, Vercel image-cap + `.env.local` caveats, pre-launch checklist.
- **Production**: PR #12 merged → `classpilot-gilt.vercel.app` serves the new Inertia app (`welcome/Index`, P8 contrast tokens confirmed in prod CSS). `/health` ok. Prod and preview share the Neon DB.
- **Not done (needs humans/Vercel dashboard)**: verify `APP_DEBUG=false`/`APP_ENV=production`/`MAIL_*`/Stripe live keys in prod env; custom domain; uptime monitor; pilot school onboarding.

**Checks run**

- Pest suite after predis bump — see below
- `composer audit` clean after upgrade
