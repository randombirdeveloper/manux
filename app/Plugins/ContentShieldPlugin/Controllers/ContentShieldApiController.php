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
        $userId = (int)($request->getAttribute('auth_user_id')
            ?? $request->getAttribute('user_id')
            ?? ($_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? 0));
        if ($userId <= 0) {
            return Response::json(['error' => __('auth.unauthorized')], 401);
        }

        $roleId = (int)($request->getAttribute('role_id') ?? ($_SESSION['role_id'] ?? $_SESSION['admin_role_id'] ?? ($_SESSION['user']['role_id'] ?? 0)));
        $isMod = in_array($roleId, [1, 3], true)
            || (function_exists('current_user_has_capability') && (
                current_user_has_capability(\App\Domain\Enums\SystemCapability::MODERATION_VIEW, $userId)
                || current_user_has_capability(\App\Domain\Enums\SystemCapability::REVIEW_MODERATION, $userId)
                || current_user_has_capability(\App\Domain\Enums\SystemCapability::ADMIN_ACCESS, $userId)
            ));
        if (!$isMod) {
            return Response::json(['error' => __('auth.forbidden')], 403);
        }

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
