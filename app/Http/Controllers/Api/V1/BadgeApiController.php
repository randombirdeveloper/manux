<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Entities\Badge;
use App\Domain\Entities\User;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Gamification\BadgeEngine;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Engagement\Domain\Repository\BadgeRepositoryInterface;

class BadgeApiController extends ApiController
{
    private BadgeRepositoryInterface $badges;
    private ?UserRepositoryInterface $users;
    private Translator $translator;
    private BadgeEngine $badgeEngine;

    public function __construct(
        ?BadgeRepositoryInterface $badges = null,
        ?Translator $translator = null,
        ?UserRepositoryInterface $users = null,
        ?BadgeEngine $badgeEngine = null
    ) {
        $this->badges = $badges ?? $this->resolveService(BadgeRepositoryInterface::class);
        $this->translator = $translator ?? $this->resolveService(Translator::class);
        $this->users = $users ?? $this->resolveOptionalService(UserRepositoryInterface::class);
        $this->badgeEngine = $badgeEngine ?? $this->resolveService(BadgeEngine::class);
    }

    public function getTranslator(): Translator
    {
        return $this->translator;
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $badges = $this->badges->findAll();
        return $this->jsonResponse(['data' => array_map(function (mixed $b): array {
            assert($b instanceof Badge);
            return [
                'id' => $b->id,
                'name' => $b->name,
                'description' => $b->description,
                'icon' => $b->icon,
                'min_reputation' => $b->min_reputation,
            ];
        }, $badges)]);
    }

    public function userBadges(Psr7Request $request, int $userId): Psr7Response
    {
        $badges = $this->badges->findByUser($userId);
        $result = [];
        foreach ($badges as $badge) {
            if ($badge instanceof Badge) {
                $result[] = [
                    'id' => $badge->id,
                    'name' => $badge->name,
                    'description' => $badge->description,
                    'icon' => $badge->icon,
                ];
            }
        }

        return $this->jsonResponse(['data' => $result]);
    }

    public function userBadgeProgress(Psr7Request $request, int $userId): Psr7Response
    {
        $user = null;
        if ($this->users !== null) {
            $user = $this->users->find($userId);
        }

        if (!$user instanceof User) {
            return $this->jsonError('messages.error.user_not_found', 404);
        }

        $reputation = (int)($user->reputation ?? 0);
        $progress = $this->badgeEngine->progress($userId, $reputation);

        return $this->jsonResponse([
            'user_id' => $userId,
            'reputation' => $reputation,
            'badges' => $progress,
        ]);
    }
}
