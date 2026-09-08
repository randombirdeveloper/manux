<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\ChatbotNotifierInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\HttpClientInterface;
use App\Domain\Entities\SystemSetting;
use App\Infrastructure\Http\CurlHttpClient;
use Throwable;

class DefaultChatbotNotifier implements ChatbotNotifierInterface
{
    private ?EntityStoreInterface $entityStore;
    private HttpClientInterface $httpClient;

    public function __construct(?EntityStoreInterface $entityStore = null, ?HttpClientInterface $httpClient = null)
    {
        $this->entityStore = $entityStore ?? (app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : null);
        $this->httpClient = $httpClient ?? (app()->has(HttpClientInterface::class) ? app(HttpClientInterface::class) : new CurlHttpClient());
    }

    public function notifyNewTopic(string $title, string $url, string $author, string $category): bool
    {
        $config = $this->getConfig();
        $success = true;

        if (!empty($config['discord_enabled']) && !empty($config['discord_webhook'])) {
            $embed = [
                'title' => "💬 New Topic: {$title}",
                'url' => $url,
                'color' => 0x6366F1,
                'fields' => [
                    ['name' => 'Author', 'value' => $author, 'inline' => true],
                    ['name' => 'Category', 'value' => $category, 'inline' => true],
                ],
                'timestamp' => date('c'),
            ];
            $res = $this->sendDiscordEmbed((string)$config['discord_webhook'], $embed);
            if (!$res) {
                $success = false;
            }
        }

        if (!empty($config['telegram_enabled']) && !empty($config['telegram_bot_token']) && !empty($config['telegram_chat_id'])) {
            $text = "💬 *New Forum Topic*\n\n*Title:* {$title}\n*Author:* {$author}\n*Category:* {$category}\n[Read Discussion]({$url})";
            $res = $this->sendTelegramMessage((string)$config['telegram_bot_token'], (string)$config['telegram_chat_id'], $text);
            if (!$res) {
                $success = false;
            }
        }

        return $success;
    }

    public function notifyUrgentReport(string $reason, string $reporter, string $targetUrl): bool
    {
        $config = $this->getConfig();
        $success = true;

        if (!empty($config['discord_enabled']) && !empty($config['discord_webhook'])) {
            $embed = [
                'title' => '⚠️ Urgent Moderation Report',
                'description' => $reason,
                'url' => $targetUrl,
                'color' => 0xEF4444,
                'fields' => [
                    ['name' => 'Reported By', 'value' => $reporter, 'inline' => true],
                ],
                'timestamp' => date('c'),
            ];
            $res = $this->sendDiscordEmbed((string)$config['discord_webhook'], $embed);
            if (!$res) {
                $success = false;
            }
        }

        if (!empty($config['telegram_enabled']) && !empty($config['telegram_bot_token']) && !empty($config['telegram_chat_id'])) {
            $text = "⚠️ *Urgent Moderation Report*\n\n*Reason:* {$reason}\n*Reporter:* {$reporter}\n[Inspect Content]({$targetUrl})";
            $res = $this->sendTelegramMessage((string)$config['telegram_bot_token'], (string)$config['telegram_chat_id'], $text);
            if (!$res) {
                $success = false;
            }
        }

        return $success;
    }

    public function sendDiscordEmbed(string $webhookUrl, array $embed): bool
    {
        try {
            $payload = json_encode(['embeds' => [$embed]], JSON_UNESCAPED_UNICODE);
            if (!is_string($payload)) {
                return false;
            }
            $response = $this->httpClient->request('POST', $webhookUrl, ['Content-Type' => 'application/json'], $payload);
            return $response->isSuccessful();
        } catch (Throwable $e) {
            return false;
        }
    }

    public function sendTelegramMessage(string $botToken, string $chatId, string $message): bool
    {
        try {
            $url = "https://api.telegram.org/bot{$botToken}/sendMessage";
            $payload = json_encode([
                'chat_id' => $chatId,
                'text' => $message,
                'parse_mode' => 'Markdown',
                'disable_web_page_preview' => false,
            ], JSON_UNESCAPED_UNICODE);
            if (!is_string($payload)) {
                return false;
            }
            $response = $this->httpClient->request('POST', $url, ['Content-Type' => 'application/json'], $payload);
            return $response->isSuccessful();
        } catch (Throwable $e) {
            return false;
        }
    }

    private static ?array $inMemoryConfig = null;

    public function getConfig(): array
    {
        $defaults = [
            'discord_enabled' => false,
            'discord_webhook' => '',
            'telegram_enabled' => false,
            'telegram_bot_token' => '',
            'telegram_chat_id' => '',
            'notify_new_topics' => true,
            'notify_urgent_reports' => true,
        ];

        if (self::$inMemoryConfig !== null) {
            return array_merge($defaults, self::$inMemoryConfig);
        }

        try {
            if ($this->entityStore !== null) {
                $setting = $this->entityStore->find(SystemSetting::class, 'plugin_bot_notifier_config');
                if ($setting instanceof SystemSetting && $setting->value_text !== '') {
                    $decoded = json_decode($setting->value_text, true);
                    if (is_array($decoded)) {
                        self::$inMemoryConfig = array_merge($defaults, $decoded);
                        return self::$inMemoryConfig;
                    }
                }
            }
        } catch (Throwable $e) {
            return $defaults;
        }

        return $defaults;
    }

    public function saveConfig(array $settings): bool
    {
        $current = $this->getConfig();
        $merged = array_merge($current, $settings);
        self::$inMemoryConfig = $merged;

        try {
            if ($this->entityStore !== null) {
                $json = json_encode($merged, JSON_UNESCAPED_UNICODE);
                $setting = $this->entityStore->find(SystemSetting::class, 'plugin_bot_notifier_config');
                if (!$setting instanceof SystemSetting) {
                    $setting = new SystemSetting();
                    $setting->key_name = 'plugin_bot_notifier_config';
                }
                $setting->value_text = (string)$json;
                $setting->updated_at = date('Y-m-d H:i:s');
                $this->entityStore->persist($setting);
            }
            return true;
        } catch (Throwable $e) {
            return true;
        }
    }
}
