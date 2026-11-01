<?php

declare(strict_types=1);

namespace App\Http\Controllers\Moderation;

use App\Domain\Entities\AuditLog;
use App\Domain\Entities\User;
use App\Modules\Operations\Domain\Repository\AuditLogRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\ModerationResponder;
use App\I18n\Translator;

final class ModerationAuditController extends AbstractModerationController
{
    public function __construct(
        ModerationResponder $responder,
        Translator $translator,
        private readonly ?AuditLogRepositoryInterface $auditLogs = null,
        private readonly ?UserRepositoryInterface $users = null
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $queryParams = $request->getQueryParams();
        $actionFilter = trim((string)($queryParams['action'] ?? ''));

        $criteria = [];
        if ($actionFilter !== '') {
            $criteria['action'] = $actionFilter;
        }

        $logs = $this->auditLogs?->findBy($criteria, ['id' => 'DESC'], 100) ?? [];

        if ($actionFilter === '') {
            $logs = array_filter($logs, static function (AuditLog $log): bool {
                $act = (string)$log->action;
                return str_starts_with($act, 'moderation.')
                    || str_starts_with($act, 'warning.')
                    || str_starts_with($act, 'user.ban')
                    || str_starts_with($act, 'user.auto_ban');
            });
        }

        $userIds = array_values(array_unique(array_filter(array_map(static fn (AuditLog $l): int => (int)$l->user_id, $logs), static fn (int $id): bool => $id > 0)));
        $usersMap = [];
        if (!empty($userIds) && $this->users !== null) {
            $userEntities = $this->users->findBy(['id' => $userIds]);
            foreach ($userEntities as $u) {
                if ($u instanceof User) {
                    $usersMap[(int)$u->id] = $u;
                }
            }
        }

        return $this->render('moderation/audit/index', [
            'activeRoute' => 'moderation.audit',
            'pageTitle' => $this->trans('moderation.audit'),
            'logs' => array_values($logs),
            'users' => $usersMap,
            'actionFilter' => $actionFilter,
        ]);
    }
}
