<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Entities\Badge;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Engagement\Domain\Repository\BadgeRepositoryInterface;

class BadgeApiController extends ApiController
{
    private BadgeRepositoryInterface $badges;
    private Translator $translator;

    public function __construct(?BadgeRepositoryInterface $badges = null, ?Translator $translator = null)
    {
        $this->badges = $badges ?? app(BadgeRepositoryInterface::class);
        $this->translator = $translator ?? app(Translator::class);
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
}
