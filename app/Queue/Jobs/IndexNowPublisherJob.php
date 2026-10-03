<?php

declare(strict_types=1);

namespace App\Queue\Jobs;

use App\Logging\Logger;
use App\Queue\Job;

final class IndexNowPublisherJob extends Job
{
    public function __construct(
        private readonly array $urlList,
        private readonly ?string $key = null,
        private readonly ?string $keyLocation = null
    ) {
    }

    public function handle(): void
    {
        if (empty($this->urlList)) {
            return;
        }

        $host = (string)parse_url($this->urlList[0], PHP_URL_HOST);
        if ($host === '') {
            return;
        }

        $apiKey = $this->key ?? (string)config('seo.indexnow_key', bin2hex(random_bytes(16)));
        $payload = json_encode([
            'host' => $host,
            'key' => $apiKey,
            'keyLocation' => $this->keyLocation ?? ('https://' . $host . '/' . $apiKey . '.txt'),
            'urlList' => array_values(array_unique($this->urlList)),
        ], JSON_UNESCAPED_SLASHES);

        if ($payload === false) {
            return;
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json; charset=utf-8\r\nAccept: application/json\r\nUser-Agent: Manux-Forum-IndexNow/1.0\r\n",
                'content' => $payload,
                'timeout' => 5,
                'ignore_errors' => true,
            ],
        ]);

        try {
            @file_get_contents('https://api.indexnow.org/indexnow', false, $context);
        } catch (\Throwable $e) {
            if (function_exists('app') && app()->has(Logger::class)) {
                app(Logger::class)->warning(__('errors.indexnow_failed'), ['error' => $e->getMessage()]);
            }
        }
    }
}
