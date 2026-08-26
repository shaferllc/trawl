<x-layouts::marketing :title="__('Documentation')">
    <div class="mx-auto grid max-w-7xl gap-12 px-6 py-16 lg:grid-cols-[16rem_1fr]">
        {{-- TOC --}}
        <aside class="hidden lg:block">
            <nav class="sticky top-24 space-y-1 text-sm">
                <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wide text-zinc-500">Reference</p>
                @php
                    $toc = [
                        'quickstart' => 'Quickstart',
                        'authentication' => 'Authentication',
                        'scrape' => 'Scrape',
                        'html' => 'Scrape HTML',
                        'images' => 'Images',
                        'links' => 'Links',
                        'metadata' => 'Metadata',
                        'sitemap' => 'Sitemap',
                        'crawl' => 'Crawl',
                        'extract' => 'Extract',
                        'screenshot' => 'Screenshot',
                        'query' => 'AI Query',
                        'brand' => 'Brand',
                        'logo' => 'Logo Link',
                        'company-colors' => 'Company Colors',
                        'company-description' => 'Company Description',
                        'company-socials' => 'Company Socials',
                        'company-fonts' => 'Company Fonts',
                        'company-styleguide' => 'Company Styleguide',
                        'company-address' => 'Company Address',
                        'classify-naics' => 'NAICS',
                        'classify-sic' => 'SIC',
                        'transaction' => 'Transaction',
                        'me' => 'Account',
                        'errors' => 'Errors',
                        'rate-limits' => 'Rate limits',
                    ];
                @endphp
                @foreach ($toc as $anchor => $label)
                    <a href="#{{ $anchor }}" class="block rounded-lg px-3 py-1.5 text-zinc-400 transition hover:bg-white/5 hover:text-white">{{ $label }}</a>
                @endforeach
            </nav>
        </aside>

        <div class="max-w-3xl">
            <h1 class="text-4xl font-bold tracking-tight">API documentation</h1>
            <p class="mt-4 text-lg text-zinc-400">The Trawl REST API lets you scrape pages, resolve brand data and query the web. Base URL:</p>
            <p class="mt-3 inline-block rounded-lg border border-white/10 bg-zinc-900 px-3 py-1.5 font-mono text-sm text-trawl-300">https://api.trawl.dev</p>
            <p class="mt-4 text-sm text-zinc-400">Machine-readable spec: <a href="{{ route('openapi') }}" class="font-mono text-trawl-300 underline">openapi.json</a> (OpenAPI 3.1) — the source of truth for these docs and the SDKs.</p>

            <x-docs.section id="quickstart" title="Quickstart">
                <p>Create an account, generate an API key from your dashboard, then make your first call. Most teams are live in under 10 minutes.</p>
                <x-code-block title="Your first request">curl https://api.trawl.dev/v1/scrape \
  -H "Authorization: Bearer tk_live_..." \
  -d '{"url": "https://example.com"}'</x-code-block>
            </x-docs.section>

            <x-docs.section id="authentication" title="Authentication">
                <p>All requests authenticate with a bearer token. Pass your API key in the <code class="rounded bg-zinc-800 px-1.5 py-0.5 font-mono text-xs">Authorization</code> header. Keys are shown once at creation — store them securely.</p>
                <x-code-block>Authorization: Bearer tk_live_xxxxxxxx_xxxxxxxxxxxxxxxxxxxx</x-code-block>
                <p>Requests without a valid, non-revoked key return <code class="rounded bg-zinc-800 px-1.5 py-0.5 font-mono text-xs">401 unauthorized</code>.</p>
            </x-docs.section>

            <x-docs.section id="scrape" title="Scrape API" badge="{{ config('plans.credit_costs.scrape') }} credit">
                <p><x-docs.verb>POST</x-docs.verb> <code class="font-mono text-sm">/v1/scrape</code> — fetch any URL and return clean markdown or HTML with title and metadata.</p>
                <x-code-block title="Request">curl https://api.trawl.dev/v1/scrape \
  -H "Authorization: Bearer $TRAWL_API_KEY" \
  -d '{"url": "https://example.com", "format": "markdown"}'</x-code-block>
                <x-code-block title="Response">{
  "data": {
    "url": "https://example.com",
    "title": "Example Domain",
    "description": null,
    "format": "markdown",
    "content": "Example Domain\n==============\n\nThis domain is for use...",
    "word_count": 24,
    "fetched_status": 200,
    "rendered": false
  },
  "credits": { "cost": 1, "remaining": 499 }
}</x-code-block>
                <p><strong class="text-zinc-200">Parameters:</strong> <code class="font-mono text-xs">url</code> (required), <code class="font-mono text-xs">format</code> — <code class="font-mono text-xs">markdown</code> (default) or <code class="font-mono text-xs">html</code>, <code class="font-mono text-xs">render</code> — set <code class="font-mono text-xs">true</code> to evaluate the page in a real browser before scraping (JS-rendered sites). Empty client-rendered shells are upgraded to a render automatically; the <code class="font-mono text-xs">rendered</code> flag reports which path ran.</p>
                <p class="text-sm text-zinc-400"><strong class="text-zinc-300">Caching:</strong> results are cached briefly by URL + options across all endpoints; cache hits still cost credits and set <code class="font-mono text-xs">credits.cached: true</code>. Pass <code class="font-mono text-xs">"cache": false</code> to force a fresh fetch.</p>
                <p class="text-sm text-zinc-400"><strong class="text-zinc-300">Idempotency:</strong> send an <code class="font-mono text-xs">Idempotency-Key</code> header to safely retry a billed request — the first response is replayed (no re-charge) for repeats, and reusing a key with a different body returns <code class="font-mono text-xs">422</code>.</p>
            </x-docs.section>

            <x-docs.section id="html" title="Scrape HTML" badge="{{ config('plans.credit_costs.html') }} credit">
                <p><x-docs.verb>POST</x-docs.verb> <code class="font-mono text-sm">/v1/html</code> — same as Scrape but returns denoised HTML (scripts, nav, footers stripped) instead of markdown.</p>
                <x-code-block title="Request">curl https://api.trawl.dev/v1/html \
  -H "Authorization: Bearer $TRAWL_API_KEY" \
  -d '{"url": "https://example.com"}'</x-code-block>
                <x-code-block title="Response">{ "data": { "url": "...", "title": "...", "format": "html", "content": "&lt;h1&gt;...&lt;/h1&gt;", "word_count": 24, "fetched_status": 200 } }</x-code-block>
            </x-docs.section>

            <x-docs.section id="images" title="Images" badge="{{ config('plans.credit_costs.images') }} credit">
                <p><x-docs.verb>POST</x-docs.verb> <code class="font-mono text-sm">/v1/images</code> — every <code class="font-mono text-xs">&lt;img&gt;</code> plus the og:image, resolved to absolute URLs, de-duplicated, with alt text and a count.</p>
                <x-code-block title="Response">{ "data": { "url": "...", "images": [{ "src": "https://site/logo.png", "alt": "Logo" }], "count": 3 } }</x-code-block>
            </x-docs.section>

            <x-docs.section id="links" title="Links" badge="{{ config('plans.credit_costs.links') }} credit">
                <p><x-docs.verb>POST</x-docs.verb> <code class="font-mono text-sm">/v1/links</code> — all anchors split into internal and external, made absolute and de-duplicated, with counts.</p>
                <x-code-block title="Response">{ "data": { "url": "...", "internal": [{ "href": "...", "text": "About" }], "external": [...], "counts": { "internal": 12, "external": 4, "total": 16 } } }</x-code-block>
            </x-docs.section>

            <x-docs.section id="metadata" title="Metadata" badge="{{ config('plans.credit_costs.metadata') }} credit">
                <p><x-docs.verb>POST</x-docs.verb> <code class="font-mono text-sm">/v1/metadata</code> — title, description, canonical, language, robots, full Open Graph + Twitter Card tags, favicons, charset and an h1–h3 outline.</p>
                <x-code-block title="Response">{ "data": { "title": "...", "canonical": "...", "lang": "en", "robots": "index,follow", "open_graph": { "title": "..." }, "twitter": { "card": "summary" }, "favicons": [...], "headings": [{ "level": "h1", "text": "..." }] } }</x-code-block>
            </x-docs.section>

            <x-docs.section id="sitemap" title="Sitemap" badge="{{ config('plans.credit_costs.sitemap') }} credit">
                <p><x-docs.verb>GET</x-docs.verb> <code class="font-mono text-sm">/v1/sitemap?domain=example.com</code> — reads <code class="font-mono text-xs">robots.txt</code> Sitemap: lines and <code class="font-mono text-xs">/sitemap.xml</code>, follows sitemap-index files (up to 5 children) and returns URLs capped at 1000.</p>
                <x-code-block title="Response">{ "data": { "domain": "example.com", "sitemaps": ["..."], "urls": ["..."], "total": 240, "truncated": false } }</x-code-block>
            </x-docs.section>

            <x-docs.section id="crawl" title="Crawl" badge="{{ config('plans.credit_costs.crawl') }} credits">
                <p><x-docs.verb>POST</x-docs.verb> <code class="font-mono text-sm">/v1/crawl</code> — breadth-first crawl restricted to the same host, scraping each page to markdown. <code class="font-mono text-xs">max_pages</code> defaults to 10 (hard cap 25), depth ≤ 2. Crawls run <strong>asynchronously</strong>: the call returns <code class="font-mono text-xs">202</code> with a <code class="font-mono text-xs">job_id</code>; poll <code class="font-mono text-sm">GET /v1/jobs/&#123;id&#125;</code> for the result. Pass an optional <code class="font-mono text-xs">callback_url</code> to be notified on completion. Credits are only charged when the job succeeds.</p>
                <x-code-block title="Request">curl https://api.trawl.dev/v1/crawl \
  -H "Authorization: Bearer $TRAWL_API_KEY" \
  -d '{"url": "https://example.com", "max_pages": 10, "callback_url": "https://you.dev/hook"}'</x-code-block>
                <x-code-block title="Response (202)">{ "data": { "job_id": "01J...", "status": "queued" } }</x-code-block>
                <x-code-block title="Poll · GET /v1/jobs/{id}">{ "data": { "job_id": "01J...", "status": "succeeded", "result": { "root": "...", "pages": [{ "url": "...", "title": "...", "markdown": "..." }], "count": 10 } }, "credits": { "cost": 0, "remaining": 199990 } }</x-code-block>
            </x-docs.section>

            <x-docs.section id="extract" title="Extract" badge="{{ config('plans.credit_costs.extract') }} credit">
                <p><x-docs.verb>POST</x-docs.verb> <code class="font-mono text-sm">/v1/extract</code> — every <code class="font-mono text-xs">application/ld+json</code> block decoded, plus the distinct <code class="font-mono text-xs">@type</code> values found on the page.</p>
                <x-code-block title="Response">{ "data": { "url": "...", "jsonld": [{ "@type": "Organization", "name": "..." }], "types": ["Organization", "WebSite"] } }</x-code-block>
            </x-docs.section>

            <x-docs.section id="screenshot" title="Screenshot" badge="{{ config('plans.credit_costs.screenshot') }} credit">
                <p><x-docs.verb>GET</x-docs.verb> <code class="font-mono text-sm">/v1/screenshot?url=https://example.com</code> — returns a ready-to-embed screenshot URL. Optional <code class="font-mono text-xs">width</code>, <code class="font-mono text-xs">height</code> and <code class="font-mono text-xs">full_page</code>.</p>
                <x-code-block title="Response">{ "data": { "url": "...", "screenshot_url": "https://cdn.trawl.dev/screenshots/...png", "provider": "browserless", "width": 1280, "height": 960 } }</x-code-block>
                <p class="rounded-lg border border-trawl-500/20 bg-trawl-500/5 p-4 text-sm text-zinc-300">
                    <strong class="text-trawl-300">Note:</strong> screenshots are captured by our own browser pool (<code class="font-mono text-xs">provider: "browserless"</code>) and served from our CDN. Where no browser pool is configured, the API falls back to WordPress mShots (<code class="font-mono text-xs">provider: "mshots"</code>), whose first request for a URL may warm the cache before the image is available.
                </p>
            </x-docs.section>

            <x-docs.section id="brand" title="Brand" badge="{{ config('plans.credit_costs.brand') }} credits">
                <p><x-docs.verb>POST</x-docs.verb> <code class="font-mono text-sm">/v1/brand</code> — give it a <code class="font-mono text-xs">domain</code>, <code class="font-mono text-xs">email</code> or <code class="font-mono text-xs">company</code> and get a full brand profile: logos, colors, fonts, description and social links.</p>
                <x-code-block title="Request">curl https://api.trawl.dev/v1/brand \
  -H "Authorization: Bearer $TRAWL_API_KEY" \
  -d '{"domain": "github.com"}'</x-code-block>
                <x-code-block title="Response">{
  "data": {
    "domain": "github.com",
    "name": "GitHub",
    "description": "GitHub is where over 100 million developers...",
    "logos": [{ "type": "apple-touch-icon", "url": "https://github.com/..." }],
    "colors": ["#1f2328", "#0969da"],
    "fonts": ["Mona Sans"],
    "socials": { "twitter": "https://twitter.com/github" },
    "theme_color": "#1e2327"
  },
  "credits": { "cost": 10, "remaining": 489 }
}</x-code-block>
            </x-docs.section>

            <x-docs.section id="logo" title="Logo Link" badge="{{ config('plans.credit_costs.logo') }} credits">
                <p><x-docs.verb>GET</x-docs.verb> <code class="font-mono text-sm">/v1/logo?domain=stripe.com</code> — the frictionless Clearbit replacement. Returns the best logo URL plus all candidates.</p>
                <x-code-block title="Response">{
  "data": {
    "domain": "stripe.com",
    "logo_url": "https://stripe.com/img/v3/home/twitter.png",
    "candidates": [ ... ]
  },
  "credits": { "cost": 10, "remaining": 479 }
}</x-code-block>
            </x-docs.section>

            <x-docs.section id="company-colors" title="Company Colors" badge="{{ config('plans.credit_costs.company.colors') }} credits">
                <p><x-docs.verb>POST</x-docs.verb> <code class="font-mono text-sm">/v1/company/colors</code> — the brand's colour palette plus its theme colour. Accepts <code class="font-mono text-xs">domain</code>, <code class="font-mono text-xs">email</code> or <code class="font-mono text-xs">company</code>.</p>
                <x-code-block title="Response">{ "data": { "domain": "stripe.com", "colors": ["#635bff", "#0a2540"], "theme_color": "#635bff" } }</x-code-block>
            </x-docs.section>

            <x-docs.section id="company-description" title="Company Description" badge="{{ config('plans.credit_costs.company.description') }} credits">
                <p><x-docs.verb>POST</x-docs.verb> <code class="font-mono text-sm">/v1/company/description</code> — the company name and meta description.</p>
                <x-code-block title="Response">{ "data": { "domain": "stripe.com", "name": "Stripe", "description": "..." } }</x-code-block>
            </x-docs.section>

            <x-docs.section id="company-socials" title="Company Socials" badge="{{ config('plans.credit_costs.company.socials') }} credits">
                <p><x-docs.verb>POST</x-docs.verb> <code class="font-mono text-sm">/v1/company/socials</code> — links to the company's social profiles (Twitter/X, LinkedIn, GitHub, …).</p>
                <x-code-block title="Response">{ "data": { "domain": "stripe.com", "socials": { "twitter": "https://twitter.com/stripe" } } }</x-code-block>
            </x-docs.section>

            <x-docs.section id="company-fonts" title="Company Fonts" badge="{{ config('plans.credit_costs.company.fonts') }} credits">
                <p><x-docs.verb>POST</x-docs.verb> <code class="font-mono text-sm">/v1/company/fonts</code> — the typeface families detected on the homepage.</p>
                <x-code-block title="Response">{ "data": { "domain": "stripe.com", "fonts": ["Inter", "Söhne"] } }</x-code-block>
            </x-docs.section>

            <x-docs.section id="company-styleguide" title="Company Styleguide" badge="{{ config('plans.credit_costs.company.styleguide') }} credits">
                <p><x-docs.verb>POST</x-docs.verb> <code class="font-mono text-sm">/v1/company/styleguide</code> — the full visual identity: logos, colours, theme colour and fonts in one call.</p>
                <x-code-block title="Response">{ "data": { "domain": "stripe.com", "logos": [...], "colors": [...], "theme_color": "#635bff", "fonts": [...] } }</x-code-block>
            </x-docs.section>

            <x-docs.section id="company-address" title="Company Address" badge="{{ config('plans.credit_costs.company.address') }} credits">
                <p><x-docs.verb>POST</x-docs.verb> <code class="font-mono text-sm">/v1/company/address</code> — postal address, preferring JSON-LD <code class="font-mono text-xs">PostalAddress</code> and falling back to a footer/contact heuristic.</p>
                <x-code-block title="Response">{ "data": { "domain": "stripe.com", "address": { "street": "354 Oyster Point Blvd", "locality": "South San Francisco", "region": "CA", "postal_code": "94080" }, "source": "json-ld" } }</x-code-block>
            </x-docs.section>

            <x-docs.section id="classify-naics" title="NAICS Classification" badge="{{ config('plans.credit_costs.classify.naics') }} credits">
                <p><x-docs.verb>POST</x-docs.verb> <code class="font-mono text-sm">/v1/classify/naics</code> — classify a <code class="font-mono text-xs">domain</code> or <code class="font-mono text-xs">company</code> into a NAICS code.</p>
                <x-code-block title="Response">{ "data": { "input": "stripe.com", "scheme": "naics", "code": "522320", "title": "Financial Transactions Processing...", "confidence": 0.6, "demo": true } }</x-code-block>
                <p class="rounded-lg border border-trawl-500/20 bg-trawl-500/5 p-4 text-sm text-zinc-300">
                    <strong class="text-trawl-300">Note:</strong> classification is a keyword heuristic (<code class="font-mono text-xs">"demo": true</code>) unless an Anthropic key is configured server-side, in which case it is LLM-backed.
                </p>
            </x-docs.section>

            <x-docs.section id="classify-sic" title="SIC Classification" badge="{{ config('plans.credit_costs.classify.sic') }} credits">
                <p><x-docs.verb>POST</x-docs.verb> <code class="font-mono text-sm">/v1/classify/sic</code> — the SIC variant of the classifier.</p>
                <x-code-block title="Response">{ "data": { "input": "stripe.com", "scheme": "sic", "code": "6099", "title": "Functions Related to Depository Banking", "confidence": 0.6, "demo": true } }</x-code-block>
            </x-docs.section>

            <x-docs.section id="transaction" title="Transaction Identification" badge="{{ config('plans.credit_costs.transaction') }} credits">
                <p><x-docs.verb>POST</x-docs.verb> <code class="font-mono text-sm">/v1/transaction</code> — clean a bank-statement <code class="font-mono text-xs">descriptor</code> into a merchant name, guess a domain and attempt a brand lookup.</p>
                <x-code-block title="Request">curl https://api.trawl.dev/v1/transaction \
  -H "Authorization: Bearer $TRAWL_API_KEY" \
  -d '{"descriptor": "SQ *BLUE BOTTLE COFFEE OAKLAND CA"}'</x-code-block>
                <x-code-block title="Response">{ "data": { "descriptor": "SQ *BLUE BOTTLE COFFEE OAKLAND CA", "merchant": "Blue Bottle Coffee", "guessed_domain": "bluebottlecoffee.com", "brand": { ... } } }</x-code-block>
            </x-docs.section>

            <x-docs.section id="query" title="AI Query" badge="{{ config('plans.credit_costs.query') }} credits">
                <p><x-docs.verb>POST</x-docs.verb> <code class="font-mono text-sm">/v1/query</code> — ask a natural-language question about any page and get a structured answer.</p>
                <x-code-block title="Request">curl https://api.trawl.dev/v1/query \
  -H "Authorization: Bearer $TRAWL_API_KEY" \
  -d '{"url": "https://stripe.com/pricing", "question": "What is the per-transaction fee?"}'</x-code-block>
                <p class="rounded-lg border border-trawl-500/20 bg-trawl-500/5 p-4 text-sm text-zinc-300">
                    <strong class="text-trawl-300">Note:</strong> answers are LLM-backed when an Anthropic key is configured on the
                    server. In demo mode the endpoint returns a labelled extractive answer (<code class="font-mono text-xs">"demo": true</code>).
                </p>
            </x-docs.section>

            <x-docs.section id="me" title="Account" badge="free">
                <p><x-docs.verb>GET</x-docs.verb> <code class="font-mono text-sm">/v1/me</code> — your plan, rate limit and credit usage for the current period. This call is not billed.</p>
            </x-docs.section>

            <x-docs.section id="errors" title="Errors">
                <p>Errors use a consistent envelope and standard HTTP status codes.</p>
                <x-code-block>{ "error": { "code": "insufficient_credits", "message": "..." } }</x-code-block>
                <ul class="mt-4 space-y-2 text-sm text-zinc-400">
                    <li><code class="font-mono text-xs text-zinc-200">401</code> — missing, invalid or revoked API key.</li>
                    <li><code class="font-mono text-xs text-zinc-200">402</code> — plan credits exhausted for the period.</li>
                    <li><code class="font-mono text-xs text-zinc-200">422</code> — invalid request parameters.</li>
                    <li><code class="font-mono text-xs text-zinc-200">429</code> — rate limit exceeded for your plan.</li>
                    <li><code class="font-mono text-xs text-zinc-200">502</code> — the upstream site could not be fetched.</li>
                </ul>
            </x-docs.section>

            <x-docs.section id="rate-limits" title="Rate limits">
                <p>Rate limits are enforced per API key and scale with your plan:</p>
                <ul class="mt-4 space-y-2 text-sm text-zinc-400">
                    @foreach (config('plans.plans') as $plan)
                        <li><span class="font-semibold text-zinc-200">{{ $plan['name'] }}</span> — {{ number_format($plan['rate_limit']) }} requests / minute</li>
                    @endforeach
                </ul>
            </x-docs.section>
        </div>
    </div>
</x-layouts::marketing>
