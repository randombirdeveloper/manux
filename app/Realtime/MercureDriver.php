<?php

declare(strict_types=1);

namespace App\Realtime;

class MercureDriver
{
    private string $hubUrl;
    private string $jwtToken;

    public function __construct(string $hubUrl = 'http://mercure:80/.well-known/mercure', string $jwtToken = 'secret')
    {
        $this->hubUrl = $hubUrl;
        $this->jwtToken = $jwtToken;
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
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            return $httpCode >= 200 && $httpCode < 300;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
