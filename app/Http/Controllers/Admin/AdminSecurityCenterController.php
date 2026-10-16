<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Security\SecurityService;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\TableBuilder;

class AdminSecurityCenterController extends AbstractAdminController
{
    public function __construct(
        private readonly SecurityService $securityService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $accept = $request->getHeaderLine('Accept');
        $bannedIps = $this->securityService->getBannedIps();
        $checklist = $this->securityService->getSecurityChecklist();

        if (str_contains($accept, 'application/json')) {
            return $this->json([
                'success' => true,
                'data' => [
                    'banned_ips' => $bannedIps,
                    'checklist' => $checklist,
                ],
                'banned_ips' => $bannedIps,
                'checklist' => $checklist,
            ]);
        }

        $tableBuilder = TableBuilder::create()
            ->addColumn('id', $this->trans('admin.common.id'), null, 'left')
            ->addColumn('ip_address', $this->trans('admin.modules.security_center.ip_address'), function ($val) {
                return \App\View\UI\TableCellRenderer::code((string)$val);
            })
            ->addColumn('reason', $this->trans('admin.modules.security_center.reason'), function ($val) {
                return \App\View\UI\TableCellRenderer::muted((string)($val ?: '-'));
            })
            ->addColumn('created_at', $this->trans('admin.modules.security_center.banned_at'), function ($val) {
                return \App\View\UI\TableCellRenderer::muted((string)$val, true);
            })
            ->addColumn('actions', $this->trans('admin.common.actions'), function ($val, $row) {
                $unbanUrl = route('admin.security.unban', ['id' => (int)($row['id'] ?? 0)]);
                $unbanLabel = $this->trans('admin.modules.security_center.unban_ip');
                $confirmMsg = $this->trans('admin.modules.security_center.confirm_unban');

                return \App\View\UI\TableCellRenderer::postActionButton($unbanUrl, $unbanLabel, $confirmMsg, 'fa-unlock', 'emerald');
            }, 'right')
            ->setRows($bannedIps);

        return $this->render('admin/security-center/index', [
            'pageTitle' => $this->trans('admin.modules.security_center.title'),
            'activeRoute' => 'security',
            'tableHtml' => $tableBuilder->render(),
            'checklist' => $checklist,
        ]);
    }

    public function ban(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $ip = trim((string)($body['ip_address'] ?? ''));
        $reason = trim((string)($body['reason'] ?? ''));

        $this->securityService->banIp($ip, $reason);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.security'));
    }

    public function unban(Psr7Request $request, int $id): Psr7Response
    {
        $this->securityService->unbanIp($id);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.security'));
    }
}
