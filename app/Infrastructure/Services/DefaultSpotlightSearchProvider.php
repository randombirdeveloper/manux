<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\SpotlightSearchProviderInterface;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\I18n\Translator;
use App\Infrastructure\Persistence\EntityManagerCategoryRepository;
use App\Infrastructure\Persistence\EntityManagerRoleRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Throwable;

class DefaultSpotlightSearchProvider implements SpotlightSearchProviderInterface
{
    private UserRepositoryInterface $users;
    private ThreadRepositoryInterface $threads;
    private CategoryRepositoryInterface $categories;
    private RoleRepositoryInterface $roles;
    private Translator $translator;
    private LoggerInterface $logger;

    public function __construct(
        mixed $connectionOrUsers = null,
        ?Translator $translator = null,
        ?LoggerInterface $logger = null,
        ?ThreadRepositoryInterface $threads = null,
        ?CategoryRepositoryInterface $categories = null,
        ?RoleRepositoryInterface $roles = null
    ) {
        $em = $connectionOrUsers instanceof \App\Database\Connection ? new \App\Database\EntityManager($connectionOrUsers) : null;

        if ($connectionOrUsers instanceof UserRepositoryInterface) {
            $this->users = $connectionOrUsers;
        } elseif ($em !== null) {
            $this->users = new EntityManagerUserRepository($em);
        } elseif (function_exists('app') && app()->has(UserRepositoryInterface::class)) {
            $this->users = app(UserRepositoryInterface::class);
        } else {
            $this->users = new EntityManagerUserRepository();
        }
        $this->threads = $threads ?? ($em !== null ? new EntityManagerThreadRepository($em) : (function_exists('app') && app()->has(ThreadRepositoryInterface::class) ? app(ThreadRepositoryInterface::class) : new EntityManagerThreadRepository()));
        $this->categories = $categories ?? ($em !== null ? new EntityManagerCategoryRepository($em) : (function_exists('app') && app()->has(CategoryRepositoryInterface::class) ? app(CategoryRepositoryInterface::class) : new EntityManagerCategoryRepository()));
        $this->roles = $roles ?? ($em !== null ? new EntityManagerRoleRepository($em) : (function_exists('app') && app()->has(RoleRepositoryInterface::class) ? app(RoleRepositoryInterface::class) : new EntityManagerRoleRepository()));
        $this->translator = $translator ?? (function_exists('app') && app()->has(Translator::class) ? app(Translator::class) : new Translator());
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

        $tools = [
            ['title' => $this->translator->trans('admin.nav.dashboard'), 'url' => route('admin.dashboard'), 'icon' => 'fa-gauge-high', 'category' => $toolsCategory, 'type' => 'tools'],
            ['title' => $this->translator->trans('admin.nav.members'), 'url' => route('admin.members'), 'icon' => 'fa-users', 'category' => $toolsCategory, 'type' => 'tools'],
            ['title' => $this->translator->trans('admin.nav.roles'), 'url' => route('admin.roles'), 'icon' => 'fa-user-shield', 'category' => $toolsCategory, 'type' => 'tools'],
            ['title' => $this->translator->trans('admin.nav.categories'), 'url' => route('admin.categories'), 'icon' => 'fa-folder-tree', 'category' => $toolsCategory, 'type' => 'tools'],
            ['title' => $this->translator->trans('admin.nav.topics'), 'url' => route('admin.topics'), 'icon' => 'fa-comments', 'category' => $toolsCategory, 'type' => 'tools'],
            ['title' => $this->translator->trans('admin.nav.settings'), 'url' => route('admin.settings'), 'icon' => 'fa-gears', 'category' => $toolsCategory, 'type' => 'tools'],
            ['title' => $this->translator->trans('admin.modules.system.title'), 'url' => route('admin.system'), 'icon' => 'fa-server', 'category' => $toolsCategory, 'type' => 'tools'],
            ['title' => $this->translator->trans('admin.modules.security_center.title'), 'url' => route('admin.security'), 'icon' => 'fa-shield-halved', 'category' => $toolsCategory, 'type' => 'tools'],
            ['title' => $this->translator->trans('admin.modules.maintenance.title'), 'url' => route('admin.maintenance'), 'icon' => 'fa-wrench', 'category' => $toolsCategory, 'type' => 'tools'],
            ['title' => $this->translator->trans('admin.modules.media.title'), 'url' => route('admin.media'), 'icon' => 'fa-images', 'category' => $toolsCategory, 'type' => 'tools'],
        ];

        $pluginTools = [
            ['title' => $this->translator->trans('admin.modules.announcements.title'), 'url' => route('admin.announcements'), 'icon' => 'fa-bullhorn', 'category' => $toolsCategory, 'type' => 'tools', 'plugin' => 'announcement'],
            ['title' => $this->translator->trans('plugins.bot_notifier.title'), 'url' => route('admin.bot_notifications'), 'icon' => 'fa-robot', 'category' => $toolsCategory, 'type' => 'tools', 'plugin' => 'bot_notifier'],
            ['title' => $this->translator->trans('admin.modules.polls.title'), 'url' => route('admin.polls'), 'icon' => 'fa-square-poll-vertical', 'category' => $toolsCategory, 'type' => 'tools', 'plugin' => 'poll'],
            ['title' => $this->translator->trans('admin.nav.social'), 'url' => route('admin.social'), 'icon' => 'fa-share-nodes', 'category' => $toolsCategory, 'type' => 'tools', 'plugin' => 'social_media'],
            ['title' => $this->translator->trans('admin.modules.webhooks.title'), 'url' => route('admin.webhooks'), 'icon' => 'fa-network-wired', 'category' => $toolsCategory, 'type' => 'tools', 'plugin' => 'webhook'],
            ['title' => $this->translator->trans('admin.modules.honeypot.title'), 'url' => route('admin.honeypot'), 'icon' => 'fa-shield-cat', 'category' => $toolsCategory, 'type' => 'tools', 'plugin' => 'honeypot'],
            ['title' => $this->translator->trans('admin.modules.badges.title'), 'url' => route('admin.badges'), 'icon' => 'fa-certificate', 'category' => $toolsCategory, 'type' => 'tools', 'plugin' => 'badge'],
            ['title' => $this->translator->trans('plugins.site_seo.name'), 'url' => route('admin.plugins.site_seo'), 'icon' => 'fa-magnifying-glass-chart', 'category' => $toolsCategory, 'type' => 'tools', 'plugin' => 'site_seo'],
        ];

        foreach ($pluginTools as $tool) {
            $plugin = $tool['plugin'] ?? null;
            if (is_string($plugin) && $plugin !== '' && !extension_active($plugin)) {
                continue;
            }
            unset($tool['plugin']);
            $tools[] = $tool;
        }

        $tools = (array)\App\Events\Hook::applyFilters('spotlight.admin_tools', $tools, [
            'translator' => $this->translator,
            'category' => $toolsCategory,
        ]);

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
            $users = $this->users->findBy([
                '$or' => [
                    ['username' => ['operator' => 'LIKE', 'value' => "%{$query}%"]],
                    ['email' => ['operator' => 'LIKE', 'value' => "%{$query}%"]],
                ],
            ], [], 5);
            foreach ($users as $u) {
                $uname = (string)$u->username;
                $results[] = [
                    'title' => $uname,
                    'url' => route('admin.members.edit', ['id' => (int)$u->id]),
                    'icon' => 'fa-user',
                    'category' => $membersCategory,
                    'type' => 'user',
                ];
            }

            $threads = $this->threads->findBy([
                'title' => ['operator' => 'LIKE', 'value' => "%{$query}%"],
            ], [], 5);
            foreach ($threads as $t) {
                $results[] = [
                    'title' => localized_value((string)$t->title),
                    'url' => route('admin.topics.edit', ['id' => (int)$t->id]),
                    'icon' => 'fa-comment',
                    'category' => $topicsCategory,
                    'type' => 'thread',
                ];
            }

            $cats = $this->categories->findBy([
                '$or' => [
                    ['name' => ['operator' => 'LIKE', 'value' => "%{$query}%"]],
                    ['description' => ['operator' => 'LIKE', 'value' => "%{$query}%"]],
                ],
            ], [], 5);
            foreach ($cats as $c) {
                $results[] = [
                    'title' => localized_value((string)$c->name),
                    'url' => route('admin.categories.edit', ['id' => (int)$c->id]),
                    'icon' => (string)($c->icon ?? 'fa-folder-tree'),
                    'category' => $categoriesCategory,
                    'type' => 'category',
                ];
            }

            $roles = $this->roles->findBy([
                '$or' => [
                    ['name' => ['operator' => 'LIKE', 'value' => "%{$query}%"]],
                    ['description' => ['operator' => 'LIKE', 'value' => "%{$query}%"]],
                ],
            ], [], 5);
            foreach ($roles as $r) {
                $results[] = [
                    'title' => localized_value((string)($r->display_name ?: $r->name)),
                    'url' => route('admin.roles.edit', ['id' => (int)$r->id]),
                    'icon' => 'fa-user-shield',
                    'category' => $rolesCategory,
                    'type' => 'role',
                ];
            }
        } catch (Throwable $e) {
            $this->logger->warning($this->translator->trans('errors.search_lookup_failed'), ['exception' => $e::class]);
        }

        return $results;
    }
}
