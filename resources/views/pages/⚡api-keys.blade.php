<?php

use App\Models\ApiKey;
use Flux\Flux;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('API keys')] class extends Component
{
    public string $name = '';

    /** The plaintext token for a freshly created key — shown exactly once. */
    public ?string $plaintext = null;

    public function createKey(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:60'],
        ]);

        $user = auth()->user();
        [, $plaintext] = ApiKey::issue($user->currentOrganization(), $user, $this->name);

        $this->plaintext = $plaintext;
        $this->name = '';

        Flux::modal('create-key')->close();
        Flux::modal('key-created')->show();
    }

    public function revoke(int $id): void
    {
        $user = auth()->user();
        $org = $user->currentOrganization();

        abort_unless($org->isAdmin($user), 403);

        $key = $org->apiKeys()->whereKey($id)->whereNull('revoked_at')->first();

        $key?->forceFill(['revoked_at' => now()])->save();

        Flux::toast(text: 'API key revoked.', variant: 'success');
    }

    public function clearPlaintext(): void
    {
        $this->plaintext = null;
    }

    /**
     * @return array<string, mixed>
     */
    public function with(): array
    {
        return [
            'keys' => auth()->user()->currentOrganization()->apiKeys()->with('creator')->latest()->get(),
        ];
    }
}; ?>

<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">API keys</flux:heading>
            <flux:subheading>Use these bearer tokens to authenticate requests to the Trawl API.</flux:subheading>
        </div>
        <flux:modal.trigger name="create-key">
            <flux:button variant="primary" icon="plus">Create key</flux:button>
        </flux:modal.trigger>
    </div>

    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        @if ($keys->isEmpty())
            <div class="p-8 text-center">
                <flux:text>No API keys yet. Create one to start calling the API.</flux:text>
            </div>
        @else
            <table class="w-full text-sm">
                <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-800/50">
                    <tr>
                        <th class="px-4 py-2.5 font-medium">Name</th>
                        <th class="px-4 py-2.5 font-medium">Key</th>
                        <th class="px-4 py-2.5 font-medium">Created by</th>
                        <th class="px-4 py-2.5 font-medium">Last used</th>
                        <th class="px-4 py-2.5 font-medium">Status</th>
                        <th class="px-4 py-2.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @foreach ($keys as $key)
                        <tr @class(['opacity-50' => $key->isRevoked()])>
                            <td class="px-4 py-3 font-medium">{{ $key->name }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-zinc-500">{{ $key->maskedLabel() }}</td>
                            <td class="px-4 py-3 text-zinc-500">{{ $key->creator?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-zinc-500">{{ $key->last_used_at?->diffForHumans() ?? 'Never' }}</td>
                            <td class="px-4 py-3">
                                @if ($key->isRevoked())
                                    <flux:badge size="sm" color="zinc">Revoked</flux:badge>
                                @else
                                    <flux:badge size="sm" color="green">Active</flux:badge>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                @unless ($key->isRevoked())
                                    <flux:button
                                        size="xs"
                                        variant="ghost"
                                        wire:click="revoke({{ $key->id }})"
                                        wire:confirm="Revoke this key? Requests using it will stop working immediately."
                                    >Revoke</flux:button>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    {{-- Create modal --}}
    <flux:modal name="create-key" class="max-w-md">
        <form wire:submit="createKey" class="space-y-6">
            <div>
                <flux:heading size="lg">Create API key</flux:heading>
                <flux:subheading>Give your key a name so you can recognise it later.</flux:subheading>
            </div>
            <flux:input wire:model="name" label="Name" placeholder="Production server" />
            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled">Cancel</flux:button>
                </flux:modal.close>
                <flux:button variant="primary" type="submit">Create</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Created modal: shows the plaintext once --}}
    <flux:modal name="key-created" class="max-w-lg" wire:close="clearPlaintext">
        <div class="space-y-5">
            <div>
                <flux:heading size="lg">Your new API key</flux:heading>
                <flux:subheading>Copy it now — for your security we won't show it again.</flux:subheading>
            </div>
            @if ($plaintext)
                <div class="flex items-center gap-2 rounded-lg border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-700 dark:bg-zinc-900">
                    <code class="flex-1 overflow-x-auto font-mono text-sm">{{ $plaintext }}</code>
                    <flux:button
                        size="sm"
                        variant="ghost"
                        icon="clipboard"
                        x-on:click="navigator.clipboard.writeText('{{ $plaintext }}'); $flux.toast('Copied to clipboard')"
                    >Copy</flux:button>
                </div>
            @endif
            <div class="flex justify-end">
                <flux:modal.close>
                    <flux:button variant="primary">Done</flux:button>
                </flux:modal.close>
            </div>
        </div>
    </flux:modal>
</div>
