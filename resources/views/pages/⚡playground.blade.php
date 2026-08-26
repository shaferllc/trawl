<?php

use App\Actions\MeterCredits;
use App\Services\AddressService;
use App\Services\BrandService;
use App\Services\ClassificationService;
use App\Services\CrawlService;
use App\Services\ImageService;
use App\Services\LinkService;
use App\Services\LogoService;
use App\Services\MetadataService;
use App\Services\QueryService;
use App\Services\ScrapeService;
use App\Services\ScreenshotService;
use App\Services\SitemapService;
use App\Services\StructuredDataService;
use App\Services\StyleguideService;
use App\Services\TransactionService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Playground')] class extends Component
{
    public string $tool = 'scrape';

    // Shared inputs (reused across tools by field name).
    public string $url = 'https://example.com';

    public string $format = 'markdown';

    public string $domain = 'github.com';

    public string $question = 'What is this domain used for?';

    public int $maxPages = 10;

    public string $descriptor = 'SQ *BLUE BOTTLE COFFEE OAKLAND CA';

    /** @var array<string, mixed>|null */
    public ?array $result = null;

    public ?string $error = null;

    public function selectTool(string $tool): void
    {
        $this->tool = $tool;
        $this->reset('result', 'error');

        // Pre-fill a sensible, ready-to-run example for the selected tool.
        foreach ($this->examples()[$tool] ?? [] as $prop => $value) {
            $this->{$prop} = $value;
        }
    }

    /**
     * Ready-to-run example inputs per tool, so picking a tool loads a working request.
     *
     * @return array<string, array<string, mixed>>
     */
    private function examples(): array
    {
        return [
            'scrape' => ['url' => 'https://stripe.com'],
            'html' => ['url' => 'https://stripe.com'],
            'images' => ['url' => 'https://www.apple.com'],
            'links' => ['url' => 'https://en.wikipedia.org/wiki/Web_scraping'],
            'metadata' => ['url' => 'https://github.com'],
            'sitemap' => ['domain' => 'vercel.com'],
            'crawl' => ['url' => 'https://laravel.com', 'maxPages' => 5],
            'extract' => ['url' => 'https://www.allrecipes.com'],
            'screenshot' => ['url' => 'https://stripe.com'],
            'query' => ['url' => 'https://vercel.com/pricing', 'question' => 'What does the Pro plan cost?'],
            'brand' => ['domain' => 'linear.app'],
            'logo' => ['domain' => 'notion.so'],
            'company.colors' => ['domain' => 'stripe.com'],
            'company.description' => ['domain' => 'figma.com'],
            'company.socials' => ['domain' => 'github.com'],
            'company.fonts' => ['domain' => 'apple.com'],
            'company.styleguide' => ['domain' => 'stripe.com'],
            'company.address' => ['domain' => 'apple.com'],
            'classify.naics' => ['domain' => 'stripe.com'],
            'classify.sic' => ['domain' => 'ford.com'],
            'transaction' => ['descriptor' => 'SQ *BLUE BOTTLE COFFEE OAKLAND CA'],
        ];
    }

    public function run(
        ScrapeService $scrape,
        ImageService $images,
        LinkService $links,
        MetadataService $metadata,
        SitemapService $sitemaps,
        CrawlService $crawler,
        StructuredDataService $structured,
        ScreenshotService $screenshots,
        QueryService $query,
        BrandService $brand,
        LogoService $logo,
        StyleguideService $styleguide,
        AddressService $addresses,
        ClassificationService $classifier,
        TransactionService $transactions,
        MeterCredits $meter,
    ): void {
        $this->reset('result', 'error');

        $user = auth()->user();
        $org = $user->currentOrganization();
        $cost = (int) config("plans.credit_costs.{$this->tool}");

        if (! $org->hasCreditsFor($cost)) {
            $this->error = 'You have no credits remaining this period.';

            return;
        }

        $start = microtime(true);

        try {
            [$data, $target] = match ($this->tool) {
                'scrape' => [$scrape->scrape($this->validateUrl()['url'], $this->format), $this->url],
                'html' => [$scrape->scrape($this->validateUrl()['url'], 'html'), $this->url],
                'images' => [$images->images($this->validateUrl()['url']), $this->url],
                'links' => [$links->links($this->validateUrl()['url']), $this->url],
                'metadata' => [$metadata->metadata($this->validateUrl()['url']), $this->url],
                'sitemap' => [$sitemaps->sitemap($this->validateDomain()['domain']), $this->domain],
                'crawl' => [$crawler->crawl($this->validateUrl()['url'], $this->maxPages), $this->url],
                'extract' => [$structured->extract($this->validateUrl()['url']), $this->url],
                'screenshot' => [$screenshots->screenshot($this->validateUrl()['url']), $this->url],
                'query' => [$query->answer(...array_values($this->validateQuery())), $this->url],
                'brand' => [$brand->profile($this->validateDomain()['domain']), $this->domain],
                'logo' => [$logo->resolve($this->validateDomain()['domain']), $this->domain],
                'company.colors' => [$this->slice($brand, 'colors'), $this->domain],
                'company.description' => [$this->slice($brand, 'description'), $this->domain],
                'company.socials' => [$this->slice($brand, 'socials'), $this->domain],
                'company.fonts' => [$this->slice($brand, 'fonts'), $this->domain],
                'company.styleguide' => [$styleguide->styleguide($this->validateDomain()['domain']), $this->domain],
                'company.address' => [$addresses->address($this->validateDomain()['domain']), $this->domain],
                'classify.naics' => [$classifier->classify($this->validateDomain()['domain'], 'naics'), $this->domain],
                'classify.sic' => [$classifier->classify($this->validateDomain()['domain'], 'sic'), $this->domain],
                'transaction' => [$transactions->identify($this->validateDescriptor()['descriptor']), $this->descriptor],
            };
        } catch (ValidationException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            $this->error = $e->getMessage();

            return;
        }

        $meter->record($org, $user, null, $this->tool, $cost, target: $target);

        $this->result = [
            'data' => $data,
            'credits' => ['cost' => $cost, 'remaining' => $org->fresh()->creditsRemaining()],
            'meta' => ['ms' => (int) round((microtime(true) - $start) * 1000)],
        ];
    }

    /**
     * A copy-pasteable cURL command for the current tool and inputs.
     */
    public function requestPreview(): string
    {
        $current = $this->currentMeta();
        [$method, $path] = explode(' ', $current['method'], 2);
        $base = 'https://api.trawl.dev';

        $params = match ($current['field']) {
            'url' => $this->tool === 'scrape'
                ? ['url' => $this->url, 'format' => $this->format]
                : ['url' => $this->url],
            'crawl' => ['url' => $this->url, 'max_pages' => $this->maxPages],
            'domain' => ['domain' => $this->domain],
            'query' => ['url' => $this->url, 'question' => $this->question],
            'descriptor' => ['descriptor' => $this->descriptor],
            default => [],
        };

        if ($method === 'GET') {
            $qs = http_build_query($params);
            $url = $base.$path.($qs !== '' ? '?'.$qs : '');

            return "curl \"{$url}\" \\\n  -H \"Authorization: Bearer \$TRAWL_API_KEY\"";
        }

        $body = json_encode($params, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return "curl {$base}{$path} \\\n"
            ."  -H \"Authorization: Bearer \$TRAWL_API_KEY\" \\\n"
            ."  -H \"Content-Type: application/json\" \\\n"
            ."  -d '{$body}'";
    }

    /**
     * Metadata for the currently selected tool.
     *
     * @return array{label: string, method: string, icon: string, desc: string, field: string}
     */
    private function currentMeta(): array
    {
        $flat = array_merge(...array_values($this->catalog()));

        return $flat[$this->tool];
    }

    /**
     * Slice the brand profile down to a single facet, mirroring the company/* endpoints.
     *
     * @return array<string, mixed>
     */
    private function slice(BrandService $brand, string $facet): array
    {
        $profile = $brand->profile($this->validateDomain()['domain']);

        return match ($facet) {
            'colors' => ['domain' => $profile['domain'], 'colors' => $profile['colors'], 'theme_color' => $profile['theme_color']],
            'description' => ['domain' => $profile['domain'], 'name' => $profile['name'], 'description' => $profile['description']],
            'socials' => ['domain' => $profile['domain'], 'socials' => $profile['socials']],
            'fonts' => ['domain' => $profile['domain'], 'fonts' => $profile['fonts']],
        };
    }

    /** @return array{url: string} */
    private function validateUrl(): array
    {
        return $this->validate(['url' => ['required', 'url', 'max:2048']]);
    }

    /** @return array{domain: string} */
    private function validateDomain(): array
    {
        return $this->validate(['domain' => ['required', 'string', 'max:255']]);
    }

    /** @return array{url: string, question: string} */
    private function validateQuery(): array
    {
        return $this->validate([
            'url' => ['required', 'url', 'max:2048'],
            'question' => ['required', 'string', 'max:500'],
        ]);
    }

    /** @return array{descriptor: string} */
    private function validateDescriptor(): array
    {
        return $this->validate(['descriptor' => ['required', 'string', 'max:255']]);
    }

    /**
     * The full tool catalog, grouped for the grid.
     *
     * @return array<string, array<string, array{label: string, method: string, icon: string, desc: string, field: string}>>
     */
    private function catalog(): array
    {
        return [
            'Web' => [
                'scrape' => ['label' => 'Scrape', 'method' => 'POST /v1/scrape', 'icon' => 'document-text', 'desc' => 'Clean markdown for any URL.', 'field' => 'url'],
                'html' => ['label' => 'Scrape HTML', 'method' => 'POST /v1/html', 'icon' => 'code-bracket', 'desc' => 'Denoised HTML for any URL.', 'field' => 'url'],
                'images' => ['label' => 'Images', 'method' => 'POST /v1/images', 'icon' => 'photo', 'desc' => 'All images + og:image, absolute.', 'field' => 'url'],
                'links' => ['label' => 'Links', 'method' => 'POST /v1/links', 'icon' => 'link', 'desc' => 'Internal vs external anchors.', 'field' => 'url'],
                'metadata' => ['label' => 'Metadata', 'method' => 'POST /v1/metadata', 'icon' => 'list-bullet', 'desc' => 'SEO, OG, Twitter, headings.', 'field' => 'url'],
                'sitemap' => ['label' => 'Sitemap', 'method' => 'GET /v1/sitemap', 'icon' => 'map', 'desc' => 'Discover and parse sitemaps.', 'field' => 'domain'],
                'crawl' => ['label' => 'Crawl', 'method' => 'POST /v1/crawl', 'icon' => 'globe-alt', 'desc' => 'BFS same-host to markdown.', 'field' => 'crawl'],
                'extract' => ['label' => 'Extract', 'method' => 'POST /v1/extract', 'icon' => 'hashtag', 'desc' => 'JSON-LD structured data.', 'field' => 'url'],
                'screenshot' => ['label' => 'Screenshot', 'method' => 'GET /v1/screenshot', 'icon' => 'camera', 'desc' => 'Rendered via mShots.', 'field' => 'url'],
                'query' => ['label' => 'AI Query', 'method' => 'POST /v1/query', 'icon' => 'sparkles', 'desc' => 'Ask a page a question.', 'field' => 'query'],
            ],
            'Company' => [
                'brand' => ['label' => 'Brand', 'method' => 'POST /v1/brand', 'icon' => 'building-office-2', 'desc' => 'Full brand profile.', 'field' => 'domain'],
                'logo' => ['label' => 'Logo Link', 'method' => 'GET /v1/logo', 'icon' => 'photo', 'desc' => 'Best logo + candidates.', 'field' => 'domain'],
                'company.colors' => ['label' => 'Colors', 'method' => 'POST /v1/company/colors', 'icon' => 'swatch', 'desc' => 'Brand colors + theme.', 'field' => 'domain'],
                'company.description' => ['label' => 'Description', 'method' => 'POST /v1/company/description', 'icon' => 'document-text', 'desc' => 'Name + description.', 'field' => 'domain'],
                'company.socials' => ['label' => 'Socials', 'method' => 'POST /v1/company/socials', 'icon' => 'link', 'desc' => 'Social profile links.', 'field' => 'domain'],
                'company.fonts' => ['label' => 'Fonts', 'method' => 'POST /v1/company/fonts', 'icon' => 'document-text', 'desc' => 'Typeface families.', 'field' => 'domain'],
                'company.styleguide' => ['label' => 'Styleguide', 'method' => 'POST /v1/company/styleguide', 'icon' => 'swatch', 'desc' => 'Logos, colors, fonts.', 'field' => 'domain'],
                'company.address' => ['label' => 'Address', 'method' => 'POST /v1/company/address', 'icon' => 'map', 'desc' => 'Postal address lookup.', 'field' => 'domain'],
                'classify.naics' => ['label' => 'NAICS', 'method' => 'POST /v1/classify/naics', 'icon' => 'identification', 'desc' => 'NAICS classification.', 'field' => 'domain'],
                'classify.sic' => ['label' => 'SIC', 'method' => 'POST /v1/classify/sic', 'icon' => 'identification', 'desc' => 'SIC classification.', 'field' => 'domain'],
                'transaction' => ['label' => 'Transaction', 'method' => 'POST /v1/transaction', 'icon' => 'banknotes', 'desc' => 'Identify a merchant.', 'field' => 'descriptor'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function with(): array
    {
        return [
            'catalog' => $this->catalog(),
            'current' => $this->currentMeta(),
            'cost' => (int) config("plans.credit_costs.{$this->tool}"),
            'remaining' => auth()->user()->currentOrganization()->creditsRemaining(),
            'curl' => $this->requestPreview(),
            'prettyResult' => $this->result
                ? json_encode($this->result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
                : null,
            'xmlResult' => $this->result ? $this->toXml($this->result) : null,
        ];
    }

    /**
     * Render the result array as pretty-printed XML.
     */
    private function toXml(mixed $data, string $root = 'response'): string
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;
        $rootEl = $dom->createElement($root);
        $dom->appendChild($rootEl);
        $this->xmlAppend($dom, $rootEl, $data);

        return rtrim((string) $dom->saveXML($dom->documentElement));
    }

    private function xmlAppend(DOMDocument $dom, DOMElement $parent, mixed $data): void
    {
        if (is_array($data)) {
            $isList = array_is_list($data);
            foreach ($data as $key => $value) {
                $name = $isList ? 'item' : $this->xmlKey((string) $key);
                $child = $dom->createElement($name);
                $parent->appendChild($child);
                $this->xmlAppend($dom, $child, $value);
            }

            return;
        }

        if (is_bool($data)) {
            $parent->appendChild($dom->createTextNode($data ? 'true' : 'false'));

            return;
        }

        if ($data !== null) {
            $parent->appendChild($dom->createTextNode((string) $data));
        }
    }

    private function xmlKey(string $key): string
    {
        $key = (string) preg_replace('/[^a-zA-Z0-9_.\-]/', '_', $key);

        return preg_match('/^[a-zA-Z_]/', $key) ? $key : '_'.$key;
    }
}; ?>

<div class="flex flex-col gap-6">
    {{-- Page header --}}
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Playground</flux:heading>
            <flux:subheading>An API console for every endpoint. Calls run against your account and use real credits.</flux:subheading>
        </div>
        <flux:badge color="teal" icon="bolt">{{ number_format($remaining) }} credits left</flux:badge>
    </div>

    {{-- Console: tool rail + workspace --}}
    <div class="grid gap-6 lg:grid-cols-[16rem_1fr]">

        {{-- ───────────────  Tool rail (searchable, grouped)  ─────────────── --}}
        <aside
            x-data="{
                q: '',
                hit(s) { return this.q === '' || s.toLowerCase().includes(this.q.toLowerCase()); },
                groupHit(arr) { return arr.some((s) => this.hit(s)); },
            }"
            class="rounded-xl border border-zinc-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-900 lg:sticky lg:top-6 lg:max-h-[calc(100vh-7rem)] lg:self-start lg:overflow-y-auto thin-scrollbar"
        >
            <flux:input x-model="q" kbd="⌘K" icon="magnifying-glass" size="sm" placeholder="Filter tools…" class="mb-3" />

            <div class="flex gap-4 overflow-x-auto pb-1 lg:flex-col lg:gap-3 lg:overflow-visible lg:pb-0">
                @foreach ($catalog as $group => $tools)
                    @php
                        $groupNames = collect($tools)->map(fn ($m, $k) => $m['label'].' '.$k.' '.$m['desc'].' '.$m['method'])->values()->all();
                    @endphp
                    <div x-show="groupHit(@js($groupNames))" class="shrink-0 lg:shrink">
                        <p class="mb-2 hidden px-1 text-[10px] font-semibold uppercase tracking-wider text-zinc-400 lg:block dark:text-zinc-500">{{ $group }}</p>
                        <div class="flex gap-2 lg:flex-col lg:gap-1">
                            @foreach ($tools as $key => $meta)
                                <button
                                    type="button"
                                    wire:key="tool-{{ $key }}"
                                    wire:click="selectTool('{{ $key }}')"
                                    x-show="hit(@js($meta['label'].' '.$key.' '.$meta['desc'].' '.$meta['method']))"
                                    @class([
                                        'group flex w-44 shrink-0 items-center gap-2.5 rounded-lg border px-2.5 py-2 text-left transition lg:w-full',
                                        'border-trawl-500 bg-trawl-500/10 ring-1 ring-trawl-500' => $tool === $key,
                                        'border-transparent hover:border-zinc-200 hover:bg-zinc-50 dark:hover:border-zinc-700 dark:hover:bg-zinc-800/60' => $tool !== $key,
                                    ])
                                >
                                    <flux:icon :icon="$meta['icon']" @class([
                                        'size-4 shrink-0',
                                        'text-trawl-500' => $tool === $key,
                                        'text-zinc-400 group-hover:text-zinc-600 dark:group-hover:text-zinc-300' => $tool !== $key,
                                    ]) />
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-medium">{{ $meta['label'] }}</span>
                                    </span>
                                    <span class="rounded bg-zinc-100 px-1.5 py-0.5 font-mono text-[10px] text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">{{ config("plans.credit_costs.{$key}") }}c</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </aside>

        {{-- ───────────────  Workspace  ─────────────── --}}
        <div class="flex min-w-0 flex-col gap-6">

            {{-- Request --}}
            <div
                x-data
                x-on:keydown.window.meta.enter.prevent="$wire.run()"
                x-on:keydown.window.ctrl.enter.prevent="$wire.run()"
                class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900"
            >
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        @php [$method, $path] = explode(' ', $current['method'], 2); @endphp
                        <span @class([
                            'rounded px-1.5 py-0.5 font-mono text-[10px] font-bold',
                            'bg-emerald-500/15 text-emerald-600 dark:text-emerald-300' => $method === 'POST',
                            'bg-sky-500/15 text-sky-600 dark:text-sky-300' => $method === 'GET',
                        ])>{{ $method }}</span>
                        <code class="font-mono text-sm text-zinc-600 dark:text-zinc-300">{{ $path }}</code>
                    </div>
                    <flux:badge size="sm" color="zinc">{{ $cost }} {{ Str::plural('credit', $cost) }}</flux:badge>
                </div>

                <p class="mb-4 text-sm text-zinc-500">{{ $current['desc'] }}</p>

                <form wire:submit="run" class="flex flex-col gap-4">
                    @if ($current['field'] === 'url')
                        <flux:input wire:model.blur="url" label="URL" placeholder="https://example.com" />
                        @if ($tool === 'scrape')
                            <flux:select wire:model.live="format" label="Format">
                                <flux:select.option value="markdown">markdown</flux:select.option>
                                <flux:select.option value="html">html</flux:select.option>
                            </flux:select>
                        @endif
                    @elseif ($current['field'] === 'crawl')
                        <flux:input wire:model.blur="url" label="Root URL" placeholder="https://example.com" />
                        <flux:input type="number" wire:model.blur="maxPages" label="Max pages" min="1" max="25" />
                    @elseif ($current['field'] === 'domain')
                        <flux:input wire:model.blur="domain" label="Domain, email or company" placeholder="github.com" />
                        <flux:text class="text-xs">Accepts a bare domain, a URL, or an email address.</flux:text>
                    @elseif ($current['field'] === 'query')
                        <flux:input wire:model.blur="url" label="URL" placeholder="https://example.com" />
                        <flux:input wire:model.blur="question" label="Question" placeholder="What does this company do?" />
                    @elseif ($current['field'] === 'descriptor')
                        <flux:input wire:model.blur="descriptor" label="Bank statement descriptor" placeholder="SQ *BLUE BOTTLE COFFEE" />
                    @endif

                    {{-- Live cURL preview --}}
                    <div>
                        <div class="mb-1.5 flex items-center justify-between">
                            <span class="font-mono text-[10px] uppercase tracking-wider text-zinc-400">cURL</span>
                            <button type="button" class="inline-flex items-center gap-1 text-xs text-zinc-500 transition hover:text-trawl-600 dark:hover:text-trawl-400"
                                x-on:click="navigator.clipboard.writeText(@js($curl)); $flux.toast({ text: 'cURL copied', variant: 'success' })">
                                <flux:icon icon="clipboard" class="size-3.5" /> Copy
                            </button>
                        </div>
                        <pre class="thin-scrollbar overflow-x-auto rounded-lg border border-zinc-200 bg-zinc-950 p-3 font-mono text-[11px] leading-relaxed text-zinc-300 dark:border-zinc-700"><code>{{ $curl }}</code></pre>
                    </div>

                    <div class="flex items-center gap-3">
                        <flux:button type="submit" variant="primary" icon="play">
                            <span wire:loading.remove wire:target="run">Send request</span>
                            <span wire:loading wire:target="run">Running…</span>
                        </flux:button>
                        <span class="text-xs text-zinc-400">or <kbd class="rounded border border-zinc-200 px-1 font-mono dark:border-zinc-700">⌘</kbd>+<kbd class="rounded border border-zinc-200 px-1 font-mono dark:border-zinc-700">↵</kbd></span>
                    </div>
                </form>
            </div>

            {{-- Response --}}
            {{-- wire:key changes whenever the result changes so Livewire REPLACES (not morphs)
                 this card, forcing Alpine to re-init the whole x-data subtree. Without this,
                 panels morphed into a pre-existing x-data root keep stale x-show effects. --}}
            <div wire:key="response-{{ $result ? md5($prettyResult) : ($error ? 'error' : 'empty') }}" x-data="{ view: 'preview', json: @js($prettyResult), xml: @js($xmlResult) }" class="overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                {{-- Status bar --}}
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-zinc-200 px-5 py-3 dark:border-zinc-700">
                    <flux:heading size="sm">Response</flux:heading>

                    @if ($error)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-red-500/10 px-2 py-0.5 text-xs font-medium text-red-500">
                            <span class="size-1.5 rounded-full bg-red-500"></span> Error
                        </span>
                    @elseif ($result)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 px-2 py-0.5 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                            <span class="size-1.5 rounded-full bg-emerald-500"></span> 200 OK
                        </span>
                        @if (data_get($result, 'meta.ms') !== null)
                            <span class="font-mono text-xs text-zinc-400">{{ number_format(data_get($result, 'meta.ms')) }} ms</span>
                        @endif
                        <span class="text-xs text-zinc-400">−{{ data_get($result, 'credits.cost') }} {{ Str::plural('credit', data_get($result, 'credits.cost')) }} · {{ number_format(data_get($result, 'credits.remaining')) }} left</span>
                        @if (data_get($result, 'data.demo') || data_get($result, 'data.answer.demo'))
                            <flux:badge size="sm" color="amber">demo</flux:badge>
                        @endif
                    @endif

                    {{-- View switcher + copy (only with a result) --}}
                    @if ($prettyResult)
                        <div class="ml-auto flex items-center gap-1.5">
                            <div class="flex rounded-lg bg-zinc-100 p-0.5 text-xs dark:bg-zinc-800">
                                <button type="button" x-on:click="view = 'preview'" :class="view === 'preview' ? 'bg-white text-trawl-600 shadow-sm dark:bg-zinc-700 dark:text-trawl-300' : 'text-zinc-500 hover:text-zinc-700 dark:hover:text-zinc-300'" class="flex items-center gap-1.5 rounded-md px-2.5 py-1 font-medium transition">
                                    <flux:icon icon="sparkles" class="size-3.5" /> Graphic
                                </button>
                                <button type="button" x-on:click="view = 'json'" :class="view === 'json' ? 'bg-white text-trawl-600 shadow-sm dark:bg-zinc-700 dark:text-trawl-300' : 'text-zinc-500 hover:text-zinc-700 dark:hover:text-zinc-300'" class="flex items-center gap-1.5 rounded-md px-2.5 py-1 font-medium transition">
                                    <flux:icon icon="code-bracket" class="size-3.5" /> JSON
                                </button>
                                <button type="button" x-on:click="view = 'xml'" :class="view === 'xml' ? 'bg-white text-trawl-600 shadow-sm dark:bg-zinc-700 dark:text-trawl-300' : 'text-zinc-500 hover:text-zinc-700 dark:hover:text-zinc-300'" class="flex items-center gap-1.5 rounded-md px-2.5 py-1 font-medium transition">
                                    <flux:icon icon="chevron-up-down" class="size-3.5" /> XML
                                </button>
                            </div>
                            <button type="button" class="rounded-md p-1.5 text-zinc-400 transition hover:bg-zinc-100 hover:text-trawl-600 dark:hover:bg-zinc-800 dark:hover:text-trawl-400"
                                x-on:click="navigator.clipboard.writeText(view === 'xml' ? xml : json); $flux.toast({ text: (view === 'xml' ? 'XML' : 'JSON') + ' copied', variant: 'success' })" title="Copy current view">
                                <flux:icon icon="clipboard-document" class="size-4" />
                            </button>
                        </div>
                    @endif
                </div>

                <div class="p-5">
                    {{-- Loading skeleton --}}
                    <div wire:loading.flex wire:target="run" class="hidden animate-pulse flex-col gap-3">
                        <div class="h-3 w-1/3 rounded bg-zinc-200 dark:bg-zinc-800"></div>
                        <div class="h-3 w-2/3 rounded bg-zinc-200 dark:bg-zinc-800"></div>
                        <div class="h-3 w-1/2 rounded bg-zinc-200 dark:bg-zinc-800"></div>
                        <div class="h-24 w-full rounded bg-zinc-200 dark:bg-zinc-800"></div>
                    </div>

                    <div wire:loading.remove wire:target="run">
                        @if ($error)
                            <div class="rounded-lg border border-red-500/30 bg-red-500/10 p-4 text-sm text-red-500">{{ $error }}</div>
                        @elseif ($result)
                            @php $data = $result['data']; @endphp

                            {{-- JSON tab --}}
                            <div x-show="view === 'json'" x-cloak>
                                <pre class="thin-scrollbar max-h-[32rem] overflow-auto rounded-lg bg-zinc-950 p-4 font-mono text-xs leading-relaxed text-zinc-300"><code x-html="window.highlightJson(@js($prettyResult))">{{ $prettyResult }}</code></pre>
                            </div>

                            {{-- XML tab --}}
                            <div x-show="view === 'xml'" x-cloak>
                                <pre class="thin-scrollbar max-h-[32rem] overflow-auto rounded-lg bg-zinc-950 p-4 font-mono text-xs leading-relaxed text-zinc-300"><code x-html="window.highlightXml(@js($xmlResult))">{{ $xmlResult }}</code></pre>
                            </div>

                            {{-- Preview tab --}}
                            <div x-show="view === 'preview'" class="flex flex-col gap-5 text-sm">
                                {{-- Graphic result hero (brand / company / logo style results) --}}
                                @php
                                    $heroName = data_get($data, 'name') ?? data_get($data, 'merchant') ?? data_get($data, 'title');
                                    $heroDomain = data_get($data, 'domain') ?? data_get($data, 'guessed_domain') ?? data_get($data, 'url');
                                    $heroLogo = data_get($data, 'logo_url')
                                        ?? collect(data_get($data, 'logos', []))->pluck('url')->filter()->first()
                                        ?? data_get($data, 'brand.logo_url');
                                    $heroDesc = data_get($data, 'description') ?? data_get($data, 'brand.description');
                                    $heroColors = collect(data_get($data, 'colors', []))
                                        ->merge(data_get($data, 'brand.colors', []))
                                        ->push(data_get($data, 'theme_color'))
                                        ->filter()->unique()->values();
                                @endphp
                                @if ($heroName || $heroLogo)
                                    <div class="relative overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
                                        <div class="absolute inset-0 -z-10 bg-gradient-to-br from-trawl-500/10 via-transparent to-sky-500/10"></div>
                                        @if ($heroColors->isNotEmpty())
                                            <div class="absolute inset-x-0 top-0 flex h-1">
                                                @foreach ($heroColors->take(8) as $c)
                                                    <span class="flex-1" style="background-color: {{ $c }}"></span>
                                                @endforeach
                                            </div>
                                        @endif
                                        <div class="flex items-center gap-4 p-5 pt-6">
                                            @if ($heroLogo)
                                                <div class="flex size-16 shrink-0 items-center justify-center rounded-xl border border-zinc-200 bg-white p-2 shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
                                                    <img src="{{ $heroLogo }}" alt="Logo" loading="lazy" onerror="this.closest('div').style.display='none'" class="max-h-full max-w-full object-contain" />
                                                </div>
                                            @endif
                                            <div class="min-w-0">
                                                @if ($heroName)
                                                    <h3 class="truncate text-lg font-semibold text-zinc-900 dark:text-white">{{ $heroName }}</h3>
                                                @endif
                                                @if ($heroDomain)
                                                    <p class="truncate font-mono text-xs text-trawl-600 dark:text-trawl-400">{{ $heroDomain }}</p>
                                                @endif
                                                @if ($heroDesc)
                                                    <p class="mt-1 line-clamp-2 text-sm text-zinc-500">{{ $heroDesc }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                {{-- Screenshot (browser-chrome frame) --}}
                                @if (data_get($data, 'screenshot_url'))
                                    <div>
                                        <p class="mb-2 flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-zinc-400"><flux:icon icon="camera" class="size-3.5" /> Screenshot</p>
                                        <div class="overflow-hidden rounded-xl border border-zinc-200 shadow-lg shadow-black/5 dark:border-zinc-700">
                                            <div class="flex items-center gap-1.5 border-b border-zinc-200 bg-zinc-100 px-3 py-2 dark:border-zinc-700 dark:bg-zinc-800">
                                                <span class="size-2.5 rounded-full bg-red-400"></span>
                                                <span class="size-2.5 rounded-full bg-yellow-400"></span>
                                                <span class="size-2.5 rounded-full bg-green-400"></span>
                                                <span class="ml-2 truncate font-mono text-[10px] text-zinc-400">{{ data_get($data, 'url') }}</span>
                                            </div>
                                            <img src="{{ $data['screenshot_url'] }}" alt="Screenshot" loading="lazy" onerror="this.closest('div').style.display='none'" class="w-full" />
                                        </div>
                                    </div>
                                @endif

                                {{-- Logos (logo_url + candidates / logos) --}}
                                @php
                                    $logoUrls = collect()
                                        ->push(data_get($data, 'logo_url'))
                                        ->merge(collect(data_get($data, 'logos', []))->pluck('url'))
                                        ->merge(collect(data_get($data, 'candidates', []))->pluck('url'))
                                        ->filter()->unique()->values();
                                @endphp
                                @if ($logoUrls->isNotEmpty())
                                    <div>
                                        <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-zinc-400">Logos</p>
                                        <div class="flex flex-wrap gap-3">
                                            @foreach ($logoUrls as $logoUrl)
                                                <div class="flex size-20 items-center justify-center rounded-lg border border-zinc-200 bg-zinc-50 p-2 dark:border-zinc-700 dark:bg-zinc-800">
                                                    <img src="{{ $logoUrl }}" alt="Logo" loading="lazy" onerror="this.closest('div').style.display='none'" class="max-h-full max-w-full object-contain" />
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                {{-- Colors --}}
                                @php
                                    $colors = collect(data_get($data, 'colors', []))
                                        ->push(data_get($data, 'theme_color'))
                                        ->filter()->unique()->values();
                                @endphp
                                @if ($colors->isNotEmpty())
                                    <div>
                                        <p class="mb-2 flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-zinc-400"><flux:icon icon="swatch" class="size-3.5" /> Colors</p>
                                        {{-- gradient palette strip --}}
                                        <div class="mb-3 flex h-10 overflow-hidden rounded-lg ring-1 ring-inset ring-black/5">
                                            @foreach ($colors as $color)
                                                <span class="flex-1" style="background-color: {{ $color }}"></span>
                                            @endforeach
                                        </div>
                                        <div class="flex flex-wrap gap-2">
                                            @foreach ($colors as $color)
                                                <button type="button" x-on:click="navigator.clipboard.writeText('{{ $color }}'); $flux.toast({ text: '{{ $color }} copied', variant: 'success' })"
                                                    class="group flex items-center gap-2 rounded-lg border border-zinc-200 py-1 pl-1 pr-2.5 transition hover:border-trawl-400 dark:border-zinc-700">
                                                    <span class="size-7 rounded-md ring-1 ring-inset ring-black/10" style="background-color: {{ $color }}"></span>
                                                    <span class="font-mono text-xs text-zinc-500 group-hover:text-zinc-700 dark:group-hover:text-zinc-300">{{ $color }}</span>
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                {{-- Images grid --}}
                                @if (! empty(data_get($data, 'images')))
                                    <div>
                                        <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-zinc-400">Images <span class="text-zinc-400">({{ data_get($data, 'count', count($data['images'])) }})</span></p>
                                        <div class="grid grid-cols-3 gap-2 sm:grid-cols-4 md:grid-cols-6">
                                            @foreach (array_slice($data['images'], 0, 18) as $img)
                                                <a href="{{ data_get($img, 'src') }}" target="_blank" rel="noopener" class="block aspect-square overflow-hidden rounded-lg border border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800">
                                                    <img src="{{ data_get($img, 'src') }}" alt="{{ data_get($img, 'alt') }}" loading="lazy" onerror="this.closest('a').style.display='none'" class="size-full object-cover" />
                                                </a>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                {{-- Socials --}}
                                @if (! empty(data_get($data, 'socials')))
                                    <div>
                                        <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-zinc-400">Socials</p>
                                        <div class="flex flex-wrap gap-2">
                                            @foreach ($data['socials'] as $network => $link)
                                                <a href="{{ $link }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-full border border-zinc-200 px-3 py-1 text-xs font-medium text-zinc-600 transition hover:border-trawl-500 hover:text-trawl-600 dark:border-zinc-700 dark:text-zinc-300 dark:hover:text-trawl-400">
                                                    {{ ucfirst($network) }}
                                                </a>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                {{-- Fonts --}}
                                @if (! empty(data_get($data, 'fonts')))
                                    <div>
                                        <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-zinc-400">Fonts</p>
                                        <div class="flex flex-wrap gap-2">
                                            @foreach ($data['fonts'] as $font)
                                                <span class="rounded-lg border border-zinc-200 px-2.5 py-1 text-xs dark:border-zinc-700" style="font-family: '{{ $font }}', sans-serif">{{ $font }}</span>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                {{-- AI answer --}}
                                @if (data_get($data, 'answer.text'))
                                    <div>
                                        <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-zinc-400">Answer</p>
                                        <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-4 leading-relaxed text-zinc-700 dark:border-zinc-700 dark:bg-zinc-800/50 dark:text-zinc-200">{{ data_get($data, 'answer.text') }}</div>
                                    </div>
                                @endif

                                {{-- Long text content (scrape / html / crawl pages) --}}
                                @php
                                    $content = data_get($data, 'content')
                                        ?? collect(data_get($data, 'pages', []))->pluck('markdown')->filter()->implode("\n\n---\n\n");
                                @endphp
                                @if (filled($content))
                                    <div>
                                        <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-zinc-400">
                                            Content
                                            @if (data_get($data, 'word_count'))<span class="text-zinc-400">({{ number_format($data['word_count']) }} words)</span>@endif
                                        </p>
                                        <pre class="thin-scrollbar max-h-80 overflow-auto whitespace-pre-wrap rounded-lg border border-zinc-200 bg-zinc-50 p-4 font-mono text-xs leading-relaxed text-zinc-600 dark:border-zinc-700 dark:bg-zinc-800/50 dark:text-zinc-300">{{ Str::limit($content, 6000) }}</pre>
                                    </div>
                                @endif

                                {{-- URL lists: links, sitemap, candidates --}}
                                @php
                                    $linkLists = array_filter([
                                        'Internal links' => collect(data_get($data, 'internal', []))->pluck('href')->all(),
                                        'External links' => collect(data_get($data, 'external', []))->pluck('href')->all(),
                                        'Sitemap URLs' => data_get($data, 'urls', []),
                                    ]);
                                @endphp
                                @foreach ($linkLists as $label => $urls)
                                    <div>
                                        <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-zinc-400">{{ $label }} <span class="text-zinc-400">({{ count($urls) }})</span></p>
                                        <ul class="thin-scrollbar max-h-56 space-y-1 overflow-auto rounded-lg border border-zinc-200 p-2 dark:border-zinc-700">
                                            @foreach (array_slice($urls, 0, 50) as $u)
                                                <li class="truncate"><a href="{{ $u }}" target="_blank" rel="noopener" class="font-mono text-xs text-trawl-600 hover:underline dark:text-trawl-400">{{ $u }}</a></li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endforeach

                                {{-- Generic scalar fields --}}
                                @php
                                    $scalars = collect($data)->filter(fn ($v) => is_scalar($v) && $v !== '' && ! is_bool($v))
                                        ->reject(fn ($v, $k) => in_array($k, ['content', 'screenshot_url', 'logo_url', 'theme_color']));
                                @endphp
                                @if ($scalars->isNotEmpty())
                                    <div>
                                        <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-zinc-400">Fields</p>
                                        <dl class="grid grid-cols-1 gap-x-6 gap-y-2 sm:grid-cols-2">
                                            @foreach ($scalars as $k => $v)
                                                <div class="flex items-baseline justify-between gap-3 border-b border-zinc-100 pb-1 dark:border-zinc-800">
                                                    <dt class="font-mono text-xs text-zinc-400">{{ $k }}</dt>
                                                    <dd class="truncate text-right text-xs text-zinc-700 dark:text-zinc-200">{{ Str::limit((string) $v, 80) }}</dd>
                                                </div>
                                            @endforeach
                                        </dl>
                                    </div>
                                @endif
                            </div>
                        @else
                            {{-- Empty state --}}
                            <div class="flex flex-col items-center justify-center gap-2 py-14 text-center">
                                <flux:icon icon="play-circle" class="size-8 text-zinc-300 dark:text-zinc-600" />
                                <p class="text-sm text-zinc-500">Send a request to see the response.</p>
                                <p class="text-xs text-zinc-400">Tip: press <kbd class="rounded border border-zinc-200 px-1 font-mono dark:border-zinc-700">⌘</kbd>+<kbd class="rounded border border-zinc-200 px-1 font-mono dark:border-zinc-700">↵</kbd> to run.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
