<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Role;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Navigation\SidebarConfig;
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
        $this->search = $search ?? app(SearchManager::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->view = $view ?? app(TemplateEngine::class);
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
                    if ($p instanceof Post && !isset($postsByThreadId[$p->thread_id])) {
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

        
        try {
            $sidebarConfig = new SidebarConfig();
            $sections = $sidebarConfig->getSections();

            foreach ($sections as $section) {
                $sectionTitle = function_exists('__') ? __($section['title']) : $section['title'];
                foreach ($section['items'] as $item) {
                    $itemLabel = function_exists('__') ? __($item['label']) : $item['label'];
                    $isMatch = (mb_stripos($itemLabel, $q) !== false) || (mb_stripos($sectionTitle, $q) !== false);

                    if ($isMatch && !empty($item['route'])) {
                        try {
                            $results[] = [
                                'type' => 'module',
                                'type_label' => $sectionTitle,
                                'title' => $itemLabel,
                                'url' => route($item['route']),
                                'icon' => $item['icon'] ?? 'fa-link',
                            ];
                        } catch (\Throwable $e) {
                            $e->getMessage();
                        }
                    }

                    if (!empty($item['children']) && is_array($item['children'])) {
                        foreach ($item['children'] as $child) {
                            $childLabel = function_exists('__') ? __($child['label']) : $child['label'];
                            if (mb_stripos($childLabel, $q) !== false && !empty($child['route'])) {
                                try {
                                    $results[] = [
                                        'type' => 'module',
                                        'type_label' => $itemLabel,
                                        'title' => $childLabel,
                                        'url' => route($child['route']),
                                        'icon' => $child['icon'] ?? 'fa-link',
                                    ];
                                } catch (\Throwable $e) {
                                    $e->getMessage();
                                }
                            }
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            $e->getMessage();
        }

        
        try {
            $categories = $this->em->findAll(Category::class);
            foreach ($categories as $cat) {
                if ($cat instanceof Category) {
                    if (mb_stripos($cat->name, $q) !== false || mb_stripos((string)($cat->description ?? ''), $q) !== false) {
                        $results[] = [
                            'type' => 'category',
                            'type_label' => function_exists('__') ? __('admin.nav.categories_list') : 'Kategori',
                            'title' => $cat->name,
                            'url' => route('admin.categories.edit', ['id' => $cat->id]),
                            'icon' => $cat->icon ?? 'fa-folder-tree',
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
            $e->getMessage();
        }

        
        try {
            $threads = $this->em->findAll(Thread::class);
            foreach ($threads as $t) {
                if ($t instanceof Thread && mb_stripos($t->title, $q) !== false) {
                    $results[] = [
                        'type' => 'thread',
                        'type_label' => function_exists('__') ? __('admin.nav.topics') : 'Konu',
                        'title' => $t->title,
                        'url' => route('admin.topics'),
                        'icon' => 'fa-comments',
                    ];
                }
            }
        } catch (\Throwable $e) {
            $e->getMessage();
        }

        
        try {
            $users = $this->em->findAll(User::class);
            foreach ($users as $u) {
                if ($u instanceof User) {
                    if (mb_stripos($u->username, $q) !== false || mb_stripos((string)($u->email ?? ''), $q) !== false) {
                        $results[] = [
                            'type' => 'user',
                            'type_label' => function_exists('__') ? __('admin.nav.members_list') : 'Üye',
                            'title' => $u->username . ($u->email ? " ({$u->email})" : ''),
                            'url' => route('admin.members.edit', ['id' => $u->id]),
                            'icon' => 'fa-user',
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
            $e->getMessage();
        }

        
        try {
            $roles = $this->em->findAll(Role::class);
            foreach ($roles as $r) {
                if ($r instanceof Role) {
                    if (mb_stripos($r->name, $q) !== false || mb_stripos((string)($r->display_name ?? ''), $q) !== false) {
                        $results[] = [
                            'type' => 'role',
                            'type_label' => function_exists('__') ? __('admin.nav.roles') : 'Rol',
                            'title' => $r->display_name ?: $r->name,
                            'url' => route('admin.roles.edit', ['id' => $r->id]),
                            'icon' => 'fa-user-shield',
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
            $e->getMessage();
        }

        $results = array_slice(array_values(array_unique($results, SORT_REGULAR)), 0, 15);

        return $this->jsonResponse([
            'results' => $results,
            'query' => $q,
        ]);
    }
}
