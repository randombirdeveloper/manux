<?php

declare(strict_types=1);

namespace App\Plugins\AiAssistantPlugin\Controllers;

use App\Http\Controllers\Admin\AbstractAdminController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;

final class AdminAiSettingsController extends AbstractAdminController
{
    public function __construct(
        private readonly SettingsSchemaManager $settings,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        return $this->render('admin/ai-assistant/settings', [
            'pageTitle' => $this->trans('plugins.ai_assistant.settings_title'),
            'activeRoute' => 'ai_assistant',
            'settings' => $this->values(),
        ]);
    }

    public function save(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $provider = in_array($body['provider'] ?? '', ['openai', 'claude', 'ollama'], true) ? (string)$body['provider'] : 'ollama';
        $endpoint = trim((string)($body['endpoint'] ?? ''));
        if ($endpoint !== '') {
            $parts = parse_url($endpoint);
            $scheme = strtolower((string)($parts['scheme'] ?? ''));
            $host = strtolower((string)($parts['host'] ?? ''));
            $isMetadata = $host === '169.254.169.254' || $host === 'metadata.google.internal' || str_starts_with($host, '169.254.');
            $isLoopbackOrPrivate = in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)
                || (filter_var($host, FILTER_VALIDATE_IP) !== false && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false);
            if (!in_array($scheme, ['http', 'https'], true) || $host === '' || $isMetadata || ($provider !== 'ollama' && $isLoopbackOrPrivate)) {
                $this->flashError($this->trans('errors.validation_failed'));
                return $this->redirect(route('admin.ai_assistant'));
            }
        }
        $this->settings->setSetting('ai_enabled', !empty($body['enabled']));
        $this->settings->setSetting('ai_auto_tag_enabled', !empty($body['auto_tag_enabled']));
        $this->settings->setSetting('ai_provider', $provider);
        $this->settings->setSetting('ai_model', trim((string)($body['model'] ?? '')));
        $this->settings->setSetting('ai_endpoint', $endpoint);
        if (trim((string)($body['api_key'] ?? '')) !== '') {
            $this->settings->setSetting('ai_api_key', trim((string)$body['api_key']));
        }
        $this->flashSuccess($this->trans('plugins.ai_assistant.settings_saved'));
        return $this->redirect(route('admin.ai_assistant'));
    }

    private function values(): array
    {
        return [
            'enabled' => (bool)$this->settings->getSetting('ai_enabled', false),
            'auto_tag_enabled' => (bool)$this->settings->getSetting('ai_auto_tag_enabled', false),
            'provider' => (string)$this->settings->getSetting('ai_provider', 'ollama'),
            'model' => (string)$this->settings->getSetting('ai_model', ''),
            'endpoint' => (string)$this->settings->getSetting('ai_endpoint', ''),
            'has_api_key' => (string)$this->settings->getSetting('ai_api_key', '') !== '',
        ];
    }
}
