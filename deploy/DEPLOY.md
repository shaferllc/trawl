# Deploying Trawl on dply

Trawl deploys as a **BYO VM site** on dply, mirroring dply's own web/worker split.

## Topology

| Tier | Runtime | Runs | Notes |
|------|---------|------|-------|
| Web | nginx + php-fpm | `public/` (API + Livewire UI, `/horizon`) | No supervisor processes |
| Worker 1 (primary) | supervisor | Horizon + `schedule:work` | `deploy/supervisor/trawl-worker-primary.conf` |
| Worker 2 (replica) | supervisor | Horizon only | `deploy/supervisor/trawl-worker.conf` |
| MySQL | managed service | app database | Private VPC |
| Redis | managed service | queue, cache, session, schedule mutex | Private VPC |
| Browserless | **separate VPC VM** | `browserless/chrome` render pool | Firewalled app→browser only |

All app/worker servers and the managed data services live on a **private VPC**.
The web tier is the only public ingress.

## Deploy flow (atomic releases)

`dply.yaml` `build:` compiles assets and installs prod dependencies; `release:`
hooks run once per deploy before the atomic symlink flips:

1. `php artisan migrate --force`
2. `config:cache` / `route:cache` / `event:cache`
3. `php artisan horizon:terminate` — Horizon restarts under supervisor on the new release

For a multi-worker rollout, terminate Horizon on the **replica** first, then the
primary (which also restarts `schedule:work`), so the scheduler is never down on
two hosts at once.

## Browserless (render tier)

dply has no Docker sidecars, so the browser pool is provisioned **out of band** on
its own VPC VM and reached over the private network:

- `BROWSERLESS_URL` — private URL of the pool (e.g. `http://10.0.0.x:3000`)
- `BROWSERLESS_TOKEN` — shared token

The VM's security group permits inbound **only** from the app/worker subnet on the
browserless port. User-supplied targets are still validated by `EgressGuard`
before either the direct-fetch or render path runs.

## What needs your dply account / dashboard

These can't be set from the repo and must be done in dply:

- [ ] Create the `trawl` site/app and connect the git repo.
- [ ] Provision managed **MySQL** + **Redis**, attach to the app, place on the VPC.
- [ ] Provision the **browserless VPC VM** + firewall rule (app subnet → browser port).
- [ ] Set all `env.secret` values from `dply.yaml` in the dply secret store
      (APP_KEY, DB_*, REDIS_*, STRIPE_*, BROWSERLESS_*).
- [ ] Point the `trawl.dev` / `www.trawl.dev` DNS at the web tier.
- [ ] Register the Stripe webhook at `https://trawl.dev/stripe/webhook`.
- [ ] Copy the supervisor confs to each worker host and `reread && update`.
