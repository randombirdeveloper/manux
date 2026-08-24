<?php

declare(strict_types=1);

namespace App\Security;

use Psr\Http\Message\ServerRequestInterface;

class IntrusionDetectionSystem
{
    private static array $alerts = [];

    /**
     * Inspect request parameters and body for potential security threats.
     * Returns an array of detected threat types if any.
     */
    public static function inspectRequest(ServerRequestInterface $request): array
    {
        $detectedThreats = [];

        $queryParams = $request->getQueryParams();
        if (empty($queryParams) && $request->getUri()) {
            parse_str($request->getUri()->getQuery(), $queryParams);
        }
        $body = $request->getParsedBody() ?? [];
        if (empty($body) && is_string($request->getBody()->getContents())) {
            $request->getBody()->rewind();
            $decoded = json_decode((string)$request->getBody(), true);
            if (is_array($decoded)) {
                $body = $decoded;
            }
        }

        $allData = array_merge($queryParams, is_array($body) ? $body : [], ['_uri' => (string)$request->getUri()]);

        foreach ($allData as $key => $val) {
            $valStr = is_string($val) ? $val : json_encode($val);

            // XSS Detection
            if (preg_match('/<script|onerror\s*=|onload\s*=|javascript\s*:/i', $valStr)) {
                $detectedThreats[] = 'XSS_ATTEMPT';
            }

            // Path Traversal / RFI Detection
            if (str_contains($valStr, '../') || preg_match('/^(?:php|phar|data|expect):\/\//i', $valStr)) {
                $detectedThreats[] = 'PATH_TRAVERSAL_RFI';
            }

            // SQL Injection Detection
            if (preg_match('/UNION\s+SELECT|;\s*DROP\s+TABLE|--\s*$/i', $valStr)) {
                $detectedThreats[] = 'SQL_INJECTION';
            }
        }

        if (!empty($detectedThreats)) {
            $clientIp = $request->getServerParams()['REMOTE_ADDR'] ?? '127.0.0.1';
            self::$alerts[] = [
                'timestamp' => date('Y-m-d H:i:s'),
                'ip' => $clientIp,
                'threats' => array_unique($detectedThreats),
                'uri' => (string)$request->getUri(),
            ];
        }

        return array_unique($detectedThreats);
    }

    public static function getAlerts(): array
    {
        return self::$alerts;
    }

    public static function clearAlerts(): void
    {
        self::$alerts = [];
    }
}
