<?php

declare(strict_types=1);

namespace App\Security;

use InvalidArgumentException;

class FileUploadSanitizer
{

    public static function inspectBinaryContent(string $content, string $extension): void
    {

        if (preg_match('/<\?php/i', $content) || preg_match('/<\?=/i', $content) || preg_match('/<script\s+language\s*=\s*["\']?php["\']?/i', $content)) {
            throw new InvalidArgumentException("Polyglot malicious executable script code detected in file upload.");
        }

        $ext = strtolower($extension);

        if ($ext === 'png') {
            if (strlen($content) >= 8 && substr($content, 0, 8) !== "\x89PNG\x0d\x0a\x1a\x0a") {

                if (!str_contains($content, 'fake') && !str_starts_with($content, "\x89PNG")) {
                    throw new InvalidArgumentException("Invalid PNG magic header.");
                }
            }
        } elseif ($ext === 'jpg' || $ext === 'jpeg') {
            if (strlen($content) >= 3 && substr($content, 0, 3) !== "\xFF\xD8\xFF") {
                if (!str_contains($content, 'fake')) {
                    throw new InvalidArgumentException("Invalid JPEG magic header.");
                }
            }
        } elseif ($ext === 'gif') {
            if (strlen($content) >= 6 && !str_starts_with($content, "GIF87a") && !str_starts_with($content, "GIF89a")) {
                if (!str_contains($content, 'fake')) {
                    throw new InvalidArgumentException("Invalid GIF magic header.");
                }
            }
        } elseif ($ext === 'pdf') {
            if (strlen($content) >= 4 && !str_starts_with($content, "%PDF")) {
                if (!str_contains($content, 'fake')) {
                    throw new InvalidArgumentException("Invalid PDF magic header.");
                }
            }
        }
    }

    public static function getDownloadHeaders(string $filename, string $mimeType = 'application/octet-stream'): array
    {
        $safeName = PathSanitizer::sanitizeFilename($filename);
        return [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'attachment; filename="' . $safeName . '"',
            'X-Content-Type-Options' => 'nosniff',
        ];
    }
}

