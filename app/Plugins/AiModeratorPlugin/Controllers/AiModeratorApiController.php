<?php

declare(strict_types=1);

namespace App\Plugins\AiModeratorPlugin\Controllers;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Response;
use App\Infrastructure\Services\DefaultAiModerator;
use App\Moderation\Adapters\RuleBasedModeratorAdapter;
use App\Moderation\Services\DataMasker;
use App\Moderation\Services\QuarantineService;
use Psr\Http\Message\ServerRequestInterface;

final class AiModeratorApiController extends ApiController
{
    private RuleBasedModeratorAdapter $ruleAdapter;
    private QuarantineService $quarantineService;
    private DefaultAiModerator $aiModerator;

    public function __construct(
        ?RuleBasedModeratorAdapter $ruleAdapter = null,
        ?QuarantineService $quarantineService = null,
        ?DefaultAiModerator $aiModerator = null
    ) {
        parent::__construct();
        $this->ruleAdapter = $ruleAdapter ?? new RuleBasedModeratorAdapter();
        $this->quarantineService = $quarantineService ?? new QuarantineService();
        $this->aiModerator = $aiModerator ?? new DefaultAiModerator();
    }

    public function check(ServerRequestInterface $request): Psr7Response
    {
        $body = (array)$request->getParsedBody();
        $content = trim((string)($body['content'] ?? ''));
        $locale = (string)($body['locale'] ?? \App\Domain\LocaleContext::get());
        $maskPii = !empty($body['mask_pii']);

        if ($content === '') {
            return $this->jsonError('validation.required', 422);
        }

        $processedText = $maskPii ? DataMasker::maskPii($content) : $content;
        $verdict = $this->ruleAdapter->moderate($processedText, $locale);

        return $this->jsonResponse([
            'masked_content' => $maskPii ? $processedText : null,
            'verdict' => $verdict->toArray(),
        ]);
    }

    public function quarantine(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $items = $this->quarantineService->getPendingQuarantine($tenantId);

        return $this->jsonResponse([
            'quarantined_items' => $items,
        ]);
    }

    public function resolveQuarantine(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = (array)$request->getParsedBody();

        $quarantineId = (int)($body['quarantine_id'] ?? 0);
        $status = trim((string)($body['status'] ?? 'released'));

        if ($quarantineId <= 0) {
            return $this->jsonError('validation.required', 422);
        }

        $success = $this->quarantineService->resolveQuarantine($quarantineId, $status, $userId, $tenantId);
        if (!$success) {
            return $this->jsonError('errors.not_found', 404);
        }

        return $this->jsonResponse([
            'message' => 'ai_moderation.quarantine_resolved',
        ]);
    }

    public function feedback(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = (array)$request->getParsedBody();

        $verdictId = (int)($body['verdict_id'] ?? 0);
        $feedback = trim((string)($body['feedback'] ?? 'accurate'));
        $notes = isset($body['notes']) ? (string)$body['notes'] : null;

        if ($verdictId <= 0) {
            return $this->jsonError('validation.required', 422);
        }

        $success = $this->quarantineService->recordFeedback($verdictId, $feedback, $notes, $userId, $tenantId);
        if (!$success) {
            return $this->jsonError('errors.not_found', 404);
        }

        return $this->jsonResponse([
            'message' => 'ai_moderation.feedback_saved',
        ]);
    }
}
