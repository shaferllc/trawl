<x-layouts::marketing :title="__('Acceptable Use Policy')">
    <div class="mx-auto max-w-3xl px-6 py-16">
        <h1 class="text-4xl font-bold tracking-tight">Acceptable Use Policy</h1>
        <p class="mt-4 text-lg text-zinc-400">
            Trawl fetches the web on your behalf. You are responsible for the targets you request
            and for complying with their terms, robots directives and applicable law.
        </p>

        <div class="mt-10 space-y-8 text-zinc-300">
            <section>
                <h2 class="text-xl font-semibold text-white">You may not use Trawl to</h2>
                <ul class="mt-3 list-disc space-y-1 pl-6 text-zinc-400">
                    <li>Access systems you are not authorised to access, or bypass authentication, paywalls or access controls.</li>
                    <li>Collect personal data unlawfully, or content you have no right to process.</li>
                    <li>Overwhelm a target with requests, or evade rate limits, bans or blocklists.</li>
                    <li>Fetch internal, private or reserved network addresses (the egress guard blocks these).</li>
                    <li>Infringe intellectual property, or scrape sites that prohibit it in their terms.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-xl font-semibold text-white">How we enforce it</h2>
                <p class="mt-3 text-zinc-400">
                    We maintain an enforced domain denylist, per-target politeness limits, and the right
                    to suspend any organization that violates this policy. Suspended organizations receive
                    a <code class="rounded bg-zinc-800 px-1.5 py-0.5 font-mono text-xs">403 organization_suspended</code>
                    on every API request.
                </p>
            </section>

            <section>
                <h2 class="text-xl font-semibold text-white">Report abuse</h2>
                <p class="mt-3 text-zinc-400">
                    To report misuse of Trawl, email
                    <a href="mailto:abuse@trawl.dev" class="font-mono text-trawl-300 underline">abuse@trawl.dev</a>
                    with the offending API activity or target. We review every report.
                </p>
            </section>
        </div>
    </div>
</x-layouts::marketing>
