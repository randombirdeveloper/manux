<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Search\SearchManager;
use App\View\TemplateEngine;

class AdminSearchController extends ApiController
{
    private EntityStoreInterface $em;
    private SearchManager $search;
    private Translator $translator;
    private TemplateEngine $view;

    public function __construct(
        ?EntityStoreInterface $em = null,
        ?SearchManager $search = null,
        ?Translator $translator = null,
        ?TemplateEngine $view = null
    ) {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->search = $search ?? new SearchManager();
        $this->translator = $translator ?? new Translator();
        $this->view = $view ?? new TemplateEngine();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $totalThreads = $this->em->count(Thread::class);

        $html = $this->view->render('admin/search/index', [
            'pageTitle' => $this->translator->trans('admin.modules.search.title'),
            'activeRoute' => 'search',
            'totalThreads' => $totalThreads,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function reindex(Psr7Request $request): Psr7Response
    {
        $count = 0;
        $this->em->chunk(Thread::class, 100, function (array $threads) use (&$count) {
            if (empty($threads)) {
                return;
            }

            $threadIds = [];
            foreach ($threads as $t) {
                if ($t instanceof Thread && $t->id !== null) {
                    $threadIds[] = $t->id;
                }
            }

            $postsByThreadId = [];
            if (!empty($threadIds)) {
                $posts = $this->em->findBy(Post::class, ['thread_id' => $threadIds]);
                foreach ($posts as $p) {
                    if ($p instanceof Post && $p->thread_id !== null && !isset($postsByThreadId[$p->thread_id])) {
                        $postsByThreadId[$p->thread_id] = $p;
                    }
                }
            }

            $documents = [];
            foreach ($threads as $t) {
                if (!$t instanceof Thread) {
                    continue;
                }
                $firstPost = $t->id !== null ? ($postsByThreadId[$t->id] ?? null) : null;
                $content = $firstPost instanceof Post && $firstPost->content !== '' ? $firstPost->content : $t->title;
                $documents[] = [
                    'id' => $t->id,
                    'title' => $t->title,
                    'content' => $content,
                ];
                $count++;
            }

            if (!empty($documents)) {
                $this->search->index('threads', $documents);
            }
        });

        $accept = $request->getHeaderLine('Accept');
        if (str_contains($accept, 'text/html')) {
            return new Psr7Response(302, ['Location' => route('admin.search')]);
        }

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
        foreach ($this->search->search('threads', $q, 10) as $thread) {
            $results[] = [
                'type' => 'thread',
                'type_label' => $this->translator->trans('admin.nav.topics'),
                'title' => (string)($thread['title'] ?? ''),
                'url' => route('admin.topics'),
                'icon' => 'fa-comments',
            ];
        }

        $moduleLabel = $this->translator->trans('admin.common.module');
        $settingLabel = $this->translator->trans('admin.common.setting');

        $modules = [
            [
                'type' => 'module',
                'type_label' => $moduleLabel,
                'title' => $this->translator->trans('admin.nav.categories') ?: 'Categories',
                'url' => function_exists('route') ? route('admin.categories') : (function_exists('admin_url') ? admin_url('categories') : '/admin/categories'),
                'icon' => 'fa-folder-tree',
                'keywords' => ['category', 'categories', 'kategori', 'kategoriler'],
            ],
            [
                'type' => 'module',
                'type_label' => $moduleLabel,
                'title' => $this->translator->trans('admin.nav.members') ?: 'Members',
                'url' => function_exists('route') ? route('admin.members') : (function_exists('admin_url') ? admin_url('members') : '/admin/members'),
                'icon' => 'fa-users',
                'keywords' => ['member', 'members', 'user', 'users', 'Ã¼ye', 'Ã¼yeler', 'kullanÄ±cÄ±'],
            ],
            [
                'type' => 'module',
                'type_label' => $moduleLabel,
                'title' => $this->translator->trans('admin.nav.roles') ?: 'Roles & Permissions',
                'url' => function_exists('route') ? route('admin.roles') : (function_exists('admin_url') ? admin_url('roles') : '/admin/roles'),
                'icon' => 'fa-shield-halved',
                'keywords' => ['role', 'roles', 'permission', 'permissions', 'rol', 'roller', 'yetki'],
            ],
            [
                'type' => 'module',
                'type_label' => $moduleLabel,
                'title' => $this->translator->trans('admin.nav.plugins') ?: 'Plugins',
                'url' => function_exists('route') ? route('admin.plugins') : (function_exists('admin_url') ? admin_url('plugins') : '/admin/plugins'),
                'icon' => 'fa-plug',
                'keywords' => ['plugin', 'plugins', 'eklenti', 'eklentiler'],
            ],
            [
                'type' => 'module',
                'type_label' => $moduleLabel,
                'title' => $this->translator->trans('admin.nav.themes') ?: 'Themes',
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
                'keywords' => ['theme', 'customizer', 'color', 'accent', 'dark', 'light', 'renk', 'stil', 'gece', 'gÃ¼ndÃ¼z'],
            ],
            [
                'type' => 'setting',
                'type_label' => $settingLabel,
                'title' => $this->translator->trans('admin.nav.settings') ?: 'General Settings',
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
