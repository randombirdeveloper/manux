<?php

declare(strict_types=1);

namespace App\Modules\Forum\Application\Presenter;

use App\Modules\Forum\Application\Query\ForumStatsResultDto;
use App\View\ViewModels\Metrics\MetricCardViewModel;
use App\View\ViewModels\Metrics\MetricGridViewModel;

final class ForumStatsPresenter
{
    public static function present(ForumStatsResultDto $dto, string $variant = 'forum', int $columns = 4): MetricGridViewModel
    {
        $items = [
            new MetricCardViewModel(
                id: 'topics',
                icon: 'layer-group',
                labelKey: 'admin.nav.topics',
                value: $dto->getThreadsCount(),
                valueFormat: 'number',
                tone: 'neutral'
            ),
            new MetricCardViewModel(
                id: 'posts',
                icon: 'comments',
                labelKey: 'admin.analytics.posts',
                value: $dto->getPostsCount(),
                valueFormat: 'number',
                tone: 'neutral'
            ),
            new MetricCardViewModel(
                id: 'members',
                icon: 'users',
                labelKey: 'components.navbar.members',
                value: $dto->getMembersCount(),
                valueFormat: 'number',
                tone: 'neutral'
            ),
            new MetricCardViewModel(
                id: 'latest_member',
                icon: 'user-plus',
                labelKey: 'theme.sidebar.latest_member',
                value: $dto->getLatestMemberName() !== '' ? $dto->getLatestMemberName() : '-',
                valueFormat: 'text',
                tone: 'neutral',
                title: $dto->getLatestMemberName() !== '' ? $dto->getLatestMemberName() : null
            ),
        ];

        return new MetricGridViewModel(
            items: $items,
            columns: $columns,
            variant: $variant,
            ariaLabelKey: 'theme.sidebar.statistics'
        );
    }
}
