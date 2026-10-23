<?php

declare(strict_types=1);

namespace App\Monitoring\Tracing;

use App\Core\Config;
use Throwable;

final class OtlpExporter
{
    private string $endpoint;
    private array $headers;
    private string $serviceName;

    public function __construct(
        ?string $endpoint = null,
        array $headers = [],
        string $serviceName = 'forum-core'
    ) {
        $this->endpoint = $endpoint ?? (string)Config::get('telemetry.otlp_endpoint', '');
        $this->headers = $headers;
        $this->serviceName = $serviceName;
    }

    public function formatOtlpPayload(array $spans): array
    {
        $spanArrays = [];
        foreach ($spans as $span) {
            if ($span instanceof Span) {
                $spanArrays[] = $span->toOtlpArray();
            }
        }

        return [
            'resourceSpans' => [
                [
                    'resource' => [
                        'attributes' => [
                            [
                                'key' => 'service.name',
                                'value' => ['stringValue' => $this->serviceName],
                            ],
                            [
                                'key' => 'service.version',
                                'value' => ['stringValue' => '2.0.0'],
                            ],
                        ],
                    ],
                    'scopeSpans' => [
                        [
                            'scope' => [
                                'name' => 'manux-telemetry',
                                'version' => '1.0.0',
                            ],
                            'spans' => $spanArrays,
                        ],
                    ],
                ],
            ],
        ];
    }

    public function export(array $spans): bool
    {
        if (empty($spans) || $this->endpoint === '') {
            return false;
        }

        $payload = (string)json_encode($this->formatOtlpPayload($spans));

        if (!\App\Security\ShellGuard::isFunctionAvailable('curl_init') || !\App\Security\ShellGuard::isFunctionAvailable('curl_exec')) {
            try {
                $httpHeaders = array_merge([
                    'Content-Type: application/json',
                    'Content-Length: ' . strlen($payload),
                ], $this->headers);
                $response = (new \App\Infrastructure\Http\StreamHttpClient())->request('POST', $this->endpoint, $httpHeaders, $payload, 2);
                return $response->statusCode >= 200 && $response->statusCode < 300;
            } catch (Throwable) {
                return false;
            }
        }

        try {
            $ch = curl_init($this->endpoint);
            if ($ch === false) {
                return false;
            }

            $httpHeaders = array_merge([
                'Content-Type: application/json',
                'Content-Length: ' . strlen($payload),
            ], $this->headers);

            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $httpHeaders);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 2);

            $result = curl_exec($ch);
            $statusCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            return $result !== false && $statusCode >= 200 && $statusCode < 300;
        } catch (Throwable) {
            return false;
        }
    }
}
