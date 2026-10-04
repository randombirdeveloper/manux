<?php

declare(strict_types=1);

namespace Manux\Extension\GraphQLApi;

use App\Application\Contracts\GraphQLExecutorInterface;
use App\Core\Config;
use App\Http\Psr7Request;
use App\Http\Psr7Response;

final class GraphQLController
{
    private const int MAX_REQUEST_SIZE_BYTES = 524288;
    private GraphQLQueryValidator $validator;
    private ?bool $enabled;

    public function __construct(
        private ?GraphQLExecutorInterface $executor = null,
        bool|GraphQLQueryValidator|null $validatorOrEnabled = null,
        ?GraphQLQueryValidator $validator = null
    ) {
        if (is_bool($validatorOrEnabled)) {
            $this->enabled = $validatorOrEnabled;
            $this->validator = $validator ?? new GraphQLQueryValidator();
        } else {
            $this->enabled = null;
            $this->validator = $validatorOrEnabled ?? $validator ?? new GraphQLQueryValidator();
        }
    }

    public function handle(Psr7Request $request): Psr7Response
    {
        $rawBody = (string)$request->getBody();
        if (strlen($rawBody) > self::MAX_REQUEST_SIZE_BYTES) {
            return $this->errorResponse(413, __('errors.request_too_large'));
        }

        $isEnabled = $this->enabled ?? (bool)Config::get('graphql.enabled', false);
        if (!$isEnabled) {
            return $this->errorResponse(410, __('errors.graphql_adapter_unavailable'));
        }

        if ($this->executor === null) {
            return $this->errorResponse(503, __('errors.graphql_adapter_unavailable'));
        }

        $body = json_decode($rawBody, true);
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
