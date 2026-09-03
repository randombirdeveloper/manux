<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Audit\AuditQueryService;
use App\Domain\Entities\AuditLog;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\TableBuilder;

class AdminAuditController extends AbstractAdminController
{
    public function __construct(
        private readonly AuditQueryService $queryService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $accept = $request->getHeaderLine('Accept');
        $logs = $this->queryService->getRecentLogs(50);

        if (str_contains($accept, 'application/json')) {
            $items = array_map(static function (AuditLog $a): array {
                return [
                    'id' => $a->id,
                    'user_id' => $a->user_id,
                    'action' => $a->action,
                    'entity_type' => $a->entity_type,
                    'entity_id' => $a->entity_id,
                    'details' => json_decode($a->changes_json, true),
                    'created_at' => $a->created_at,
                ];
            }, $logs);

            return $this->json([
                'success' => true,
                'data' => [
                    'data' => $items,
                ],
            ]);
        }

        $inspectLabel = htmlspecialchars($this->trans('admin.common.inspect'));
        $stats = $this->queryService->getStats($logs);

        $tableBuilder = TableBuilder::create()
            ->addStatCard($this->trans('admin.modules.audit.stat_total'), $stats['total'], 'fa-shield-halved', 'brand')
            ->addStatCard($this->trans('admin.modules.audit.stat_today'), $stats['today'], 'fa-calendar-day', 'emerald')
            ->addStatCard($this->trans('admin.modules.audit.stat_users'), $stats['unique_users'], 'fa-user-gear', 'purple')
            ->addColumn('id', $this->trans('admin.common.id'), null, 'left')
            ->addColumn('user_id', $this->trans('admin.modules.members.username'), function($val) {
                return "<span class='font-mono text-xs text-dark-muted'>User #" . htmlspecialchars((string)($val ?: 'Guest')) . "</span>";
            })
            ->addColumn('action', $this->trans('admin.modules.audit.action'), function($val) {
                return "<span class='text-brand-400 font-bold uppercase text-xs'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('ip_address', $this->trans('admin.modules.audit.ip_address'), function($val) {
                return "<span class='font-mono text-xs text-dark-muted'>" . htmlspecialchars((string)($val ?: '-')) . "</span>";
            })
            ->addColumn('created_at', $this->trans('admin.common.date'), function($val) {
                return "<span class='font-mono text-xs text-dark-muted'>" . htmlspecialchars((string)$val) . "</span>";
            }, 'center')
            ->addColumn('actions', $this->trans('admin.common.actions'), function($val, $row) use ($inspectLabel) {
                $inspectUrl = route('admin.audit.view', ['id' => $row['id']]);
                return "<div class='flex justify-end gap-2'>
                    <a href='{$inspectUrl}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg hover:bg-dark-hover text-white transition-all no-underline'>{$inspectLabel}</a>
                </div>";
            }, 'right');

        foreach ($logs as $l) {
            if ($l instanceof AuditLog) {
                $tableBuilder->addRow([
                    'id' => $l->id,
                    'user_id' => $l->user_id,
                    'action' => $l->action,
                    'ip_address' => $l->ip_address,
                    'created_at' => $l->created_at,
                ]);
            }
        }

        return $this->render('admin/audit/index', [
            'pageTitle' => $this->trans('admin.modules.audit.title'),
            'activeRoute' => 'audit',
            'tableHtml' => $tableBuilder->render(),
        ]);
    }

    public function view(Psr7Request $request, int $id): Psr7Response
    {
        $log = $this->queryService->getLog($id);
        if (!$log instanceof AuditLog) {
            return $this->redirect(route('admin.audit'));
        }

        return $this->render('admin/audit/view', [
            'pageTitle' => $this->trans('admin.modules.audit.title') . ' #' . $log->id,
            'activeRoute' => 'audit',
            'log' => $log,
            'details' => json_decode($log->changes_json, true),
        ]);
    }
}
