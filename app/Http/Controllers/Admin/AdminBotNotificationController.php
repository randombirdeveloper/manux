<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\ChatbotNotifierInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;

final class AdminBotNotificationController
{
    private TemplateEngine $view;
    private Translator $translator;
    private ChatbotNotifierInterface $notifier;

    public function __construct(
        ?TemplateEngine $view = null,
        ?Translator $translator = null,
        ?ChatbotNotifierInterface $notifier = null
    ) {
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->notifier = $notifier ?? app(ChatbotNotifierInterface::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $config = $this->notifier->getConfig();

        if (str_contains($request->getHeaderLine('Accept'), 'application/json')) {
            $payload = json_encode(['success' => true, 'data' => $config], JSON_UNESCAPED_UNICODE);
            return new Psr7Response(200, ['Content-Type' => 'application/json'], is_string($payload) ? $payload : '{}');
        }

        $html = $this->view->render('admin/bot-notifications/index', [
            'pageTitle' => $this->translator->trans('plugins.bot_notifier.title'),
            'activeRoute' => 'bot_notifications',
            'config' => $config,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function save(Psr7Request $request): Psr7Response
    {
        $body = (array)$request->getParsedBody();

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

        return new Psr7Response(302, ['Location' => route('admin.bot_notifications')]);
    }

    public function testSend(Psr7Request $request): Psr7Response
    {
        $this->notifier->notifyNewTopic(
            'Test Topic: AI & Realtime Architecture',
            site_url('/thread/1'),
            'Admin',
            'General Discussions'
        );

        return new Psr7Response(302, ['Location' => route('admin.bot_notifications')]);
    }
}
