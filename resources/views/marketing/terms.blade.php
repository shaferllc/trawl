<x-layouts::marketing :title="__('Terms of Service')">
    <div class="mx-auto max-w-3xl px-6 py-16">
        <h1 class="text-4xl font-bold tracking-tight">Terms of Service</h1>
        <p class="mt-4 text-lg text-zinc-400">
            These terms govern your use of Trawl. By creating an account or calling the API you
            agree to them and to our <a href="{{ route('aup') }}" class="underline">Acceptable Use Policy</a>.
        </p>

        <div class="mt-10 space-y-8 text-zinc-300">
            <section>
                <h2 class="text-xl font-semibold text-white">1. The service</h2>
                <p class="mt-3 text-zinc-400">
                    Trawl fetches and structures publicly available web data on your behalf. We provide
                    the API "as is" and do not warrant that any particular target will be reachable or
                    that results will be complete or error-free.
                </p>
            </section>

            <section>
                <h2 class="text-xl font-semibold text-white">2. Acceptable use</h2>
                <p class="mt-3 text-zinc-400">
                    You must comply with the <a href="{{ route('aup') }}" class="underline">Acceptable Use Policy</a>.
                    We may suspend or terminate organizations that abuse the service, target prohibited
                    systems, or attempt to evade the egress guard, rate limits or billing.
                </p>
            </section>

            <section>
                <h2 class="text-xl font-semibold text-white">3. Plans, credits & billing</h2>
                <p class="mt-3 text-zinc-400">
                    Paid plans include a monthly credit allowance that resets each billing period.
                    Usage beyond the allowance is billed as overage at your plan's rate, up to your
                    plan's ceiling. Free plans are hard-capped at their allowance. Charges are
                    non-refundable except where required by law.
                </p>
            </section>

            <section>
                <h2 class="text-xl font-semibold text-white">4. Data & responsibility</h2>
                <p class="mt-3 text-zinc-400">
                    You are responsible for the targets you request and for your right to access and
                    process the data returned. You are responsible for keeping your API keys secret.
                </p>
            </section>

            <section>
                <h2 class="text-xl font-semibold text-white">5. Changes</h2>
                <p class="mt-3 text-zinc-400">
                    We may update these terms or deprecate API endpoints. Deprecated endpoints carry
                    <code>Sunset</code> headers with advance notice. Material changes will be communicated
                    to account owners.
                </p>
            </section>

            <p class="pt-4 text-sm text-zinc-500">Questions? Contact abuse@trawl.dev.</p>
        </div>
    </div>
</x-layouts::marketing>
