# Trawl — implementation roadmap

Turns the two `/grill-me` sessions into a dependency-ordered build plan. Each phase
depends on the ones above it. Status: ☐ todo · ◐ in progress · ☑ done.

Current baseline: 22-endpoint catalog, single-user accounts, hard-cap credits,
SQLite, sync fetch. The work below converts the demo into a launchable product.

---

## Session update — 2026-06-28 (launch-hardening pass)

Shipped this session (179 tests green, Pint clean):

- **#6 Metered billing — DONE.** Cashier `Billable` moved `User → Organization`
  (customer columns on `organizations`, `subscriptions` keyed by `organization_id`,
  `Cashier::useCustomerModel(Organization::class)`). Checkout attaches the metered
  overage price (`STRIPE_OVERAGE_PRICE_*`) alongside the base plan; webhook listener
  + `billing:report-usage` are org-owned. Overage now surfaced on the billing UI.
  Anti-farming added: disposable-email block + free-org cap (`config/trawl.php`).
- **#10 Deploy — DONE (config).** `dply.yaml` (build/release/processes/env),
  `deploy/supervisor/trawl-worker{,-primary}.conf` (Horizon + `schedule:work`),
  and `deploy/DEPLOY.md` (web/worker split, browserless VPC VM, dashboard checklist).
- **#7/#8 Trust — added.** Deep `/health` check (db+cache, 503 on failure), `/status`
  page, `/terms` ToS, RFC 8594 `Sunset`/`Deprecation` headers (`config/trawl.deprecations`),
  and an admin area (`/admin/organizations`, `admin` Gate) to suspend orgs + review the denylist.
- **#9 SDKs/docs — added.** `php artisan openapi:dump` + `scripts/generate-sdks.sh`
  (TS + Python via openapi-generator), interactive Scalar reference at `/reference`.
  Org invitation **emails** now sent (deferred item from #1).
- **#A Schema extraction — DONE (anchor).** JSON-LD endpoint renamed `/v1/extract → /v1/jsonld`;
  new `/v1/extract` does field-map structured extraction (`ExtractService`, heuristic +
  LLM seam), 15 credits. Catalog + plans + tests updated.

Still open (next): #12 product extraction, #13 design-token/spacing, #14 ticker/work-email
brand inputs, #B hosted MCP server, #C bounded citation agent. Live Stripe + dply still
need account credentials (see deploy/DEPLOY.md).

---

## Phase 1 — Harden to launchable

### 1. Organizations / teams  ☑ DONE  (foundational — everything below hangs off it)
Shipped: `Organization`/`OrganizationInvitation` models + `organization_user` pivot (roles
owner/admin/member); plan/credit logic moved `User`→`Organization`; `api_keys`/`usage_events`
gained `organization_id`; metering + rate-limit now bill the org (via the `organization` request
attribute set by `EnsureApiKey`); registration auto-provisions a personal org; dashboard/api-keys/
billing/playground scope to `currentOrganization()`; new Organizations/members page + switcher +
token-invite accept route. 116 tests green; live-verified (org billing + cross-org isolation).
Deferred: Cashier `Billable` move → billing item #6; invitation *emails* (accept link shown).
- `Organization` model (`Billable`, `HasUlids`), `organization_user` pivot with `role`
  (owner/admin/member), `OrganizationInvitation` token flow. Mirror `Apps/lookout`.
- Move `Billable` + `plan`/`credits_included`/`current_period_started_at` from `User` → `Organization`.
- `api_keys` and `usage_events` gain `organization_id` (keep `created_by`/`user_id` for tracing).
- `User::currentOrganization()` via session; `Registered` listener auto-provisions a personal org.
- `EnsureApiKey` resolves the org from the key; `metered()`, rate limiter, dashboard, playground,
  billing all scope to the current org. Authorization: owner/admin manage billing + invites + key revoke.
- Files: `app/Models/{Organization,OrganizationInvitation}.php`, pivot + column migrations,
  `app/Listeners/CreateOrganizationForRegisteredUser.php`, update `User`, `ApiKey`, `UsageEvent`,
  `ApiController::metered`, `bootstrap/app.php` limiter, all Livewire pages.

### 2. SSRF / egress guard  ☑ DONE
- `app/Support/EgressGuard.php` — scheme allowlist; resolve host, block private/loopback/
  link-local/reserved + metadata (169.254.169.254); IPv6-aware; injectable resolver for tests.
- `app/Support/SafeHttp.php` — guarded GET, re-validates each redirect hop. All 9 user-URL
  fetchers route through it; `ApiController` maps `EgressException` → `422 invalid_url`.
- Tests: `tests/Unit/EgressGuardTest.php`, `tests/Feature/Api/EgressGuardApiTest.php`. (107 green.)

### 3. Redis + Horizon + async jobs  ☑ DONE
Shipped: `laravel/horizon` installed (phpredis client — no predis needed); `.env.example`
switched `QUEUE_CONNECTION`/`CACHE_STORE` → `redis`; `composer dev` now runs `php artisan
horizon` in place of `queue:listen`. New `api_jobs` table + `App\Models\ApiJob` (ULID id,
status, params/result, credits, callback_url); `App\Jobs\ProcessApiJob` runs the endpoint's
service inside the same try/catch contract as `ApiController::metered` and **bills via
`MeterCredits` only on success**. `ApiController::meteredAsync()` gates credits up front,
records the job, dispatches, and returns `202 {job_id,status}`. `CrawlController` is now async
and accepts an optional `callback_url` (delivered via guarded `SafeHttp::postJson`, redirects
disabled); `JobController` serves `GET /v1/jobs/{id}` org-scoped (0 credits, 404 cross-org).
121 tests green (`tests/Feature/Api/CrawlJobApiTest.php` covers 202/dispatch, bill-once,
no-bill-on-failure, callback, cross-org isolation).
Deferred: caching of fetched results → item 5; reserving credits at enqueue (today it gates on
balance but only debits on success) → revisit with metered billing (item 6).
- Single fetches (scrape/html/…) stay synchronous; only `crawl` (and future batch endpoints)
  go through `meteredAsync()`. Browser render pool (item 4) will reuse this job path.

### 4. Render tier (JS rendering)  ☑ DONE
Shipped: `App\Support\Fetcher` is the single HTML-fetch seam — direct guarded HTTP by default,
routing to a self-hosted `browserless/chrome` pool when `render:true` is passed or a direct
fetch returns an empty JS shell (heuristic). Degrades to direct HTML when no pool is configured
(keyless/demo). `ScrapeService` now fetches via `Fetcher` and returns a `rendered` flag;
`scrape`/`html` accept `render:bool`. `ScreenshotService` calls browserless `/screenshot`,
stores the PNG on the public disk and returns its URL (provider `browserless`), falling back to
mShots when no pool is set; `screenshot` gained `width`/`height`/`full_page`. Config in
`config/services.php` (`browserless.url`/`token`/`timeout`) + `.env.example`. The user-supplied
target is still validated by the `EgressGuard` before either path. 128 tests green
(`tests/Feature/Api/RenderTierApiTest.php`).
Deferred: the browser pool itself runs network-isolated (separate VPC VM — see deploy #10);
serving stored screenshots via CDN folds into caching (#5).

### 5. Caching  ☑ DONE
Shipped: read-through result cache in `ApiController::metered()` keyed by endpoint + a canonical
(recursively key-sorted) view of the request options — not org-scoped, so the same URL+options
serves everyone. Short TTL, configurable via `config/trawl.php` (`result_cache.enabled`/`ttl`) +
`.env.example`. `cache:false` bypasses a hit and refreshes the entry; only successful results are
cached (errors never are). Cache hits still bill (meter unchanged) and the envelope now reports
`credits.cached`. Disabled in the test env (`phpunit.xml`) so per-test fetch counts stay
deterministic. 132 tests green (`tests/Feature/Api/ResultCacheApiTest.php`).
Deferred: caching the async `crawl` result (runs via `meteredAsync`, not `metered`) and CDN
edge-caching for the Logo Link endpoint (#11) — both build on this layer.

### 6. Metered billing + overage  ◐ IN PROGRESS
Shipped (the local, testable core): overage accounting on `Organization` —
`overageEnabled()` (free = off; live = card-gated via owner `hasDefaultPaymentMethod()`; keyless
demo = on), `overageAllowance()` (per-org `overage_limit` column ?? plan `overage_ceiling`),
`overageCreditsUsed()`/`overageCost()`/`usagePercent()`, and `hasCreditsFor()` now spends into
overage up to the ceiling then 402s. 80%/100% alerts via `App\Notifications\UsageThresholdAlert`
(mail always, Slack on Pro+) fired once per period from `MeterCredits::record()` →
`Organization::checkUsageAlerts()` (state in `usage_alerts` json, resets on period roll along
with `usage_reported_credits`). `billing:report-usage` command reports overage deltas to Stripe
Billing Meters and is scheduled hourly; **no-ops in keyless mode**. `/v1/me` now returns an
`overage` block. 141 tests green (`OverageBillingTest`, `UsageAlertsTest`). Config:
`overage_ceiling` per plan + `meter_event` in `config/plans.php`; org columns `overage_limit`,
`usage_alerts`, `usage_reported_credits`.
Still TODO before calling this done:
- Move Cashier `Billable` `User → Organization` (deferred from item #1) so billing is truly
  org-owned rather than via the owner user; wire the metered overage Stripe *price* onto the
  subscription at checkout.
- Surface overage on the billing/dashboard UI; anti-farming (verified email, block disposable
  domains, cap free orgs/user). 80% alert delivery currently relies on the owner being mailable.

### 7. Idempotency + observability + alerts  ◐ IN PROGRESS
Shipped: **idempotency** — billed sync + async endpoints honour an `Idempotency-Key` header.
`ApiController::maybeIdempotent()` stores the first non-error response (keyed by org+endpoint+key)
and replays it verbatim within a dedupe window (`config/trawl.php` `idempotency.ttl`, default 24h)
— no re-run, no re-bill, `Idempotency-Replayed: true` header on the replay; reusing a key with a
different body is a `422 idempotency_conflict`. Concurrency-safe via a cache lock. 146 tests green
(`IdempotencyApiTest`). **Usage alerts** (email always, Slack on Pro+) shipped in item #6.
Deferred (external infra / needs accounts): dogfood **lookout** for errors/traces; Pulse + Horizon
dashboards; public status page; alerting on the silent-killers (meter-report job, Stripe webhooks,
render-pool health); Sunset-header deprecation policy; SMS delivery.

### 8. Compliance / AUP  ◐ IN PROGRESS
Shipped: **enforced domain denylist** in `EgressGuard` (config `trawl.denied_domains` / env
`DENIED_DOMAINS`, blocks a domain and all its subdomains → `422 invalid_url`); **org suspension**
(`organizations.suspended_at`, `Organization::suspend()/unsuspend()/isSuspended()`, blocked at
`EnsureApiKey` with `403 organization_suspended`); **AUP page** at `/aup` with abuse@ intake.
158 tests green (`ComplianceTest`).
Deferred: per-target politeness/concurrency throttling (crawl already has page/time caps); a UI
to suspend orgs + manage the denylist; formal ToS; abuse-report tooling beyond the email intake.

### 9. OpenAPI + SDKs  ◐ IN PROGRESS
Shipped: OpenAPI **3.1** document served at `GET /openapi.json` (`App\Support\OpenApiGenerator`
+ `OpenApiController`), generated from a single curated endpoint catalog with credit costs read
from `config/plans.php` (`x-credit-cost`) so it never drifts from billing. Covers all v1
endpoints + Logo Link, bearer security scheme, async 202 + public 302 responses, and the
shared success/error envelopes; linked from the docs page. A test asserts **every `api.v1.*`
route is documented** (`OpenApiTest`). 153 tests green.
Deferred (needs codegen tooling/CI): generate typed **TS + Python** SDKs from the spec at
launch (then **PHP + Ruby + Go** for context.dev parity — item #15); mirror the `dply-{node,php}`
parity pattern. Optionally render the spec with a UI (Scalar/Redoc).

### 10. Deploy on dply  ☐
- Dogfood dply BYO + MySQL + Redis. `dply.yaml`: `processes:` for `php artisan horizon` and
  `schedule:work`; `release:` migrate. Managed MySQL + Redis; servers on a private VPC.
- Browserless on a **separate VPC VM, firewalled app↔browser only** (dply has no Docker sidecars).

---

## Phase 1b — context.dev parity additions  (net-new, slot after their prerequisites)

Drawn from context.dev's product surface; sequence each behind the harden item it needs.

### 11. Logo Link CDN  ☑ DONE
Shipped: public `GET /logo/{domain}?token=pk_live_…` (`App\Http\Controllers\LogoLinkController`,
outside the apikey group, `throttle:600,1`) resolves the best logo via `LogoService` and
**302-redirects** to it with a long `Cache-Control` (CDN-friendly). Metered against the org's
`logo_link_requests` allowance — a **separate counter from API credits** (recorded as 0-credit
`logo_link` usage events; `Organization::logoLink{Token,Allowance,RequestsUsed,Remaining}()`).
Publishable per-org token (`pk_live_…`, `organizations.logo_link_token`, lazy-generated, surfaced
in `/v1/me`). Invalid token → 401, quota exhausted → 402. 151 tests green (`LogoLinkTest`).
Deferred: proxy/stream + edge-cache the image bytes (currently a redirect to the upstream logo);
`.png`/`.svg` extensions and on-the-fly resizing.

### 12. Product extraction  ☐  (needs schema extract — Phase 2A — for structured output)
- `POST /v1/products`: page URL → list of products (title, price, currency, image, sku, url).
- LLM-backed via the same provider seam as `/v1/query`; heuristic (schema.org `Product` +
  OpenGraph `product:*`) fallback when keyless. Premium credit (~10).

### 13. Design-token / spacing extraction  ☐  (extends existing styleguide)
- Extend `POST /v1/company/styleguide` (and add `POST /v1/company/spacing`) with a spacing scale
  (context.dev's 4/8/16/24 model) derived from computed CSS, plus type scale — alongside the
  existing logos/colors/fonts.

### 14. Brand input parity  ☐  (small)
- Accept **stock ticker** and **work email** as `/v1/brand` + `/v1/logo` inputs (context.dev
  parity), resolving to a domain before the existing extraction runs.

### 15. SDK breadth  ☐  (folds into #9)
- Beyond TS + Python, generate **PHP, Ruby, Go** SDKs from the OpenAPI spec to match context.dev's
  five-language coverage. Mirror the `dply-{node,php}` parity pattern.

---

## Phase 2 — Agent-native layer  (depends on Phase 1's async + metering + controls)

### A. Schema-driven structured extraction  ☐  (anchor)
- New `POST /v1/extract`: JSON Schema (+ field-map shorthand) → LLM structured output via
  **laravel/ai** (provider failover), validated against the schema with retry, nulls for missing.
- **Rename current JSON-LD `/v1/extract` → `/v1/jsonld`** (pre-launch, free rename).
- Flat premium credit (~15) + input-token cap. Heuristic fallback when keyless.

### B. Hosted MCP server  ☐
- `laravel/mcp` server at `mcp.trawl.dev` over streamable HTTP, API-key auth (OAuth later).
- Curated ~6–8 tools (scrape, extract, crawl, brand, screenshot, links) — not all 22.
- Tool calls flow through the same metered + egress path.

### C. Bounded same-site agent  ☐
- Upgrade `/v1/query`: start URL → follow links up to capped N pages/steps → answer **with
  citations**. Async job, capped step/token budget, no open-web search.

---

## Sequencing rule
Harden (1→10) before agent-native (A→C): extraction needs variable-cost metering + ceilings,
the agent needs async, and premium LLM endpoints must not run on the SSRF-open / un-metered
baseline. Within Phase 1, org rework (1) is the gating prerequisite for billing (6) and keys.
