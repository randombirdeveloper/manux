<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\Controllers;

use App\Http\Controllers\Admin\AbstractAdminController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Plugins\ForumOverviewPlugin\DTO\OverviewSettings;
use App\Plugins\ForumOverviewPlugin\Enums\OverviewBlock;
use App\Plugins\ForumOverviewPlugin\Infrastructure\Services\OverviewDataService;
use Throwable;

final class AdminForumOverviewController extends AbstractAdminController
{
    private ?CategoryRepositoryInterface $categoryRepo;

    public function __construct(
        private readonly OverviewDataService $dataService,
        AdminResponder $responder,
        Translator $translator,
        ?CategoryRepositoryInterface $categoryRepo = null
    ) {
        parent::__construct($responder, $translator);
        $this->categoryRepo = $categoryRepo;
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $tenantKey = (string)($request->getAttribute('tenant_id') ?? 'default');
        if ($tenantKey === '') {
            $tenantKey = 'default';
        }

        $settings = $this->dataService->getSettings($tenantKey);
        $categories = $this->loadCategories();

        $previewHtml = '';
        try {
            $previewHtml = $this->dataService->renderOverview(
                $tenantKey,
                1,
                $this->translator->getLocale(),
                $settings,
                true
            );
        } catch (Throwable) {
            $previewHtml = '';
        }

        return $this->render('plugin.forum_overview::admin/settings', [
            'pageTitle' => $this->trans('plugins.forum_overview.admin_title'),
            'activeRoute' => 'forum_overview',
            'settings' => $settings,
            'overviewBlocks' => OverviewBlock::cases(),
            'previewHtml' => $previewHtml,
            'categories' => $categories,
            'tenantKey' => $tenantKey,
        ]);
    }

    public function update(Psr7Request $request): Psr7Response
    {
        $tenantKey = (string)($request->getAttribute('tenant_id') ?? 'default');
        if ($tenantKey === '') {
            $tenantKey = 'default';
        }

        $body = $this->getRequestBody($request);

        try {
            $settings = OverviewSettings::fromArray($body);
            $this->dataService->saveSettings($tenantKey, $settings);
            $this->flashSuccess($this->trans('plugins.forum_overview.saved_success'));
        } catch (Throwable $e) {
            $msg = $this->trans($e->getMessage());
            if ($msg === $e->getMessage()) {
                $msg = $this->trans('plugins.forum_overview.save_failed');
            }
            $this->flashError($msg);
        }

        return $this->redirect(route('admin.plugins.forum_overview'));
    }

    public function reset(Psr7Request $request): Psr7Response
    {
        $tenantKey = (string)($request->getAttribute('tenant_id') ?? 'default');
        if ($tenantKey === '') {
            $tenantKey = 'default';
        }

        try {
            $this->dataService->resetSettings($tenantKey);
            $this->flashSuccess($this->trans('plugins.forum_overview.reset_success'));
        } catch (Throwable) {
            $this->flashError($this->trans('plugins.forum_overview.reset_failed'));
        }

        return $this->redirect(route('admin.plugins.forum_overview'));
    }

    private function loadCategories(): array
    {
        if ($this->categoryRepo === null && function_exists('app') && app()->has(CategoryRepositoryInterface::class)) {
            $this->categoryRepo = app(CategoryRepositoryInterface::class);
        }

        if ($this->categoryRepo !== null) {
            try {
                return $this->categoryRepo->findBy([], ['name' => 'ASC']);
            } catch (Throwable) {
                return [];
            }
        }

        return [];
    }
}
