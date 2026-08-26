<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>API Reference · Trawl</title>
    <link rel="icon" href="/favicon.ico">
    <style>body { margin: 0; }</style>
</head>
<body>
    {{-- Interactive API reference rendered by Scalar straight from the OpenAPI
         document, so it never drifts from the routes/credit costs. --}}
    <script id="api-reference" data-url="{{ route('openapi') }}"></script>
    <script>
        var configuration = {
            theme: 'default',
            metaData: { title: 'Trawl API Reference' },
        };
        document.getElementById('api-reference').dataset.configuration =
            JSON.stringify(configuration);
    </script>
    <script src="https://cdn.jsdelivr.net/npm/@scalar/api-reference"></script>
</body>
</html>
