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
                return "<span class='font-mono text-xs text-brand-400 font-bold'>" . htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8') . "</span>";
            })
            ->addColumn('reason', $this->trans('admin.modules.security_center.reason'), function ($val) {
                return "<span class='text-xs text-dark-muted'>" . htmlspecialchars((string)($val ?: '-'), ENT_QUOTES, 'UTF-8') . "</span>";
            })
            ->addColumn('created_at', $this->trans('admin.modules.security_center.banned_at'), function ($val) {
                return "<span class='font-mono text-xs text-dark-muted'>" . htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8') . "</span>";
            })
            ->addColumn('actions', $this->trans('admin.common.actions'), function ($val, $row) {
                $unbanUrl = route('admin.security.unban', ['id' => (int)($row['id'] ?? 0)]);
                $unbanLabel = htmlspecialchars($this->trans('admin.modules.security_center.unban_ip'), ENT_QUOTES, 'UTF-8');
                $confirmMsg = htmlspecialchars($this->trans('admin.modules.security_center.confirm_unban'), ENT_QUOTES, 'UTF-8');

                return "<form action='{$unbanUrl}' method='POST' class='inline' data-confirm='{$confirmMsg}' " . confirmation_dataset($unbanUrl, 'POST') . ">" . csrf_field() . "
                    <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 hover:bg-emerald-500 hover:text-white transition-all cursor-pointer'>
                        <i class='fa-solid fa-unlock mr-1'></i>{$unbanLabel}
                    </button>
                </form>";
            }, 'right')
            ->setRows($bannedIps);

        return $this->render('admin/security-center/index', [
            'pageTitle' => $this->trans('admin.modules.security_center.title'),
            'activeRoute' => 'security_center',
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
