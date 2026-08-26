<?php

use App\Models\Organization;
use App\Models\OrganizationInvitation;
use Flux\Flux;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Organization')] class extends Component
{
    public string $inviteEmail = '';

    public string $inviteRole = 'member';

    public function switchTo(int $organizationId): void
    {
        $user = auth()->user();
        $org = $user->organizations()->find($organizationId);

        if ($org) {
            $user->switchOrganization($org);
            $this->redirect(route('organizations'), navigate: true);
        }
    }

    public function invite(): void
    {
        $user = auth()->user();
        $org = $user->currentOrganization();

        abort_unless($org->isAdmin($user), 403);

        $this->validate([
            'inviteEmail' => ['required', 'email', 'max:255'],
            'inviteRole' => ['required', 'in:member,admin'],
        ]);

        $email = $this->inviteEmail;

        OrganizationInvitation::createFor($org, $email, $this->inviteRole);

        $this->reset('inviteEmail', 'inviteRole');

        Flux::toast(text: 'Invitation sent to '.$email.'.', variant: 'success');
    }

    /**
     * @return array<string, mixed>
     */
    public function with(): array
    {
        $user = auth()->user();
        $org = $user->currentOrganization();

        return [
            'organizations' => $user->organizations()->get(),
            'currentOrg' => $org,
            'isAdmin' => $org->isAdmin($user),
            'members' => $org->users()->get(),
            'invitations' => $org->isAdmin($user) ? $org->invitations()->latest()->get() : collect(),
        ];
    }
}; ?>

<div class="flex flex-col gap-6">
    <div>
        <flux:heading size="xl">Organization</flux:heading>
        <flux:subheading>Manage members and switch between the organizations you belong to.</flux:subheading>
    </div>

    {{-- Organization switcher --}}
    @if ($organizations->count() > 1)
        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:heading size="sm" class="mb-3">Switch organization</flux:heading>
            <div class="flex flex-wrap gap-2">
                @foreach ($organizations as $org)
                    <flux:button
                        size="sm"
                        :variant="$org->is($currentOrg) ? 'primary' : 'filled'"
                        wire:click="switchTo({{ $org->id }})"
                    >{{ $org->name }}</flux:button>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Members --}}
    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <div class="flex items-center justify-between border-b border-zinc-200 px-4 py-3 dark:border-zinc-700">
            <flux:heading size="sm">{{ $currentOrg->name }} · members</flux:heading>
        </div>
        <table class="w-full text-sm">
            <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-800/50">
                <tr>
                    <th class="px-4 py-2.5 font-medium">Name</th>
                    <th class="px-4 py-2.5 font-medium">Email</th>
                    <th class="px-4 py-2.5 font-medium">Role</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                @foreach ($members as $member)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $member->name }}</td>
                        <td class="px-4 py-3 text-zinc-500">{{ $member->email }}</td>
                        <td class="px-4 py-3"><flux:badge size="sm" color="teal">{{ $member->pivot->role }}</flux:badge></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Invitations (admins) --}}
    @if ($isAdmin)
        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:heading size="sm" class="mb-3">Invite a teammate</flux:heading>
            <form wire:submit="invite" class="flex flex-wrap items-end gap-3">
                <flux:input wire:model="inviteEmail" label="Email" type="email" placeholder="teammate@example.com" class="min-w-64" />
                <flux:select wire:model="inviteRole" label="Role" class="w-40">
                    <flux:select.option value="member">Member</flux:select.option>
                    <flux:select.option value="admin">Admin</flux:select.option>
                </flux:select>
                <flux:button type="submit" variant="primary">Invite</flux:button>
            </form>

            @if ($invitations->isNotEmpty())
                <div class="mt-5 space-y-2">
                    <flux:text class="text-xs uppercase tracking-wide text-zinc-500">Pending invitations</flux:text>
                    @foreach ($invitations as $invitation)
                        <div class="flex flex-col gap-1 rounded-lg border border-zinc-200 p-3 text-sm dark:border-zinc-700">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-medium">{{ $invitation->email }}</span>
                                <flux:badge size="sm" color="zinc">{{ $invitation->role }}</flux:badge>
                            </div>
                            <code class="overflow-x-auto font-mono text-xs text-zinc-500">{{ route('invitations.accept', $invitation->token) }}</code>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</div>
