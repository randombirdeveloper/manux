<?php

declare(strict_types=1);

namespace App\GraphQL;

use App\Application\Contracts\GraphQLExecutorInterface;
use App\Core\Config;
use App\Http\Psr7Request;
use App\Http\Psr7Response;

final class GraphQLController
{
    private GraphQLQueryValidator $validator;

    public function __construct(
        private ?GraphQLExecutorInterface $executor = null,
        private ?bool $enabled = null,
        ?GraphQLQueryValidator $validator = null
    ) {
        $this->enabled ??= (bool)Config::get('features.graphql.enabled', Config::get('graphql.enabled', false));
        $this->validator = $validator ?? new GraphQLQueryValidator();
    }

    public function handle(Psr7Request $request): Psr7Response
    {
        if (!$this->enabled) {
            return new Psr7Response(
                410,
                ['Content-Type' => 'application/problem+json'],
                (string)json_encode([
                    'type' => 'https://tools.ietf.org/html/rfc7807',
                    'title' => __('errors.graphql_disabled'),
                    'status' => 410,
                    'detail' => __('errors.graphql_disabled_detail'),
                ], JSON_THROW_ON_ERROR)
            );
        }

        if ($this->executor === null) {
            return $this->errorResponse(503, __('errors.graphql_adapter_unavailable'));
        }

        $body = json_decode((string)$request->getBody(), true);
        if (!is_array($body)) {
            $parsed = $request->getParsedBody();
            $body = is_array($parsed) ? $parsed : [];
        }

        $query = trim((string)($body['query'] ?? ''));
        if ($query === '') {
            return $this->errorResponse(400, __('validation.required', ['field' => __('validation.fields.query')]));
        }

        $variables = is_array($body['variables'] ?? null) ? $body['variables'] : [];

        try {
            $this->validator->validate($query);
            $result = $this->executor->execute($query, $variables, $request);
            return new Psr7Response(200, ['Content-Type' => 'application/json'], (string)json_encode(['data' => $result], JSON_THROW_ON_ERROR));
        } catch (\Throwable $e) {
            return $this->errorResponse(400, $e->getMessage());
        }
    }

    private function errorResponse(int $status, string $message): Psr7Response
    {
        return new Psr7Response($status, ['Content-Type' => 'application/json'], (string)json_encode(['errors' => [['message' => $message]]], JSON_THROW_ON_ERROR));
    }
}
