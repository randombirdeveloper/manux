<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Application\Service;

use App\Modules\Engagement\Application\Port\ContinueHubQueryPortInterface;
use App\Modules\Engagement\Infrastructure\Persistence\DatabaseContinueHubQueryPort;

class ContinueHubQueryService
{
    private ContinueHubQueryPortInterface $queryPort;

    public function __construct(?object $queryPort = null)
    {
        if ($queryPort instanceof ContinueHubQueryPortInterface) {
            $this->queryPort = $queryPort;
        } elseif ($queryPort !== null) {
            $this->queryPort = new DatabaseContinueHubQueryPort($queryPort);
        } elseif (function_exists('app') && app()->has(ContinueHubQueryPortInterface::class)) {
            $this->queryPort = app(ContinueHubQueryPortInterface::class);
        } else {
            $this->queryPort = new DatabaseContinueHubQueryPort();
        }
    }

    public function getContinueHubData(int $userId, string $tenantId = 'default'): array
    {
        if ($userId <= 0) {
            return [
                'in_progress_reads' => [],
                'followed_updates' => [],
                'active_drafts' => [],
                'unanswered_topics' => [],
            ];
        }

        return [
            'in_progress_reads' => $this->queryPort->getInProgressReads($userId, $tenantId),
            'followed_updates' => $this->queryPort->getFollowedUpdates($userId, $tenantId),
            'active_drafts' => $this->queryPort->getActiveDrafts($userId, $tenantId),
            'unanswered_topics' => $this->queryPort->getUnansweredTopics($userId, $tenantId),
        ];
    }
}
