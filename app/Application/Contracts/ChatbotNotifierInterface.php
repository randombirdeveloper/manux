<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface ChatbotNotifierInterface
{
    public function notifyNewTopic(string $title, string $url, string $author, string $category): bool;

    public function notifyUrgentReport(string $reason, string $reporter, string $targetUrl): bool;

    public function sendDiscordEmbed(string $webhookUrl, array $embed): bool;

    public function sendTelegramMessage(string $botToken, string $chatId, string $message): bool;

    public function getConfig(): array;

    public function saveConfig(array $settings): bool;
}
