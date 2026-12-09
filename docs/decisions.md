# Decision Records: ClassPilot

Version 0.2 (Draft) · 2026-12-10

A short record of each significant choice: what was decided, why, and what it costs. When a decision changes, do not delete it. Mark it **Superseded** and add a new record that links to it.

**Status values:** Accepted (in use), Proposed (planned, can still change), Open (undecided), Superseded.

## Index

| ID    | Decision                                                | Status                              |
| ----- | ------------------------------------------------------- | ----------------------------------- |
| D-001 | Shared-database multi-tenancy with `school_id`          | Accepted                            |
| D-002 | Laravel, Livewire, and Tailwind stack                   | Superseded by D-015                 |
| D-003 | Essay review is a review aid, not a verdict             | Accepted                            |
| D-004 | Database engine: PostgreSQL                             | Accepted                            |
| D-005 | Teacher must review AI-generated quizzes                | Accepted                            |
| D-006 | No student-identifying data sent to AI services         | Accepted                            |
| D-007 | UI direction: minimalist core, friendlier portals       | Accepted                            |
| D-008 | Build one milestone at a time (M0 to M10)               | Accepted                            |
| D-009 | Billing is per school through Stripe                    | Proposed                            |
| D-010 | Plagiarism-check provider                               | **Open**                            |
| D-011 | Hosting platform                                        | **Open**                            |
| D-012 | Modular monolith architecture                           | Proposed                            |
| D-013 | Grade rules are configurable, calculated by one service | Proposed                            |
| D-014 | Project name                                            | **Open** (working title ClassPilot) |
| D-015 | UI layer: Inertia, React, and TypeScript inside Laravel | Accepted                            |
| D-016 | 3D effects only on the public landing page              | Accepted                            |
| D-017 | Front-end component and tooling foundation              | Proposed                            |

---

## D-001: Shared-database multi-tenancy with `school_id`

**Status:** Accepted · **Date:** 2026-12-10

**Context:** The product serves many schools, each of which must see only its own data. Options are a shared schema with a school identifier, a schema per school, or a database per school.

**Decision:** One database and one schema; every tenant-owned table has `school_id`. Isolation is enforced by a global query scope, policies, constraints, optional row-level security, and an automated isolation test suite.

**Consequences:**

- Simple to build, migrate, back up, and operate for a solo developer.
- A single missing filter could leak data, so the isolation tests and code review checklist are mandatory.
- Per-tenant isolation can be offered later only for very large customers.

**Related:** `system-architecture.md` section 3, `testing-strategy.md` section 4.

---

## D-002: Laravel, Livewire, and Tailwind stack

**Status:** Superseded by D-015 (Laravel, Tailwind, Pest, Pint, and Larastan remain; the Livewire UI layer is replaced) · **Date:** 2026-12-10

**Context:** The project needs auth, policies, queues, scheduling, billing, mail, and PDF support, built by one developer who already works with Laravel under Laragon.

**Decision:** Use Laravel with Livewire, Alpine.js, and Tailwind CSS; Pest for tests; Laravel Pint and Larastan for quality.

**Consequences:**

- Many needed features are built in or have first-party packages.
- Highly interactive screens (the grade grid) need care in Livewire.
- **Superseded 2026-12-10:** the richer UI wanted for dashboards, grids, and the landing page moves to Inertia with React and TypeScript (D-015).
- Switching frameworks later would be expensive.

**Related:** `software-and-apis.md`, `development-standards.md`.

---

## D-003: Essay review is a review aid, not a verdict

**Status:** Accepted · **Date:** 2026-12-10

**Context:** AI-writing detectors are unreliable and can falsely accuse students, including non-native English writers. Plagiarism matching against sources is more verifiable.

**Decision:** Use a plagiarism-check provider that shows matched sources. Present AI-writing indicators only as signals with a visible disclaimer. Support process-based evidence (drafts, version history, follow-up questions). Never apply automatic penalties.

**Consequences:**

- Lower risk of harm and liability.
- Less "magic" than a single score, but more defensible with students and parents.

**Related:** `functional-requirements.md` FR-ESS-03 and FR-ESS-06, `security-and-privacy.md` section 7.

---

## D-004: Database engine: PostgreSQL

**Status:** Accepted · **Date:** 2026-12-12 (resolved by implementation)

**Context:** Laragon ships with MySQL, which is quick to start with locally. PostgreSQL supports row-level security and some stronger data features, and was assumed in the early planning prompt.

**Options:**

1. **PostgreSQL:** row-level security as a second isolation layer; strong features; needs a separate local install under Laragon.
2. **MySQL:** works out of the box locally; no row-level security, so isolation relies on application scoping and tests.

**Decision:** PostgreSQL 16. The application was already implemented, tested, and deployed against PostgreSQL (local Laragon/Docker, CI services, and the production Dockerfile), so the choice was made by implementation before this record was formalized.

**Consequences:**

- Row-level security remains available as an optional second isolation layer (D-001).
- `system-architecture.md` section 3 and all migrations assume PostgreSQL.
- Dev environment uses the Docker Compose Postgres service; CI uses `postgres:16-alpine`.

---

## D-005: Teacher must review AI-generated quizzes

**Status:** Accepted · **Date:** 2026-12-10

**Context:** Generated questions can contain wrong answers or inappropriate content.

**Decision:** A generated quiz is stored as a draft and cannot be exported as final until a teacher edits and approves it.

**Consequences:** Slightly slower workflow, but safer and more trustworthy.

**Related:** FR-QZ-03, `execution-paths.md` EP-08.

---

## D-006: No student-identifying data sent to AI services

**Status:** Accepted · **Date:** 2026-12-10

**Context:** Student data is sensitive and includes minors.

**Decision:** Quiz prompts contain lesson text only. Automated tests assert that built payloads include no names, IDs, or grades. Essay text goes only to providers approved after a privacy review.

**Consequences:** Some personalization features (for example "quiz for a specific student") are out of scope.

**Related:** `security-and-privacy.md` section 7, FR-QZ-08.

---

## D-007: UI direction: minimalist core, friendlier portals

**Status:** Accepted · **Date:** 2026-12-10

**Context:** Teachers do repetitive daily tasks, often on modest devices and slow connections. Students and parents benefit from a friendlier tone.

**Decision:**

- Core app: minimalist, data-dense, bento-style dashboards, accessible light and dark themes.
- Portals: same components with a warmer, softer layer (light claymorphism touches).
- Marketing site: more expressive.
- Avoid heavy 3D, kinetic typography, neubrutalism, and heavy glass effects in the core app.

**Consequences:** A consistent token-based design system and fast screens; less visual spectacle.

**Related:** `development-standards.md` section 7; D-016 for the scope of 3D effects.

---

## D-008: Build one milestone at a time (M0 to M10)

**Status:** Accepted · **Date:** 2026-12-10

**Context:** The scope is large and AI coding agents drift when given too much at once.

**Decision:** Work milestone by milestone, plan before coding, review after each, and put M0 to M3 in front of real teachers before building further.

**Consequences:** Slower start, much lower risk of an unfinished sprawling app.

**Related:** `project-overview.md` section 10, `development-standards.md` section 1.

---

## D-009: Billing is per school through Stripe

**Status:** Proposed · **Date:** 2026-12-10

**Context:** The customer is the school, not an individual teacher.

**Decision (proposed):** Subscriptions attach to the school. Plans limit students, teachers, and AI generations. Trial period and a grace period on failed payment; data is never deleted for non-payment.

**To confirm:** Stripe availability and fees in the target market; alternative payment methods.

---

## D-010: Plagiarism-check provider

**Status:** **Open** · **Date raised:** 2026-12-10

**Context:** Building plagiarism detection from scratch is impractical.

**Options:** Evaluate providers on price per document, language support, API quality, data retention, and whether submitted text is used for training.

**Decision needed before:** M9.

---

## D-011: Hosting platform

**Status:** **Open** · **Date raised:** 2026-12-10

**Context:** Needs web app, queue workers, scheduler, database, Redis, and storage, within a small budget.

**Options:** A managed platform (for example Render or Fly.io) or a VPS with Docker. Compare cost, ease of deployment, backups, region, and support for workers and scheduled jobs.

**Decision needed before:** M0 (first staging deploy).

---

## D-012: Modular monolith architecture

**Status:** Proposed · **Date:** 2026-12-10

**Decision (proposed):** One Laravel application with clearly separated modules, one database, and queue workers. Do not use microservices.

**Consequences:** Fastest to build and operate; module boundaries must be kept disciplined.

**Related:** `system-architecture.md` section 1.

---

## D-013: Grade rules are configurable, calculated by one service

**Status:** Proposed · **Date:** 2026-12-10

**Context:** Schools weight, round, and drop scores differently.

**Decision (proposed):** Implement a single, framework-independent `GradeCalculator` service driven by configuration (category weights, rounding, drop-lowest, missing and excused handling, grading scale), with table-driven tests.

**To confirm:** The pilot school's real formulas.

---

## D-014: Project name

**Status:** **Open** · **Date raised:** 2026-12-10

**Context:** "ClassPilot" is a working title and the local folder name.

**Decision needed before:** Public launch (domain, branding, and legal checks for the name).

---

## D-015: UI layer: Inertia, React, and TypeScript inside Laravel

**Status:** Accepted · **Date:** 2026-12-10 · **Supersedes:** D-002 (UI layer only)

**Context:** The first plan used Livewire views rendered by the backend. The product now needs a richer, more polished interface: role-based dashboards, a keyboard-driven grade grid, a command palette, and a marketing landing page, with a look inspired by the roadmap.sh dashboard. Very little code had been written, so switching is cheap now.

**Options considered:**

- A. Inertia.js with React and TypeScript inside the Laravel app (one repo, one deploy, Laravel sessions, policies, and tenancy unchanged, no separate API).
- B. Next.js frontend with a Laravel JSON API (best SEO and ecosystem, but two deployments, API versioning, and cross-subdomain cookie and CORS work for tenants).
- C. Hybrid: Next.js marketing site on the main domain plus the Inertia app on a subdomain.

**Decision:** Option A, starting from Laravel's official React starter kit (Inertia, TypeScript, Tailwind, shadcn/ui; verify current docs). Next.js is not used now. Revisit option C only if marketing SEO or 3D needs outgrow the single app.

**Consequences:**

- Backend work (migrations, policies, tenant scope, grade calculator, queues, billing, tests) is unchanged.
- Adds a Node build step, TypeScript, and front-end tests to the workflow and CI.
- Inertia sends page props to the browser, so props must be shaped to include only what the user may see (see `security-and-privacy.md` section 12).
- No public JSON API in the first version; one can be added later for mobile apps.

**Related:** `system-architecture.md`, `software-and-apis.md`, `development-standards.md`.

---

## D-016: 3D effects only on the public landing page

**Status:** Accepted · **Date:** 2026-12-10

**Context:** The marketing site benefits from a memorable 3D hero. The core app must stay fast on low-end devices and slow connections (D-007).

**Decision:** Use three.js through React Three Fiber and drei on the public landing page only. The scene is lazy-loaded after first paint, only when WebGL is available and reduced motion is not requested. Otherwise a static visual with the same message is shown. The landing page has its own performance budget; the app has none of these effects.

**Consequences:** A striking first impression without hurting daily use. Extra work to build and test a fallback path.

**Related:** FR-WEB-02 and FR-WEB-03, NFR-PERF-07, NFR-PERF-08, NFR-COMP-05, `execution-paths.md` EP-13.

---

## D-017: Front-end component and tooling foundation

**Status:** Proposed · **Date:** 2026-12-10

**Context:** A consistent, accessible UI built by one developer needs a small set of well-supported libraries.

**Decision (proposed):** Tailwind CSS with CSS-variable design tokens, shadcn/ui (Radix primitives) for components, Lucide icons, TanStack Table, React Hook Form with Zod, Recharts, cmdk, Sonner, dnd-kit, date-fns, Motion for animation, Figma for design, Vitest and Playwright for tests, optional Storybook. Calendar library to be chosen at M4.

**Consequences:** Components live in the repo and can be fully customized. Every new library needs a reason recorded here or in a new decision.

**Related:** `software-and-apis.md` section 3, `development-standards.md` section 7.

---

## Template for new decisions

```
## D-0NN: Title
**Status:** Proposed | Accepted | Open | Superseded by D-0MM · **Date:** YYYY-MM-DD

**Context:** why this decision is needed

**Options considered:** brief list

**Decision:** what we chose

**Consequences:** benefits, costs, follow-up work

**Related:** links to docs or requirements
```
