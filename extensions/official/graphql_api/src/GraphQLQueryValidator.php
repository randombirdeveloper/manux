<?php

declare(strict_types=1);

namespace Manux\Extension\GraphQLApi;

use App\Core\Config;
use RuntimeException;

final class GraphQLQueryValidator
{
    private const int MAX_DEPTH = 12;
    private const int MAX_COMPLEXITY = 100;

    public function validate(string $query): void
    {
        $this->validateIntrospection($query);
        $this->validateDepth($query);
        $this->validateComplexity($query);
    }

    public function calculateDepth(string $query): int
    {
        $depth = 0;
        $maxDepth = 0;
        $inString = false;
        $length = strlen($query);

        for ($i = 0; $i < $length; $i++) {
            $char = $query[$i];
            if ($char === '"' && ($i === 0 || $query[$i - 1] !== '\\')) {
                $inString = !$inString;
                continue;
            }
            if ($inString) {
                continue;
            }
            if ($char === '{') {
                $depth++;
                if ($depth > $maxDepth) {
                    $maxDepth = $depth;
                }
            } elseif ($char === '}') {
                $depth = max(0, $depth - 1);
            }
        }

        return $maxDepth;
    }

    public function calculateComplexity(string $query): int
    {
        $tokens = preg_split('/[\s,\(\)\{\}:]+/', $query, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($tokens)) {
            return 0;
        }

        $complexity = 0;
        foreach ($tokens as $token) {
            if (in_array($token, ['query', 'mutation', 'subscription', 'fragment', 'on', 'true', 'false', 'null'], true)) {
                continue;
            }
            if (is_numeric($token)) {
                continue;
            }
            $complexity++;
        }

        return $complexity;
    }

    private function validateIntrospection(string $query): void
    {
        $isProduction = (string)Config::get('app.env', 'production') === 'production';
        $allowIntrospection = (bool)Config::get('extensions.graphql_api.introspection', false);
        if ($isProduction && !$allowIntrospection && (str_contains($query, '__schema') || str_contains($query, '__type'))) {
            throw new RuntimeException(__('errors.graphql_introspection_disabled'));
        }
    }

    private function validateDepth(string $query): void
    {
        $maxDepth = (int)Config::get('extensions.graphql_api.max_depth', self::MAX_DEPTH);
        $depth = $this->calculateDepth($query);
        if ($depth > $maxDepth) {
            throw new RuntimeException(__('errors.query_depth_exceeded'));
        }
    }

    private function validateComplexity(string $query): void
    {
        $maxComplexity = (int)Config::get('extensions.graphql_api.max_complexity', self::MAX_COMPLEXITY);
        $complexity = $this->calculateComplexity($query);
        if ($complexity > $maxComplexity) {
            throw new RuntimeException(__('errors.query_complexity_exceeded'));
        }
    }
}
