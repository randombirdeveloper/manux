<?php

declare(strict_types=1);

namespace App\Modules\Operations\Application\Service;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Modules\Forum\Application\Port\ThreadDenormalizationPortInterface;
use App\Modules\Forum\Application\Service\ThreadDenormalizationService;
use Throwable;

final class SystemRebuildAndHealthService
{
    public function __construct(
        private readonly ThreadDenormalizationPortInterface|ThreadDenormalizationService|null $denormalizer = null,
        private readonly ?EntityStoreInterface $entityStore = null
    ) {
    }

    public function rebuildForumCounters(array $categories, array $threads, array $posts): array
    {
        $denorm = $this->denormalizer ?? new ThreadDenormalizationService();

        $postsByThread = [];
        foreach ($posts as $post) {
            if ($post instanceof Post && $post->deleted_at === null) {
                $postsByThread[$post->thread_id][] = $post;
            }
        }

        $rebuiltThreads = 0;
        $threadsByCategory = [];
        foreach ($threads as $thread) {
            if (!$thread instanceof Thread || $thread->deleted_at !== null) {
                continue;
            }
            $tPosts = $postsByThread[(int)$thread->id] ?? [];
            $denorm->rebuildThreadAndPostPositions($thread, $tPosts);
            $threadsByCategory[$thread->category_id][] = $thread;
            $rebuiltThreads++;
        }

        $rebuiltCategories = 0;
        foreach ($categories as $category) {
            if (!$category instanceof Category || $category->deleted_at !== null) {
                continue;
            }
            $catThreads = $threadsByCategory[(int)$category->id] ?? [];
            $category->threads_count = count($catThreads);

            $totalPosts = 0;
            $latestThread = null;
            foreach ($catThreads as $ct) {
                $tPostCount = count($postsByThread[(int)$ct->id] ?? []);
                $totalPosts += max(1, $tPostCount);
                $ctActivity = (string)($ct->last_post_at ?: ($ct->updated_at ?: $ct->created_at));
                $latestActivity = $latestThread !== null
                    ? (string)($latestThread->last_post_at ?: ($latestThread->updated_at ?: $latestThread->created_at))
                    : '';
                if ($latestThread === null || strcmp($ctActivity, $latestActivity) >= 0) {
                    $latestThread = $ct;
                }
            }

            $category->posts_count = $totalPosts;
            $category->last_thread_id = $latestThread?->id;
            $category->last_thread_title = $latestThread?->title;
            $category->last_thread_slug = $latestThread?->slug;
            $category->last_post_id = $latestThread?->last_post_id;
            $category->last_post_at = $latestThread?->last_post_at;
            $category->last_post_user_id = $latestThread?->last_post_user_id;
            $category->last_post_username = $latestThread?->last_post_username;
            $rebuiltCategories++;
        }

        return [
            'rebuilt_threads' => $rebuiltThreads,
            'rebuilt_categories' => $rebuiltCategories,
        ];
    }

    public function rebuildForumCountersBatch(int $batchSize = 200, int $afterThreadId = 0, string $tenantId = 'default'): array
    {
        $limit = max(1, min(1000, $batchSize));
        if ($this->entityStore === null) {
            return ['processed_threads' => 0, 'next_cursor' => $afterThreadId, 'has_more' => false];
        }
        try {
            $rows = $this->entityStore->query('threads', 't')
                ->select('t.*')->where('t.id', '>', max(0, $afterThreadId))
                ->where('t.tenant_id', $tenantId)->whereNull('t.deleted_at')
                ->orderBy('t.id', 'ASC')->limit($limit)->get();
            if (empty($rows)) {
                return ['processed_threads' => 0, 'next_cursor' => $afterThreadId, 'has_more' => false];
            }
            $denorm = $this->denormalizer ?? new ThreadDenormalizationService(entityStore: $this->entityStore);
            $processed = 0;
            $lastId = $afterThreadId;
            foreach ($rows as $row) {
                $thread = new Thread(is_object($row) ? get_object_vars($row) : $row);
                $tid = (int)($thread->id ?? 0);
                if ($tid <= 0) {
                    continue;
                }
                $lastId = $tid;
                $postRows = $this->entityStore->query('posts', 'p')
                    ->select('p.*')->where('p.thread_id', $tid)->whereNull('p.deleted_at')
                    ->orderBy('p.created_at', 'ASC')->get();
                $postEntities = array_map(
                    static fn (array|object $r): Post => new Post(is_object($r) ? get_object_vars($r) : $r),
                    $postRows
                );
                $this->entityStore->save($denorm->rebuildThreadAndPostPositions($thread, $postEntities));
                $processed++;
            }
            return ['processed_threads' => $processed, 'next_cursor' => $lastId, 'has_more' => count($rows) >= $limit];
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return ['processed_threads' => 0, 'next_cursor' => $afterThreadId, 'has_more' => false];
        }
    }

    public function rebuildUserPostCounts(array $users, array $posts): int
    {
        $counts = [];
        foreach ($posts as $post) {
            if ($post instanceof Post && $post->deleted_at === null && $post->user_id > 0) {
                $counts[$post->user_id] = ($counts[$post->user_id] ?? 0) + 1;
            }
        }
        $updatedUsers = 0;
        foreach ($users as $user) {
            if ($user instanceof User && $user->id !== null) {
                $user->post_count = $counts[$user->id] ?? 0;
                $updatedUsers++;
            }
        }
        return $updatedUsers;
    }

    public function rebuildUserPostCountsBatch(int $batchSize = 500, int $afterUserId = 0, string $tenantId = 'default'): array
    {
        $limit = max(1, min(2000, $batchSize));
        if ($this->entityStore === null) {
            return ['updated_users' => 0, 'next_cursor' => $afterUserId, 'has_more' => false];
        }
        try {
            $userRows = $this->entityStore->query('users', 'u')
                ->select('u.id')->where('u.id', '>', max(0, $afterUserId))
                ->where('u.tenant_id', $tenantId)->whereNull('u.deleted_at')
                ->orderBy('u.id', 'ASC')->limit($limit)->get();
            if (empty($userRows)) {
                return ['updated_users' => 0, 'next_cursor' => $afterUserId, 'has_more' => false];
            }
            $updated = 0;
            $lastId = $afterUserId;
            foreach ($userRows as $row) {
                $data = is_object($row) ? get_object_vars($row) : $row;
                $uid = (int)($data['id'] ?? 0);
                if ($uid <= 0) {
                    continue;
                }
                $lastId = $uid;
                $postCount = $this->entityStore->query('posts', 'p')
                    ->where('p.user_id', $uid)->whereNull('p.deleted_at')->count();
                $updQb = $this->entityStore->query('users');
                if ($updQb instanceof \App\Database\Query\QueryBuilder) {
                    $updQb->where('id', $uid)->update(['post_count' => $postCount]);
                }
                $updated++;
            }
            return ['updated_users' => $updated, 'next_cursor' => $lastId, 'has_more' => count($userRows) >= $limit];
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return ['updated_users' => 0, 'next_cursor' => $afterUserId, 'has_more' => false];
        }
    }

    public function inspectSystemHealth(string $tenantId = 'default'): array
    {
        $dbConnected = false;
        $activeThreads = 0;
        if ($this->entityStore !== null) {
            try {
                $activeThreads = $this->entityStore->query('threads', 't')
                    ->where('t.tenant_id', $tenantId)->whereNull('t.deleted_at')->count();
                $dbConnected = true;
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }
        return [
            'healthy' => $this->entityStore === null || $dbConnected,
            'database_connected' => $dbConnected,
            'active_threads' => $activeThreads,
            'php_version' => PHP_VERSION,
        ];
    }

    public function generateFileIntegrityManifest(array $relativePaths, string $baseDir, ?array $inMemoryFiles = null): array
    {
        $hashes = [];
        $root = rtrim($baseDir, '/\\');

        foreach ($relativePaths as $relPath) {
            $cleanRel = ltrim((string)$relPath, '/\\');
            if ($inMemoryFiles !== null) {
                if (array_key_exists($cleanRel, $inMemoryFiles) && is_string($inMemoryFiles[$cleanRel])) {
                    $hashes[$cleanRel] = hash('sha256', $inMemoryFiles[$cleanRel]);
                }
                continue;
            }
            $fullPath = $root . DIRECTORY_SEPARATOR . $cleanRel;
            if (is_file($fullPath) && is_readable($fullPath)) {
                $hash = hash_file('sha256', $fullPath);
                if (is_string($hash)) {
                    $hashes[$cleanRel] = $hash;
                }
            }
        }

        return $hashes;
    }

    public function verifyFileIntegrity(array $expectedHashes, string $baseDir, ?array $inMemoryFiles = null): array
    {
        $root = rtrim($baseDir, '/\\');
        $verifiedCount = 0;
        $missingFiles = [];
        $modifiedFiles = [];

        foreach ($expectedHashes as $relPath => $expectedHash) {
            $cleanRel = ltrim((string)$relPath, '/\\');
            if ($inMemoryFiles !== null) {
                if (!array_key_exists($cleanRel, $inMemoryFiles) || !is_string($inMemoryFiles[$cleanRel])) {
                    $missingFiles[] = $cleanRel;
                    continue;
                }
                $actualHash = hash('sha256', $inMemoryFiles[$cleanRel]);
                if (!hash_equals((string)$expectedHash, $actualHash)) {
                    $modifiedFiles[] = $cleanRel;
                    continue;
                }
                $verifiedCount++;
                continue;
            }

            $fullPath = $root . DIRECTORY_SEPARATOR . $cleanRel;
            if (!is_file($fullPath) || !is_readable($fullPath)) {
                $missingFiles[] = $cleanRel;
                continue;
            }

            $actualHash = hash_file('sha256', $fullPath);
            if (!is_string($actualHash) || !hash_equals((string)$expectedHash, $actualHash)) {
                $modifiedFiles[] = $cleanRel;
                continue;
            }

            $verifiedCount++;
        }

        return [
            'healthy' => empty($missingFiles) && empty($modifiedFiles),
            'verified_count' => $verifiedCount,
            'missing_files' => $missingFiles,
            'modified_files' => $modifiedFiles,
        ];
    }
}
