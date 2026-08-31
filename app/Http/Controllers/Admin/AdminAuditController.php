<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\AuditLog;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminAuditController extends ApiController
{
    private EntityStoreInterface $em;
    private TemplateEngine $view;
    private Translator $translator;

    public function __construct(?EntityStoreInterface $em = null, ?TemplateEngine $view = null, ?Translator $translator = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $accept = $request->getHeaderLine('Accept');
        $logs = $this->em->findBy(AuditLog::class, [], ['id' => 'DESC'], 50);

        if (str_contains($accept, 'application/json')) {
            $items = array_map(function (AuditLog $a) {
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

            return $this->jsonResponse(['data' => $items]);
        }

        $inspectLabel = htmlspecialchars($this->translator->trans('admin.common.inspect'));

        $totalAudit = count($logs);
        $todayAudit = count(array_filter($logs, fn($l) => str_starts_with((string)$l->created_at, date('Y-m-d'))));
        $uniqueUsersAudit = count(array_unique(array_filter(array_map(fn($l) => $l->user_id, $logs))));

        $tableBuilder = TableBuilder::create()
            ->addStatCard('Denetim Kayıtları', $totalAudit, 'fa-shield-halved', 'brand')
            ->addStatCard('Bugünkü İşlemler', $todayAudit, 'fa-calendar-day', 'emerald')
            ->addStatCard('Aktif Kullanıcılar', $uniqueUsersAudit, 'fa-user-gear', 'purple')
            ->addColumn('id', $this->translator->trans('admin.common.id'), null, 'left')
            ->addColumn('user_id', $this->translator->trans('admin.modules.members.username'), function($val) {
                return "<span class='font-mono text-xs text-dark-muted'>User #" . htmlspecialchars((string)($val ?: 'Guest')) . "</span>";
            })
            ->addColumn('action', $this->translator->trans('admin.modules.audit.action'), function($val) {
                return "<span class='text-brand-400 font-bold uppercase text-xs'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('ip_address', 'IP', function($val) {
                return "<span class='font-mono text-xs text-dark-muted'>" . htmlspecialchars((string)($val ?: '-')) . "</span>";
            })
            ->addColumn('created_at', $this->translator->trans('admin.common.date'), function($val) {
                return "<span class='font-mono text-xs text-dark-muted'>" . htmlspecialchars((string)$val) . "</span>";
            }, 'center')
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function($val, $row) use ($inspectLabel) {
                $inspectUrl = route('admin.audit.view', ['id' => $row['id']]);
                return "<div class='flex justify-end gap-2'>
                    <a href='{$inspectUrl}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg hover:bg-dark-hover text-white transition-all no-underline'>{$inspectLabel}</a>
                </div>";
            }, 'right');

        foreach ($logs as $l) {
            $tableBuilder->addRow([
                'id' => $l->id,
                'user_id' => $l->user_id,
                'action' => $l->action,
                'ip_address' => $l->ip_address,
                'created_at' => $l->created_at,
            ]);
        }

        $html = $this->view->render('admin/audit/index', [
            'pageTitle' => $this->translator->trans('admin.modules.audit.title'),
            'activeRoute' => 'audit',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function view(Psr7Request $request, int $id): Psr7Response
    {
        $log = $this->em->find(AuditLog::class, $id);
        if (!$log instanceof AuditLog) {
            return new Psr7Response(302, ['Location' => route('admin.audit')]);
        }

        $html = $this->view->render('admin/audit/view', [
            'pageTitle' => $this->translator->trans('admin.modules.audit.title') . ' #' . $log->id,
            'activeRoute' => 'audit',
            'log' => $log,
            'details' => json_decode($log->changes_json, true),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
