<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\NotificationTemplates\NotificationTemplateService;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\TableBuilder;

class AdminNotificationTemplateController extends AbstractAdminController
{
    public function __construct(
        private readonly NotificationTemplateService $templateService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $templates = $this->templateService->getAllTemplates();
        $stats = $this->templateService->getStats($templates);

        $editLabel = htmlspecialchars($this->trans('admin.common.edit'));
        $deleteLabel = htmlspecialchars($this->trans('admin.common.delete'));
        $confirmDel = htmlspecialchars($this->trans('admin.modules.notification_templates.confirm_delete'));

        $tableBuilder = TableBuilder::create()
            ->addStatCard($this->trans('admin.modules.notification_templates.stat_total'), $stats['total'], 'fa-bell', 'brand')
            ->addStatCard($this->trans('admin.modules.notification_templates.stat_mail'), $stats['mail'], 'fa-at', 'purple')
            ->addStatCard($this->trans('admin.modules.notification_templates.stat_database'), $stats['database'], 'fa-inbox', 'emerald')
            ->addColumn('id', $this->trans('admin.common.id'), null, 'left')
            ->addColumn('event_key', $this->trans('admin.modules.notification_templates.event_key'), function($val) {
                return "<span class='font-mono text-xs text-brand-400 bg-brand-600/15 px-2.5 py-1 rounded border border-brand-600/30 font-bold'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('channel', $this->trans('admin.modules.notification_templates.channel'), function($val) {
                return "<span class='text-white text-xs font-semibold'>" . htmlspecialchars((string)$val) . "</span>";
            }, 'center')
            ->addColumn('subject', $this->trans('admin.modules.notification_templates.subject'), function($val) {
                return "<span class='text-dark-muted text-xs'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('actions', $this->trans('admin.common.actions'), function($val, $row) use ($editLabel, $deleteLabel, $confirmDel) {
                $editUrl = route('admin.notification_templates.edit', ['id' => $row['id']]);
                $delUrl = route('admin.notification_templates.delete', ['id' => $row['id']]);

                return "<div class='flex items-center justify-end gap-2'>
                    <a href='{$editUrl}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600 hover:bg-brand-700 text-white transition-all shadow-sm shadow-brand-600/30 inline-flex items-center gap-1.5 no-underline'>
                        <i class='fa-solid fa-pen-to-square text-[11px]'></i>
                        <span>{$editLabel}</span>
                    </a>
                    <form action='{$delUrl}' method='POST' class='inline' data-confirm='{$confirmDel}' " . confirmation_dataset($delUrl, 'DELETE') . ">" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all'>{$deleteLabel}</button>
                    </form>
                </div>";
            }, 'right');

        foreach ($templates as $t) {
            if (is_array($t)) {
                $tableBuilder->addRow([
                    'id' => $t['id'] ?? '',
                    'event_key' => $t['event_key'] ?? $t['key'] ?? '',
                    'channel' => $t['channel'] ?? 'mail',
                    'subject' => $t['subject'] ?? '',
                ]);
            }
        }

        return $this->render('admin/notification-templates/index', [
            'pageTitle' => $this->trans('admin.modules.notification_templates.title'),
            'activeRoute' => 'notification_templates',
            'tableHtml' => $tableBuilder->render(),
        ]);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        return $this->render('admin/notification-templates/add', [
            'pageTitle' => $this->trans('admin.modules.notification_templates.create_template'),
            'activeRoute' => 'notification_templates',
        ]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $eventKey = trim((string)($body['event_key'] ?? ''));

        if ($eventKey !== '') {
            $channel = trim((string)($body['channel'] ?? 'mail'));
            $subject = trim((string)($body['subject'] ?? ''));
            $bodyTemplate = trim((string)($body['body_template'] ?? ''));
            $this->templateService->saveTemplate($eventKey, $channel, $subject, $bodyTemplate);
            $this->flashSuccess($this->trans('admin.common.success'));
        }

        return $this->redirect(route('admin.notification_templates'));
    }

    public function edit(Psr7Request $request, string|int $id): Psr7Response
    {
        $template = $this->templateService->getTemplate($id);
        if ($template === null) {
            return $this->redirect(route('admin.notification_templates'));
        }

        return $this->render('admin/notification-templates/edit', [
            'pageTitle' => $this->trans('admin.modules.notification_templates.edit_template'),
            'activeRoute' => 'notification_templates',
            'template' => $template,
        ]);
    }

    public function update(Psr7Request $request, string|int $id): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $eventKey = trim((string)($body['event_key'] ?? ''));

        if ($eventKey !== '') {
            $channel = trim((string)($body['channel'] ?? 'mail'));
            $subject = trim((string)($body['subject'] ?? ''));
            $bodyTemplate = trim((string)($body['body_template'] ?? ''));
            $this->templateService->saveTemplate($eventKey, $channel, $subject, $bodyTemplate);
            $this->flashSuccess($this->trans('admin.common.success'));
        }

        return $this->redirect(route('admin.notification_templates'));
    }

    public function destroy(Psr7Request $request, string|int $id): Psr7Response
    {
        $this->templateService->deleteTemplate($id);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.notification_templates'));
    }
}
