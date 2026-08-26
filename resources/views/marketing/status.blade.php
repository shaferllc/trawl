<x-layouts::marketing :title="__('Status')">
    <div class="mx-auto max-w-2xl px-6 py-16" x-data="{ state: null }" x-init="
        fetch('{{ route('health') }}')
            .then(r => r.json().then(j => state = { code: r.status, ...j }))
            .catch(() => state = { code: 0, status: 'unreachable', checks: {} })
    ">
        <h1 class="text-4xl font-bold tracking-tight">System status</h1>
        <p class="mt-4 text-lg text-zinc-400">Live health of the Trawl API and its dependencies.</p>

        <template x-if="state">
            <div class="mt-10 space-y-6">
                <div class="flex items-center gap-3 rounded-xl border border-zinc-700 p-5">
                    <span class="size-3 rounded-full"
                          :class="state.status === 'ok' ? 'bg-emerald-500' : 'bg-amber-500'"></span>
                    <span class="text-lg font-semibold text-white"
                          x-text="state.status === 'ok' ? 'All systems operational' : 'Degraded service'"></span>
                </div>

                <div class="divide-y divide-zinc-800 rounded-xl border border-zinc-700">
                    <template x-for="(ok, name) in state.checks" :key="name">
                        <div class="flex items-center justify-between px-5 py-3">
                            <span class="capitalize text-zinc-300" x-text="name"></span>
                            <span :class="ok ? 'text-emerald-400' : 'text-amber-400'"
                                  x-text="ok ? 'Operational' : 'Down'"></span>
                        </div>
                    </template>
                </div>
            </div>
        </template>

        <p class="mt-10 text-sm text-zinc-500">
            Machine-readable health: <a href="{{ route('health') }}" class="underline">{{ route('health') }}</a>
        </p>
    </div>
</x-layouts::marketing>
