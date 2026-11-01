<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\InstantSearchProviderInterface;
use App\Domain\Entities\Thread;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Search\SearchManager;
use App\Search\SearchNormalizer;

final class DefaultInstantSearchProvider implements InstantSearchProviderInterface
{
    private SearchManager $searchManager;
    private ThreadRepositoryInterface $threads;
    private ?CategoryRepositoryInterface $categories;
    private ?UserRepositoryInterface $users;

    public function __construct(
        ?SearchManager $searchManager = null,
        ?ThreadRepositoryInterface $threads = null,
        ?CategoryRepositoryInterface $categories = null,
        ?UserRepositoryInterface $users = null
    ) {
        $this->searchManager = $searchManager ?? app(SearchManager::class);
        if ($threads !== null) {
            $this->threads = $threads;
        } elseif (function_exists('app') && app()->has(ThreadRepositoryInterface::class)) {
            $this->threads = app(ThreadRepositoryInterface::class);
        } else {
            $this->threads = new EntityManagerThreadRepository();
        }

        if ($categories !== null) {
            $this->categories = $categories;
        } elseif (function_exists('app') && app()->has(CategoryRepositoryInterface::class)) {
            $this->categories = app(CategoryRepositoryInterface::class);
        } else {
            $this->categories = null;
        }

        if ($users !== null) {
            $this->users = $users;
        } elseif (function_exists('app') && app()->has(UserRepositoryInterface::class)) {
            $this->users = app(UserRepositoryInterface::class);
        } else {
            $this->users = null;
        }
    }

    public function search(string $query): array
    {
        $q = trim($query);
        $topicsLabel = function_exists('__') ? (string)__('command_palette.topics') : 'Topics';
        $categoriesLabel = function_exists('__') ? (string)__('command_palette.categories') : 'Categories';
        $membersLabel = function_exists('__') ? (string)__('command_palette.members') : 'Members';

        if ($q === '') {
            $recentThreads = $this->threads->findBy(['is_private' => 0], ['id' => 'DESC'], 6);
            $results = [];
            foreach ($recentThreads as $t) {
                $tId = (int)$t->id;
                try {
                    $tUrl = function_exists('thread_url') ? thread_url($t) : route('threads.show', ['slug' => $t->slug, 'id' => $tId]);
                } catch (\Throwable) {
                    $tUrl = route('threads.show', ['id' => $tId]);
                }
                $results[] = [
                    'id' => $t->id,
                    'title' => localized_value((string)($t->title ?? '')),
                    'slug' => $t->slug,
                    'created_at' => $t->created_at ?? null,
                    'url' => $tUrl,
                    'type' => 'topics',
                    'category' => $topicsLabel,
                    'icon' => 'fa-comment',
                ];
            }
            if ($this->categories !== null) {
                $topCategories = $this->categories->findBy(['is_active' => 1], ['id' => 'ASC'], 4);
                foreach ($topCategories as $c) {
                    $cSlug = (string)($c->slug ?? '');
                    $cName = localized_value((string)($c->name ?? ''));
                    $cId = (int)$c->id;
                    try {
                        $cUrl = route('categories.show', ['slug' => $cSlug ?: (string)$cId, 'id' => $cId]);
                    } catch (\Throwable) {
                        $cUrl = route('categories.show', ['id' => $cId]);
                    }
                    $results[] = [
                        'id' => $c->id,
                        'title' => $cName,
                        'slug' => $cSlug,
                        'url' => $cUrl,
                        'type' => 'categories',
                        'category' => $categoriesLabel,
                        'icon' => 'fa-folder-tree',
                    ];
                }
            }
            return ['results' => $results, 'engine' => 'recent_overview'];
        }

        $driver = $this->searchManager->getDriver();
        if ($driver !== null && $driver->isEnabled()) {
            $hits = $driver->search('threads', $q, 10);
            if (!empty($hits)) {
                foreach ($hits as &$hit) {
                    if (is_array($hit) && isset($hit['title'])) {
                        $hit['title'] = localized_value((string)$hit['title']);
                    }
                }
                unset($hit);
                return ['results' => $hits, 'engine' => 'meilisearch'];
            }
        }

        $normalized = SearchNormalizer::normalize($q);
        $entities = $this->threads->findBy([
            'is_private' => 0,
            '$or' => [
                ['title' => ['operator' => 'LIKE', 'value' => '%' . $q . '%']],
                ['title' => ['operator' => 'LIKE', 'value' => '%' . $normalized . '%']],
            ],
        ], ['id' => 'DESC'], 10);

        $results = [];
        foreach ($entities as $t) {
            $tId = (int)$t->id;
            try {
                $tUrl = function_exists('thread_url') ? thread_url($t) : route('threads.show', ['slug' => $t->slug, 'id' => $tId]);
            } catch (\Throwable) {
                $tUrl = route('threads.show', ['id' => $tId]);
            }
            $results[] = [
                'id' => $t->id,
                'title' => localized_value((string)($t->title ?? '')),
                'slug' => $t->slug,
                'created_at' => $t->created_at ?? null,
                'url' => $tUrl,
                'type' => 'topics',
                'category' => $topicsLabel,
                'icon' => 'fa-comment',
            ];
        }

        if ($this->categories !== null) {
            $catEntities = $this->categories->findBy([
                'is_active' => 1,
                '$or' => [
                    ['name' => ['operator' => 'LIKE', 'value' => '%' . $q . '%']],
                    ['slug' => ['operator' => 'LIKE', 'value' => '%' . $q . '%']],
                ],
            ], ['id' => 'ASC'], 5);

            foreach ($catEntities as $c) {
                $cSlug = (string)($c->slug ?? '');
                $cName = localized_value((string)($c->name ?? ''));
                $cId = (int)$c->id;
                try {
                    $cUrl = route('categories.show', ['slug' => $cSlug ?: (string)$cId, 'id' => $cId]);
                } catch (\Throwable) {
                    $cUrl = route('categories.show', ['id' => $cId]);
                }
                $results[] = [
                    'id' => $c->id,
                    'title' => $cName,
                    'slug' => $cSlug,
                    'url' => $cUrl,
                    'type' => 'categories',
                    'category' => $categoriesLabel,
                    'icon' => 'fa-folder-tree',
                ];
            }
        }

        if ($this->users !== null) {
            $userEntities = $this->users->findBy([
                'username' => ['operator' => 'LIKE', 'value' => '%' . $q . '%'],
            ], ['id' => 'ASC'], 5);

            foreach ($userEntities as $u) {
                $uName = (string)($u->username ?? '');
                $uId = (int)$u->id;
                try {
                    $uUrl = function_exists('route') ? route('user.profile', ['id' => $uId, 'username' => $uName]) : '/user/' . $uId;
                } catch (\Throwable) {
                    $uUrl = '/user/' . $uId;
                }
                $results[] = [
                    'id' => $u->id,
                    'title' => $uName,
                    'url' => $uUrl,
                    'type' => 'members',
                    'category' => $membersLabel,
                    'icon' => 'fa-user',
                ];
            }
        }

        return [
            'results' => $results,
            'engine' => 'sql_fallback',
        ];
    }
}
