<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Badge;
use App\Domain\Entities\UserBadge;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class BadgeApiController extends ApiController
{
    private EntityStoreInterface $em;
    private Translator $translator;

    public function __construct(?EntityStoreInterface $em = null, ?Translator $translator = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->translator = $translator ?? app(Translator::class);
    }

    public function getTranslator(): Translator
    {
        return $this->translator;
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $badges = $this->em->findAll(Badge::class);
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
        $userBadges = $this->em->findBy(UserBadge::class, ['user_id' => $userId]);
        $badgeIds = array_map(function (mixed $ub): int {
            assert($ub instanceof UserBadge);
            return (int)$ub->badge_id;
        }, $userBadges);

        $result = [];
        foreach ($badgeIds as $badgeId) {
            $badge = $this->em->find(Badge::class, $badgeId);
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
}

