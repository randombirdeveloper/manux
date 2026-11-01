<?php

declare(strict_types=1);

namespace App\Http\Controllers\Moderation;

use App\Domain\Entities\Post;
use App\Domain\Entities\Report;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Domain\Enums\ReportStatus;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Moderation\Domain\Repository\ReportRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\ModerationResponder;
use App\I18n\Translator;
use App\Security\AuditLoggerInterface;

final class ModerationReportController extends AbstractModerationController
{
    public function __construct(
        ModerationResponder $responder,
        Translator $translator,
        private readonly ReportRepositoryInterface $reports,
        private readonly ?UserRepositoryInterface $users = null,
        private readonly ?PostRepositoryInterface $posts = null,
        private readonly ?ThreadRepositoryInterface $threads = null,
        private readonly ?AuditLoggerInterface $audit = null
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $queryParams = $request->getQueryParams();
        $statusFilter = $queryParams['status'] ?? 'pending';

        $criteria = [];
        if ($statusFilter === 'pending') {
            $criteria['status'] = ReportStatus::PENDING->value;
        } elseif ($statusFilter === 'investigating') {
            $criteria['status'] = ReportStatus::INVESTIGATING->value;
        } elseif ($statusFilter === 'resolved') {
            $criteria['status'] = ReportStatus::RESOLVED->value;
        } elseif ($statusFilter === 'dismissed') {
            $criteria['status'] = ReportStatus::DISMISSED->value;
        }

        $reports = $this->reports->findBy($criteria, ['id' => 'DESC'], 50);

        return $this->render('moderation/reports/index', [
            'activeRoute' => 'moderation.reports',
            'pageTitle' => $this->trans('moderation.reports'),
            'reports' => $reports,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function show(Psr7Request $request): Psr7Response
    {
        $reportId = (int)$this->getRouteParam($request, 'id', 0);

        $report = $this->reports->find($reportId);
        if (!$report instanceof Report) {
            $this->flashError($this->trans('messages.not_found'));
            return $this->redirectRoute('moderation.reports');
        }

        $reporter = $this->users?->find((int)$report->reporter_id);
        $target = null;
        if ($report->target_type === 'post') {
            $target = $this->posts?->find((int)$report->target_id);
        } elseif ($report->target_type === 'thread') {
            $target = $this->threads?->find((int)$report->target_id);
        }

        return $this->render('moderation/reports/show', [
            'activeRoute' => 'moderation.reports',
            'pageTitle' => $this->trans('moderation.reports') . ' #' . $reportId,
            'report' => $report,
            'reporter' => $reporter,
            'target' => $target,
        ]);
    }

    public function update(Psr7Request $request): Psr7Response
    {
        $userId = $this->getAuthenticatedUserId($request);
        $reportId = (int)$this->getRouteParam($request, 'id', 0);

        $report = $this->reports->find($reportId);
        if (!$report instanceof Report) {
            $this->flashError($this->trans('messages.not_found'));
            return $this->redirectRoute('moderation.reports');
        }

        $body = $this->getRequestBody($request);
        $action = (string)($body['action'] ?? 'resolve');

        if ($action === 'resolve') {
            $report->setStatus(ReportStatus::RESOLVED);
        } elseif ($action === 'dismiss') {
            $report->setStatus(ReportStatus::DISMISSED);
        } elseif ($action === 'investigating') {
            $report->setStatus(ReportStatus::INVESTIGATING);
        }

        $report->assigned_to = $userId;
        $report->last_action_at = date('Y-m-d H:i:s');
        $this->reports->save($report);

        $this->audit?->log('moderation.report_updated', $userId, [
            'report_id' => $reportId,
            'action' => $action,
            'status' => $report->status,
        ]);

        $this->flashSuccess($this->trans('moderation.action_success'));
        return $this->redirectRoute('moderation.reports');
    }
}
