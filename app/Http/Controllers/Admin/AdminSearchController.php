<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Database\EntityManager;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Search\SearchManager;

class AdminSearchController extends ApiController
{
    private EntityManager $em;
    private SearchManager $search;
    private Translator $translator;

    public function __construct(?EntityManager $em = null, ?SearchManager $search = null, ?Translator $translator = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->search = $search ?? new SearchManager();
        $this->translator = $translator ?? new Translator();
    }

    public function reindex(Psr7Request $request): Psr7Response
    {
        $count = 0;
        $this->em->chunk(Thread::class, 100, function (array $threads) use (&$count) {
            foreach ($threads as $t) {
                $firstPost = $this->em->findOneBy(Post::class, ['thread_id' => $t->id]);
                $content = $firstPost ? $firstPost->content : $t->title;
                $this->search->index('threads', [[
                    'id' => $t->id,
                    'title' => $t->title,
                    'content' => $content,
                ]]);
                $count++;
            }
        });

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.search_reindexed_success'),
            'reindexed_count' => $count,
        ]);
    }

    public function liveSearch(Psr7Request $request): Psr7Response
    {
        $queryParams = $request->getQueryParams();
        $q = trim((string)($queryParams['q'] ?? ''));

        if (mb_strlen($q) < 2) {
            return $this->jsonResponse([
                'results' => [],
                'query' => $q,
            ]);
        }

        $results = [];

        // Search Threads in DB
        try {
            $threads = $this->em->findBy(Thread::class, [], ['id' => 'DESC'], 10);
            foreach ($threads as $t) {
                if (mb_stripos($t->title, $q) !== false) {
                    $results[] = [
                        'type' => 'thread',
                        'type_label' => $this->translator->trans('admin.sidebar.topics') ?: 'Topic',
                        'title' => $t->title,
                        'url' => function_exists('route') ? route('admin.topics') : (function_exists('admin_url') ? admin_url('topics') : '/admin/topics'),
                        'icon' => 'fa-comments',
                    ];
                }
            }
        } catch (\Throwable $e) {
            // Ignore database lookup exceptions gracefully
        }

        // Search admin modules & settings preset targets
        $moduleLabel = $this->translator->trans('admin.common.module');
        $settingLabel = $this->translator->trans('admin.common.setting');

        $modules = [
            [
                'type' => 'module',
                'type_label' => $moduleLabel,
                'title' => $this->translator->trans('admin.sidebar.categories') ?: 'Categories',
                'url' => function_exists('route') ? route('admin.categories') : (function_exists('admin_url') ? admin_url('categories') : '/admin/categories'),
                'icon' => 'fa-folder-tree',
                'keywords' => ['category', 'categories', 'kategori', 'kategoriler'],
            ],
            [
                'type' => 'module',
                'type_label' => $moduleLabel,
                'title' => $this->translator->trans('admin.sidebar.members') ?: 'Members',
                'url' => function_exists('route') ? route('admin.members') : (function_exists('admin_url') ? admin_url('members') : '/admin/members'),
                'icon' => 'fa-users',
                'keywords' => ['member', 'members', 'user', 'users', 'üye', 'üyeler', 'kullanıcı'],
            ],
            [
                'type' => 'module',
                'type_label' => $moduleLabel,
                'title' => $this->translator->trans('admin.sidebar.roles') ?: 'Roles & Permissions',
                'url' => function_exists('route') ? route('admin.roles') : (function_exists('admin_url') ? admin_url('roles') : '/admin/roles'),
                'icon' => 'fa-shield-halved',
                'keywords' => ['role', 'roles', 'permission', 'permissions', 'rol', 'roller', 'yetki'],
            ],
            [
                'type' => 'module',
                'type_label' => $moduleLabel,
                'title' => $this->translator->trans('admin.sidebar.plugins') ?: 'Plugins',
                'url' => function_exists('route') ? route('admin.plugins') : (function_exists('admin_url') ? admin_url('plugins') : '/admin/plugins'),
                'icon' => 'fa-plug',
                'keywords' => ['plugin', 'plugins', 'eklenti', 'eklentiler'],
            ],
            [
                'type' => 'module',
                'type_label' => $moduleLabel,
                'title' => $this->translator->trans('admin.sidebar.themes') ?: 'Themes',
                'url' => function_exists('route') ? route('admin.themes') : (function_exists('admin_url') ? admin_url('themes') : '/admin/themes'),
                'icon' => 'fa-paint-roller',
                'keywords' => ['theme', 'themes', 'tema', 'temalar'],
            ],
            [
                'type' => 'setting',
                'type_label' => $settingLabel,
                'title' => $this->translator->trans('admin.theme_widget.title') ?: 'Theme Customizer',
                'url' => '#theme-customizer',
                'icon' => 'fa-palette',
                'keywords' => ['theme', 'customizer', 'color', 'accent', 'dark', 'light', 'renk', 'stil', 'gece', 'gündüz'],
            ],
            [
                'type' => 'setting',
                'type_label' => $settingLabel,
                'title' => $this->translator->trans('admin.sidebar.settings') ?: 'General Settings',
                'url' => function_exists('route') ? route('admin.settings') : (function_exists('admin_url') ? admin_url('settings') : '/admin/settings'),
                'icon' => 'fa-gear',
                'keywords' => ['setting', 'settings', 'ayarlar', 'genel', 'site'],
            ],
        ];

        foreach ($modules as $m) {
            $isMatch = false;
            if (mb_stripos($m['title'], $q) !== false) {
                $isMatch = true;
            } else {
                foreach ($m['keywords'] as $kw) {
                    if (mb_stripos($kw, $q) !== false) {
                        $isMatch = true;
                        break;
                    }
                }
            }

            if ($isMatch) {
                $results[] = [
                    'type' => $m['type'],
                    'type_label' => $m['type_label'],
                    'title' => $m['title'],
                    'url' => $m['url'],
                    'icon' => $m['icon'],
                ];
            }
        }

        return $this->jsonResponse([
            'results' => array_values(array_unique($results, SORT_REGULAR)),
            'query' => $q,
        ]);
    }
}
