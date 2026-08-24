<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Database\EntityManager;
use App\Domain\Entities\Badge;
use App\Domain\Entities\UserBadge;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class BadgeApiController extends ApiController
{
    private EntityManager $em;
    private Translator $translator;

    public function __construct(?EntityManager $em = null, ?Translator $translator = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->translator = $translator ?? new Translator();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $badges = $this->em->findAll(Badge::class);
        return $this->jsonResponse(['data' => array_map(fn($b) => [
            'id' => $b->id,
            'name' => $b->name,
            'description' => $b->description,
            'icon' => $b->icon,
            'min_reputation' => $b->min_reputation,
        ], $badges)]);
    }

    public function userBadges(Psr7Request $request, int $userId): Psr7Response
    {
        $userBadges = $this->em->findBy(UserBadge::class, ['user_id' => $userId]);
        $badgeIds = array_map(fn($ub) => $ub->badge_id, $userBadges);

        $result = [];
        foreach ($badgeIds as $badgeId) {
            $badge = $this->em->find(Badge::class, $badgeId);
            if ($badge) {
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
}

