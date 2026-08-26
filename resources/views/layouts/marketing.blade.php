<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark scroll-smooth">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-950 text-zinc-100 antialiased selection:bg-trawl-500/30 selection:text-white">
        @php
            $nav = [
                ['label' => 'Products', 'href' => route('home').'#products', 'active' => false],
                ['label' => 'Pricing', 'href' => route('pricing'), 'active' => request()->routeIs('pricing')],
                ['label' => 'Docs', 'href' => route('docs'), 'active' => request()->routeIs('docs')],
            ];
        @endphp

        <header class="sticky top-0 z-50 border-b border-white/5 bg-zinc-950/70 backdrop-blur-xl">
            <nav class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-6 py-3.5">
                <a href="{{ route('home') }}" class="group flex items-center gap-2.5" wire:navigate>
                    <span class="relative flex aspect-square size-8 items-center justify-center rounded-lg bg-gradient-to-br from-trawl-400 to-trawl-700 text-zinc-950 shadow-lg shadow-trawl-500/20 ring-1 ring-white/10">
                        <x-app-logo-icon class="size-5" />
                    </span>
                    <span class="text-lg font-semibold tracking-tight">Trawl</span>
                </a>

                <div class="hidden items-center gap-1 text-sm font-medium md:flex">
                    @foreach ($nav as $item)
                        <a href="{{ $item['href'] }}" wire:navigate @class([
                            'rounded-lg px-3 py-2 transition',
                            'text-white' => $item['active'],
                            'text-zinc-400 hover:bg-white/5 hover:text-white' => ! $item['active'],
                        ])>{{ $item['label'] }}</a>
                    @endforeach
                </div>

                <div class="flex items-center gap-2 text-sm">
                    @auth
                        <a href="{{ route('dashboard') }}" class="rounded-lg bg-white px-4 py-2 font-semibold text-zinc-950 transition hover:bg-zinc-200" wire:navigate>
                            Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="hidden rounded-lg px-3 py-2 font-medium text-zinc-300 transition hover:text-white sm:block" wire:navigate>Log in</a>
                        <a href="{{ route('register') }}" class="group relative rounded-lg bg-gradient-to-b from-trawl-400 to-trawl-600 px-4 py-2 font-semibold text-zinc-950 shadow-lg shadow-trawl-500/20 transition hover:brightness-110" wire:navigate>
                            Start for free
                        </a>
                    @endauth
                </div>
            </nav>
        </header>

        <main>
            {{ $slot }}
        </main>

        <footer class="relative mt-10 overflow-hidden border-t border-white/5 bg-zinc-950">
            <div class="pointer-events-none absolute inset-x-0 bottom-0 -z-10 h-px bg-gradient-to-r from-transparent via-trawl-500/40 to-transparent"></div>
            <div class="mx-auto max-w-7xl px-6 py-14">
                <div class="grid gap-10 md:grid-cols-[1.5fr_1fr_1fr_1fr]">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <span class="flex aspect-square size-8 items-center justify-center rounded-lg bg-gradient-to-br from-trawl-400 to-trawl-700 text-zinc-950 ring-1 ring-white/10">
                                <x-app-logo-icon class="size-5" />
                            </span>
                            <span class="text-lg font-semibold">Trawl</span>
                        </div>
                        <p class="mt-4 max-w-xs text-sm leading-relaxed text-zinc-500">
                            One API to scrape, enrich &amp; understand the web — built for AI agents and the apps around them.
                        </p>
                    </div>

                    @php
                        $cols = [
                            'Product' => [['Products', route('home').'#products'], ['Pricing', route('pricing')], ['Docs', route('docs')]],
                            'Endpoints' => [['Scrape', route('docs')], ['Brand', route('docs')], ['Logo', route('docs')], ['AI Query', route('docs')]],
                            'Get started' => [['Create account', route('register')], ['Log in', route('login')]],
                        ];
                    @endphp
                    @foreach ($cols as $heading => $links)
                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-zinc-500">{{ $heading }}</h3>
                            <ul class="mt-4 space-y-2.5 text-sm">
                                @foreach ($links as [$label, $href])
                                    <li><a href="{{ $href }}" class="text-zinc-400 transition hover:text-white" wire:navigate>{{ $label }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>

                <div class="mt-12 flex flex-col items-start justify-between gap-4 border-t border-white/5 pt-6 text-sm text-zinc-500 sm:flex-row sm:items-center">
                    <span>© {{ now()->year }} Trawl. All rights reserved.</span>
                    <span class="flex items-center gap-2">
                        <span class="size-1.5 rounded-full bg-trawl-400 shadow-[0_0_8px] shadow-trawl-400/70"></span>
                        All systems operational
                    </span>
                </div>
            </div>
        </footer>

        @fluxScripts
    </body>
</html>
