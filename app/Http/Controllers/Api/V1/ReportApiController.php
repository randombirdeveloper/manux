<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Database\EntityManager;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Moderation\ReportManager;

class ReportApiController extends ApiController
{
    private ReportManager $reportManager;
    private Translator $translator;

    public function __construct(?ReportManager $reportManager = null, ?Translator $translator = null)
    {
        $this->reportManager = $reportManager ?? new ReportManager();
        $this->translator = $translator ?? new Translator();
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $targetType = trim((string)($body['target_type'] ?? $body['reportable_type'] ?? ''));
        $targetId = (int)($body['target_id'] ?? $body['reportable_id'] ?? 0);
        $reason = trim((string)($body['reason'] ?? ''));
        $reporterId = (int)($request->getAttribute('auth_user_id') ?? $request->getAttribute('user_id') ?? $body['reporter_id'] ?? 1);

        if (!$targetType || $targetId <= 0 || !$reason) {
            return $this->jsonError($this->translator->trans('validation.required', ['field' => 'target_type, target_id, reason']), 422);
        }

        $report = $this->reportManager->submitReport($reporterId, $targetType, $targetId, $reason);

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.report_submitted'),
            'data' => [
                'id' => $report->id,
                'reporter_id' => $report->reporter_id,
                'target_type' => $report->target_type,
                'target_id' => $report->target_id,
                'reason' => $report->reason,
                'status' => $report->status,
                'created_at' => $report->created_at,
            ],
        ], 201);
    }
}
