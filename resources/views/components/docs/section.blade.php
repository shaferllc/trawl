@props([
    'id',
    'title',
    'badge' => null,
])

<section id="{{ $id }}" class="mt-14 scroll-mt-24 border-t border-white/5 pt-10 first:border-0">
    <div class="flex items-center gap-3">
        <h2 class="text-2xl font-semibold tracking-tight text-white">{{ $title }}</h2>
        @if ($badge)
            <span class="rounded-full bg-trawl-500/10 px-2.5 py-0.5 text-xs font-medium text-trawl-300">{{ $badge }}</span>
        @endif
    </div>
    <div class="mt-4 space-y-4 leading-relaxed text-zinc-400 [&_strong]:text-zinc-200">
        {{ $slot }}
    </div>
</section>
