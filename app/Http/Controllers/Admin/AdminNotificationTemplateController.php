<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\SystemSetting;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminNotificationTemplateController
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
        $settings = $this->em->findBy(SystemSetting::class);
        $templates = [];
        foreach ($settings as $s) {
            if (str_starts_with((string)$s->key_name, 'notif_tpl_')) {
                $decoded = json_decode((string)$s->value_text, true);
                if (is_array($decoded)) {
                    $keyName = str_replace('notif_tpl_', '', (string)$s->key_name);
                    $templates[] = array_merge(['id' => $s->key_name, 'key' => $keyName], $decoded);
                }
            }
        }

        $editLabel = htmlspecialchars($this->translator->trans('admin.common.edit'));
        $deleteLabel = htmlspecialchars($this->translator->trans('admin.common.delete'));
        $confirmDel = htmlspecialchars($this->translator->trans('admin.modules.notification_templates.confirm_delete'));

        $totalNotifTpl = count($templates);
        $mailNotifTpl = count(array_filter($templates, fn($t) => ($t['channel'] ?? '') === 'mail'));
        $dbNotifTpl = count(array_filter($templates, fn($t) => ($t['channel'] ?? '') === 'database'));

        $tableBuilder = TableBuilder::create()
            ->addStatCard('Bildirim Şablonları', $totalNotifTpl, 'fa-bell', 'brand')
            ->addStatCard('E-Posta Şablonları', $mailNotifTpl, 'fa-at', 'purple')
            ->addStatCard('Sistem İçi Şablonlar', $dbNotifTpl, 'fa-inbox', 'emerald')
            ->addColumn('id', $this->translator->trans('admin.common.id'), null, 'left')
            ->addColumn('event_key', $this->translator->trans('admin.modules.notification_templates.event_key'), function($val) {
                return "<span class='font-mono text-xs text-brand-400 bg-brand-600/15 px-2.5 py-1 rounded border border-brand-600/30 font-bold'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('channel', $this->translator->trans('admin.modules.notification_templates.channel'), function($val) {
                return "<span class='text-white text-xs font-semibold'>" . htmlspecialchars((string)$val) . "</span>";
            }, 'center')
            ->addColumn('subject', $this->translator->trans('admin.modules.notification_templates.subject'), function($val) {
                return "<span class='text-dark-muted text-xs'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function($val, $row) use ($editLabel, $deleteLabel, $confirmDel) {
                $editUrl = route('admin.notification_templates.edit', ['id' => $row['id']]);
                $delUrl = route('admin.notification_templates.delete', ['id' => $row['id']]);

                return "<div class='flex items-center justify-end gap-2'>
                    <a href='{$editUrl}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600 hover:bg-brand-700 text-white transition-all shadow-sm shadow-brand-600/30 inline-flex items-center gap-1.5 no-underline'>
                        <i class='fa-solid fa-pen-to-square text-[11px]'></i>
                        <span>{$editLabel}</span>
                    </a>
                    <form action='{$delUrl}' method='POST' class='inline' data-confirm='{$confirmDel}' " . confirmation_dataset($delUrl, 'DELETE') . ">
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all'>{$deleteLabel}</button>
                    </form>
                </div>";
            }, 'right');

        foreach ($templates as $t) {
            $tableBuilder->addRow([
                'id' => $t['id'],
                'event_key' => $t['event_key'] ?? $t['key'] ?? '',
                'channel' => $t['channel'] ?? 'mail',
                'subject' => $t['subject'] ?? '',
            ]);
        }

        $html = $this->view->render('admin/notification-templates/index', [
            'pageTitle' => $this->translator->trans('admin.modules.notification_templates.title'),
            'activeRoute' => 'notification_templates',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        $html = $this->view->render('admin/notification-templates/add', [
            'pageTitle' => $this->translator->trans('admin.modules.notification_templates.create_template'),
            'activeRoute' => 'notification_templates',
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $eventKey = trim((string)($body['event_key'] ?? ''));

        if ($eventKey !== '') {
            $setting = new SystemSetting();
            $setting->key_name = 'notif_tpl_' . $eventKey;
            $setting->value_text = (string)json_encode([
                'event_key' => $eventKey,
                'channel' => trim((string)($body['channel'] ?? 'mail')),
                'subject' => trim((string)($body['subject'] ?? '')),
                'body_template' => trim((string)($body['body_template'] ?? '')),
            ], JSON_UNESCAPED_UNICODE);
            $setting->updated_at = date('Y-m-d H:i:s');

            $this->em->persist($setting);
            $this->em->flush();
        }

        return new Psr7Response(302, ['Location' => route('admin.notification_templates')], '');
    }

    public function edit(Psr7Request $request, string|int $id): Psr7Response
    {
        $settingKey = str_starts_with((string)$id, 'notif_tpl_') ? (string)$id : 'notif_tpl_' . $id;
        $setting = $this->em->findOneBy(SystemSetting::class, ['key_name' => $settingKey]);
        if (!$setting instanceof SystemSetting) {
            return new Psr7Response(302, ['Location' => route('admin.notification_templates')], '');
        }

        $template = json_decode((string)$setting->value_text, true);
        if (!is_array($template)) {
            $template = [];
        }
        $template['id'] = $setting->key_name;

        $html = $this->view->render('admin/notification-templates/edit', [
            'pageTitle' => $this->translator->trans('admin.modules.notification_templates.edit_template'),
            'activeRoute' => 'notification_templates',
            'template' => $template,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request, string|int $id): Psr7Response
    {
        $settingKey = str_starts_with((string)$id, 'notif_tpl_') ? (string)$id : 'notif_tpl_' . $id;
        $setting = $this->em->findOneBy(SystemSetting::class, ['key_name' => $settingKey]);
        if ($setting instanceof SystemSetting) {
            $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
            $eventKey = trim((string)($body['event_key'] ?? ''));

            if ($eventKey !== '') {
                $setting->value_text = (string)json_encode([
                    'event_key' => $eventKey,
                    'channel' => trim((string)($body['channel'] ?? 'mail')),
                    'subject' => trim((string)($body['subject'] ?? '')),
                    'body_template' => trim((string)($body['body_template'] ?? '')),
                ], JSON_UNESCAPED_UNICODE);
                $setting->updated_at = date('Y-m-d H:i:s');

                $this->em->persist($setting);
                $this->em->flush();
            }
        }

        return new Psr7Response(302, ['Location' => route('admin.notification_templates')], '');
    }

    public function destroy(Psr7Request $request, string|int $id): Psr7Response
    {
        $settingKey = str_starts_with((string)$id, 'notif_tpl_') ? (string)$id : 'notif_tpl_' . $id;
        $setting = $this->em->findOneBy(SystemSetting::class, ['key_name' => $settingKey]);
        if ($setting instanceof SystemSetting) {
            $this->em->delete($setting);
            $this->em->flush();
        }

        return new Psr7Response(302, ['Location' => route('admin.notification_templates')], '');
    }
}
