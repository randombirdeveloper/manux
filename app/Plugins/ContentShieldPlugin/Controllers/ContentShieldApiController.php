<?php

declare(strict_types=1);

namespace App\Plugins\ContentShieldPlugin\Controllers;

use App\Http\Response;
use App\Plugins\ContentShieldPlugin\Domain\ShieldRepositoryInterface;
use App\Plugins\ContentShieldPlugin\Services\CardRenderer;
use App\Plugins\ContentShieldPlugin\Services\ContentNormalizer;
use App\Plugins\ContentShieldPlugin\Services\ProfanityDetector;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class ContentShieldApiController
{
    private ProfanityDetector $detector;
    private ContentNormalizer $normalizer;
    private CardRenderer $cardRenderer;
    private ShieldRepositoryInterface $repository;

    public function __construct(
        ProfanityDetector $detector,
        ContentNormalizer $normalizer,
        CardRenderer $cardRenderer,
        ShieldRepositoryInterface $repository
    ) {
        $this->detector = $detector;
        $this->normalizer = $normalizer;
        $this->cardRenderer = $cardRenderer;
        $this->repository = $repository;
    }

    public function analyze(ServerRequestInterface $request): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $rawBody = (string)$request->getBody();
        $data = json_decode($rawBody, true);
        if (!is_array($data)) {
            $parsed = $request->getParsedBody();
            $data = is_array($parsed) ? $parsed : [];
        }

        $text = (string)($data['text'] ?? '');
        $normalized = $this->normalizer->normalize($text);
        $result = $this->detector->scan($text, $tenantId);

        $cardPreviewHtml = '';
        if ($result->detected) {
            $cardPreviewHtml = $this->cardRenderer->renderWarningCard($result, 'sandbox-preview-body', true);
        }

        return Response::json([
            'raw' => $text,
            'normalized' => $normalized,
            'detected' => $result->detected,
            'score' => $result->score,
            'suggested_action' => $result->suggestedAction,
            'matched_words' => $result->matchedWords,
            'matches' => $result->matches,
            'card_preview_html' => $cardPreviewHtml,
        ]);
    }

    public function actionIncident(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $id = (int)($vars['id'] ?? 0);
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $status = (string)($body['status'] ?? 'dismissed');

        $success = $this->repository->updateIncidentStatus($id, $status, $tenantId);

        return Response::json([
            'success' => $success,
            'id' => $id,
            'status' => $status,
        ]);
    }
}
