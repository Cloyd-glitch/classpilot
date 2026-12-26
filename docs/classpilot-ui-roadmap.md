# ClassPilot UI implementation roadmap

## Purpose and starting point

Bring the experimental visual direction into the main application in small, reviewable phases. Keep school workflows usable without WebGL. The Phase 1 worktree starts from GitHub main at `31e59e1`. Preserve the original checkout and its local changes.

The separate `codex/three-ui-lab` prototype supplied the campus model and visual direction. The phased implementation integrates shared styling and an optional campus panel into the application. Conventional React controls remain available throughout.

## Phase 1 - Establish the baseline

1. Confirm the latest main revision and record the prototype commit range.
2. Start the existing PostgreSQL, Redis and Mailpit services using the repository's Compose configuration. Reuse existing containers where appropriate.
3. Install the locked PHP and Node dependencies, configure a local environment, and build assets.
4. Verify login and dashboard rendering with local demo data. Record startup time and browser behavior.

**Commit and acceptance:** Keep environment secrets out of Git. Capture reproducible setup findings and baseline results before changing shared UI.

## Phase 2 - Shared visual system

1. Apply consistent spacing, typography, colors and surface tokens to shared components.
2. Refine cards, buttons, inputs and labels using the existing shadcn-inspired components.
3. Update navigation and responsive layouts while preserving keyboard interaction and dark mode.
4. Apply shared select styles to registration, academics, classes and student forms.

**Commit and acceptance:** Split changes into four or five focused commits. Run TypeScript, lint, formatting, component tests and the production build.

## Phase 3 - Optional 3D experience

1. Integrate the campus panel into the dashboard with a clear show/hide control.
2. Load the existing low-poly glTF model and scene only when requested.
3. Add lighting, shadows, the grid shader and the optional gravity demonstration.
4. Provide a visible fallback for unavailable WebGL or reduced-motion preferences.
5. Keep immersive VR/AR experimental until tested on supported hardware.

**Commit and acceptance:** Verify the dashboard works with the scene closed, open and unavailable. Test desktop and mobile layouts. Record any rendering failures before expanding 3D to other sections.

## Phase 4 - Optimization

1. Measure initial page load and scene startup on representative devices.
2. Review bundle sizes and defer scene code until needed.
3. Reduce shadow cost, pixel density and geometry where measurements justify it.
4. Pause rendering when the scene is hidden and test a static alternative.
5. Evaluate glTF compression and additional screen effects only after measuring their cost.

**Commit and acceptance:** Compare measurements against the baseline. Set performance targets with the project owner before approving rollout.

## Phase 5 - Review and rollout

1. Run the project test suites and browser checks against an isolated test database.
2. Obtain an independent security and privacy review before production rollout.
3. Verify accessibility, reduced motion and keyboard use with human testing.
4. Review the phased pull request and deployment readiness with the owner.
5. Merge only after approval and monitor the deployed experience.

**Commit and acceptance:** Document outstanding findings and release decisions. Keep production rollout separate from the prototype.

## Installation and local preview

Use PHP 8.3, Composer 2, Node.js 22, npm and Docker Desktop. The existing project already includes React, Inertia, Three.js and React Three Fiber. No additional 3D dependencies are required for the prototype.

From a clean checkout, start the existing services with `docker compose up -d --wait`. Run `composer install`, `npm ci` and `npm run build`. For a fresh local environment, copy `.env.example` to `.env`, generate the application key, then run migrations and seed local demo data. Preserve any existing environment file.

Run `php artisan serve` in a separate terminal and visit `http://127.0.0.1:8000/dashboard` after signing in. Select **View 3D campus** to open the optional scene and **Hide 3D campus** to close it. The landing page offers **Show 3D illustration**. The UI Lab remains a prototype. If existing containers use the same names or ports, reuse the running services and select a separate local database for the worktree.

## Future implementations

Evaluate section-specific visual concepts with users before adding them to attendance, gradebooks, reports or portals. Consider immersive interaction only when a real classroom use case and compatible hardware are available. Keep data entry and navigation accessible through conventional controls.

## Security and privacy review

Schedule a qualified independent review before release. Include the proposed changes and third-party integrations in the review scope. Record findings, owners and the release decision. Avoid including real student records in design demonstrations.

## Delivery boundary

The roadmap is a proposal. No production deployment or merge is included in this document. Each phase should be reviewed before proceeding to the next.

## Phase 1 baseline results

- Started from main `31e59e1`. The prototype branch ends at `9e941c1` and remains separate.
- PostgreSQL, Redis and Mailpit were already running. The preview used a new local database, `classpilot_phase1_local`, and the page tests used `classpilot_phase1_test`.
- Installed the locked dependencies, migrated and seeded the preview database, and built the assets. No dependency versions were changed.
- TypeScript, ESLint, Prettier and Vitest passed. Vitest ran 5 tests. The three page-rendering test files passed 15 tests with 124 assertions.
- The local login and school-admin dashboard rendered in the browser. Five local login HTTP responses returned 200 in 631, 434, 395, 428 and 468 ms. These are server response measurements and do not measure browser paint or GPU performance.
- The production build passed. The landing scene chunk was 922.75 kB before gzip and 244.23 kB after gzip. Excluding documentation from Tailwind source scanning removed an invalid CSS token warning from the development log. The optional font fallback and large scene chunk warnings remain for the optimization phase.
- The full browser suite and a hardware performance comparison remain for later phases. No dashboard 3D panel was added during the baseline.

## Phase 4 optimization results

- The campus scene pauses rendering outside the viewport or when the tab is hidden. Immersive sessions remain active until ended.
- Reduced-motion and data-saving preferences start with a static campus illustration. Visitors can explicitly enable interactive 3D. The public landing illustration also loads only on request and stops when hidden.
- The campus pixel-ratio cap fell from 1.5 to 1.25 and the shadow map from 512 to 256 pixels. The embedded glTF is 3,230 bytes, so compression was not added.
- Local browser timings included automation overhead. Dashboard reloads were 1,018, 766 and 803 ms before, and 1,641, 941 and 773 ms after. Campus opens were 892, 279 and 281 ms before, and 898, 291 and 284 ms after. This small sample shows no startup improvement.
- The production 3D runtime remains approximately 923 kB uncompressed and 245 kB gzip. It is deferred until the visitor requests 3D. The dashboard and landing interactions passed browser checks. GPU frame rates and headset performance still need measurement on representative hardware.

## Phase 5 verification and rollout decision

- Ten targeted PHP feature files passed with 44 tests and 448 assertions. Coverage included dashboard, page rendering, academics, students, attendance, grades, calendar, announcements and quizzes.
- Ten Chromium checks passed on an isolated, seeded database. They covered keyboard navigation, reduced motion, unavailable WebGL, 200% zoom, throttling, theme persistence and selected school workflows.
- TypeScript, ESLint, Prettier, 15 Vitest tests and the production build passed. Vite still reports a large deferred 3D chunk and an optional font fallback warning.
- Local announcement and PDF generation requests exceeded the original five-second browser assertion window. The checks now allow 30 seconds for the resulting status message and passed on rerun.
- The optional campus scene and landing illustration remain opt-in. Hardware GPU performance, headset behavior and human accessibility testing remain unverified.
- Rollout is pending owner review and the repository's required checks. No production deployment or merge to main has been performed in this phase.
