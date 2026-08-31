<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\FirewallManagerInterface;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminSecurityCenterController extends ApiController
{
    private TemplateEngine $view;
    private Translator $translator;
    private FirewallManagerInterface $firewallManager;

    public function __construct(
        ?TemplateEngine $view = null,
        ?Translator $translator = null,
        ?FirewallManagerInterface $firewallManager = null
    ) {
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->firewallManager = $firewallManager ?? app(FirewallManagerInterface::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $accept = $request->getHeaderLine('Accept');
        $bannedIps = $this->firewallManager->getBannedIps();
        $checklist = $this->firewallManager->getSecurityChecklist();

        if (str_contains($accept, 'application/json')) {
            return $this->jsonResponse([
                'banned_ips' => $bannedIps,
                'checklist' => $checklist,
            ]);
        }

        $tableBuilder = TableBuilder::create()
            ->addColumn('id', $this->translator->trans('admin.common.id'), null, 'left')
            ->addColumn('ip_address', $this->translator->trans('admin.modules.security_center.ip_address'), function ($val) {
                return "<span class='font-mono text-xs text-brand-400 font-bold'>" . htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8') . "</span>";
            })
            ->addColumn('reason', $this->translator->trans('admin.modules.security_center.reason'), function ($val) {
                return "<span class='text-xs text-dark-muted'>" . htmlspecialchars((string)($val ?: '-'), ENT_QUOTES, 'UTF-8') . "</span>";
            })
            ->addColumn('created_at', $this->translator->trans('admin.modules.security_center.banned_at'), function ($val) {
                return "<span class='font-mono text-xs text-dark-muted'>" . htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8') . "</span>";
            })
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function ($val, $row) {
                $unbanUrl = route('admin.security.unban', ['id' => (int)($row['id'] ?? 0)]);
                $unbanLabel = htmlspecialchars($this->translator->trans('admin.modules.security_center.unban_ip'), ENT_QUOTES, 'UTF-8');
                $confirmMsg = htmlspecialchars($this->translator->trans('admin.modules.security_center.confirm_unban'), ENT_QUOTES, 'UTF-8');

                return "<form action='{$unbanUrl}' method='POST' class='inline' data-confirm='{$confirmMsg}' " . confirmation_dataset($unbanUrl, 'POST') . ">
                    <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 hover:bg-emerald-500 hover:text-white transition-all cursor-pointer'>
                        <i class='fa-solid fa-unlock mr-1'></i>{$unbanLabel}
                    </button>
                </form>";
            }, 'right')
            ->setRows($bannedIps);

        $html = $this->view->render('admin/security-center/index', [
            'pageTitle' => $this->translator->trans('admin.modules.security_center.title'),
            'activeRoute' => 'security_center',
            'tableHtml' => $tableBuilder->render(),
            'checklist' => $checklist,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function ban(Psr7Request $request): Psr7Response
    {
        $body = $request->getParsedBody();
        if (!is_array($body)) {
            $raw = json_decode((string)$request->getBody(), true);
            $body = is_array($raw) ? $raw : [];
        }

        $ip = trim((string)($body['ip_address'] ?? ''));
        $reason = trim((string)($body['reason'] ?? ''));

        if ($ip !== '') {
            $this->firewallManager->banIp($ip, $reason);
        }

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION['flash_success'] = $this->translator->trans('admin.common.success');

        return new Psr7Response(302, ['Location' => route('admin.security')]);
    }

    public function unban(Psr7Request $request, int $id): Psr7Response
    {
        $this->firewallManager->unbanIp($id);

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION['flash_success'] = $this->translator->trans('admin.common.success');

        return new Psr7Response(302, ['Location' => route('admin.security')]);
    }
}
