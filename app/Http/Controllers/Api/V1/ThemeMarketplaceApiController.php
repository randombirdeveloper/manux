<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\View\Theme\ThemeCompiler;
use App\View\Theme\ThemeLicensingEngine;
use App\View\Theme\ThemeMarketplaceClient;

class ThemeMarketplaceApiController extends ApiController
{
    private ThemeMarketplaceClient $marketplaceClient;
    private ThemeLicensingEngine $licensingEngine;
    private ThemeCompiler $compiler;

    public function __construct(
        ?ThemeMarketplaceClient $marketplaceClient = null,
        ?ThemeLicensingEngine $licensingEngine = null,
        ?ThemeCompiler $compiler = null
    ) {
        $this->marketplaceClient = $marketplaceClient ?? new ThemeMarketplaceClient();
        $this->licensingEngine = $licensingEngine ?? new ThemeLicensingEngine();
        $this->compiler = $compiler ?? new ThemeCompiler();
    }

    public function marketplace(Psr7Request $request): Psr7Response
    {
        $themes = $this->marketplaceClient->getFeaturedThemes();
        return $this->jsonResponse(['themes' => $themes]);
    }

    public function verifyLicense(Psr7Request $request): Psr7Response
    {
        $data = json_decode((string)$request->getBody(), true) ?? [];
        $slug = $data['theme'] ?? '';
        $key = $data['license_key'] ?? '';

        if (empty($slug) || empty($key)) {
            return $this->jsonError(__('validation.required', ['field' => 'license_key']), 422);
        }

        $verified = $this->licensingEngine->verifyLicense($slug, $key);
        if (!$verified) {
            return $this->jsonError(__('theme.license_invalid'), 400);
        }

        return $this->jsonResponse([
            'message' => __('theme.license_valid'),
            'theme' => $slug,
            'status' => 'verified',
        ]);
    }

    public function compile(Psr7Request $request): Psr7Response
    {
        $data = json_decode((string)$request->getBody(), true) ?? [];
        $slug = $data['theme'] ?? 'default';

        $filePath = $this->compiler->compileThemeCss($slug);

        return $this->jsonResponse([
            'message' => __('theme.compiled_success'),
            'file' => $filePath,
        ]);
    }

    public function liveSync(Psr7Request $request): Psr7Response
    {
        $ssePayload = "event: theme_sync\ndata: " . json_encode(['timestamp' => time(), 'status' => 'synced']) . "\n\n";
        return new Psr7Response(200, ['Content-Type' => 'text/event-stream', 'Cache-Control' => 'no-cache'], $ssePayload);
    }
}

