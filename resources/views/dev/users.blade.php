<!DOCTYPE html>
<html lang="en" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-950 px-6 py-12 text-zinc-100 antialiased">
        <div class="mx-auto max-w-3xl">
            <div class="mb-8 flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Internal user testing</h1>
                    <p class="mt-1 text-sm text-zinc-500">Dev-only · {{ config('app.env') }} environment</p>
                </div>
                <a href="{{ route('home') }}" class="text-sm text-zinc-400 hover:text-white">← Home</a>
            </div>

            {{-- Spin up a fresh test user on a plan --}}
            <div class="rounded-2xl border border-white/10 bg-zinc-900/50 p-5">
                <h2 class="text-sm font-semibold text-white">Create a fresh test user &amp; log in</h2>
                <div class="mt-4 flex flex-wrap gap-3">
                    @foreach ($plans as $key => $plan)
                        <form method="POST" action="{{ route('dev.test-user', $key) }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-trawl-500 px-4 py-2 text-sm font-semibold text-zinc-950 transition hover:bg-trawl-400">
                                New {{ $plan['name'] }} user
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>

            {{-- Log in as an existing user --}}
            <div class="mt-6 overflow-hidden rounded-2xl border border-white/10">
                <table class="w-full text-sm">
                    <thead class="bg-zinc-900 text-left text-xs uppercase tracking-wide text-zinc-500">
                        <tr>
                            <th class="px-4 py-3 font-medium">User</th>
                            <th class="px-4 py-3 font-medium">Plan</th>
                            <th class="px-4 py-3 font-medium">Credits used</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5 bg-zinc-900/30">
                        @forelse ($users as $user)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-white">{{ $user->name }}</div>
                                    <div class="text-xs text-zinc-500">{{ $user->email }}</div>
                                </td>
                                @php($org = $user->organizations()->first())
                                <td class="px-4 py-3">
                                    <span class="rounded-full bg-trawl-500/10 px-2.5 py-0.5 text-xs font-medium text-trawl-300">{{ $org?->planConfig()['name'] ?? '—' }}</span>
                                </td>
                                <td class="px-4 py-3 tabular-nums text-zinc-400">{{ $org ? number_format($org->creditsUsed()).' / '.number_format($org->creditsIncluded()) : '—' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('dev.login-as', $user) }}" class="rounded-lg border border-white/10 px-3 py-1.5 text-xs font-semibold text-zinc-100 transition hover:bg-white/5">
                                        Log in as
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-zinc-500">No users yet — create a test user above.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </body>
</html>
