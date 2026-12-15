<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>YetAnotherPress REST API v1 — Interactive OpenAPI 3.1 Reference</title>
    <style>
        body { margin: 0; font-family: system-ui, -apple-system, sans-serif; }
        .yap-api-bar {
            background: #0b1e1c; color: #e2e8f0; padding: 10px 20px;
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
            border-bottom: 1px solid #134e4a; font-size: 13px;
        }
        .yap-api-bar a { color: #5eead4; text-decoration: none; font-weight: 700; margin-left: 14px; }
        .yap-api-bar a:hover { text-decoration: underline; }
    </style>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="icon" href="/favicon.ico" sizes="any">
</head>
<body>
    <div class="yap-api-bar">
        <div><strong style="color:#ffffff;">YetAnotherPress REST API v1</strong> · Interactive OpenAPI 3.1 Reference</div>
        <div>
            <a href="/">← Back to Site</a>
            <a href="/api/v1/openapi.json" target="_blank">Raw openapi.json ↗</a>
            <a href="https://github.com/YAP-Tamo/YetAnotherPress" target="_blank" rel="noopener">⭐ GitHub</a>
        </div>
    </div>
    <script id="api-reference" data-url="{{ url('/api/v1/openapi.json') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/@scalar/api-reference"></script>
</body>
</html>