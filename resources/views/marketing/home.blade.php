<x-layouts::marketing :title="__('Web data API for AI agents')">
    @php
        $endpoints = [
            [
                'key' => 'scrape', 'name' => 'Scrape', 'method' => 'POST', 'path' => '/v1/scrape',
                'cost' => '1 credit', 'icon' => 'document-text',
                'blurb' => 'Any URL → clean markdown or HTML, with title and metadata.',
                'req' => 'curl https://api.trawl.dev/v1/scrape \\
  -H "Authorization: Bearer $TRAWL_API_KEY" \\
  -d \'{ "url": "https://stripe.com", "format": "markdown" }\'',
                'res' => '{
  "data": {
    "title": "Stripe | Payment Processing Platform",
    "format": "markdown",
    "content": "# Financial infrastructure to grow...",
    "word_count": 1284
  },
  "credits": { "cost": 1, "remaining": 199999 }
}',
            ],
            [
                'key' => 'brand', 'name' => 'Brand', 'method' => 'POST', 'path' => '/v1/brand',
                'cost' => '10 credits', 'icon' => 'swatch',
                'blurb' => 'A full brand profile from a domain, email or company name.',
                'req' => 'curl https://api.trawl.dev/v1/brand \\
  -H "Authorization: Bearer $TRAWL_API_KEY" \\
  -d \'{ "domain": "linear.app" }\'',
                'res' => '{
  "data": {
    "name": "Linear",
    "logo": "https://cdn.trawl.dev/linear.svg",
    "colors": ["#5E6AD2", "#0D0E10"],
    "fonts": ["Inter"],
    "socials": { "x": "linear", "github": "linear" }
  },
  "credits": { "cost": 10, "remaining": 199989 }
}',
            ],
            [
                'key' => 'logo', 'name' => 'Logo', 'method' => 'GET', 'path' => '/v1/logo',
                'cost' => '10 credits', 'icon' => 'photo',
                'blurb' => 'The best logo URL for a domain — a frictionless Clearbit swap.',
                'req' => 'curl "https://api.trawl.dev/v1/logo?domain=notion.so" \\
  -H "Authorization: Bearer $TRAWL_API_KEY"',
                'res' => '{
  "data": {
    "domain": "notion.so",
    "logo": "https://cdn.trawl.dev/notion.png",
    "candidates": ["favicon.ico", "apple-touch-icon.png"]
  },
  "credits": { "cost": 10, "remaining": 199979 }
}',
            ],
            [
                'key' => 'query', 'name' => 'AI Query', 'method' => 'POST', 'path' => '/v1/query',
                'cost' => '5 credits', 'icon' => 'sparkles',
                'blurb' => 'Ask a natural-language question about any page, get a structured answer.',
                'req' => 'curl https://api.trawl.dev/v1/query \\
  -H "Authorization: Bearer $TRAWL_API_KEY" \\
  -d \'{ "url": "https://vercel.com/pricing",
       "question": "What does the Pro plan cost?" }\'',
                'res' => '{
  "data": {
    "answer": "The Pro plan costs $20 per user / month.",
    "confidence": 0.97,
    "source_url": "https://vercel.com/pricing"
  },
  "credits": { "cost": 5, "remaining": 199974 }
}',
            ],
        ];
    @endphp

    {{-- ─────────────────────────────  HERO  ───────────────────────────── --}}
    <section class="relative isolate overflow-hidden">
        {{-- layered background --}}
        <div class="pointer-events-none absolute inset-0 -z-10">
            <div class="absolute inset-0 bg-grid mask-radial"></div>
            <div class="absolute left-1/2 top-[-14rem] size-[46rem] -translate-x-1/2 rounded-full bg-trawl-500/20 blur-[120px] animate-pulse-glow"></div>
            <div class="absolute right-[10%] top-[6rem] size-[24rem] rounded-full bg-sky-500/10 blur-[110px] animate-drift"></div>
            <div class="absolute inset-0 bg-grain opacity-[0.04] mix-blend-overlay"></div>
            {{-- floating data nodes --}}
            <span class="absolute left-[14%] top-[28%] size-2 rounded-full bg-trawl-300 shadow-[0_0_14px_4px] shadow-trawl-400/40 animate-float-slow"></span>
            <span class="absolute right-[18%] top-[40%] size-1.5 rounded-full bg-sky-300 shadow-[0_0_12px_3px] shadow-sky-400/40 animate-drift"></span>
            <span class="absolute left-[26%] bottom-[18%] size-1.5 rounded-full bg-trawl-200 shadow-[0_0_12px_3px] shadow-trawl-300/40 animate-float-slow"></span>
        </div>

        <div class="mx-auto max-w-7xl px-6 pb-16 pt-24 sm:pt-32">
            <div class="mx-auto max-w-3xl text-center animate-rise">
                <div class="mb-6 inline-flex items-center gap-2 rounded-full border border-trawl-500/25 bg-trawl-500/[0.08] px-3.5 py-1.5 text-xs font-medium text-trawl-200 backdrop-blur">
                    <span class="relative flex size-1.5">
                        <span class="absolute inline-flex size-full animate-ping rounded-full bg-trawl-400 opacity-75"></span>
                        <span class="relative inline-flex size-1.5 rounded-full bg-trawl-400"></span>
                    </span>
                    Real-time web data for AI agents
                </div>

                <h1 class="text-balance text-5xl font-bold leading-[1.05] tracking-tight sm:text-6xl lg:text-7xl">
                    One API to
                    <span class="text-gradient">scrape, enrich</span>
                    &amp; understand the web
                </h1>

                <p class="mx-auto mt-6 max-w-2xl text-pretty text-lg leading-relaxed text-zinc-400">
                    Trawl casts a net over the open web and hands your agents structured data back —
                    clean markdown, brand profiles, logos and answers. No headless browsers, no proxies,
                    no scraping infrastructure to babysit.
                </p>

                <div class="mt-9 flex flex-wrap items-center justify-center gap-3">
                    <a href="{{ route('register') }}" class="group inline-flex items-center gap-2 rounded-xl bg-gradient-to-b from-trawl-400 to-trawl-600 px-6 py-3.5 text-sm font-semibold text-zinc-950 shadow-xl shadow-trawl-500/25 transition hover:brightness-110" wire:navigate>
                        Get 500 free credits
                        <flux:icon icon="arrow-right" class="size-4 transition-transform group-hover:translate-x-0.5" />
                    </a>
                    <a href="{{ route('docs') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/10 bg-white/[0.03] px-6 py-3.5 text-sm font-semibold text-zinc-200 backdrop-blur transition hover:border-white/20 hover:bg-white/[0.07]" wire:navigate>
                        <flux:icon icon="code-bracket" class="size-4 text-trawl-300" />
                        Read the docs
                    </a>
                </div>
                <p class="mt-4 text-sm text-zinc-500">No credit card required · First call in under 10 minutes</p>
            </div>

            {{-- ───────────  interactive endpoint showcase  ─────────── --}}
            <div x-data="{ tab: 'scrape' }" class="mx-auto mt-16 max-w-5xl animate-rise" style="animation-delay: 120ms">
                <div class="border-gradient overflow-hidden rounded-2xl border border-white/10 bg-zinc-900/70 shadow-2xl shadow-black/50 backdrop-blur-xl">
                    {{-- window chrome --}}
                    <div class="flex items-center gap-2 border-b border-white/5 bg-white/[0.02] px-4 py-3">
                        <span class="size-3 rounded-full bg-red-500/70"></span>
                        <span class="size-3 rounded-full bg-yellow-500/70"></span>
                        <span class="size-3 rounded-full bg-green-500/70"></span>
                        <span class="ml-2 font-mono text-xs text-zinc-500">trawl — live API</span>
                    </div>

                    <div class="grid md:grid-cols-[15rem_1fr]">
                        {{-- endpoint rail --}}
                        <div class="border-b border-white/5 p-3 md:border-b-0 md:border-r">
                            <p class="px-3 pb-2 pt-1 font-mono text-[11px] uppercase tracking-wider text-zinc-600">Endpoints</p>
                            <div class="flex gap-2 overflow-x-auto md:flex-col md:gap-1 md:overflow-visible">
                                @foreach ($endpoints as $e)
                                    <button type="button" @click="tab = '{{ $e['key'] }}'"
                                        :class="tab === '{{ $e['key'] }}' ? 'border-trawl-500/40 bg-trawl-500/10 text-white' : 'border-transparent text-zinc-400 hover:bg-white/5 hover:text-zinc-200'"
                                        class="flex shrink-0 items-center gap-3 rounded-lg border px-3 py-2.5 text-left text-sm font-medium transition">
                                        <flux:icon :icon="$e['icon']" class="size-4 shrink-0 text-trawl-300" />
                                        <span class="flex-1">{{ $e['name'] }}</span>
                                        <span class="font-mono text-[10px] text-zinc-500">{{ $e['cost'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        {{-- request / response --}}
                        <div class="min-w-0">
                            @foreach ($endpoints as $e)
                                <div x-show="tab === '{{ $e['key'] }}'" x-cloak x-transition.opacity.duration.200ms class="divide-y divide-white/5">
                                    <div class="flex items-center gap-2 px-5 py-3">
                                        <span @class([
                                            'rounded px-1.5 py-0.5 font-mono text-[10px] font-bold',
                                            'bg-emerald-500/15 text-emerald-300' => $e['method'] === 'POST',
                                            'bg-sky-500/15 text-sky-300' => $e['method'] === 'GET',
                                        ])>{{ $e['method'] }}</span>
                                        <span class="font-mono text-xs text-zinc-400">{{ $e['path'] }}</span>
                                        <span class="ml-auto text-xs text-zinc-600">{{ $e['blurb'] }}</span>
                                    </div>
                                    <pre class="overflow-x-auto px-5 py-4 font-mono text-[12.5px] leading-relaxed text-zinc-300"><code>{{ $e['req'] }}</code></pre>
                                    <div class="bg-black/30">
                                        <div class="flex items-center gap-2 px-5 pt-3 font-mono text-[10px] uppercase tracking-wider text-zinc-600">
                                            <span class="size-1.5 rounded-full bg-trawl-400"></span> 200 OK · response
                                        </div>
                                        <pre class="overflow-x-auto px-5 pb-4 pt-2 font-mono text-[12.5px] leading-relaxed text-trawl-100/90"><code>{{ $e['res'] }}</code></pre>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ───────────────────────────  PROOF MARQUEE  ─────────────────────────── --}}
    <section class="py-12">
        <p class="text-center text-xs font-medium uppercase tracking-widest text-zinc-600">
            Powering data pipelines at fast-moving teams
        </p>
        <div class="mask-fade-x mt-8 overflow-hidden">
            <div class="flex w-max animate-marquee items-center gap-14 pr-14">
                @php $logos = ['Vercel', 'Linear', 'Notion', 'Retool', 'Ramp', 'Mercury', 'Cohere', 'Perplexity']; @endphp
                @foreach (array_merge($logos, $logos) as $logo)
                    <span class="text-xl font-semibold tracking-tight text-zinc-600 transition hover:text-zinc-300">{{ $logo }}</span>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ───────────────────────────  PRODUCTS  ─────────────────────────── --}}
    <section id="products" class="mx-auto max-w-7xl scroll-mt-24 px-6 py-20">
        <div class="mx-auto max-w-2xl text-center">
            <p class="font-mono text-xs uppercase tracking-widest text-trawl-400">The toolkit</p>
            <h2 class="mt-3 text-balance text-3xl font-bold tracking-tight sm:text-4xl">Four endpoints. Endless surface area.</h2>
            <p class="mt-4 text-zinc-400">Each one handles fetching, retries and denoising so you ship features, not scrapers.</p>
        </div>
        <div class="mt-14 grid gap-5 md:grid-cols-2 lg:grid-cols-4">
            @foreach ($endpoints as $e)
                <div class="border-gradient group relative rounded-2xl border border-white/5 bg-zinc-900/40 p-6 transition hover:-translate-y-1 hover:bg-zinc-900/70">
                    <div class="pointer-events-none absolute -inset-px -z-10 rounded-2xl bg-gradient-to-b from-trawl-500/0 to-trawl-500/0 opacity-0 blur-xl transition group-hover:from-trawl-500/10 group-hover:opacity-100"></div>
                    <span class="flex size-11 items-center justify-center rounded-xl bg-trawl-500/10 text-trawl-300 ring-1 ring-inset ring-trawl-500/20">
                        <flux:icon :icon="$e['icon']" class="size-6" />
                    </span>
                    <h3 class="mt-5 text-lg font-semibold">{{ $e['name'] }} API</h3>
                    <p class="mt-2 text-sm leading-relaxed text-zinc-400">{{ $e['blurb'] }}</p>
                    <div class="mt-5 flex items-center justify-between border-t border-white/5 pt-4">
                        <span class="font-mono text-[11px] text-zinc-500">{{ $e['method'] }} {{ $e['path'] }}</span>
                        <span class="rounded-full bg-trawl-500/10 px-2 py-0.5 text-[10px] font-medium text-trawl-300">{{ $e['cost'] }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ───────────────────────────  HOW IT WORKS  ─────────────────────────── --}}
    <section class="border-y border-white/5 bg-zinc-900/20">
        <div class="mx-auto max-w-7xl px-6 py-20">
            <div class="grid gap-12 lg:grid-cols-[0.9fr_1.1fr] lg:items-center">
                <div>
                    <p class="font-mono text-xs uppercase tracking-widest text-trawl-400">Why Trawl</p>
                    <h2 class="mt-3 text-balance text-3xl font-bold tracking-tight sm:text-4xl">
                        The boring infrastructure, solved once.
                    </h2>
                    <p class="mt-4 max-w-md text-zinc-400">
                        Drop in one HTTP call and skip the months of glue code. Trawl handles the messy
                        middle so your data arrives clean, typed and ready for an LLM.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <a href="{{ route('register') }}" class="rounded-xl bg-white px-5 py-3 text-sm font-semibold text-zinc-950 transition hover:bg-zinc-200" wire:navigate>Start building</a>
                        <a href="{{ route('docs') }}" class="rounded-xl border border-white/10 px-5 py-3 text-sm font-semibold text-zinc-200 transition hover:bg-white/5" wire:navigate>Browse the API →</a>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    @php
                        $features = [
                            ['bolt', 'Fast by default', 'Fetched, parsed and denoised in one round-trip — no client-side cleanup.'],
                            ['arrow-path', 'Auto-retry & rotation', 'Transient failures retry transparently so you get a clean result or a clear error.'],
                            ['cube', 'Typed responses', 'Predictable JSON envelopes — `data`, `credits`, `error` — ready for any SDK.'],
                            ['shield-check', 'Metered & predictable', 'Per-endpoint credit costs and plan rate limits you can reason about up front.'],
                        ];
                    @endphp
                    @foreach ($features as [$icon, $title, $body])
                        <div class="rounded-2xl border border-white/5 bg-zinc-950/40 p-5 transition hover:border-trawl-500/30">
                            <flux:icon :icon="$icon" class="size-5 text-trawl-300" />
                            <h3 class="mt-4 text-sm font-semibold text-white">{{ $title }}</h3>
                            <p class="mt-1.5 text-sm leading-relaxed text-zinc-400">{{ $body }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- ───────────────────────────  STATS  ─────────────────────────── --}}
    <section class="mx-auto max-w-7xl px-6 py-20">
        <div class="grid gap-px overflow-hidden rounded-3xl border border-white/5 bg-white/5 sm:grid-cols-2 lg:grid-cols-4">
            @php
                $stats = [
                    ['99.9%', 'Uptime SLA on paid plans'],
                    ['<400ms', 'Median scrape latency'],
                    ['4', 'Endpoints, one auth model'],
                    ['500', 'Free credits to start'],
                ];
            @endphp
            @foreach ($stats as [$value, $label])
                <div class="bg-zinc-950 px-6 py-10 text-center">
                    <div class="text-4xl font-bold tracking-tight text-gradient">{{ $value }}</div>
                    <p class="mt-2 text-sm text-zinc-400">{{ $label }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ───────────────────────────  CTA  ─────────────────────────── --}}
    <section class="mx-auto max-w-7xl px-6 pb-24">
        <div class="relative isolate overflow-hidden rounded-3xl border border-trawl-500/20 px-8 py-16 text-center sm:px-16">
            <div class="pointer-events-none absolute inset-0 -z-10">
                <div class="absolute inset-0 bg-gradient-to-br from-trawl-600/25 via-zinc-900 to-zinc-950"></div>
                <div class="absolute inset-0 bg-grid opacity-40 mask-radial"></div>
                <div class="absolute left-1/2 top-0 size-[30rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-trawl-500/30 blur-[100px]"></div>
            </div>
            <h2 class="text-balance text-3xl font-bold tracking-tight sm:text-4xl">Start trawling the web in minutes</h2>
            <p class="mx-auto mt-4 max-w-xl text-zinc-300">500 free credits, no card required. Upgrade when you outgrow them.</p>
            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                <a href="{{ route('register') }}" class="rounded-xl bg-white px-6 py-3.5 text-sm font-semibold text-zinc-950 shadow-xl shadow-black/20 transition hover:bg-zinc-200" wire:navigate>
                    Create your API key
                </a>
                <a href="{{ route('pricing') }}" class="rounded-xl border border-white/15 px-6 py-3.5 text-sm font-semibold text-white transition hover:bg-white/10" wire:navigate>
                    See pricing
                </a>
            </div>
        </div>
    </section>
</x-layouts::marketing>
