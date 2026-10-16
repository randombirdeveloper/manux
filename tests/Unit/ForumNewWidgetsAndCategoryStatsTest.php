<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ForumNewWidgetsAndCategoryStatsTest extends TestCase
{
    private function renderPartial(string $partialPath, array $variables = []): string
    {
        return \App\Core\FileLoader::capture($partialPath, $variables);
    }

    public function testLatestMembersStripWidgetRendersWithMembers(): void
    {
        $members = [];
        for ($i = 1; $i <= 14; $i++) {
            $members[] = [
                'id' => $i,
                'username' => 'member_' . $i,
                'avatar' => $i % 2 === 0 ? 'https://example.com/avatars/' . $i . '.png' : '',
            ];
        }

        $html = $this->renderPartial(
            dirname(__DIR__, 2) . '/themes/default/partials/widgets/latest-members-strip.php',
            ['latestMembersList' => $members]
        );

        $this->assertStringContainsString('data-widget-id="latest-members-strip"', $html);
        $this->assertStringContainsString('latest-members-strip', $html);
        $this->assertStringContainsString('member_1', $html);
        $this->assertStringContainsString('member_8', $html);
        $this->assertStringContainsString('latest-members-strip__more-badge', $html);
        $this->assertStringContainsString('+6', $html);
        $this->assertStringContainsString((string)__('theme.widgets.latest_members'), $html);
    }

    public function testLatestMembersStripWidgetRendersEmptyState(): void
    {
        $html = $this->renderPartial(
            dirname(__DIR__, 2) . '/themes/default/partials/widgets/latest-members-strip.php',
            ['latestMembersList' => []]
        );

        $this->assertSame('', trim($html));
    }

    public function testSidebarNewMembersWidgetRenders(): void
    {
        $members = [
            [
                'id' => 99,
                'username' => 'alicedev',
                'avatar' => '',
                'created_at' => '2026-05-10 14:00:00',
            ],
        ];

        $html = $this->renderPartial(
            dirname(__DIR__, 2) . '/themes/default/partials/widgets/sidebar-new-members.php',
            ['newMembersList' => $members]
        );

        $this->assertStringContainsString('data-widget-id="new-members"', $html);
        $this->assertStringContainsString('alicedev', $html);
        $this->assertStringContainsString((string)__('theme.sidebar.new_members'), $html);
        $this->assertStringContainsString('sidebar-member-item', $html);
    }

    public function testSidebarNewMembersWidgetEmptyState(): void
    {
        $html = $this->renderPartial(
            dirname(__DIR__, 2) . '/themes/default/partials/widgets/sidebar-new-members.php',
            ['newMembersList' => []]
        );

        $this->assertStringContainsString('data-widget-id="new-members"', $html);
        $this->assertStringContainsString((string)__('theme.sidebar.no_new_members'), $html);
    }

    public function testSidebarTrendingWidgetRenders(): void
    {
        $topics = [
            [
                'id' => 12,
                'title' => 'Artificial Intelligence Trends',
                'slug' => 'ai-trends',
                'reply_count' => 88,
                'views' => 1500,
            ],
            [
                'id' => 13,
                'title' => 'Web Security In 2026',
                'slug' => 'web-security-2026',
                'reply_count' => 45,
                'views' => 900,
            ],
        ];

        $html = $this->renderPartial(
            dirname(__DIR__, 2) . '/themes/default/partials/widgets/sidebar-trending.php',
            ['trendingThreadsList' => $topics]
        );

        $this->assertStringContainsString('data-widget-id="trending"', $html);
        $this->assertStringContainsString((string)__('theme.sidebar.trending'), $html);
        $this->assertStringContainsString('Artificial Intelligence Trends', $html);
        $this->assertStringContainsString('sidebar-trending-badge', $html);
        $this->assertStringContainsString('sidebar-trending-badge--1', $html);
        $this->assertStringContainsString('fa-fire', $html);
    }

    public function testSidebarTrendingWidgetEmptyState(): void
    {
        $html = $this->renderPartial(
            dirname(__DIR__, 2) . '/themes/default/partials/widgets/sidebar-trending.php',
            ['trendingThreadsList' => []]
        );

        $this->assertStringContainsString('data-widget-id="trending"', $html);
        $this->assertStringContainsString((string)__('theme.sidebar.no_trending'), $html);
    }

    public function testSidebarProfilePostsWidgetRenders(): void
    {
        $posts = [
            [
                'id' => 42,
                'sender' => 'Charlie',
                'recipient' => 'Diana',
                'avatar' => '',
                'content' => 'Happy coding today on the new forum!',
            ],
        ];

        $html = $this->renderPartial(
            dirname(__DIR__, 2) . '/themes/default/partials/widgets/sidebar-profile-posts.php',
            ['profilePostsList' => $posts]
        );

        $this->assertStringContainsString('data-widget-id="profile-posts"', $html);
        $this->assertStringContainsString((string)__('theme.sidebar.profile_posts'), $html);
        $this->assertStringContainsString('Charlie', $html);
        $this->assertStringContainsString('Diana', $html);
        $this->assertStringContainsString('Happy coding today on the new forum!', $html);
    }

    public function testSidebarProfilePostsWidgetEmptyState(): void
    {
        $html = $this->renderPartial(
            dirname(__DIR__, 2) . '/themes/default/partials/widgets/sidebar-profile-posts.php',
            ['profilePostsList' => []]
        );

        $this->assertStringContainsString('data-widget-id="profile-posts"', $html);
        $this->assertStringContainsString((string)__('theme.sidebar.no_profile_posts'), $html);
    }

    public function testSidebarRecentPostsWidgetRenders(): void
    {
        $posts = [
            [
                'id' => 77,
                'title' => 'Clean Architecture Discussion',
                'slug' => 'clean-architecture-discussion',
                'author_name' => 'SeniorDev',
                'author_avatar' => '',
                'created_at' => '2026-07-01 08:30:00',
            ],
        ];

        $html = $this->renderPartial(
            dirname(__DIR__, 2) . '/themes/default/partials/widgets/sidebar-recent-posts.php',
            ['recentPostsList' => $posts]
        );

        $this->assertStringContainsString('data-widget-id="recent-posts"', $html);
        $this->assertStringContainsString((string)__('theme.sidebar.recent_posts'), $html);
        $this->assertStringContainsString('Clean Architecture Discussion', $html);
        $this->assertStringContainsString('SeniorDev', $html);
    }

    public function testSidebarPartialIncludesModularWidgets(): void
    {
        $html = $this->renderPartial(
            dirname(__DIR__, 2) . '/themes/default/partials/sidebar.php',
            [
                'forumStats' => [
                    'threads' => 150,
                    'posts' => 1200,
                    'members' => 350,
                    'latest_member' => 'supercoder',
                    'online_members' => [],
                ],
                'newMembersList' => [],
                'trendingThreadsList' => [],
                'profilePostsList' => [],
                'recentPostsList' => [],
            ]
        );

        $this->assertStringContainsString('forum-sidebar', $html);
        $this->assertStringContainsString('data-widget-id="quick-profile"', $html);
        $this->assertStringContainsString('data-widget-id="recent-posts"', $html);
        $this->assertStringContainsString('data-widget-id="new-members"', $html);
        $this->assertStringContainsString('data-widget-id="trending"', $html);
        $this->assertStringContainsString('data-widget-id="profile-posts"', $html);
        $this->assertStringContainsString('data-widget-id="online-members"', $html);
    }

    public function testForumStatisticsPartialRendersMinimalSection(): void
    {
        $stats = [
            'threads' => 500,
            'posts' => 4500,
            'members' => 890,
            'latest_member' => 'last_user_99',
            'online_count' => 12,
            'online_members' => [],
            'latest_members' => [
                ['id' => 1, 'username' => 'alpha', 'avatar' => ''],
                ['id' => 2, 'username' => 'beta', 'avatar' => ''],
            ],
        ];

        $html = $this->renderPartial(
            dirname(__DIR__, 2) . '/themes/default/partials/forum-statistics.php',
            [
                'forumStats' => $stats,
                'latestMembersList' => $stats['latest_members'],
            ]
        );

        $this->assertStringContainsString('site-statistics-section--minimal', $html);
        $this->assertStringContainsString('statistics-shell--minimal', $html);
        $this->assertStringContainsString('latest-members-strip', $html);
        $this->assertStringContainsString('data-widget-id="latest-members-strip"', $html);
        $this->assertStringContainsString('alpha', $html);
        $this->assertStringContainsString('beta', $html);
    }

    public function testFooterContentPartialRendersRssFeed(): void
    {
        $html = $this->renderPartial(
            dirname(__DIR__, 2) . '/themes/default/partials/footer-content.php',
            []
        );

        $this->assertStringContainsString('site-footer__rss-link', $html);
        $this->assertStringContainsString('fa-rss', $html);
        $this->assertStringContainsString((string)__('theme.footer.rss_feed'), $html);
    }

    public function testCategoryShowRendersStatPillsAndLastThreadCard(): void
    {
        $subforum = (object)[
            'id' => 88,
            'name' => 'Backend Development',
            'slug' => 'backend-development',
            'description' => 'PHP, Go and Database talks',
            'icon' => 'fa-server',
            'image' => '',
            'thread_count' => 125,
            'post_count' => 840,
            'last_thread_id' => 301,
            'last_thread_title' => 'High Concurrency in PHP 8.5',
            'last_thread_slug' => 'high-concurrency-in-php-8-5',
            'last_post_author' => 'Gopher',
            'subforums' => [],
        ];

        $parentCat = (object)[
            'id' => 10,
            'name' => 'Software Engineering',
            'slug' => 'software-engineering',
            'description' => 'Main programming category',
            'icon' => 'fa-code',
            'image' => '',
            'banner_image' => '',
            'forums' => [$subforum],
        ];

        $html = $this->renderPartial(
            dirname(__DIR__, 2) . '/themes/default/categories/show.php',
            [
                'category' => $parentCat,
                'categories' => [$parentCat],
                'threads' => [],
                'prefixes' => [],
            ]
        );

        $this->assertStringContainsString('forum-row__stat-pill', $html);
        $this->assertStringContainsString((string)__('theme.category.threads_count'), $html);
        $this->assertStringContainsString((string)__('theme.category.messages_count'), $html);
        $this->assertStringContainsString('125', $html);
        $this->assertStringContainsString('840', $html);
        $this->assertStringContainsString('forum-row__last-post-card', $html);
        $this->assertStringContainsString('fa-fire', $html);
        $this->assertStringContainsString('High Concurrency in PHP 8.5', $html);
        $this->assertStringContainsString('Gopher', $html);
    }
}
