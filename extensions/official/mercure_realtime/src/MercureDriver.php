<?php

declare(strict_types=1);

namespace Manux\Extension\MercureRealtime;

use App\Application\Contracts\BroadcastPublisherInterface;
use App\Application\Contracts\HttpClientInterface;
use App\Exceptions\SecurityConfigurationException;

final class MercureDriver implements BroadcastPublisherInterface
{
    private string $hubUrl;
    private string $jwtToken;

    public function __construct(
        array $config,
        private readonly HttpClientInterface $httpClient
    ) {
        $this->hubUrl = trim((string)($config['url'] ?? ''));
        $this->jwtToken = (string)($config['secret'] ?? '');
        $allowInsecure = ($config['allow_insecure'] ?? false) === true;
        $scheme = parse_url($this->hubUrl, PHP_URL_SCHEME);

        if (($config['enabled'] ?? false) !== true || $this->hubUrl === '' || strlen($this->jwtToken) < 32) {
            throw new SecurityConfigurationException(__('errors.realtime_configuration_missing'));
        }

        if (!in_array($scheme, $allowInsecure ? ['http', 'https'] : ['https'], true)) {
            throw new SecurityConfigurationException(__('errors.realtime_endpoint_invalid'));
        }
    }

    public function publish(string $topic, array $data): bool
    {
        if (filter_var($topic, FILTER_VALIDATE_URL) === false) {
            throw new \InvalidArgumentException(__('errors.realtime_topic_invalid'));
        }

        $body = http_build_query([
            'topic' => $topic,
            'data' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
        $response = $this->httpClient->request('POST', $this->hubUrl, [
            'Authorization: Bearer ' . $this->jwtToken,
            'Content-Type: application/x-www-form-urlencoded',
        ], $body, 5);

        return $response->isSuccessful();
    }

    public function isEnabled(): bool
    {
        return true;
    }
}
