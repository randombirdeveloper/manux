<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V3;

use App\Core\Container;
use App\Domain\Entities\Thread;
use App\Domain\Enums\ThreadSortMode;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Shared\Application\Pagination\KeysetCursorCodec;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class V3ThreadApiController extends V3BaseApiController
{
    private ?ThreadRepositoryInterface $threads;

    public function __construct(?ThreadRepositoryInterface $threads = null)
    {
        $container = Container::getInstance();
        $this->threads = $threads ?? ($container->has(ThreadRepositoryInterface::class) ? $container->get(ThreadRepositoryInterface::class) : null);
    }

    public function index(ServerRequestInterface $request): ResponseInterface
    {
        $params = $request->getQueryParams();
        $limit = max(1, min((int)($params['limit'] ?? 20), 100));
        $offset = max(0, (int)($params['offset'] ?? 0));
        $cursor = isset($params['cursor']) ? trim((string)$params['cursor']) : null;
        $categoryId = isset($params['category_id']) ? (int)$params['category_id'] : 0;
        $sortMode = ThreadSortMode::tryFromQuery(isset($params['sort']) ? (string)$params['sort'] : null);
        $criteria = $categoryId > 0 ? ['category_id' => $categoryId] : [];
        $orderBy = $this->resolveOrderBy($sortMode);
        $paginator = new KeysetCursorCodec();

        $currentUserId = (int)$request->getAttribute('user_id', (int)$request->getAttribute('auth_user_id', 0));
        $accessHelper = new \App\Http\Controllers\Web\Forum\ThreadDetailAccessHelper();
        $authz = Container::getInstance()->has(\App\Application\Contracts\PrincipalAuthorizationInterface::class)
            ? Container::getInstance()->get(\App\Application\Contracts\PrincipalAuthorizationInterface::class)
            : null;

        if ($cursor !== null && $cursor !== '') {
            $decoded = $paginator->decodeCursor($cursor);
            $allThreads = $this->threads !== null ? $this->threads->findBy($criteria, $orderBy) : [];
            $filtered = [];
            foreach ($allThreads as $thread) {
                if (!$thread instanceof Thread || !$accessHelper->canAccessPrivateThread($thread, $authz, $currentUserId)) {
                    continue;
                }
                if ($decoded !== null && !$this->matchesCursor($thread, (string)$decoded['created_at'], (int)$decoded['id'])) {
                    continue;
                }
                $filtered[] = $this->mapThread($thread);
                if (count($filtered) > $limit) {
                    break;
                }
            }
            $page = $paginator->paginate($filtered, $limit);
            $total = $this->threads !== null ? $this->threads->count($criteria) : 0;

            return $this->jsonV3(
                $page['items'],
                200,
                [
                    'sort' => $sortMode->value,
                    'pagination' => [
                        'total' => $total,
                        'limit' => $limit,
                        'offset' => $offset,
                        'has_more' => $page['has_more'],
                        'next_cursor' => $page['next_cursor'],
                    ],
                ],
                $this->buildCollectionLinks($limit, $page['next_cursor'], $categoryId, $sortMode)
            );
        }

        $threads = $this->threads !== null ? $this->threads->findBy($criteria, $orderBy, $limit, $offset) : [];
        $total = $this->threads !== null ? $this->threads->count($criteria) : 0;

        $items = [];
        foreach ($threads as $thread) {
            if (!$thread instanceof Thread || !$accessHelper->canAccessPrivateThread($thread, $authz, $currentUserId)) {
                continue;
            }
            $items[] = $this->mapThread($thread);
        }

        $hasMore = ($offset + count($items)) < $total;
        $nextCursor = null;
        if ($hasMore && !empty($items)) {
            $last = end($items);
            if (!empty($last['created_at'])) {
                $nextCursor = $paginator->encodeCursor((string)$last['created_at'], (int)$last['id']);
            }
        }

        return $this->jsonV3(
            $items,
            200,
            [
                'sort' => $sortMode->value,
                'pagination' => [
                    'total' => $total,
                    'limit' => $limit,
                    'offset' => $offset,
                    'has_more' => $hasMore,
                    'next_cursor' => $nextCursor,
                ],
            ],
            $this->buildCollectionLinks($limit, $nextCursor, $categoryId, $sortMode)
        );
    }

    public function show(ServerRequestInterface $request, array $args): ResponseInterface
    {
        $rawIdentifier = isset($args['id']) ? trim((string)$args['id']) : '';
        $thread = null;

        if ($this->threads !== null && $rawIdentifier !== '') {
            if (ctype_digit($rawIdentifier)) {
                $thread = $this->threads->find((int)$rawIdentifier);
            } else {
                $thread = $this->threads->findBySlug($rawIdentifier);
            }
        }

        if (!$thread instanceof Thread) {
            return $this->errorV3('errors.not_found', 404);
        }

        $currentUserId = (int)$request->getAttribute('user_id', (int)$request->getAttribute('auth_user_id', 0));
        $accessHelper = new \App\Http\Controllers\Web\Forum\ThreadDetailAccessHelper();
        $authz = Container::getInstance()->has(\App\Application\Contracts\PrincipalAuthorizationInterface::class)
            ? Container::getInstance()->get(\App\Application\Contracts\PrincipalAuthorizationInterface::class)
            : null;
        if (!$accessHelper->canAccessPrivateThread($thread, $authz, $currentUserId)) {
            return $this->errorV3('errors.forbidden', 403);
        }

        return $this->jsonV3(
            [
                'id' => $thread->id,
                'category_id' => $thread->category_id,
                'user_id' => $thread->user_id,
                'title' => $thread->title,
                'slug' => $thread->slug,
                'content' => $thread->content,
                'is_pinned' => (bool)$thread->is_pinned,
                'is_locked' => (bool)$thread->is_locked,
                'is_solved' => (bool)$thread->is_solved,
                'views' => $thread->views_count ?? 0,
                'replies' => $thread->posts_count ?? 0,
                'created_at' => $thread->created_at,
            ],
            200,
            [],
            [
                'self' => '/api/v3/threads/' . (int)$thread->id,
                'category' => '/api/v3/categories/' . (int)$thread->category_id,
                'web_url' => '/threads/' . $thread->slug,
            ]
        );
    }

    private function mapThread(Thread $thread): array
    {
        return [
            'id' => $thread->id,
            'category_id' => $thread->category_id,
            'user_id' => $thread->user_id,
            'title' => $thread->title,
            'slug' => $thread->slug,
            'is_pinned' => (bool)$thread->is_pinned,
            'is_locked' => (bool)$thread->is_locked,
            'is_solved' => (bool)$thread->is_solved,
            'views' => $thread->views_count ?? 0,
            'replies' => $thread->posts_count ?? 0,
            'created_at' => $thread->created_at,
        ];
    }

    private function resolveOrderBy(ThreadSortMode $sortMode): array
    {
        return match ($sortMode) {
            ThreadSortMode::OLDEST => ['id' => 'ASC'],
            ThreadSortMode::REPLIES => ['posts_count' => 'DESC', 'id' => 'DESC'],
            ThreadSortMode::VIEWS => ['views_count' => 'DESC', 'id' => 'DESC'],
            ThreadSortMode::ACTIVITY, ThreadSortMode::NEWEST => ['id' => 'DESC'],
        };
    }

    private function buildCollectionLinks(int $limit, ?string $nextCursor, int $categoryId, ThreadSortMode $sortMode): array
    {
        $query = ['limit' => $limit, 'sort' => $sortMode->value];
        if ($categoryId > 0) {
            $query['category_id'] = $categoryId;
        }

        $links = [
            'self' => '/api/v3/threads?' . http_build_query($query),
        ];

        if ($nextCursor !== null && $nextCursor !== '') {
            $nextQuery = $query;
            $nextQuery['cursor'] = $nextCursor;
            $links['next'] = '/api/v3/threads?' . http_build_query($nextQuery);
        }

        return $links;
    }

    private function matchesCursor(Thread $thread, string $cursorCreatedAt, int $cursorId): bool
    {
        $threadCreatedAt = (string)($thread->created_at ?? '');
        $threadId = (int)($thread->id ?? 0);
        if ($threadCreatedAt !== '' && $cursorCreatedAt !== '' && $threadCreatedAt !== $cursorCreatedAt) {
            return strcmp($threadCreatedAt, $cursorCreatedAt) < 0;
        }

        return $threadId < $cursorId;
    }
}
