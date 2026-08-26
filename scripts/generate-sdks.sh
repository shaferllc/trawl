#!/usr/bin/env bash
#
# Generate typed SDKs from the Trawl OpenAPI 3.1 spec.
#
# The spec is the single source of truth (credit costs are read from
# config/plans.php), so the SDKs never drift from the API or billing.
#
# Requires: PHP (artisan) + npx (@openapitools/openapi-generator-cli, which needs
# a JRE). Run from the project root: `npm run sdks` or `bash scripts/generate-sdks.sh`.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
SPEC="$ROOT/build/openapi.json"
OUT="$ROOT/sdks"
GEN="npx --yes @openapitools/openapi-generator-cli"

echo "→ Dumping OpenAPI spec…"
php "$ROOT/artisan" openapi:dump "$SPEC"

echo "→ Generating TypeScript SDK (typescript-axios)…"
$GEN generate \
  -i "$SPEC" \
  -g typescript-axios \
  -o "$OUT/typescript" \
  --additional-properties=npmName=@trawl/sdk,supportsES6=true,withSeparateModelsAndApi=true,apiPackage=api,modelPackage=models

echo "→ Generating Python SDK (python)…"
$GEN generate \
  -i "$SPEC" \
  -g python \
  -o "$OUT/python" \
  --additional-properties=packageName=trawl,projectName=trawl-sdk

echo "✓ SDKs generated under $OUT/{typescript,python}"
echo "  (Parity roadmap #15: add php, ruby, go generators here next.)"
