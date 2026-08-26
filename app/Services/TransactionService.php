<?php

namespace App\Services;

use Illuminate\Support\Str;

class TransactionService
{
    public function __construct(private readonly BrandService $brands) {}

    /**
     * Known payment-processor prefixes that wrap a merchant name on a bank
     * statement descriptor.
     *
     * @var list<string>
     */
    private const PREFIXES = [
        'SQ *', 'SQ*', 'TST*', 'TST* ', 'PAYPAL *', 'PP*', 'PP *', 'PAYPAL*',
        'SP ', 'SP*', 'IC* ', 'IC*', 'CKE*', 'WPY*', 'WL *', 'GOOGLE *', 'AMZN MKTP',
        'AMAZON.COM*', 'AMZN.COM/BILL', 'CASH APP*', 'VENMO PAYMENT', 'STRIPE *',
    ];

    /**
     * US state two-letter codes, as a regex alternation, for trailing-location stripping.
     */
    private const STATES = 'AL|AK|AZ|AR|CA|CO|CT|DE|FL|GA|HI|ID|IL|IN|IA|KS|KY|LA|ME|MD|MA|MI|MN|MS|MO|MT|NE|NV|NH|NJ|NM|NY|NC|ND|OH|OK|OR|PA|RI|SC|SD|TN|TX|UT|VT|VA|WA|WV|WI|WY|DC';

    /**
     * Identify the merchant behind a bank-statement descriptor: strip processor
     * prefixes/suffixes and trailing location noise, guess a domain and attempt
     * a brand lookup.
     *
     * @return array{descriptor: string, merchant: string, guessed_domain: string, brand: array<string, mixed>|null}
     */
    public function identify(string $descriptor): array
    {
        $merchant = $this->clean($descriptor);
        $slug = $this->slug($merchant);
        $domain = "{$slug}.com";

        $brand = null;
        if ($slug !== '') {
            try {
                $brand = $this->brands->profile($domain);
            } catch (\Throwable) {
                $brand = null;
            }
        }

        return [
            'descriptor' => $descriptor,
            'merchant' => $merchant,
            'guessed_domain' => $domain,
            'brand' => $brand,
        ];
    }

    /**
     * Reduce a raw descriptor to a clean merchant name.
     */
    public function clean(string $descriptor): string
    {
        $value = trim($descriptor);

        // Strip a leading known processor prefix (case-insensitive).
        foreach (self::PREFIXES as $prefix) {
            if (Str::startsWith(Str::upper($value), Str::upper($prefix))) {
                $value = trim(Str::substr($value, Str::length($prefix)));
                break;
            }
        }

        $upper = Str::upper($value);

        // Replace processor separators with spaces so trailing refs detach.
        $upper = (string) preg_replace('/[*#]+/', ' ', $upper);
        $upper = trim((string) preg_replace('/\s+/', ' ', $upper));

        // Drop trailing URLs / generic noise tokens.
        $upper = (string) preg_replace('/\s*\b(WWW\.[A-Z0-9.\-]+|HTTPS?:\/\/\S+)$/', '', $upper);

        // Drop trailing phone numbers.
        $upper = (string) preg_replace('/\s+\d{3}[-.\s]?\d{3}[-.\s]?\d{4}\b/', '', $upper);

        // Drop a trailing reference token that contains a digit (e.g. "2A4B5", "0345").
        $upper = trim((string) preg_replace('/\s+[A-Z0-9]*\d[A-Z0-9]*$/', '', $upper));

        // Drop a trailing "CITY ST" / "ST" location (US state two-letter code).
        $states = self::STATES;
        $upper = (string) preg_replace('/[,\s]+(?:[A-Z]+\s+)?('.$states.')$/', '', $upper);
        // A bare trailing state with no preceding city.
        $upper = (string) preg_replace('/[,\s]+('.$states.')$/', '', $upper);

        // Drop trailing store / reference numbers (e.g. "#1234", " 0345").
        $upper = (string) preg_replace('/\s+#?\d{2,}$/', '', $upper);

        $upper = trim((string) preg_replace('/\s+/', ' ', $upper));

        if ($upper === '') {
            $upper = Str::upper(trim($descriptor));
        }

        return Str::headline(Str::lower($upper));
    }

    /**
     * Build a domain slug from a merchant name.
     */
    private function slug(string $merchant): string
    {
        return Str::of($merchant)->lower()->replaceMatches('/[^a-z0-9]+/', '')->toString();
    }
}
