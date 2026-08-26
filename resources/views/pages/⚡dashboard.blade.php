<?php

use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Dashboard')] class extends Component
{
    /**
     * @return array<string, mixed>
     */
    public function with(): array
    {
        $org = auth()->user()->currentOrganization();

        $byEndpoint = $org->usageEvents()
            ->where('created_at', '>=', $org->currentPeriodStart())
            ->select('endpoint', DB::raw('count(*) as calls'), DB::raw('sum(credits) as credits'))
            ->groupBy('endpoint')
            ->get()
            ->keyBy('endpoint');

        $included = $org->creditsIncluded();
        $used = $org->creditsUsed();

        return [
            'plan' => $org->planConfig(),
            'creditsIncluded' => $included,
            'creditsUsed' => $used,
            'creditsRemaining' => max(0, $included - $used),
            'usedPercent' => $included > 0 ? min(100, round($used / $included * 100, 1)) : 0,
            'byEndpoint' => $byEndpoint,
            'recent' => $org->usageEvents()->latest()->limit(8)->get(),
            'firstKeyPrefix' => $org->apiKeys()->whereNull('revoked_at')->value('prefix'),
        ];
    }
}; ?>

<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Dashboard</flux:heading>
            <flux:subheading>{{ $plan['name'] }} plan · {{ number_format($plan['rate_limit']) }} requests / minute</flux:subheading>
        </div>
        <flux:button :href="route('billing')" wire:navigate icon="credit-card" variant="ghost" size="sm">Manage plan</flux:button>
    </div>

    {{-- Stat cards --}}
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:text class="text-sm">Credits used</flux:text>
            <div class="mt-1 text-2xl font-semibold">{{ number_format($creditsUsed) }}</div>
            <flux:text class="text-xs">of {{ number_format($creditsIncluded) }} this period</flux:text>
            <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700">
                <div class="h-full rounded-full bg-trawl-500" style="width: {{ $usedPercent }}%"></div>
            </div>
        </div>
        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:text class="text-sm">Credits remaining</flux:text>
            <div class="mt-1 text-2xl font-semibold text-trawl-600 dark:text-trawl-400">{{ number_format($creditsRemaining) }}</div>
            <flux:text class="text-xs">resets {{ $plan['name'] === 'Free' ? 'monthly' : 'each billing period' }}</flux:text>
        </div>
        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:text class="text-sm">Total calls this period</flux:text>
            <div class="mt-1 text-2xl font-semibold">{{ number_format($byEndpoint->sum('calls')) }}</div>
            <flux:text class="text-xs">across {{ $byEndpoint->count() }} endpoint(s)</flux:text>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Recent usage --}}
        <div class="lg:col-span-2">
            <flux:heading size="lg" class="mb-3">Recent activity</flux:heading>
            <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
                @if ($recent->isEmpty())
                    <div class="p-8 text-center">
                        <flux:text>No API calls yet. Create a key and make your first request.</flux:text>
                    </div>
                @else
                    <table class="w-full text-sm">
                        <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-800/50">
                            <tr>
                                <th class="px-4 py-2.5 font-medium">Endpoint</th>
                                <th class="px-4 py-2.5 font-medium">Target</th>
                                <th class="px-4 py-2.5 font-medium">Credits</th>
                                <th class="px-4 py-2.5 font-medium">When</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                            @foreach ($recent as $event)
                                <tr>
                                    <td class="px-4 py-2.5"><flux:badge size="sm" color="teal">{{ $event->endpoint }}</flux:badge></td>
                                    <td class="max-w-[18rem] truncate px-4 py-2.5 text-zinc-500">{{ $event->target ?? '—' }}</td>
                                    <td class="px-4 py-2.5 tabular-nums">{{ $event->credits }}</td>
                                    <td class="px-4 py-2.5 text-zinc-500">{{ $event->created_at?->diffForHumans() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>

        {{-- Quickstart --}}
        <div>
            <flux:heading size="lg" class="mb-3">Quickstart</flux:heading>
            <div class="rounded-xl border border-zinc-200 bg-zinc-950 p-4 dark:border-zinc-700">
                @if ($firstKeyPrefix)
                    <pre class="overflow-x-auto font-mono text-xs leading-relaxed text-zinc-300"><code>curl {{ config('app.url') }}/v1/scrape \
  -H "Authorization: Bearer {{ $firstKeyPrefix }}_…" \
  -d '{"url":"https://example.com"}'</code></pre>
                @else
                    <flux:text class="text-zinc-300">You don't have an API key yet.</flux:text>
                    <flux:button :href="route('api-keys')" wire:navigate variant="primary" size="sm" class="mt-3">Create your first key</flux:button>
                @endif
            </div>
            <flux:button :href="route('docs')" variant="ghost" size="sm" icon="book-open" class="mt-3">Read the docs</flux:button>
        </div>
    </div>
</div>
