<?php

declare(strict_types=1);

namespace Manux\Extension\GraphQLApi;

use App\Application\Contracts\GraphQLExecutorInterface;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\I18n\Translator;
use App\Shared\Application\Bus\CommandBusInterface;
use Psr\Http\Message\ServerRequestInterface;

final class SchemaGraphQLExecutor implements GraphQLExecutorInterface
{
    private GraphQLQueryResolver $queryResolver;
    private GraphQLMutationResolver $mutationResolver;

    public function __construct(
        ?ThreadRepositoryInterface $threads = null,
        ?PostRepositoryInterface $posts = null,
        ?CategoryRepositoryInterface $categories = null,
        ?UserRepositoryInterface $users = null,
        ?Translator $translator = null,
        ?GraphQLQueryResolver $queryResolver = null,
        ?GraphQLMutationResolver $mutationResolver = null,
        ?CommandBusInterface $commands = null
    ) {
        $this->queryResolver = $queryResolver ?? new GraphQLQueryResolver($threads, $posts, $categories, $users);
        $this->mutationResolver = $mutationResolver ?? new GraphQLMutationResolver($threads, $posts, $translator, $commands);
    }

    public function execute(string $query, array $variables, ServerRequestInterface $request): array
    {
        $cleanQuery = trim($query);
        $currentUserId = $this->resolveCurrentUserId($request);
        $tenantId = (int)($request->getAttribute('tenant_id') ?? 1);

        if (str_starts_with($cleanQuery, 'mutation')) {
            return $this->executeMutation($cleanQuery, $variables, $currentUserId, $tenantId);
        }

        return $this->executeQuery($cleanQuery, $variables, $currentUserId, $tenantId);
    }

    private function executeQuery(string $query, array $variables, int $currentUserId, int $tenantId): array
    {
        $data = [];
        if (preg_match('/threads\s*(?:\(([^)]*)\))?\s*\{([^}]*)\}/s', $query, $m)) {
            $data['threads'] = $this->queryResolver->resolveThreads($this->parseArguments($m[1] ?? '', $variables));
        }
        if (preg_match('/thread\s*\(([^)]+)\)\s*\{([^}]*)\}/s', $query, $m)) {
            $data['thread'] = $this->queryResolver->resolveThread($this->parseArguments($m[1], $variables));
        }
        if (preg_match('/categories\s*(?:\(([^)]*)\))?\s*\{([^}]*)\}/s', $query, $m)) {
            $data['categories'] = $this->queryResolver->resolveCategories();
        }
        if (preg_match('/me\s*\{([^}]*)\}/s', $query, $m)) {
            $data['me'] = $this->queryResolver->resolveMe($currentUserId);
        }
        if (preg_match('/posts\s*\(([^)]+)\)\s*\{([^}]*)\}/s', $query, $m)) {
            $data['posts'] = $this->queryResolver->resolvePosts($this->parseArguments($m[1], $variables));
        }
        if (preg_match('/user\s*\(([^)]+)\)\s*\{([^}]*)\}/s', $query, $m)) {
            $data['user'] = $this->queryResolver->resolveUser($this->parseArguments($m[1], $variables));
        }
        if (preg_match('/search\s*\(([^)]+)\)\s*\{([^}]*)\}/s', $query, $m)) {
            $data['search'] = $this->queryResolver->resolveSearch($this->parseArguments($m[1], $variables));
        }
        if (preg_match('/activityFeed\s*(?:\(([^)]*)\))?\s*\{([^}]*)\}/s', $query, $m)) {
            $data['activityFeed'] = $this->queryResolver->resolveActivityFeed();
        }
        if (preg_match('/communities\s*(?:\(([^)]*)\))?\s*\{([^}]*)\}/s', $query, $m)) {
            $data['communities'] = $this->queryResolver->resolveCommunities();
        }
        return $data;
    }

    private function executeMutation(string $query, array $variables, int $currentUserId, int $tenantId): array
    {
        $data = [];
        if (preg_match('/createThread\s*\(([^)]+)\)/s', $query, $m)) {
            $data['createThread'] = $this->mutationResolver->createThread($this->parseArguments($m[1], $variables), $currentUserId, $tenantId);
        }
        if (preg_match('/createPost\s*\(([^)]+)\)/s', $query, $m)) {
            $data['createPost'] = $this->mutationResolver->createPost($this->parseArguments($m[1], $variables), $currentUserId, $tenantId);
        }
        if (preg_match('/updateThreadSubscription\s*\(([^)]+)\)/s', $query, $m)) {
            $data['updateThreadSubscription'] = $this->mutationResolver->updateThreadSubscription($this->parseArguments($m[1], $variables), $currentUserId);
        }
        if (preg_match('/rateThread\s*\(([^)]+)\)/s', $query, $m)) {
            $data['rateThread'] = $this->mutationResolver->rateThread($this->parseArguments($m[1], $variables), $currentUserId, $tenantId);
        }
        return $data;
    }

    private function parseArguments(string $argStr, array $variables): array
    {
        $args = [];
        if (trim($argStr) === '') {
            return $args;
        }

        preg_match_all('/(\w+)\s*:\s*(?:\$([a-zA-Z0-9_]+)|"([^"]*)"|([0-9]+(?:\.[0-9]+)?)|(true|false))/s', $argStr, $matches, PREG_SET_ORDER);
        foreach ($matches as $m) {
            $key = $m[1];
            if (!empty($m[2])) {
                $args[$key] = $variables[$m[2]] ?? null;
            } elseif (isset($m[3]) && $m[3] !== '') {
                $args[$key] = $m[3];
            } elseif (isset($m[4]) && $m[4] !== '') {
                $args[$key] = is_numeric($m[4]) ? (str_contains($m[4], '.') ? (float)$m[4] : (int)$m[4]) : $m[4];
            } elseif (isset($m[5]) && $m[5] !== '') {
                $args[$key] = $m[5] === 'true';
            }
        }
        return $args;
    }

    private function resolveCurrentUserId(ServerRequestInterface $request): int
    {
        $uid = $request->getAttribute('user_id') ?? $request->getAttribute('auth_user_id');
        if ($uid !== null && is_numeric($uid) && (int)$uid > 0) {
            return (int)$uid;
        }

        if (function_exists('current_user_id')) {
            $cid = current_user_id();
            if ($cid !== null && (int)$cid > 0) {
                return (int)$cid;
            }
        }

        return 0;
    }
}
