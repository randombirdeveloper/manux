<?php

declare(strict_types=1);

namespace App\Shared\Application\Pagination;

final class KeysetCursor
{
    public function __construct(
        public string $createdAt,
        public int $id
    ) {
    }

    public function encode(): string
    {
        return rtrim(strtr(base64_encode((string)json_encode([
            'c' => $this->createdAt,
            'i' => $this->id,
        ], JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
    }

    public static function decode(string $cursor): ?self
    {
        try {
            $remainder = strlen($cursor) % 4;
            if ($remainder > 0) {
                $cursor .= str_repeat('=', 4 - $remainder);
            }
            $json = base64_decode(strtr($cursor, '-_', '+/'), true);
            if ($json === false) {
                return null;
            }
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($data) || !isset($data['c'], $data['i']) || !is_string($data['c']) || !is_int($data['i'])) {
                return null;
            }
            return new self($data['c'], $data['i']);
        } catch (\Throwable) {
            return null;
        }
    }
}
