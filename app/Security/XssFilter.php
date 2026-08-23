<?php

declare(strict_types=1);

namespace App\Security;

class XssFilter
{
    public static function sanitize(mixed $data): mixed
    {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = self::sanitize($value);
            }
            return $data;
        }

        if (is_string($data)) {
            $data = trim($data);
            $data = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', "", $data);
            $data = preg_replace('/javascript:/i', "", $data);
            return htmlspecialchars($data, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
        }

        return $data;
    }
}
