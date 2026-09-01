<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Psr7Request;
use App\Http\Psr7Response;

class SwaggerUiController
{
    public function index(Psr7Request $request): Psr7Response
    {
        $html = '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>' . htmlspecialchars(__('openapi.swagger_title')) . '</title>
    <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5/swagger-ui.css" />
</head>
<body class="bg-slate-900">
    <div id="swagger-ui" data-spec-url="/api/docs/spec"></div>
    <script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
    <script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-standalone-preset.js"></script>
    <script>
        window.onload = function() {
            var el = document.getElementById("swagger-ui");
            var specUrl = el ? el.dataset.specUrl : "/api/docs/spec";
            window.ui = SwaggerUIBundle({
                url: specUrl,
                dom_id: "#swagger-ui",
                deepLinking: true,
                presets: [
                    SwaggerUIBundle.presets.apis,
                    SwaggerUIStandalonePreset
                ],
                plugins: [
                    SwaggerUIBundle.plugins.DownloadUrl
                ],
                layout: "StandaloneLayout"
            });
        };
    </script>
</body>
</html>';

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    public function spec(Psr7Request $request): Psr7Response
    {
        $yamlPath = __DIR__ . '/../../../docs/openapi.yaml';
        $content = file_exists($yamlPath) ? (string)file_get_contents($yamlPath) : '';

        return new Psr7Response(200, ['Content-Type' => 'text/yaml; charset=utf-8'], $content);
    }
}
