<?php

declare(strict_types=1);

namespace App\Plugins\SeasonHubPlugin\Controllers;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Response;
use App\Plugins\SeasonHubPlugin\Services\ScheduleExportService;
use App\Plugins\SeasonHubPlugin\Services\SeasonHubService;
use Psr\Http\Message\ServerRequestInterface;

final class SeasonHubApiController extends ApiController
{
    private SeasonHubService $hubService;
    private ScheduleExportService $exportService;

    public function __construct(?SeasonHubService $hubService = null, ?ScheduleExportService $exportService = null)
    {
        parent::__construct();
        $this->hubService = $hubService ?? new SeasonHubService();
        $this->exportService = $exportService ?? new ScheduleExportService();
    }

    public function current(ServerRequestInterface $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $season = $this->hubService->getCurrentSeason($tenantId);

        if ($season === null) {
            return $this->jsonError('season_hub.season_not_found', 404);
        }

        return $this->jsonResponse($season);
    }

    public function schedule(ServerRequestInterface $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $queryParams = $request->getQueryParams();
        $seasonId = (int)($queryParams['season_id'] ?? 0);

        if ($seasonId <= 0) {
            $current = $this->hubService->getCurrentSeason($tenantId);
            $seasonId = $current !== null ? (int)$current['id'] : 0;
        }

        if ($seasonId <= 0) {
            return $this->jsonError('season_hub.season_not_found', 404);
        }

        $schedule = $this->hubService->getScheduleByDay($seasonId, $tenantId);
        return $this->jsonResponse([
            'season_id' => $seasonId,
            'schedule' => $schedule,
        ]);
    }

    public function calendarIcs(ServerRequestInterface $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $queryParams = $request->getQueryParams();
        $seasonId = (int)($queryParams['season_id'] ?? 0);

        if ($seasonId <= 0) {
            $current = $this->hubService->getCurrentSeason($tenantId);
            $seasonId = $current !== null ? (int)$current['id'] : 0;
        }

        if ($seasonId <= 0) {
            return $this->jsonError('season_hub.season_not_found', 404);
        }

        $userId = $this->currentUserId($request);
        $icsContent = $this->exportService->exportIcsCalendar($seasonId, $userId > 0 ? $userId : null, $tenantId);

        return new Psr7Response(200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="season-schedule.ics"',
        ], $icsContent);
    }

    public function updateWatchlist(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = (array)$request->getParsedBody();

        $scheduleId = (int)($body['schedule_id'] ?? 0);
        $status = trim((string)($body['status'] ?? 'watching'));
        $progress = (int)($body['progress_episode'] ?? 0);
        $score = isset($body['score']) ? (int)$body['score'] : null;
        $notes = isset($body['notes']) ? (string)$body['notes'] : null;

        if ($scheduleId <= 0) {
            return $this->jsonError('validation.required', 422);
        }

        $result = $this->hubService->updateUserWatchStatus($userId, $scheduleId, $status, $progress, $score, $notes, $tenantId);
        return $this->jsonResponse($result);
    }

    public function getWatchlist(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $queryParams = $request->getQueryParams();
        $status = !empty($queryParams['status']) ? (string)$queryParams['status'] : null;

        $watchlist = $this->hubService->getUserWatchlist($userId, $status, $tenantId);
        return $this->jsonResponse([
            'user_id' => $userId,
            'watchlist' => $watchlist,
        ]);
    }
}
