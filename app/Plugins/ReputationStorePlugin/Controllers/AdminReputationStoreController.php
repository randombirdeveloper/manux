<?php

declare(strict_types=1);

namespace App\Plugins\ReputationStorePlugin\Controllers;

use App\Http\Controllers\Admin\AbstractAdminController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Plugins\ReputationStorePlugin\Services\ReputationStoreService;

final class AdminReputationStoreController extends AbstractAdminController
{
    public function __construct(private readonly ReputationStoreService $service, AdminResponder $responder, Translator $translator)
    {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $dashboard = $this->service->dashboard($this->getAuthenticatedUserId($request));
        return $this->render('admin/reputation-store/index', [
            'pageTitle' => $this->trans('plugins.reputation_store.admin_title'),
            'activeRoute' => 'reputation_store',
            'quests' => $dashboard['quests'],
            'items' => $dashboard['items'],
        ]);
    }

    public function createQuest(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $this->service->createQuest((string)($body['name'] ?? ''), (string)($body['description'] ?? ''), (string)($body['event'] ?? ''), (int)($body['target'] ?? 1), (int)($body['reward'] ?? 0));
        $this->flashSuccess($this->trans('admin.common.success'));
        return $this->redirect(route('admin.reputation_store'));
    }

    public function createItem(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $this->service->createItem((string)($body['name'] ?? ''), (string)($body['type'] ?? ''), (int)($body['cost'] ?? 0), (string)($body['config'] ?? '{}'));
        $this->flashSuccess($this->trans('admin.common.success'));
        return $this->redirect(route('admin.reputation_store'));
    }

    public function toggle(Psr7Request $request, string $resource, int $id): Psr7Response
    {
        $this->service->toggle($resource, $id);
        $this->flashSuccess($this->trans('admin.common.success'));
        return $this->redirect(route('admin.reputation_store'));
    }
}
