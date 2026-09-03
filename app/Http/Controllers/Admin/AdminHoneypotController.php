<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Honeypot\HoneypotService;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\TableBuilder;

class AdminHoneypotController extends AbstractAdminController
{
    public function __construct(
        private readonly HoneypotService $honeypotService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $attempts = $this->honeypotService->getAttempts();
        $stats = $this->honeypotService->getStats($attempts);

        $tableBuilder = TableBuilder::create()
            ->addStatCard($this->trans('admin.modules.honeypot.stat_total'), $stats['total'], 'fa-user-ninja', 'rose')
            ->addStatCard($this->trans('admin.modules.honeypot.stat_ips'), $stats['unique_ips'], 'fa-network-wired', 'amber')
            ->addStatCard($this->trans('admin.modules.honeypot.stat_today'), $stats['today'], 'fa-calendar-check', 'emerald')
            ->addColumn('id', $this->trans('admin.common.id'), null, 'left')
            ->addColumn('ip_address', $this->trans('admin.modules.honeypot.ip_address'), function($val) {
                return "<span class='font-mono text-xs font-bold text-rose-400'><i class='fa-solid fa-bug mr-1.5'></i>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('trapped_field', $this->trans('admin.modules.honeypot.trapped_field'), function($val) {
                return "<span class='font-mono text-xs text-amber-300 bg-amber-500/10 px-2 py-0.5 rounded border border-amber-500/20'>" . htmlspecialchars((string)$val) . "</span>";
            }, 'center')
            ->addColumn('user_agent', $this->trans('admin.modules.honeypot.user_agent'), function($val) {
                return "<span class='text-dark-muted text-xs truncate max-w-xs inline-block'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('detected_at', $this->trans('admin.modules.honeypot.detected_at'), function($val) {
                return "<span class='text-dark-muted text-xs font-mono'>" . htmlspecialchars((string)$val) . "</span>";
            }, 'center');

        foreach ($attempts as $a) {
            if (is_array($a)) {
                $tableBuilder->addRow([
                    'id' => $a['id'] ?? '',
                    'ip_address' => $a['ip'] ?? $a['ip_address'] ?? '127.0.0.1',
                    'trapped_field' => $a['field'] ?? 'hp_website',
                    'user_agent' => $a['user_agent'] ?? 'curl/7.68.0',
                    'detected_at' => $a['detected_at'] ?? date('Y-m-d H:i:s'),
                ]);
            }
        }

        return $this->render('admin/honeypot/index', [
            'pageTitle' => $this->trans('admin.modules.honeypot.title'),
            'activeRoute' => 'honeypot',
            'tableHtml' => $tableBuilder->render(),
        ]);
    }

    public function clear(Psr7Request $request): Psr7Response
    {
        $this->honeypotService->clear();
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.honeypot'));
    }
}
