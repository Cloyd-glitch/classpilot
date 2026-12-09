# UI Rebuild Plan: ClassPilot

Version 0.1 · 2026-12-10 · Status: Part 0 done, Part 1 next

This plan covers rebuilding the user interface on **Inertia + React + TypeScript** inside Laravel, with a polished look (sidebar, navigation, footer, dashboards) and a landing page with 3D effects. It extends the "UI rebuild parts" table in `project-overview.md` and follows decisions D-015 to D-017 in `decisions.md`.

## 1. Goal

A beautiful, fast, accessible interface for teachers, admins, students, and parents:

- Role-based dashboards with a stats strip and card sections, with a structure inspired by the roadmap.sh dashboard.
- Proper navigation: sidebar, topbar, breadcrumbs, command palette, footer.
- A public landing page with 3D effects, pricing, FAQ, and legal pages.
- A core app that stays light and quick on low-end devices.

Reference note: only the text structure of the roadmap.sh dashboard was available (stats strip, card sections for roadmaps, a getting-started banner, and a footer with link columns). Colors, fonts, spacing, and motion must come from screenshots or direct observation in Part 1.

## 2. What stays and what is replaced

| Stays (backend and docs)                          | Replaced (UI layer)                     |
| ------------------------------------------------- | --------------------------------------- |
| Database design, migrations, factories            | Livewire views and components           |
| Tenant scope and isolation tests                  | Alpine.js interactions tied to Livewire |
| Policies, roles, permissions                      | Server-rendered form pages              |
| `GradeCalculator`, imports, queues, notifications |                                         |
| Stripe billing, audit log                         |                                         |
| Requirements, security rules, test strategy       |                                         |

Very little code existed when this plan was made, so the switch costs little now.

## 3. Architecture decision

| Option                                             | Description                                                                               | Verdict                                                                                 |
| -------------------------------------------------- | ----------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------- |
| **A. Inertia + React + TypeScript inside Laravel** | One repo, one deploy. Laravel sessions, policies, and tenancy unchanged. No separate API. | **Chosen (D-015)**                                                                      |
| B. Next.js + Laravel JSON API                      | Separate frontend and API. Best SEO and ecosystem.                                        | Rejected for now: two deployments, API versioning, cross-subdomain cookie and CORS work |
| C. Hybrid (Next.js marketing site + Inertia app)   | Marketing site on the main domain, app on a subdomain.                                    | Revisit only if landing-page SEO or 3D needs outgrow option A                           |

Start from Laravel's official React starter kit (Inertia, TypeScript, Tailwind, shadcn/ui). Check the current Laravel docs for exact setup.

**3D rule (D-016):** three.js through React Three Fiber and drei, on the public landing page only. Lazy-loaded after first paint, only when WebGL is available and reduced motion is off. Otherwise show a static hero with the same message. No 3D inside the app.

## 4. Tools by page type

| Page type                   | Tools                                                                                                                   |
| --------------------------- | ----------------------------------------------------------------------------------------------------------------------- |
| Landing page with 3D        | three.js, React Three Fiber, drei; Motion (Framer Motion) for scroll and entrance effects; optional Spline export       |
| Navigation, sidebar, topbar | shadcn/ui sidebar and navigation components, Lucide icons, breadcrumbs, command palette (cmdk), user menu, theme toggle |
| Footer                      | Tailwind component with link columns (product, resources, legal, contact)                                               |
| Auth forms                  | React Hook Form or Inertia forms, Zod, shadcn form components, inline Laravel validation errors                         |
| Dashboards                  | Card grid, Recharts, skeleton loaders, onboarding checklist                                                             |
| Tables and lists            | TanStack Table, URL-based filters, dense mode                                                                           |
| Grade grid and attendance   | Custom keyboard-navigable grid, optimistic updates, autosave indicators                                                 |
| Calendar and schedules      | FullCalendar or a custom week and month view, date-fns (decide at M4)                                                   |
| Notifications and feedback  | Sonner toasts, alerts, modals, confirmation dialogs                                                                     |
| Quiz editor                 | dnd-kit for drag-and-drop reordering                                                                                    |
| Reports and PDFs            | Server-generated PDFs with a preview page                                                                               |
| Error and empty states      | Designed 403, 404, 419, 500 pages; an empty state for every list                                                        |
| Design and QA               | Figma, optional Storybook, Vitest, Playwright, axe                                                                      |

Full library list: `software-and-apis.md` section 3.

## 5. Teacher dashboard layout

| Area                         | Content                                                                               |
| ---------------------------- | ------------------------------------------------------------------------------------- |
| Stats strip                  | Today's classes, attendance still to take, ungraded assessments, unread announcements |
| Card row: classes            | My classes, with a shortcut to attendance and the gradebook                           |
| Card row: AI and assessments | Recent quizzes, a "create quiz" action                                                |
| Card row: calendar           | Upcoming meetings and schedule changes                                                |
| Card row: communication      | Latest announcements                                                                  |
| Setup checklist              | For new schools: school year, sections, import students, invite teachers              |
| Suggested next action        | For example "Take attendance for 10-A"                                                |

Admin, student, and parent dashboards reuse the same components with role-specific content.

## 6. Page inventory

| Area                | Pages                                                                                                       |
| ------------------- | ----------------------------------------------------------------------------------------------------------- |
| Public              | Landing (3D hero), features, pricing, FAQ, contact, terms, privacy                                          |
| Auth                | Register school, login, forgot and reset password, accept invitation, email verification, two-factor        |
| App shell           | Sidebar by role, topbar, breadcrumbs, command palette, notifications, user menu, theme toggle, footer       |
| Admin               | Users and invitations, school settings, school years and terms, sections, subjects, classes, student import |
| Teacher             | Dashboard, class list, attendance, gradebook, assessments, quizzes, essay review                            |
| Shared              | Students, calendar and meetings, announcements, reports, audit log                                          |
| Portals             | Student and parent views of grades, attendance, schedule, announcements                                     |
| Account and billing | Profile, billing and plans, usage                                                                           |
| System              | 403, 404, 419, 500, maintenance, empty and loading states                                                   |

## 7. The parts

### P0: Decide and update the docs. **Done**

- [x] Choose architecture option A (D-015), 3D scope (D-016), front-end foundation (D-017).
- [x] Update requirements, architecture, standards, testing, and security docs.
- [x] Write the agent prompt (`agent-prompt-rebuild.md`).

### P1: Design foundation (your job, before or alongside P2)

- [ ] Collect 5 to 10 reference screenshots (dashboards, sidebars, landing pages) and note what you like about each.
- [ ] Write a one-page style direction: mood, color family, type, density, motion.
- [ ] Define design tokens: colors (light and dark), typography scale, spacing, radius, elevation.
- [ ] Check palette contrast for WCAG 2.2 AA.
- [ ] Build a Figma component set: button, input, select, table, card, badge, modal, toast, tabs, sidebar, topbar, footer.
- [ ] Design key screens: login, dashboard, attendance, gradebook, landing page, one portal screen.
- [ ] Sketch the 3D hero idea and its static fallback.

**Done when:** tokens, components, and the six key screens exist and you have reviewed them on a phone-sized frame.

### P2: Scaffold (milestone M0)

- [ ] Create a fresh Laravel project with the React starter kit; keep TypeScript strict.
- [ ] Confirm `php`, `composer`, `node`, and `npm` run in the VS Code terminal.
- [ ] Decide the database (D-004), configure `.env` and `.env.example`.
- [ ] Set up Pint, Larastan, ESLint, Prettier, Pest, Vitest, and Playwright.
- [ ] Set up GitHub Actions CI (see `testing-strategy.md` section 9).
- [ ] Re-attach the existing backend code; remove Livewire packages and leftovers.
- [ ] Deploy an empty app to staging.

**Done when:** CI is green, the empty app is live on staging, and a "hello" Inertia page renders.

### P3: App shell (with M1)

- [ ] Layouts: app shell, auth, portal, marketing.
- [ ] Sidebar by role (collapsible on desktop, drawer on mobile), topbar, breadcrumbs, footer.
- [ ] Command palette, notifications list, user menu, theme toggle that remembers the choice.
- [ ] Dashboards with placeholder data and the stats strip and card sections.
- [ ] Error pages (403, 404, 419, 500), maintenance page, empty and loading states.
- [ ] Component tests and a keyboard-only walkthrough.

**Done when:** every role sees a correct shell, navigation works by keyboard and touch, and both themes pass the contrast check. Requirements: FR-UI-01 to FR-UI-09.

### P4: Auth and tenancy screens (milestone M1)

- [ ] Register school, login, forgot and reset password, accept invitation, email verification.
- [ ] Onboarding checklist for new schools.
- [ ] Two-factor screens for admins (can follow in M10).
- [ ] Tenant isolation and permission-matrix tests running against the new pages, including props tests.

**Done when:** a school can sign up, invite a teacher, and the isolation suite passes.

### P5: Core screens (milestones M2 to M6)

- [ ] **M2:** school years, terms, sections, subjects, classes, enrollment, student list and profile, CSV import wizard with preview and error report.
- [ ] **M3:** attendance screen (large tap targets, "mark all present", saved state), gradebook grid (keyboard navigation, sticky headers, inline validation, computed grades), audit views.
- [ ] **M4:** calendar views, recurring meetings, announcements with audiences, notification settings.
- [ ] **M5:** student and parent portals, child switcher, grade publishing.
- [ ] **M6:** report pages, report card preview and download.

**Done when:** a pilot teacher can run a full day (attendance, grades, announcement) without help. Test with 2 or 3 real teachers after M3.

### P6: Billing, quiz, and essay review screens (milestones M7 to M9)

- [ ] Plans and billing page, usage meter, grace-period banners.
- [ ] Quiz generator form, draft state, question editor with drag-and-drop, approve-and-export flow.
- [ ] Essay review: matches list and signals with the visible disclaimer, no verdict wording, no automatic actions.

**Done when:** the review gates (teacher approval, disclaimer) are enforced by tests.

### P7: Landing site with 3D (can start after P3)

- [ ] Sections: hero, problem, features, role benefits, AI features with honest limits, pricing, FAQ, call to action, footer.
- [ ] 3D hero with React Three Fiber: lazy-loaded, simple geometry, compressed assets.
- [ ] Static fallback for no WebGL, reduced motion, data saver, or load failure.
- [ ] Pages: pricing, features, FAQ, contact, terms, privacy.
- [ ] Metadata for search and social previews.
- [ ] Performance checks against NFR-PERF-07 and NFR-PERF-08 with Lighthouse.

**Done when:** the page looks complete with and without 3D, and the performance budget is met on a throttled mobile profile. Requirements: FR-WEB-01 to FR-WEB-07.

### P8: Polish and QA (before M10)

- [ ] Accessibility pass: keyboard only, screen reader, zoom to 200%, color independence.
- [ ] Motion tuning and reduced-motion check.
- [ ] Low-end device and slow-network testing.
- [ ] End-to-end tests for critical flows in Playwright.
- [ ] Usability sessions with teachers; fix the top problems.

### P9: Deploy and launch (milestone M10)

- [ ] Security review, backup and restore drill, monitoring and alerts.
- [ ] Production deploy with rollback plan.
- [ ] Pilot with one real school.

## 8. Risks

| Risk                                                     | Mitigation                                                                             |
| -------------------------------------------------------- | -------------------------------------------------------------------------------------- |
| Scope grows with design ambition                         | One Part at a time; core app stays minimal; landing page expressiveness is contained   |
| 3D hurts performance or accessibility                    | Lazy load, static fallback, reduced-motion support, separate budget, Lighthouse checks |
| Page props leak data hidden by the UI                    | Resources or data objects, props tests, review checklist                               |
| Learning curve of TypeScript and React alongside tenancy | Strict types, small steps, ask the agent to explain non-obvious code                   |
| Design takes longer than coding                          | Start P1 early; use placeholder tokens in P2 and P3                                    |
| AI agent drifts or adds libraries                        | Plan-first workflow, approval between Parts, library list in `software-and-apis.md`    |
| Extra dependencies and Node tooling                      | Lock files, audits in CI, review updates                                               |

## 9. Open items

- Database engine (D-004): needed before the first migration.
- Visual references and Figma output (P1).
- Calendar library and PDF generation approach (decide at M4 and M6).
- Hosting platform (D-011).
- Whether the marketing site stays inside the app or moves to a separate project later (option C).

## 10. Working order

1. P1 design work and P2 scaffold can run side by side, using placeholder tokens first.
2. P3 and P4 together complete milestone M1.
3. P5 follows milestones M2 to M6; test with real teachers after M3.
4. P7 (landing) can start any time after P3, and is a good break from backend-heavy work.
5. P6, P8, and P9 close out M7 to M10.

Start each Part with the prompt in `agent-prompt-rebuild.md`: "Plan Part N. List files, commands, and checks. Wait for my go."
