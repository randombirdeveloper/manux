<?php

declare(strict_types=1);

namespace App\Infrastructure\Services\Media;

use App\Application\Contracts\RemoteImageImporterInterface;
use App\Application\DTOs\EditorMedia;
use App\Exceptions\ValidationException;

final class RemoteImageImporter implements RemoteImageImporterInterface
{
    private const int MAX_FILE_SIZE = 10485760;
    private const int TIMEOUT_SECONDS = 5;
    private const int MAX_REDIRECTS = 3;
    private const int MAX_MEGAPIXELS = 40;

    public function __construct(
        private readonly ?string $storageDir = null
    ) {
    }

    public function import(
        string $url,
        ?string $alt = null,
        ?string $caption = null,
        ?int $userId = null,
        string $tenantId = 'default'
    ): EditorMedia {
        $trimmedUrl = trim($url);
        $this->validateUrlScheme($trimmedUrl);

        $imageData = $this->downloadWithSsrfProtection($trimmedUrl);
        $this->validateImageData($imageData);

        $imageInfo = @getimagesizefromstring($imageData);
        if ($imageInfo === false) {
            throw new ValidationException(['url' => [__('plugins.rich_editor.invalid_image_type')]]);
        }

        $width = (int)($imageInfo[0] ?? 0);
        $height = (int)($imageInfo[1] ?? 0);
        $megapixels = ($width * $height) / 1000000;
        if ($megapixels > self::MAX_MEGAPIXELS) {
            throw new ValidationException(['url' => [__('plugins.rich_editor.file_too_large')]]);
        }

        $mime = (string)($imageInfo['mime'] ?? 'image/png');
        $ext = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            default => 'png',
        };

        $hash = hash('sha256', $imageData);
        $fileName = $hash . '.' . $ext;
        $targetDir = $this->storageDir ?? \App\Core\Path::storage('attachments');
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0775, true);
        }
        $targetPath = $targetDir . '/' . $fileName;
        file_put_contents($targetPath, $imageData);

        $mediaUrl = '/attachments/' . $hash . '/image/original';
        $altText = $alt !== null && $alt !== '' ? $alt : pathinfo(parse_url($trimmedUrl, PHP_URL_PATH) ?: 'image', PATHINFO_FILENAME);

        return EditorMedia::create([
            'id' => null,
            'kind' => 'image',
            'name' => $fileName,
            'size' => strlen($imageData),
            'mime_type' => $mime,
            'status' => 'pending',
            'urls' => [
                'original' => $mediaUrl,
                'thumbnail' => $mediaUrl,
            ],
            'alt' => $altText,
            'caption' => $caption,
        ]);
    }

    private function validateUrlScheme(string $url): void
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new ValidationException(['url' => [__('validation.invalid_url')]]);
        }

        $parts = parse_url($url);
        $scheme = strtolower((string)($parts['scheme'] ?? ''));
        $port = (int)($parts['port'] ?? 443);

        if ($scheme !== 'https' || ($port !== 443 && $port !== 0)) {
            throw new ValidationException(['url' => [__('validation.only_https_allowed')]]);
        }
    }

    private function downloadWithSsrfProtection(string $url, int $redirectCount = 0): string
    {
        if ($url === '') {
            throw new ValidationException(['url' => [__('validation.invalid_url')]]);
        }
        if ($redirectCount > self::MAX_REDIRECTS) {
            throw new ValidationException(['url' => [__('validation.too_many_redirects')]]);
        }

        $parts = parse_url($url);
        $host = (string)($parts['host'] ?? '');
        if ($host === '') {
            throw new ValidationException(['url' => [__('validation.invalid_host')]]);
        }

        $ips = gethostbynamel($host);
        if ($ips === false || empty($ips)) {
            throw new ValidationException(['url' => [__('validation.dns_resolution_failed')]]);
        }

        $targetIp = $ips[0];
        $this->assertIpIsPublic($targetIp);

        if (!\App\Security\ShellGuard::isFunctionAvailable('curl_init') || !\App\Security\ShellGuard::isFunctionAvailable('curl_exec')) {
            try {
                $streamRes = (new \App\Infrastructure\Http\StreamHttpClient())->requestPinnedHttps(
                    'GET',
                    $url,
                    $targetIp,
                    ['User-Agent: ForumBot/2.0 (+https://example.com)'],
                    '',
                    self::TIMEOUT_SECONDS,
                    self::MAX_FILE_SIZE + 1024
                );
            } catch (\Throwable) {
                throw new ValidationException(['url' => [__('plugins.rich_editor.upload_failed')]]);
            }

            $redirectHeader = (string)($streamRes->headers['location'] ?? '');
            if (in_array($streamRes->statusCode, [301, 302, 303, 307, 308], true) && $redirectHeader !== '') {
                $this->validateUrlScheme($redirectHeader);
                return $this->downloadWithSsrfProtection($redirectHeader, $redirectCount + 1);
            }

            if ($streamRes->statusCode !== 200 || $streamRes->body === '') {
                throw new ValidationException(['url' => [__('plugins.rich_editor.upload_failed')]]);
            }

            return $streamRes->body;
        }

        $ch = curl_init();
        $responseBody = '';
        $maxBytes = self::MAX_FILE_SIZE;
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, false);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, self::TIMEOUT_SECONDS);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, self::TIMEOUT_SECONDS);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_USERAGENT, 'ForumBot/2.0 (+https://example.com)');
        curl_setopt($ch, CURLOPT_RESOLVE, ["{$host}:443:{$targetIp}"]);
        curl_setopt($ch, CURLOPT_WRITEFUNCTION, static function ($curl, string $chunk) use (&$responseBody, $maxBytes): int {
            if (strlen($responseBody) + strlen($chunk) > $maxBytes) {
                return 0;
            }
            $responseBody .= $chunk;
            return strlen($chunk);
        });

        $ok = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        $redirectUrl = (string)curl_getinfo($ch, CURLINFO_REDIRECT_URL);
        curl_close($ch);

        if ($ok === false || $error !== '') {
            throw new ValidationException(['url' => [__('plugins.rich_editor.upload_failed')]]);
        }

        if (in_array($httpCode, [301, 302, 303, 307, 308], true) && $redirectUrl !== '') {
            $this->validateUrlScheme($redirectUrl);
            return $this->downloadWithSsrfProtection($redirectUrl, $redirectCount + 1);
        }

        if ($httpCode !== 200 || $responseBody === '') {
            throw new ValidationException(['url' => [__('plugins.rich_editor.upload_failed')]]);
        }

        return $responseBody;
    }

    private function assertIpIsPublic(string $ip): void
    {
        $filtered = filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );

        if ($filtered === false) {
            throw new ValidationException(['url' => [__('validation.private_ip_forbidden')]]);
        }

        if ($ip === '127.0.0.1' || $ip === '::1' || str_starts_with($ip, '169.254.') || str_starts_with($ip, '10.') || str_starts_with($ip, '192.168.')) {
            throw new ValidationException(['url' => [__('validation.private_ip_forbidden')]]);
        }
    }

    private function validateImageData(string $data): void
    {
        $length = strlen($data);
        if ($length === 0 || $length > self::MAX_FILE_SIZE) {
            throw new ValidationException(['url' => [__('plugins.rich_editor.file_too_large')]]);
        }

        $isPng = str_starts_with($data, "\x89PNG\r\n\x1a\n");
        $isJpg = str_starts_with($data, "\xFF\xD8\xFF");
        $isGif = str_starts_with($data, "GIF87a") || str_starts_with($data, "GIF89a");
        $isWebp = str_starts_with($data, "RIFF") && substr($data, 8, 4) === "WEBP";

        if (!$isPng && !$isJpg && !$isGif && !$isWebp) {
            throw new ValidationException(['url' => [__('plugins.rich_editor.invalid_image_type')]]);
        }
    }
}
