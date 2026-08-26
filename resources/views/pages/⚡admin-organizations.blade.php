<?php

use App\Models\Organization;
use Flux\Flux;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Admin · Organizations')] class extends Component
{
    public function mount(): void
    {
        Gate::authorize('admin');
    }

    public function suspend(int $organizationId): void
    {
        Gate::authorize('admin');

        $org = Organization::findOrFail($organizationId);
        $org->suspend();

        Flux::toast(text: "Suspended \"{$org->name}\".", variant: 'success');
    }

    public function unsuspend(int $organizationId): void
    {
        Gate::authorize('admin');

        $org = Organization::findOrFail($organizationId);
        $org->unsuspend();

        Flux::toast(text: "Reinstated \"{$org->name}\".", variant: 'success');
    }

    /**
     * @return array<string, mixed>
     */
    public function with(): array
    {
        return [
            'organizations' => Organization::query()->withCount('apiKeys')->orderByDesc('id')->get(),
            'deniedDomains' => config('trawl.denied_domains', []),
        ];
    }
}; ?>

<div class="flex flex-col gap-6">
    <div>
        <flux:heading size="xl">Admin · Organizations</flux:heading>
        <flux:subheading>Suspend abusive organizations and review the egress denylist.</flux:subheading>
    </div>

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-sm">
            <thead class="bg-zinc-50 text-left dark:bg-zinc-800/50">
                <tr>
                    <th class="px-4 py-2.5 font-medium">Organization</th>
                    <th class="px-4 py-2.5 font-medium">Plan</th>
                    <th class="px-4 py-2.5 font-medium">Keys</th>
                    <th class="px-4 py-2.5 font-medium">Status</th>
                    <th class="px-4 py-2.5"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                @foreach ($organizations as $org)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $org->name }}</td>
                        <td class="px-4 py-3 text-zinc-500">{{ ucfirst($org->plan) }}</td>
                        <td class="px-4 py-3 text-zinc-500">{{ $org->api_keys_count }}</td>
                        <td class="px-4 py-3">
                            @if ($org->isSuspended())
                                <flux:badge size="sm" color="red">Suspended</flux:badge>
                            @else
                                <flux:badge size="sm" color="teal">Active</flux:badge>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if ($org->isSuspended())
                                <flux:button size="xs" wire:click="unsuspend({{ $org->id }})" variant="ghost">Reinstate</flux:button>
                            @else
                                <flux:button size="xs" wire:click="suspend({{ $org->id }})" variant="danger">Suspend</flux:button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div>
        <flux:heading size="lg">Egress denylist</flux:heading>
        <flux:subheading>Hosts the egress guard refuses to fetch (set via <code>DENIED_DOMAINS</code>).</flux:subheading>
        @if (count($deniedDomains) > 0)
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($deniedDomains as $domain)
                    <flux:badge size="sm">{{ $domain }}</flux:badge>
                @endforeach
            </div>
        @else
            <flux:text class="mt-3 text-sm">No domains denied.</flux:text>
        @endif
    </div>
</div>
