<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\ChatbotNotifierInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;

final class AdminBotNotificationController extends AbstractAdminController
{
    public function __construct(
        private readonly ChatbotNotifierInterface $notifier,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $config = $this->notifier->getConfig();

        if (str_contains($request->getHeaderLine('Accept'), 'application/json')) {
            return $this->json([
                'success' => true,
                'data' => $config,
            ]);
        }

        return $this->render('admin/bot-notifications/index', [
            'pageTitle' => $this->trans('plugins.bot_notifier.title'),
            'activeRoute' => 'bot_notifications',
            'config' => $config,
        ]);
    }

    public function save(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);

        $settings = [
            'discord_enabled' => !empty($body['discord_enabled']),
            'discord_webhook' => trim((string)($body['discord_webhook'] ?? '')),
            'telegram_enabled' => !empty($body['telegram_enabled']),
            'telegram_bot_token' => trim((string)($body['telegram_bot_token'] ?? '')),
            'telegram_chat_id' => trim((string)($body['telegram_chat_id'] ?? '')),
            'notify_new_topics' => !empty($body['notify_new_topics']),
            'notify_urgent_reports' => !empty($body['notify_urgent_reports']),
        ];

        $this->notifier->saveConfig($settings);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.bot_notifications'));
    }

    public function testSend(Psr7Request $request): Psr7Response
    {
        $this->notifier->notifyNewTopic(
            'Test Topic: AI & Realtime Architecture',
            function_exists('route') ? route('threads.show', ['id' => '1']) : site_url('/thread/1'),
            'Admin',
            'General Discussions'
        );
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.bot_notifications'));
    }
}
