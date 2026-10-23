<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\Components;

use App\Core\Container;
use App\Plugins\ForumOverviewPlugin\Enums\OverviewDensity;
use App\Plugins\ForumOverviewPlugin\Enums\OverviewLayoutMode;
use App\Plugins\ForumOverviewPlugin\Infrastructure\Services\OverviewDataService;
use App\View\Components\AbstractComponent;

final class ForumOverviewComponent extends AbstractComponent
{
    private ?OverviewDataService $dataService;

    public function __construct(?OverviewDataService $dataService = null)
    {
        $this->dataService = $dataService;
    }

    public function getName(): string
    {
        return 'forum-overview';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'table-columns';
    }

    public function getDefaultProps(): array
    {
        return [
            'title' => '',
            'mode' => 'inherit',
            'density' => 'inherit',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'mode' => 'select:inherit,tabs,columns',
            'density' => 'select:inherit,comfortable,compact',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $service = $this->resolveService();
        if ($service === null) {
            return '';
        }

        $tenantKey = (string)($slots['tenant_id'] ?? ($_SESSION['tenant_id'] ?? 'default'));
        if ($tenantKey === '') {
            $tenantKey = 'default';
        }

        $roleId = isset($_SESSION['user']['role_id']) ? (int)$_SESSION['user']['role_id'] : (isset($slots['visitor_role_id']) ? (int)$slots['visitor_role_id'] : 2);
        $locale = (string)($slots['locale'] ?? (function_exists('current_locale') ? current_locale() : 'tr'));

        $p = $this->mergeProps($props);
        $customSettings = null;
        $instanceKey = (string)($slots['widget_id'] ?? ($props['widget_id'] ?? 'primary'));

        if (($p['mode'] ?? 'inherit') !== 'inherit' || ($p['density'] ?? 'inherit') !== 'inherit' || !empty($p['enabled_tabs']) || !empty($p['title'])) {
            $baseSettings = $service->getSettings($tenantKey);
            $mode = ($p['mode'] ?? 'inherit') !== 'inherit' ? (OverviewLayoutMode::tryFrom($p['mode']) ?? $baseSettings->mode) : $baseSettings->mode;
            $density = ($p['density'] ?? 'inherit') !== 'inherit' ? (OverviewDensity::tryFrom($p['density']) ?? $baseSettings->density) : $baseSettings->density;

            $arr = $baseSettings->toArray();
            $arr['mode'] = $mode->value;
            $arr['density'] = $density->value;
            if (!empty($p['enabled_tabs']) && is_array($p['enabled_tabs'])) {
                $arr['enabled_tabs'] = $p['enabled_tabs'];
            }
            if (!empty($p['title']) && is_string($p['title'])) {
                $arr['titles'][$locale] = $p['title'];
            }
            $customSettings = \App\Plugins\ForumOverviewPlugin\DTO\OverviewSettings::fromArray($arr);
        }

        return $service->renderOverview($tenantKey, $roleId, $locale, $customSettings, false, $instanceKey);
    }

    private function resolveService(): ?OverviewDataService
    {
        if ($this->dataService !== null) {
            return $this->dataService;
        }

        if (function_exists('app') && app()->has(OverviewDataService::class)) {
            return $this->dataService = app(OverviewDataService::class);
        }

        if (Container::getInstance()->has(OverviewDataService::class)) {
            return $this->dataService = Container::getInstance()->get(OverviewDataService::class);
        }

        return null;
    }
}
