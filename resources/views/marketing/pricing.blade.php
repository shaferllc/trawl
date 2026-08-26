<x-layouts::marketing :title="__('Pricing')">
    <section class="relative isolate overflow-hidden">
        <div class="pointer-events-none absolute inset-0 -z-10">
            <div class="absolute inset-0 bg-grid mask-radial"></div>
            <div class="absolute left-1/2 top-[-12rem] size-[40rem] -translate-x-1/2 rounded-full bg-trawl-500/15 blur-[120px]"></div>
        </div>

        <div class="mx-auto max-w-7xl px-6 py-20 sm:py-28">
            <div class="mx-auto max-w-2xl text-center animate-rise">
                <p class="font-mono text-xs uppercase tracking-widest text-trawl-400">Pricing</p>
                <h1 class="mt-3 text-balance text-4xl font-bold tracking-tight sm:text-5xl">Simple &amp; scalable pricing</h1>
                <p class="mt-5 text-lg text-zinc-400">
                    Pay for what you trawl. Web scrapes cost 1 credit, brand &amp; logo calls 10, AI queries 5.
                    Start free, scale when you need to.
                </p>
            </div>

            <div class="mx-auto mt-16 grid max-w-6xl gap-6 lg:grid-cols-3">
                @php $featured = 'pro'; @endphp
                @foreach (config('plans.plans') as $key => $plan)
                    <div @class([
                        'border-gradient relative flex flex-col rounded-3xl border p-8 transition',
                        'border-trawl-500/40 bg-zinc-900/80 shadow-2xl shadow-trawl-950/40 lg:-translate-y-3' => $key === $featured,
                        'border-white/10 bg-zinc-900/40 hover:border-white/20' => $key !== $featured,
                    ])>
                        @if ($key === $featured)
                            <span class="absolute -top-3 left-8 rounded-full bg-gradient-to-r from-trawl-400 to-trawl-600 px-3 py-1 text-xs font-semibold text-zinc-950 shadow-lg shadow-trawl-500/30">Most popular</span>
                        @endif

                        <h2 class="text-lg font-semibold text-white">{{ $plan['name'] }}</h2>
                        <div class="mt-4 flex items-baseline gap-1">
                            <span @class([
                                'text-4xl font-bold tracking-tight',
                                'text-gradient' => $key === $featured,
                            ])>{{ $plan['price_label'] }}</span>
                            @if ($plan['price'] > 0)
                                <span class="text-sm text-zinc-500">/ month</span>
                            @endif
                        </div>
                        <p class="mt-2 text-sm text-zinc-400">{{ number_format($plan['credits']) }} credits / month</p>

                        <a href="{{ route('register') }}" @class([
                            'mt-6 rounded-xl px-4 py-2.5 text-center text-sm font-semibold transition',
                            'bg-gradient-to-b from-trawl-400 to-trawl-600 text-zinc-950 shadow-lg shadow-trawl-500/20 hover:brightness-110' => $key === $featured,
                            'border border-white/10 text-zinc-100 hover:bg-white/5' => $key !== $featured,
                        ]) wire:navigate>
                            {{ $key === 'free' ? 'Start for free' : 'Choose '.$plan['name'] }}
                        </a>

                        <ul class="mt-8 space-y-3 text-sm text-zinc-300">
                            @foreach ($plan['features'] as $feature)
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-0.5 flex size-4 shrink-0 items-center justify-center rounded-full bg-trawl-500/15">
                                        <flux:icon icon="check" class="size-3 text-trawl-300" />
                                    </span>
                                    <span>{{ $feature }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>

            <div class="mx-auto mt-16 max-w-3xl rounded-2xl border border-white/5 bg-zinc-900/40 p-8 text-center">
                <h3 class="text-lg font-semibold">Need more than Scale?</h3>
                <p class="mt-2 text-sm text-zinc-400">Custom volume, dedicated support and SLAs are available on Enterprise.</p>
                <a href="{{ route('register') }}" class="mt-5 inline-block text-sm font-semibold text-trawl-400 transition hover:text-trawl-300" wire:navigate>Talk to us →</a>
            </div>
        </div>
    </section>
</x-layouts::marketing>
