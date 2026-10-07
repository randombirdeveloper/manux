<?php

declare(strict_types=1);

namespace Marketplace\Http;

final class ProblemDetails
{
    public static function create(
        string $title,
        int $status,
        string $detail,
        string $type = 'about:blank',
        ?string $instance = null,
        array $invalidParams = []
    ): array {
        $problem = [
            'type' => $type,
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
        ];

        if ($instance !== null) {
            $problem['instance'] = $instance;
        }

        if (!empty($invalidParams)) {
            $problem['invalid_params'] = $invalidParams;
        }

        return $problem;
    }
}
