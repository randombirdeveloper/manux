<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Forum;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Domain\Repositories\ReadPositionRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\PostReactionRepositoryInterface;
use App\Modules\Experience\Domain\Repository\UserThemePreferenceRepositoryInterface;
use App\Modules\Forum\Application\Port\AiSummaryPortInterface;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Settings\SettingsSchemaManager;

final readonly class ThreadDetailDependencies
{
    public function __construct(
        public ?PostRepositoryInterface $posts = null,
        public ?CategoryRepositoryInterface $categories = null,
        public ?ThreadPrefixRepositoryInterface $prefixes = null,
        public ?AiSummaryPortInterface $aiSummaries = null,
        public ?PostReactionRepositoryInterface $reactions = null,
        public ?UserRepositoryInterface $users = null,
        public ?SettingsSchemaManager $settings = null,
        public ?bool $aiDefaultEnabled = null,
        public ?UserThemePreferenceRepositoryInterface $userPreferences = null,
        public ?ReadPositionRepositoryInterface $readPositions = null,
        public ?PrincipalAuthorizationInterface $authorization = null
    ) {
    }
}
