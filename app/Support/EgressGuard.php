<?php

namespace App\Support;

use App\Exceptions\EgressException;

/**
 * SSRF guard for outbound fetches. Validates that a user-supplied URL uses an
 * allowed scheme and resolves only to public IP addresses — blocking loopback,
 * private, link-local and otherwise-reserved ranges (including the cloud
 * metadata endpoint 169.254.169.254).
 */
class EgressGuard
{
    /** @var list<string> */
    public const ALLOWED_SCHEMES = ['http', 'https'];

    /**
     * Hostname → IP resolver. Swappable in tests via resolveUsing().
     *
     * @var (callable(string): list<string>)|null
     */
    private static $resolver = null;

    /**
     * Override the DNS resolver (used by tests). Pass null to restore default.
     *
     * @param  (callable(string): list<string>)|null  $resolver
     */
    public static function resolveUsing(?callable $resolver): void
    {
        self::$resolver = $resolver;
    }

    /**
     * Assert that the given URL is safe to fetch, or throw.
     *
     * @throws EgressException
     */
    public static function assertAllowed(string $url): void
    {
        $parts = parse_url($url);

        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            throw new EgressException("Refusing to fetch malformed URL: {$url}");
        }

        $scheme = strtolower($parts['scheme']);
        if (! in_array($scheme, self::ALLOWED_SCHEMES, true)) {
            throw new EgressException("Refusing to fetch {$scheme}:// URL — only http/https are allowed.");
        }

        $host = trim($parts['host'], '[]'); // strip brackets from IPv6 literals

        if (self::isDenied($host)) {
            throw new EgressException("Refusing to fetch {$url} — domain is blocked by policy.");
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : self::resolve($host);

        if ($ips === []) {
            throw new EgressException("Refusing to fetch {$url} — host did not resolve.");
        }

        foreach ($ips as $ip) {
            if (! self::isPublicIp($ip)) {
                throw new EgressException("Refusing to fetch {$url} — host resolves to a private or reserved address ({$ip}).");
            }
        }
    }

    /**
     * Whether the host matches the configured denylist — either exactly or as a
     * subdomain of a denied domain.
     */
    private static function isDenied(string $host): bool
    {
        $host = strtolower(rtrim($host, '.'));

        /** @var list<string> $denied */
        $denied = config('trawl.denied_domains', []);

        foreach ($denied as $domain) {
            $domain = strtolower(trim((string) $domain));

            if ($domain !== '' && ($host === $domain || str_ends_with($host, '.'.$domain))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private static function resolve(string $host): array
    {
        $resolver = self::$resolver ?? static fn (string $h): array => gethostbynamel($h) ?: [];

        return array_values($resolver($host));
    }

    /**
     * A public, routable address — not private (RFC1918/ULA) and not reserved
     * (loopback, link-local incl. 169.254.169.254, multicast, etc.).
     */
    private static function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
        ) !== false;
    }
}
