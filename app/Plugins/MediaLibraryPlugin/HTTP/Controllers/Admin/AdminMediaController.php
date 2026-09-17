<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Admin;

use App\Http\Controllers\Admin\AbstractAdminController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaCatalogSyncService;
use App\Plugins\MediaLibraryPlugin\Application\Services\TierTemplateService;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaSourceProvider;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaType;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaTierTemplateRepositoryInterface;
use App\Settings\SettingsSchemaManager;
use Throwable;

class AdminMediaController extends AbstractAdminController
{
    public function __construct(
        private MediaCatalogSyncService $syncService,
        private MediaTierTemplateRepositoryInterface $templateRepo,
        private TierTemplateService $templateService,
        private SettingsSchemaManager $settingsManager,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function providers(Psr7Request $request): Psr7Response
    {
        if (strtoupper($request->getMethod()) === 'POST') {
            $body = $this->getRequestBody($request);
            $malClientId = trim((string)($body['media_mal_client_id'] ?? ''));
            $this->settingsManager->setSetting('media_mal_client_id', $malClientId);
            $this->flashSuccess($this->trans('media.common.saved'));

            return $this->redirect(route('admin.media.providers'));
        }

        $malClientId = (string)$this->settingsManager->getSetting('media_mal_client_id', '');

        $providersStatus = [];
        foreach (MediaSourceProvider::cases() as $provider) {
            $adapter = $this->syncService->getProvider($provider);
            $providersStatus[] = [
                'provider' => $provider,
                'name' => $provider->label(),
                'is_available' => $adapter !== null && $adapter->isAvailable(),
            ];
        }

        return $this->render('plugin.media::admin/providers/index', [
            'malClientId' => $malClientId,
            'providersStatus' => $providersStatus,
        ]);
    }

    public function testConnection(Psr7Request $request): Psr7Response
    {
        $providerStr = (string)($request->getQueryParams()['provider'] ?? '');
        $providerEnum = MediaSourceProvider::tryFrom($providerStr);
        if ($providerEnum === null) {
            return $this->json(['success' => false, 'message' => $this->trans('media.errors.not_found')]);
        }

        $adapter = $this->syncService->getProvider($providerEnum);
        if ($adapter === null || !$adapter->isAvailable()) {
            return $this->json(['success' => false, 'message' => $this->trans('media.errors.provider_failed')]);
        }

        try {
            $type = $providerEnum->supportsType(MediaType::ANIME) ? MediaType::ANIME : MediaType::MANGA;
            $result = $adapter->search('naruto', $type, 1, 1);
            return $this->json([
                'success' => true,
                'message' => 'Connection OK (' . count($result->items) . ' results returned)',
            ]);
        } catch (Throwable $e) {
            return $this->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function templates(Psr7Request $request): Psr7Response
    {
        $page = max(1, (int)($request->getQueryParams()['page'] ?? 1));
        $perPage = 20;

        $pending = $this->templateRepo->getPendingApproval($page, $perPage);
        $total = $this->templateRepo->countPendingApproval();

        return $this->render('plugin.media::admin/templates/index', [
            'pendingTemplates' => $pending,
            'total' => $total,
            'page' => $page,
        ]);
    }

    public function reviewTemplate(Psr7Request $request): Psr7Response
    {
        $id = (int)($request->getAttribute('id') ?? ($request->getQueryParams()['id'] ?? 0));
        $template = $this->templateRepo->findById($id);
        if ($template === null) {
            $this->flashError($this->trans('media.errors.template_not_found'));
            return $this->redirect(route('admin.media.templates'));
        }

        $adminUserId = $this->getAuthenticatedUserId($request);

        if (strtoupper($request->getMethod()) === 'POST') {
            $body = $this->getRequestBody($request);
            $action = (string)($body['action'] ?? '');

            if ($action === 'approve') {
                $this->templateService->approve($adminUserId, $id);
                $this->flashSuccess($this->trans('media.admin.approved_success'));
                return $this->redirect(route('admin.media.templates'));
            }

            if ($action === 'reject') {
                $reason = trim((string)($body['rejection_reason'] ?? ''));
                $this->templateService->reject($adminUserId, $id, $reason);
                $this->flashSuccess($this->trans('media.admin.rejected_success'));
                return $this->redirect(route('admin.media.templates'));
            }
        }

        return $this->render('plugin.media::admin/templates/review', [
            'template' => $template,
        ]);
    }
}
