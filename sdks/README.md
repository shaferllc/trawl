# Trawl SDKs

Typed client SDKs generated from the OpenAPI 3.1 spec served at `GET /openapi.json`.
The spec is the single source of truth — credit costs come from `config/plans.php`,
so the SDKs never drift from the API or its billing.

## Generate

```bash
npm run sdks        # or: bash scripts/generate-sdks.sh
```

This dumps the spec (`php artisan openapi:dump build/openapi.json`) and runs
[openapi-generator](https://openapi-generator.tech/) for each language. Requires
`npx` and a JRE (openapi-generator runs on the JVM).

Output (git-ignored; published from CI):

- `sdks/typescript` — `@trawl/sdk` (typescript-axios)
- `sdks/python` — `trawl` (python)

## Roadmap

Parity item #15: add **PHP**, **Ruby**, and **Go** generators to
`scripts/generate-sdks.sh` to match context.dev's five-language coverage. Publish
each from CI on tagged releases, mirroring the `dply-{node,php}` parity pattern.
