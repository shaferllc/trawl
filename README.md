# Trawl

> One API to scrape, enrich & understand the web — a context.dev-style developer SaaS.

Trawl gives apps and AI agents real-time access to structured web data: clean markdown,
brand profiles, logos and natural-language answers — metered by credits and gated by
per-plan rate limits.

## Stack

- **Laravel 13** · PHP 8.4+
- **Livewire 4 + Flux 2** (single-file `pages::` components) · **Fortify** auth
- **Tailwind v4** (`@theme` tokens, Vite)
- **Sanctum** + a custom API-key guard · **Cashier** (Stripe) billing
- **Pest 4** · **Pint**
- SQLite + database queue/cache out of the box (zero external dependencies)

## Quickstart

```bash
composer setup        # install, key:generate, migrate, npm install, build
composer dev          # serve + horizon + pail + vite
```

Async work (crawl, and batch endpoints later) runs on a Redis-backed queue via **Horizon**
(`/horizon` dashboard). Locally this needs a Redis server; `QUEUE_CONNECTION`/`CACHE_STORE`
default to `redis` in `.env.example`.

Then register at `/`, create an API key under **API keys**, and call the API.

## The API (`/v1`)

Authenticate with `Authorization: Bearer tk_live_…`. Responses are wrapped as
`{ "data": …, "credits": { "cost", "remaining" } }`; errors as
`{ "error": { "code", "message" } }`.

| Endpoint | Method | Credits | Description |
|----------|--------|---------|-------------|
| `/v1/scrape` | POST | 1 | URL → clean markdown/HTML + title/metadata |
| `/v1/jsonld` | POST | 1 | URL → raw JSON-LD / microdata blocks + `@type`s |
| `/v1/extract` | POST | 15 | URL + field-map schema → typed structured JSON |
| `/v1/brand` | POST | 10 | domain/email/company → logos, colors, fonts, socials |
| `/v1/logo` | GET | 10 | best logo URL for a domain (+ candidates) |
| `/v1/query` | POST | 5 | natural-language question about a page |
| `/v1/crawl` | POST | 5 | multi-page same-host crawl → **202** + `job_id` (async) |
| `/v1/jobs/{id}` | GET | 0 | poll an async job's status/result (org-scoped) |
| `/v1/me` | GET | 0 | plan, rate limit, credit usage |

The full, interactive reference is rendered from the OpenAPI spec at `/reference`.

```bash
curl http://localhost:8000/v1/scrape \
  -H "Authorization: Bearer tk_live_..." \
  -H "Content-Type: application/json" \
  -d '{"url":"https://example.com","format":"markdown"}'
```

Status codes: `202` async job queued · `401` bad key · `402` out of credits ·
`422` invalid params · `429` rate limited · `502` upstream fetch failed.

## Plans

Defined in [`config/plans.php`](config/plans.php) — the single source of truth for credit
allowances, rate limits, per-endpoint costs and Stripe price IDs.

| Plan | Price | Credits/mo | Rate limit |
|------|-------|-----------|-----------|
| Free | $0 | 500 | 10 req/min |
| Pro | $149 | 200,000 | 300 req/min |
| Scale | $949 | 2,500,000 | 1,200 req/min |

## Billing

Cashier is wired but **runs keyless**: with no Stripe credentials the billing page
switches plans locally (demo mode). Set `STRIPE_KEY`, `STRIPE_SECRET`,
`STRIPE_WEBHOOK_SECRET` and `STRIPE_PRICE_PRO` / `STRIPE_PRICE_SCALE` to enable real
Stripe Checkout; the webhook listener (`SyncPlanFromStripe`) then keeps the local plan in
sync.

**Overage:** paid plans may spend past their included credits up to a per-plan ceiling
(`overage_ceiling`, overridable per-org via `overage_limit`), billed at `overage_per_10k`; free
plans hard-cap at the allowance (`402`). When Stripe is live, overage is card-gated. The
`billing:report-usage` command (scheduled hourly) reports overage deltas to Stripe Billing
Meters via `STRIPE_METER_EVENT` and no-ops when keyless. Owners get 80% / 100% usage alerts
(email always, Slack on Pro+).

## Logo Link

Embed a domain's logo straight in an `<img>` tag — no API call, no secret key:

```html
<img src="https://trawl.dev/logo/stripe.com?token=pk_live_…">
```

The publishable token (`pk_live_…`, shown in `/v1/me` under `logo_link`) is metered against the
plan's separate `logo_link_requests` allowance, not API credits. The endpoint 302-redirects to
the best resolved logo with a long cache lifetime; an invalid token returns `401` and an
exhausted quota `402`.

## OpenAPI

The full API is described by an OpenAPI 3.1 document at `GET /openapi.json`, generated from a
single catalog with credit costs read from `config/plans.php` (so the spec never drifts from
billing). It's the source of truth for the docs and for generating SDKs.

## Idempotency

Send an `Idempotency-Key` header on any billed request to safely retry it: the first response
is stored and replayed (no re-run, no re-charge) for repeats within the dedupe window, with
`Idempotency-Replayed: true` on the replay. Reusing a key with a different body returns `422`.

## AI Query

`/v1/query` is LLM-backed when `ANTHROPIC_API_KEY` is set; otherwise it returns a clearly
labelled extractive answer (`"demo": true`).

## Out of scope

JS rendering, CAPTCHA solving and IP rotation (context.dev's heavy fetch infra) are not
implemented — scraping uses a timeout + user agent against the raw HTML.

## Tests

```bash
composer test    # pint --test + pest
```
