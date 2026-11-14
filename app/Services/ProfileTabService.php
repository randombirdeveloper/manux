<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Enums\HttpHeader;
use App\Http\Htmx\HtmxRequestContext;
use App\Http\Psr7Request;
use App\View\TemplateEngine;

final class ProfileTabService
{
    public const array ALLOWED_TABS = [
        'threads',
        'posts',
        'lists',
        'followers',
        'friends',
        'visitors',
        'about',
    ];

    public static function normalizeTab(?string $tab): string
    {
        $normalized = strtolower(trim((string)$tab));
        if ($normalized !== '' && in_array($normalized, self::ALLOWED_TABS, true)) {
            return $normalized;
        }

        return 'threads';
    }

    public static function isPartialRequest(Psr7Request $request): bool
    {
        $htmx = HtmxRequestContext::fromRequest($request);
        if ($htmx->isBoostedNavigation()) {
            return false;
        }

        $params = $request->getQueryParams();
        if (isset($params['tab_partial']) || isset($params['partial'])) {
            return true;
        }

        if ($htmx->isFragment()) {
            return true;
        }

        return strtolower($request->getHeaderLine(HttpHeader::XRequestedWith->value)) === 'xmlhttprequest';
    }

    public static function renderTabPane(TemplateEngine $view, string $tab, array $viewData): string
    {
        $validTab = self::normalizeTab($tab);
        return $view->render("user/partials/tabs/tab-{$validTab}", $viewData);
    }
}
