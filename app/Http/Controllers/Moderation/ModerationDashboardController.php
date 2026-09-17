<?php

declare(strict_types=1);

namespace App\Http\Controllers\Moderation;

use App\Domain\Repositories\AuditLogRepositoryInterface;
use App\Domain\Repositories\ReportRepositoryInterface;
use App\Domain\Repositories\UserBanRepositoryInterface;
use App\Domain\Repositories\WarningRepositoryInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\ModerationResponder;
use App\I18n\Translator;

final class ModerationDashboardController extends AbstractModerationController
{
    public function __construct(
        ModerationResponder $responder,
        Translator $translator,
        private readonly ?AuditLogRepositoryInterface $auditLogs = null,
        private readonly ?ReportRepositoryInterface $reports = null,
        private readonly ?UserBanRepositoryInterface $bans = null,
        private readonly ?WarningRepositoryInterface $warnings = null
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $userId = $this->getAuthenticatedUserId($request);

        $pendingReportsCount = $this->reports?->countPending() ?? 0;
        $activeBansCount = $this->bans?->countActive() ?? 0;

        $recentReports = $this->reports?->findPending(5) ?? [];
        $recentBans = $this->bans?->findAllActive(5) ?? [];
        $recentWarnings = $this->warnings?->all() ?? [];
        if (count($recentWarnings) > 5) {
            $recentWarnings = array_slice($recentWarnings, 0, 5);
        }

        $recentAudit = $this->auditLogs?->findBy([], ['id' => 'DESC'], 10) ?? [];

        return $this->render('moderation/dashboard', [
            'activeRoute' => 'moderation.dashboard',
            'pageTitle' => $this->trans('moderation.dashboard'),
            'pendingReportsCount' => $pendingReportsCount,
            'activeBansCount' => $activeBansCount,
            'recentReports' => $recentReports,
            'recentBans' => $recentBans,
            'recentWarnings' => $recentWarnings,
            'recentAudit' => $recentAudit,
            'userId' => $userId,
        ]);
    }
}
