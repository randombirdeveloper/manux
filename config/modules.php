<?php

declare(strict_types=1);

return [
    App\Modules\Forum\ForumServiceProvider::class,
    App\Modules\IdentityAccess\IdentityAccessServiceProvider::class,
    App\Modules\Engagement\EngagementServiceProvider::class,
    App\Modules\Messaging\MessagingServiceProvider::class,
    App\Modules\Moderation\ModerationServiceProvider::class,
    App\Modules\Experience\ExperienceServiceProvider::class,
    App\Modules\Discovery\DiscoveryServiceProvider::class,
    App\Modules\Operations\OperationsServiceProvider::class,
];
