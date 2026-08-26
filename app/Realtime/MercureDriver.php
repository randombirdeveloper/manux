<?php

declare(strict_types=1);

namespace App\Realtime;

use App\Logging\Logger;
use Throwable;

class MercureDriver
{
    private string $hubUrl;
    private string $jwtToken;
    private Logger $logger;

    public function __construct(
        string $hubUrl = 'http://mercure:80/.well-known/mercure',
        string $jwtToken = 'secret',
        ?Logger $logger = null
    ) {
        $this->hubUrl = $hubUrl;
        $this->jwtToken = $jwtToken;
        $this->logger = $logger ?? new Logger();
    }

    public function publish(string $topic, array $data): bool
    {
        try {
            $ch = curl_init($this->hubUrl);
            $postData = http_build_query([
                'topic' => $topic,
                'data' => json_encode($data, JSON_UNESCAPED_UNICODE),
            ]);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $this->jwtToken,
                'Content-Type: application/x-www-form-urlencoded',
            ]);
            curl_setopt($ch, CURLOPT_TIMEOUT, 2);

            $response = curl_exec($ch);
            $errno = curl_errno($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if (\PHP_VERSION_ID < 80000) { @curl_close($ch); }

            if ($errno !== 0) {
                $this->logger->warning(__('errors.internal_error'), ['topic' => $topic, 'errno' => $errno]);
                return false;
            }

            return $httpCode >= 200 && $httpCode < 300;
        } catch (Throwable $e) {
            $this->logger->warning($e->getMessage(), ['topic' => $topic]);
            return false;
        }
    }
}

