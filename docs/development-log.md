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
