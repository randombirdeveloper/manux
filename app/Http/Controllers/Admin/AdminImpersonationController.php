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
        if ($currentAdminId <= 0 || $currentAdminId === $id) {
            $this->flashError($this->trans('admin.modules.members.cannot_impersonate_self'));
            return $this->redirect(route('admin.members'));
        }

        $ip = (string)($request->getServerParams()['REMOTE_ADDR'] ?? '127.0.0.1');
        $started = $this->impersonationManager->startImpersonation($currentAdminId, $id, $ip);

        if ($started) {
            $this->flashSuccess($this->trans('admin.modules.members.impersonation_started'));
            return $this->redirect(route('home'));
        }

        $this->flashError($this->trans('admin.common.error'));
        return $this->redirect(route('admin.members'));
    }

    public function leave(Psr7Request $request): Psr7Response
    {
        $ip = (string)($request->getServerParams()['REMOTE_ADDR'] ?? '127.0.0.1');
        $adminId = $this->impersonationManager->stopImpersonation($ip);

        if ($adminId !== null) {
            $this->flashSuccess($this->trans('admin.modules.members.impersonation_stopped'));
            return $this->redirect(route('admin.members'));
        }

        return $this->redirect(route('home'));
    }
}
