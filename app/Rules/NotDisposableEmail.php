<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

/**
 * Rejects sign-ups from known disposable / throwaway email providers as a
 * front-line free-tier anti-farming guard. The denylist is configured in
 * config/trawl.php under anti_farming.disposable_email_domains.
 */
class NotDisposableEmail implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! str_contains($value, '@')) {
            return;
        }

        $domain = Str::lower(Str::afterLast($value, '@'));

        /** @var array<int, string> $disposable */
        $disposable = config('trawl.anti_farming.disposable_email_domains', []);

        if (in_array($domain, $disposable, true)) {
            $fail('Please use a permanent email address — disposable email providers are not allowed.');
        }
    }
}
