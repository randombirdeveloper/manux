<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Auth\ImpersonationManager;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;

class AdminImpersonationController extends AbstractAdminController
{
    public function __construct(
        AdminResponder $responder,
        Translator $translator,
        private readonly ImpersonationManager $impersonationManager
    ) {
        parent::__construct($responder, $translator);
    }

    public function impersonate(Psr7Request $request, int $id): Psr7Response
    {
        $currentAdminId = (int)($request->getAttribute('user_id') ?? ($_SESSION['user_id'] ?? 0));
        if ($currentAdminId <= 0 || $currentAdminId === $id || \App\Security\SuperAdminGuard::isSuperAdmin($id)) {
            $this->flashError($this->trans('admin.modules.members.cannot_impersonate_self'));
            return $this->redirect(route('admin.members'));
        }

        $ip = (new \App\Security\ClientIpResolver())->resolve($request);
        $started = $this->impersonationManager->startImpersonation($currentAdminId, $id, $ip);

        if ($started) {
            $this->flashSuccess($this->trans('admin.modules.members.impersonation_started'));
            return $this->redirect(route('forum.index'));
        }

        $this->flashError($this->trans('admin.common.error'));
        return $this->redirect(route('admin.members'));
    }

    public function leave(Psr7Request $request): Psr7Response
    {
        $ip = (new \App\Security\ClientIpResolver())->resolve($request);
        $adminId = $this->impersonationManager->stopImpersonation($ip);

        if ($adminId !== null) {
            $this->flashSuccess($this->trans('admin.modules.members.impersonation_stopped'));
            return $this->redirect(route('admin.members'));
        }

        return $this->redirect(route('forum.index'));
    }
}
