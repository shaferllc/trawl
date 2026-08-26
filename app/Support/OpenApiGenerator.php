<?php

namespace App\Support;

/**
 * Builds the OpenAPI 3.1 document for the Trawl API from a single curated
 * endpoint catalog. Credit costs are read from config/plans.php so the spec
 * stays in sync with billing, and the result is the source of truth that also
 * drives the published docs and generated SDKs.
 */
class OpenApiGenerator
{
    /**
     * @return array<string, mixed>
     */
    public function generate(): array
    {
        $paths = [];

        foreach ($this->endpoints() as $endpoint) {
            $method = strtolower($endpoint['method']);
            $operation = [
                'summary' => $endpoint['summary'],
                'tags' => [$endpoint['tag']],
                'operationId' => $endpoint['id'],
                'responses' => $this->responsesFor($endpoint),
            ];

            if (($endpoint['cost'] ?? null) !== null) {
                $operation['x-credit-cost'] = $endpoint['cost'];
            }

            if (! ($endpoint['public'] ?? false)) {
                $operation['security'] = [['bearerAuth' => []]];
            }

            $parameters = $this->pathParams($endpoint['pathParams'] ?? []);

            if (! empty($endpoint['query'])) {
                $parameters = array_merge($parameters, $this->queryParams($endpoint['query']));
            }

            if ($parameters !== []) {
                $operation['parameters'] = $parameters;
            }

            if (! empty($endpoint['body'])) {
                $operation['requestBody'] = $this->requestBody($endpoint['body']);
            }

            $paths[$endpoint['path']][$method] = $operation;
        }

        return [
            'openapi' => '3.1.0',
            'info' => [
                'title' => 'Trawl API',
                'version' => '1.0.0',
                'description' => 'Scrape, enrich and understand the web. Responses are wrapped as '
                    .'`{ "data": …, "credits": { "cost", "remaining" } }`; errors as `{ "error": { "code", "message" } }`.',
            ],
            'servers' => [
                ['url' => rtrim((string) config('app.url'), '/'), 'description' => 'This instance'],
            ],
            'security' => [['bearerAuth' => []]],
            'tags' => [
                ['name' => 'Web', 'description' => 'Scraping, crawling and page data.'],
                ['name' => 'Brand', 'description' => 'Brand, company and classification data.'],
                ['name' => 'Account', 'description' => 'Account, usage and jobs.'],
                ['name' => 'Logo Link', 'description' => 'Public, embeddable logo images.'],
            ],
            'paths' => $paths,
            'components' => $this->components(),
        ];
    }

    /**
     * The full endpoint catalog. `cost` is resolved from config so it never
     * drifts from billing.
     *
     * @return list<array<string, mixed>>
     */
    private function endpoints(): array
    {
        $cost = fn (string $key): ?int => $this->costFor($key);

        return [
            ['id' => 'me', 'method' => 'GET', 'path' => '/v1/me', 'tag' => 'Account', 'cost' => 0,
                'summary' => 'Current plan, rate limit and credit usage.'],
            ['id' => 'getJob', 'method' => 'GET', 'path' => '/v1/jobs/{id}', 'tag' => 'Account', 'cost' => 0,
                'summary' => 'Poll an async job for status and result.',
                'query' => [], 'pathParams' => ['id']],

            ['id' => 'scrape', 'method' => 'POST', 'path' => '/v1/scrape', 'tag' => 'Web', 'cost' => $cost('scrape'),
                'summary' => 'URL → clean markdown or HTML with title and metadata.',
                'body' => ['url' => 'required', 'format' => 'markdown|html', 'render' => 'bool', 'cache' => 'bool']],
            ['id' => 'html', 'method' => 'POST', 'path' => '/v1/html', 'tag' => 'Web', 'cost' => $cost('html'),
                'summary' => 'URL → denoised HTML.', 'body' => ['url' => 'required', 'render' => 'bool']],
            ['id' => 'images', 'method' => 'POST', 'path' => '/v1/images', 'tag' => 'Web', 'cost' => $cost('images'),
                'summary' => 'Extract images from a page.', 'body' => ['url' => 'required']],
            ['id' => 'links', 'method' => 'POST', 'path' => '/v1/links', 'tag' => 'Web', 'cost' => $cost('links'),
                'summary' => 'Extract internal and external links.', 'body' => ['url' => 'required']],
            ['id' => 'metadata', 'method' => 'POST', 'path' => '/v1/metadata', 'tag' => 'Web', 'cost' => $cost('metadata'),
                'summary' => 'Page metadata (OG, Twitter, headings).', 'body' => ['url' => 'required']],
            ['id' => 'sitemap', 'method' => 'GET', 'path' => '/v1/sitemap', 'tag' => 'Web', 'cost' => $cost('sitemap'),
                'summary' => 'Discover and parse a site\'s sitemaps.', 'query' => ['domain' => 'required']],
            ['id' => 'crawl', 'method' => 'POST', 'path' => '/v1/crawl', 'tag' => 'Web', 'cost' => $cost('crawl'),
                'summary' => 'Async same-host crawl → 202 + job_id.',
                'body' => ['url' => 'required', 'max_pages' => 'int', 'callback_url' => 'url'], 'async' => true],
            ['id' => 'jsonld', 'method' => 'POST', 'path' => '/v1/jsonld', 'tag' => 'Web', 'cost' => $cost('jsonld'),
                'summary' => 'Extract raw JSON-LD / microdata structured data.', 'body' => ['url' => 'required']],
            ['id' => 'extract', 'method' => 'POST', 'path' => '/v1/extract', 'tag' => 'Web', 'cost' => $cost('extract'),
                'summary' => 'Schema-driven structured extraction (field-map → typed JSON).',
                'body' => ['url' => 'required', 'schema' => 'required']],
            ['id' => 'screenshot', 'method' => 'GET', 'path' => '/v1/screenshot', 'tag' => 'Web', 'cost' => $cost('screenshot'),
                'summary' => 'Render and screenshot a page.',
                'query' => ['url' => 'required', 'width' => 'int', 'height' => 'int', 'full_page' => 'bool']],
            ['id' => 'query', 'method' => 'POST', 'path' => '/v1/query', 'tag' => 'Web', 'cost' => $cost('query'),
                'summary' => 'Natural-language question about a page.',
                'body' => ['url' => 'required', 'question' => 'required']],

            ['id' => 'brand', 'method' => 'POST', 'path' => '/v1/brand', 'tag' => 'Brand', 'cost' => $cost('brand'),
                'summary' => 'Full brand profile: logos, colors, fonts, socials.',
                'body' => ['domain' => 'string', 'email' => 'string', 'company' => 'string']],
            ['id' => 'logo', 'method' => 'GET', 'path' => '/v1/logo', 'tag' => 'Brand', 'cost' => $cost('logo'),
                'summary' => 'Best logo URL for a domain (+ candidates).', 'query' => ['domain' => 'required']],
            ['id' => 'companyColors', 'method' => 'POST', 'path' => '/v1/company/colors', 'tag' => 'Brand', 'cost' => $cost('company.colors'),
                'summary' => 'Brand colors for a company.', 'body' => ['domain' => 'required']],
            ['id' => 'companyDescription', 'method' => 'POST', 'path' => '/v1/company/description', 'tag' => 'Brand', 'cost' => $cost('company.description'),
                'summary' => 'Company description.', 'body' => ['domain' => 'required']],
            ['id' => 'companySocials', 'method' => 'POST', 'path' => '/v1/company/socials', 'tag' => 'Brand', 'cost' => $cost('company.socials'),
                'summary' => 'Company social profile links.', 'body' => ['domain' => 'required']],
            ['id' => 'companyFonts', 'method' => 'POST', 'path' => '/v1/company/fonts', 'tag' => 'Brand', 'cost' => $cost('company.fonts'),
                'summary' => 'Font stack for a company.', 'body' => ['domain' => 'required']],
            ['id' => 'companyStyleguide', 'method' => 'POST', 'path' => '/v1/company/styleguide', 'tag' => 'Brand', 'cost' => $cost('company.styleguide'),
                'summary' => 'Consolidated brand style guide.', 'body' => ['domain' => 'required']],
            ['id' => 'companyAddress', 'method' => 'POST', 'path' => '/v1/company/address', 'tag' => 'Brand', 'cost' => $cost('company.address'),
                'summary' => 'Business address for a company.', 'body' => ['domain' => 'required']],
            ['id' => 'classifyNaics', 'method' => 'POST', 'path' => '/v1/classify/naics', 'tag' => 'Brand', 'cost' => $cost('classify.naics'),
                'summary' => 'NAICS classification.', 'body' => ['domain' => 'string', 'company' => 'string']],
            ['id' => 'classifySic', 'method' => 'POST', 'path' => '/v1/classify/sic', 'tag' => 'Brand', 'cost' => $cost('classify.sic'),
                'summary' => 'SIC classification.', 'body' => ['domain' => 'string', 'company' => 'string']],
            ['id' => 'transaction', 'method' => 'POST', 'path' => '/v1/transaction', 'tag' => 'Brand', 'cost' => $cost('transaction'),
                'summary' => 'Identify a brand from a transaction descriptor.', 'body' => ['descriptor' => 'required']],

            ['id' => 'logoLink', 'method' => 'GET', 'path' => '/logo/{domain}', 'tag' => 'Logo Link', 'public' => true,
                'summary' => 'Public, embeddable logo image — 302 redirect to the best logo.',
                'query' => ['token' => 'required'], 'pathParams' => ['domain']],
        ];
    }

    private function costFor(string $key): ?int
    {
        $value = config("plans.credit_costs.{$key}");

        return is_int($value) ? $value : null;
    }

    /**
     * @param  list<string>  $names
     * @return list<array<string, mixed>>
     */
    private function pathParams(array $names): array
    {
        return array_map(fn (string $name): array => [
            'name' => $name,
            'in' => 'path',
            'required' => true,
            'schema' => ['type' => 'string'],
        ], $names);
    }

    /**
     * @param  array<string, string>  $query
     * @return list<array<string, mixed>>
     */
    private function queryParams(array $query): array
    {
        $params = [];

        foreach ($query as $name => $rule) {
            $params[] = [
                'name' => $name,
                'in' => 'query',
                'required' => str_contains($rule, 'required'),
                'schema' => ['type' => $this->typeFromRule($rule)],
            ];
        }

        return $params;
    }

    /**
     * @param  array<string, string>  $body
     * @return array<string, mixed>
     */
    private function requestBody(array $body): array
    {
        $properties = [];
        $required = [];

        foreach ($body as $name => $rule) {
            $properties[$name] = ['type' => $this->typeFromRule($rule)];

            if (str_contains($rule, 'required')) {
                $required[] = $name;
            }
        }

        $schema = ['type' => 'object', 'properties' => $properties];

        if ($required !== []) {
            $schema['required'] = $required;
        }

        return [
            'required' => true,
            'content' => ['application/json' => ['schema' => $schema]],
        ];
    }

    private function typeFromRule(string $rule): string
    {
        return match (true) {
            str_contains($rule, 'int') => 'integer',
            str_contains($rule, 'bool') => 'boolean',
            default => 'string',
        };
    }

    /**
     * @param  array<string, mixed>  $endpoint
     * @return array<string, mixed>
     */
    private function responsesFor(array $endpoint): array
    {
        $ok = ($endpoint['async'] ?? false)
            ? ['202' => ['description' => 'Job accepted', 'content' => $this->jsonRef('JobAccepted')]]
            : ['200' => ['description' => 'Success', 'content' => $this->jsonRef('Success')]];

        if ($endpoint['public'] ?? false) {
            return [
                '302' => ['description' => 'Redirect to the resolved logo image'],
                '401' => ['description' => 'Invalid token', 'content' => $this->jsonRef('Error')],
                '402' => ['description' => 'Quota exceeded', 'content' => $this->jsonRef('Error')],
            ];
        }

        return $ok + [
            '401' => ['description' => 'Missing or invalid API key', 'content' => $this->jsonRef('Error')],
            '402' => ['description' => 'Out of credits', 'content' => $this->jsonRef('Error')],
            '422' => ['description' => 'Invalid parameters', 'content' => $this->jsonRef('Error')],
            '429' => ['description' => 'Rate limited', 'content' => $this->jsonRef('Error')],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function jsonRef(string $schema): array
    {
        return ['application/json' => ['schema' => ['$ref' => "#/components/schemas/{$schema}"]]];
    }

    /**
     * @return array<string, mixed>
     */
    private function components(): array
    {
        return [
            'securitySchemes' => [
                'bearerAuth' => [
                    'type' => 'http',
                    'scheme' => 'bearer',
                    'description' => 'A Trawl API key: `Authorization: Bearer tk_live_…`.',
                ],
            ],
            'schemas' => [
                'Success' => [
                    'type' => 'object',
                    'properties' => [
                        'data' => ['type' => 'object'],
                        'credits' => [
                            'type' => 'object',
                            'properties' => [
                                'cost' => ['type' => 'integer'],
                                'remaining' => ['type' => 'integer'],
                                'cached' => ['type' => 'boolean'],
                            ],
                        ],
                    ],
                ],
                'JobAccepted' => [
                    'type' => 'object',
                    'properties' => [
                        'data' => [
                            'type' => 'object',
                            'properties' => [
                                'job_id' => ['type' => 'string'],
                                'status' => ['type' => 'string'],
                            ],
                        ],
                    ],
                ],
                'Error' => [
                    'type' => 'object',
                    'properties' => [
                        'error' => [
                            'type' => 'object',
                            'properties' => [
                                'code' => ['type' => 'string'],
                                'message' => ['type' => 'string'],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
