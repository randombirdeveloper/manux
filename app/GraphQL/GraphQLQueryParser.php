<?php

declare(strict_types=1);

namespace App\GraphQL;

final class GraphQLQueryParser
{
    public static function extractSelectedFields(string $query): array
    {
        $normalized = trim((string)preg_replace('/#.*$/m', '', $query));
        $normalized = trim((string)preg_replace('/^(?:query|mutation)\s*[A-Za-z0-9_]*\s*(?:\([^)]*\))?\s*/i', '', $normalized));
        $normalized = trim($normalized, "{} \t\n\r\0\x0B");

        $fields = [];
        $depth = 0;
        $currentField = '';

        for ($i = 0, $len = strlen($normalized); $i < $len; $i++) {
            $char = $normalized[$i];
            if ($char === '{' || $char === '(') {
                $depth++;
            } elseif ($char === '}' || $char === ')') {
                $depth--;
            } elseif ($depth === 0) {
                if (ctype_space($char) || $char === ',') {
                    if ($currentField !== '') {
                        $fields[] = $currentField;
                        $currentField = '';
                    }
                } else {
                    $currentField .= $char;
                }
            }
        }

        if ($currentField !== '') {
            $fields[] = $currentField;
        }

        return array_values(array_filter($fields, static fn(string $f): bool => $f !== ''));
    }
}
