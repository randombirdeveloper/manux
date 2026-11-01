<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\Controllers;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\ForumOverviewPlugin\Enums\OverviewBlock;
use App\Plugins\ForumOverviewPlugin\ForumOverviewPlugin;
use App\Plugins\ForumOverviewPlugin\Infrastructure\Services\OverviewDataService;
use App\View\TemplateEngine;

final class ForumOverviewPublicController
{
    public function __construct(
        private readonly OverviewDataService $dataService,
        private readonly TemplateEngine $templateEngine = new TemplateEngine()
    ) {
    }

    public function fragment(Psr7Request $request): Psr7Response
    {
        $hasRuntime = function_exists('app') && (
            app()->has(\Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface::class)
            || app()->has(\Framework\Contracts\Extension\ExtensionRuntimeInterface::class)
            || app()->has(\Framework\Contracts\Extension\CompiledRuntimeSnapshot::class)
        );
        $isActive = \App\View\Components\ComponentRegistry::getInstance()->has('forum-overview')
            && (!$hasRuntime || plugin_active('forum_overview') || plugin_active('ForumOverviewPlugin'));
        if (!$isActive) {
            $html = $this->templateEngine->render('errors/content-missing', [
                'title' => __('errors.not_found'),
                'message' => __('errors.not_found'),
            ]);
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $queryParams = $request->getQueryParams();
        $tab = isset($queryParams['tab']) && is_string($queryParams['tab']) ? trim($queryParams['tab']) : '';

        $tenantKey = (string)($request->getAttribute('tenant_id') ?? ($_SESSION['tenant_id'] ?? 'default'));
        if ($tenantKey === '') {
            $tenantKey = 'default';
        }

        $settings = $this->dataService->getSettings($tenantKey);
        $validBlocks = OverviewBlock::allValues();

        if ($tab === '' || !in_array($tab, $validBlocks, true) || !in_array($tab, $settings->enabledTabs, true)) {
            $html = $this->templateEngine->render('errors/content-missing', [
                'title' => __('errors.not_found'),
                'message' => __('errors.not_found'),
            ]);
            return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $roleId = isset($_SESSION['user']['role_id']) ? (int)$_SESSION['user']['role_id'] : 2;
        $snapshot = $this->dataService->getSnapshot($tenantKey, $roleId, $settings);
        $locale = (string)($request->getAttribute('locale') ?? ($queryParams['lang'] ?? (function_exists('current_locale') ? current_locale() : 'tr')));
        if ($locale === '') {
            $locale = 'tr';
        }

        $html = $this->templateEngine->render('plugin.forum_overview::public/tab_content', [
            'blockKey' => $tab,
            'settings' => $settings,
            'snapshot' => $snapshot,
            'avatarProvider' => $this->dataService->getAvatarProvider(),
            'templateEngine' => $this->templateEngine,
            'locale' => $locale,
        ]);

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
