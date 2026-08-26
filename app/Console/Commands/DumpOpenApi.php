<?php

namespace App\Console\Commands;

use App\Support\OpenApiGenerator;
use Illuminate\Console\Command;

/**
 * Writes the OpenAPI 3.1 document to disk so SDK codegen can run without a live
 * server. The document is the same one served at GET /openapi.json.
 */
class DumpOpenApi extends Command
{
    protected $signature = 'openapi:dump {path=build/openapi.json}';

    protected $description = 'Write the OpenAPI 3.1 spec to a file for SDK generation.';

    public function handle(OpenApiGenerator $generator): int
    {
        $path = $this->argument('path');

        if (! str_starts_with($path, '/')) {
            $path = base_path($path);
        }

        $dir = dirname($path);

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents(
            $path,
            json_encode($generator->generate(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL,
        );

        $this->info("OpenAPI spec written to {$path}");

        return self::SUCCESS;
    }
}
