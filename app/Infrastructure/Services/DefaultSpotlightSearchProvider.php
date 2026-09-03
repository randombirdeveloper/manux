<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\SpotlightSearchProviderInterface;
use App\Database\Connection;
use App\I18n\Translator;
use App\Plugins\PluginManager;
use PDO;
use Throwable;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class DefaultSpotlightSearchProvider implements SpotlightSearchProviderInterface
{
    private Connection $connection;
    private Translator $translator;
    private LoggerInterface $logger;

    public function __construct(?Connection $connection = null, ?Translator $translator = null, ?LoggerInterface $logger = null)
    {
        $this->connection = $connection ?? app(Connection::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->logger = $logger ?? new NullLogger();
    }

    public function search(string $query): array
    {
        $results = [];
        $toolsCategory = $this->translator->trans('admin.header.search_category_tools');
        $membersCategory = $this->translator->trans('admin.header.search_category_members');
        $topicsCategory = $this->translator->trans('admin.header.search_category_topics');
        $categoriesCategory = $this->translator->trans('admin.nav.categories_list');
        $rolesCategory = $this->translator->trans('admin.nav.roles');

        $tools = array_values(array_filter([
            ['title' => $this->translator->trans('admin.nav.dashboard'), 'url' => route('admin.dashboard'), 'icon' => 'fa-gauge-high', 'category' => $toolsCategory],
            ['title' => $this->translator->trans('admin.nav.members'), 'url' => route('admin.members'), 'icon' => 'fa-users', 'category' => $toolsCategory],
            ['title' => $this->translator->trans('admin.nav.roles'), 'url' => route('admin.roles'), 'icon' => 'fa-user-shield', 'category' => $toolsCategory],
            ['title' => $this->translator->trans('admin.nav.categories'), 'url' => route('admin.categories'), 'icon' => 'fa-folder-tree', 'category' => $toolsCategory],
            ['title' => $this->translator->trans('admin.nav.topics'), 'url' => route('admin.topics'), 'icon' => 'fa-comments', 'category' => $toolsCategory],
            ['title' => $this->translator->trans('admin.nav.settings'), 'url' => route('admin.settings'), 'icon' => 'fa-gears', 'category' => $toolsCategory],
            ['title' => $this->translator->trans('admin.modules.system.title'), 'url' => route('admin.system'), 'icon' => 'fa-server', 'category' => $toolsCategory],
            ['title' => $this->translator->trans('admin.modules.security_center.title'), 'url' => route('admin.security'), 'icon' => 'fa-shield-halved', 'category' => $toolsCategory],
            ['title' => $this->translator->trans('admin.modules.maintenance.title'), 'url' => route('admin.maintenance'), 'icon' => 'fa-wrench', 'category' => $toolsCategory],
            ['title' => $this->translator->trans('admin.modules.media.title'), 'url' => route('admin.media'), 'icon' => 'fa-images', 'category' => $toolsCategory],
            PluginManager::isPluginAttached('announcement') ? ['title' => $this->translator->trans('admin.modules.announcements.title'), 'url' => route('admin.announcements'), 'icon' => 'fa-bullhorn', 'category' => $toolsCategory] : null,
            PluginManager::isPluginAttached('mail-tester') ? ['title' => $this->translator->trans('admin.modules.mail_test.title'), 'url' => route('admin.mail_test'), 'icon' => 'fa-paper-plane', 'category' => $toolsCategory] : null,
            PluginManager::isPluginAttached('bot_notifier') ? ['title' => $this->translator->trans('plugins.bot_notifier.title'), 'url' => route('admin.bot_notifications'), 'icon' => 'fa-robot', 'category' => $toolsCategory] : null,
            PluginManager::isPluginAttached('poll') ? ['title' => $this->translator->trans('admin.modules.polls.title'), 'url' => route('admin.polls'), 'icon' => 'fa-square-poll-vertical', 'category' => $toolsCategory] : null,
            PluginManager::isPluginAttached('social_media') ? ['title' => $this->translator->trans('admin.nav.social'), 'url' => route('admin.social'), 'icon' => 'fa-share-nodes', 'category' => $toolsCategory] : null,
            PluginManager::isPluginAttached('webhook') ? ['title' => $this->translator->trans('admin.modules.webhooks.title'), 'url' => route('admin.webhooks'), 'icon' => 'fa-satellite-dish', 'category' => $toolsCategory] : null,
            PluginManager::isPluginAttached('honeypot') ? ['title' => $this->translator->trans('admin.modules.honeypot.title'), 'url' => route('admin.honeypot'), 'icon' => 'fa-shield-virus', 'category' => $toolsCategory] : null,
            PluginManager::isPluginAttached('badge') ? ['title' => $this->translator->trans('admin.modules.badges.title'), 'url' => route('admin.badges'), 'icon' => 'fa-award', 'category' => $toolsCategory] : null,
            PluginManager::isPluginAttached('site_seo') ? ['title' => $this->translator->trans('plugins.site_seo.admin_title'), 'url' => route('admin.plugins.site_seo'), 'icon' => 'fa-magnifying-glass-chart', 'category' => $toolsCategory] : null,
        ]));

        if ($query === '') {
            return $tools;
        }

        $lowerQuery = mb_strtolower($query, 'UTF-8');
        foreach ($tools as $t) {
            if (str_contains(mb_strtolower((string)$t['title'], 'UTF-8'), $lowerQuery)) {
                $results[] = $t;
            }
        }

        try {
            $pdo = $this->connection->getPdo();
            $stmt = $pdo->prepare('SELECT id, username, email FROM users WHERE username LIKE :username_query OR email LIKE :email_query LIMIT 5');
            if ($stmt !== false) {
                $stmt->execute(['username_query' => "%{$query}%", 'email_query' => "%{$query}%"]);
                while ($row = $stmt->fetch()) {
                    $uname = (string)$row['username'];
                    $results[] = [
                        'title' => $uname,
                        'url' => route('admin.members.edit', ['id' => (int)$row['id']]),
                        'icon' => 'fa-user',
                        'category' => $membersCategory,
                        'type' => 'user',
                    ];
                }
            }

            $stmt2 = $pdo->prepare('SELECT id, title FROM threads WHERE title LIKE :q LIMIT 5');
            if ($stmt2 !== false) {
                $stmt2->execute(['q' => "%{$query}%"]);
                while ($row = $stmt2->fetch()) {
                    $results[] = [
                        'title' => (string)$row['title'],
                        'url' => route('admin.topics.edit', ['id' => (int)$row['id']]),
                        'icon' => 'fa-comment',
                        'category' => $topicsCategory,
                        'type' => 'thread',
                    ];
                }
            }

            $stmt3 = $pdo->prepare('SELECT id, name, icon FROM categories WHERE name LIKE :name_query OR description LIKE :description_query LIMIT 5');
            if ($stmt3 !== false) {
                $stmt3->execute(['name_query' => "%{$query}%", 'description_query' => "%{$query}%"]);
                while ($row = $stmt3->fetch()) {
                    $results[] = [
                        'title' => (string)$row['name'],
                        'url' => route('admin.categories.edit', ['id' => (int)$row['id']]),
                        'icon' => (string)($row['icon'] ?? 'fa-folder-tree'),
                        'category' => $categoriesCategory,
                        'type' => 'category',
                    ];
                }
            }

            $stmt4 = $pdo->prepare('SELECT id, name, display_name FROM roles WHERE name LIKE :name_query OR display_name LIKE :display_name_query LIMIT 5');
            if ($stmt4 !== false) {
                $stmt4->execute(['name_query' => "%{$query}%", 'display_name_query' => "%{$query}%"]);
                while ($row = $stmt4->fetch()) {
                    $results[] = [
                        'title' => (string)($row['display_name'] ?: $row['name']),
                        'url' => route('admin.roles.edit', ['id' => (int)$row['id']]),
                        'icon' => 'fa-user-shield',
                        'category' => $rolesCategory,
                        'type' => 'role',
                    ];
                }
            }
        } catch (Throwable $e) {
            $this->logger->warning($this->translator->trans('errors.search_lookup_failed'), ['exception' => $e::class]);
        }

        return $results;
    }
}
