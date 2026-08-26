@props([
    'title' => null,
])

<div class="overflow-hidden rounded-xl border border-white/10 bg-zinc-900 text-left shadow-2xl shadow-black/40">
    <div class="flex items-center gap-2 border-b border-white/5 px-4 py-3">
        <span class="size-3 rounded-full bg-red-500/70"></span>
        <span class="size-3 rounded-full bg-yellow-500/70"></span>
        <span class="size-3 rounded-full bg-green-500/70"></span>
        @if ($title)
            <span class="ml-2 font-mono text-xs text-zinc-500">{{ $title }}</span>
        @endif
    </div>
    <pre class="overflow-x-auto p-5 font-mono text-[13px] leading-relaxed text-zinc-300"><code>{{ trim($slot) }}</code></pre>
</div>
