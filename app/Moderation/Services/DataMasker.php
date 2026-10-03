<?php

declare(strict_types=1);

namespace App\Moderation\Services;

final class DataMasker
{
    public static function maskPii(string $text): string
    {
        $masked = preg_replace_callback('/([a-zA-Z0-9_.+-])[a-zA-Z0-9_.+-]*@([a-zA-Z0-9-]+\.[a-zA-Z0-9-.]+)/', static function (array $matches): string {
            return $matches[1] . '***@' . $matches[2];
        }, $text) ?? $text;

        $masked = preg_replace_callback('/\b(?:\+?\d{1,3}[-.\s]?)?\(?\d{3}\)?[-.\s]?\d{3}[-.\s]?\d{4}\b/', static function (array $matches): string {
            $num = preg_replace('/[^\d]/', '', $matches[0]) ?? '';
            $len = strlen($num);
            if ($len < 6) {
                return '***-***-****';
            }
            return substr($num, 0, 2) . str_repeat('*', max(0, $len - 4)) . substr($num, -2);
        }, $masked) ?? $masked;

        $masked = preg_replace_callback('/\b(?:\d{4}[-\s]?){3}\d{4}\b/', static function (array $matches): string {
            $clean = preg_replace('/[^\d]/', '', $matches[0]) ?? '';
            return substr($clean, 0, 4) . ' **** **** ' . substr($clean, -4);
        }, $masked) ?? $masked;

        $masked = preg_replace_callback('/\b[1-9]\d{10}\b/', static function (array $matches): string {
            $tc = $matches[0];
            return substr($tc, 0, 3) . '*****' . substr($tc, -3);
        }, $masked) ?? $masked;

        return $masked;
    }
}
