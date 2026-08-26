<!-- 4 Primary Stat Cards Grid Rendered via Global Helper Function -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <?= render_stat_card(
        title: __('admin.dashboard.total_users'),
        value: number_format($stats['users_count'] ?? 0),
        icon: 'fa-solid fa-users',
        trend: __('admin.dashboard.this_week_growth', ['pct' => $stats['users_growth_pct'] ?? '+0%']),
        trendType: str_contains($stats['users_growth_pct'] ?? '', '-') ? 'down' : 'up'
    ) ?>

    <?= render_stat_card(
        title: __('admin.nav.topics'),
        value: number_format($stats['threads_count'] ?? 0),
        icon: 'fa-solid fa-comments',
        trend: __('admin.dashboard.this_week_growth', ['pct' => $stats['threads_growth_pct'] ?? '+0%']),
        trendType: str_contains($stats['threads_growth_pct'] ?? '', '-') ? 'down' : 'up'
    ) ?>

    <?= render_stat_card(
        title: __('admin.dashboard.total_posts'),
        value: number_format($stats['posts_count'] ?? 0),
        icon: 'fa-solid fa-paper-plane',
        trend: __('admin.dashboard.this_week_growth', ['pct' => $stats['posts_growth_pct'] ?? '+0%']),
        trendType: str_contains($stats['posts_growth_pct'] ?? '', '-') ? 'down' : 'up'
    ) ?>

    <?= render_stat_card(
        title: __('admin.dashboard.pending_reports'),
        value: number_format($stats['reports_count'] ?? 0),
        icon: 'fa-solid fa-flag',
        trend: ($stats['reports_count'] ?? 0) > 0 ? __('admin.dashboard.requires_review') : __('admin.dashboard.no_reports_pending'),
        trendType: ($stats['reports_count'] ?? 0) > 0 ? 'warning' : 'up',
        valueColorClass: 'text-brand-600'
    ) ?>
</div>
