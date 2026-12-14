# Deployment & Launch Runbook (P9)

Production: Vercel project `classpilot` (team `cap-c78b`), alias `classpilot-gilt.vercel.app`.
Database: Neon Postgres (`ep-weathered-mud-amlqw8lb`, db `neondb`).
Branch flow: feature branches → PR → `main` → Vercel production deploy.

## Deploy

1. Merge PR to `main` (GitHub). Vercel builds the Docker image and deploys automatically.
2. Verify: `curl -s https://classpilot-gilt.vercel.app/health` → `{"status":"ok","database":"pgsql"}`.
3. `docker/start.sh` runs `php artisan migrate` on cold start using `NEON_POSTGRES_URL_NON_POOLING` (unpooled) — do not point it back at the pooler; Neon PgBouncer breaks Laravel transactions (`SQLSTATE 25P02`).
4. Runtime DB access uses `DB_URL` — currently the **unpooled** endpoint for both Production and Preview.

## Rollback

- **App code**: Vercel dashboard → Deployments → pick the last known-good deployment → _Instant Rollback_ (or `vercel rollback`). Takes seconds; no rebuild.
- **Database**: Neon console → project → _Branches_ → _Restore_ creates a branch at a point in time (history window depends on plan). To roll back in place, restore into a new branch and repoint `DB_URL`/`NEON_POSTGRES_URL_NON_POOLING`, then redeploy.
- Migrations are forward-only; rolling back code across a destructive migration requires the DB restore above first.

## Backup & restore drill (performed 2026-12-14)

- Neon provides continuous backup/PITR — no manual dumps needed for prod.
- Drill performed: `pg_dump` (postgres:18 client — **pg_dump must be ≥ server major; Neon runs PG 18**) of prod Neon → restore into scratch local PG16 DB → verified 38 tables / 36 migrations / data intact.
- One benign error on cross-version restore: `unrecognized configuration parameter "transaction_timeout"` (PG18 session GUC). Restore into PG18+ or ignore that single line.
- Commands (run inside the `classpilot-postgres` container or any pg18+ client):
    - Dump: `pg_dump "$NEON_URL" --no-owner --no-privileges -f prod.sql`
    - Restore: `createdb classpilot_restore_drill && psql -d classpilot_restore_drill -f prod.sql`
- Repeat quarterly or before major releases.

## Monitoring & alerts

- **Health**: `GET /health` returns DB status — usable for external uptime checks (UptimeRobot/BetterStack free tier recommended).
- **Vercel**: deployment logs + runtime logs in dashboard; enable log drains if needed.
- **Neon**: console shows connections, CPU, storage; set alerts on CPU/storage thresholds.
- **App errors**: `LOG_LEVEL` — keep `error` in prod; consider Sentry if error volume grows.
- **Queue**: `QUEUE_CONNECTION` — verify jobs aren't silently failing (report exports are queued).

## Known operational caveats

- **Vercel container registry cap (Hobby = 50 images/repo)**: every deploy pushes an image; old ones are not auto-pruned. When pushes start failing with "maximum allowed number of images", delete old images:
  `vercel vcr image ls dockerfile -p classpilot` then `vercel vcr image delete dockerfile <id> -p classpilot --confirm-name <id>`
- **Vercel env pull**: never let it write `.env.local` — Laravel prefers `.env.{APP_ENV}` and local servers will 500 with `MissingAppKeyException`. Use `.env.vercel` or `--environment` carefully.
- **Deployment Protection**: preview deployments are SSO-gated; the "Protection Bypass for Automation" secret exists for tooling — revoke if unused.
- Preview and Production share the same Neon database — test data on preview affects prod.

## Pre-launch checklist

- [ ] `APP_DEBUG=false`, `APP_ENV=production` in Vercel prod env (verify in dashboard — values are secrets)
- [ ] `APP_URL`/`ASSET_URL` correct for prod domain
- [ ] Mailer configured for production (currently `log` locally; verify `MAIL_*` on Vercel)
- [ ] Stripe keys live-mode when billing goes live
- [ ] Custom domain + DNS (optional; `classpilot-gilt.vercel.app` works)
- [ ] Remove/rotate the Vercel protection-bypass secret if unused
- [ ] First real school onboarded via `/register-school` (pilot)
