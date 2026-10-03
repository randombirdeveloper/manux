<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\JoinClause;
use App\Database\Query\QueryBuilder;
use App\Plugins\BlogPlugin\Domain\Enums\BlogPostStatus;
use App\Plugins\BlogPlugin\Domain\Enums\BlogSearchScope;
use PDO;

final class BlogPostFilterQueryBuilder
{
    public function buildQuery(Connection|PDO|MemoryPdo $connection, string $tenantId, array $filters): QueryBuilder
    {
        $builder = (new QueryBuilder($connection))->table('blog_posts', 'p');
        $builder->where('p.tenant_id', $tenantId);

        if (empty($filters['include_deleted'])) {
            $builder->whereNull('p.deleted_at');
        }

        $isPublishedOnly = ($filters['status'] ?? '') === BlogPostStatus::PUBLISHED->value;
        if (!empty($filters['status'])) {
            $builder->where('p.status', $filters['status']);
        }

        $revIdExpression = $isPublishedOnly
            ? 'p.published_revision_id'
            : 'COALESCE(p.published_revision_id, p.current_revision_id)';

        if ($isPublishedOnly) {
            $builder->whereNotNull('p.published_revision_id');
        }

        if (!empty($filters['author_id'])) {
            $builder->where('p.author_id', (int)$filters['author_id']);
        }

        if (!empty($filters['date_from'])) {
            $builder->where('COALESCE(p.published_at, p.created_at)', '>=', (string)$filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $builder->where('COALESCE(p.published_at, p.created_at)', '<=', (string)$filters['date_to']);
        }

        if (!empty($filters['category_id'])) {
            $catId = (int)$filters['category_id'];
            $builder->join('blog_post_revisions', function (JoinClause $j) use ($revIdExpression): void {
                $j->on('rev_cat.id', '=', $revIdExpression);
            }, 'rev_cat');
            $builder->join('blog_revision_categories', function (JoinClause $j) use ($catId): void {
                $j->on('rc.revision_id', '=', 'rev_cat.id')->where('rc.category_id', $catId);
            }, 'rc');
        }

        if (!empty($filters['tag_id'])) {
            $tagId = (int)$filters['tag_id'];
            $builder->join('blog_post_revisions', function (JoinClause $j) use ($revIdExpression): void {
                $j->on('rev_tag.id', '=', $revIdExpression);
            }, 'rev_tag');
            $builder->join('blog_revision_tags', function (JoinClause $j) use ($tagId): void {
                $j->on('rt.revision_id', '=', 'rev_tag.id')->where('rt.tag_id', $tagId);
            }, 'rt');
        }

        $hasRevSearch = false;
        if (!empty($filters['search'])) {
            $hasRevSearch = true;
            $scope = BlogSearchScope::fromOrDefault($filters['scope'] ?? 'general');
            $searchVal = '%' . $filters['search'] . '%';

            $builder->leftJoin('blog_post_revisions', function (JoinClause $j) use ($revIdExpression): void {
                $j->on('rev_search.id', '=', $revIdExpression);
            }, 'rev_search');

            switch ($scope) {
                case BlogSearchScope::TITLE:
                    $builder->whereLike('rev_search.title', $searchVal);
                    break;
                case BlogSearchScope::CONTENT:
                    $builder->whereLike('rev_search.content', $searchVal);
                    break;
                case BlogSearchScope::AUTHOR:
                    $builder->leftJoin('users', 'u_author.id', '=', 'p.author_id', 'u_author');
                    $builder->whereLike('u_author.username', $searchVal);
                    break;
                case BlogSearchScope::TAG:
                    $builder->leftJoin('blog_revision_tags', function (JoinClause $j) use ($revIdExpression): void {
                        $j->on('rt_search.revision_id', '=', $revIdExpression);
                    }, 'rt_search');
                    $builder->leftJoin('blog_tags', 't_search.id', '=', 'rt_search.tag_id', 't_search');
                    $builder->whereLike('t_search.name', $searchVal);
                    break;
                case BlogSearchScope::GENERAL:
                default:
                    $builder->leftJoin('users', 'u_author.id', '=', 'p.author_id', 'u_author');
                    $builder->leftJoin('blog_revision_tags', function (JoinClause $j) use ($revIdExpression): void {
                        $j->on('rt_search.revision_id', '=', $revIdExpression);
                    }, 'rt_search');
                    $builder->leftJoin('blog_tags', 't_search.id', '=', 'rt_search.tag_id', 't_search');
                    $builder->where(function (QueryBuilder $w) use ($searchVal): void {
                        $w->whereLike('rev_search.title', $searchVal)
                            ->orWhereLike('rev_search.content', $searchVal)
                            ->orWhereLike('p.slug', $searchVal)
                            ->orWhereLike('u_author.username', $searchVal)
                            ->orWhereLike('t_search.name', $searchVal);
                    });
                    break;
            }
        }

        $orderBy = (string)($filters['order_by'] ?? 'newest');
        if ($orderBy === 'views' || $orderBy === 'most_viewed') {
            $builder->orderBy('p.view_count', 'DESC')->orderBy('p.published_at', 'DESC');
        } elseif ($orderBy === 'created_asc' || $orderBy === 'oldest') {
            $builder->orderBy('p.published_at', 'ASC')->orderBy('p.created_at', 'ASC');
        } elseif ($orderBy === 'title_asc' || $orderBy === 'title') {
            if (!$hasRevSearch) {
                $builder->leftJoin('blog_post_revisions', function (JoinClause $j) use ($revIdExpression): void {
                    $j->on('rev_sort.id', '=', $revIdExpression);
                }, 'rev_sort');
                $builder->orderBy('rev_sort.title', 'ASC')->orderBy('p.id', 'ASC');
            } else {
                $builder->orderBy('rev_search.title', 'ASC')->orderBy('p.id', 'ASC');
            }
        } else {
            $builder->orderBy('p.published_at', 'DESC')->orderBy('p.created_at', 'DESC');
        }

        return $builder;
    }

    public function build(string $tenantId, array $filters): array
    {
        $params = ['tenant_id' => $tenantId];
        $where = ['p.tenant_id = :tenant_id'];

        if (empty($filters['include_deleted'])) {
            $where[] = 'p.deleted_at IS NULL';
        }

        $isPublishedOnly = ($filters['status'] ?? '') === BlogPostStatus::PUBLISHED->value;
        if (!empty($filters['status'])) {
            $where[] = 'p.status = :status';
            $params['status'] = $filters['status'];
        }

        $revIdExpression = $isPublishedOnly
            ? 'p.published_revision_id'
            : 'COALESCE(p.published_revision_id, p.current_revision_id)';

        if ($isPublishedOnly) {
            $where[] = 'p.published_revision_id IS NOT NULL';
        }

        if (!empty($filters['author_id'])) {
            $where[] = 'p.author_id = :author_id';
            $params['author_id'] = (int)$filters['author_id'];
        }

        if (!empty($filters['date_from'])) {
            $where[] = 'COALESCE(p.published_at, p.created_at) >= :date_from';
            $params['date_from'] = (string)$filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $where[] = 'COALESCE(p.published_at, p.created_at) <= :date_to';
            $params['date_to'] = (string)$filters['date_to'];
        }

        $join = $this->buildCategoryAndTagJoins($filters, $revIdExpression, $params);
        $join .= $this->buildSearchScopeConditions($filters, $revIdExpression, $where, $params);
        $orderSql = $this->buildOrderSql($filters, $join, $revIdExpression);

        return [$join, implode(' AND ', $where), $params, $orderSql];
    }

    private function buildCategoryAndTagJoins(array $filters, string $revIdExpression, array &$params): string
    {
        $join = '';

        if (!empty($filters['category_id'])) {
            $join .= " INNER JOIN blog_post_revisions rev_cat ON rev_cat.id = {$revIdExpression}
                       INNER JOIN blog_revision_categories rc ON rc.revision_id = rev_cat.id AND rc.category_id = :cat_id";
            $params['cat_id'] = (int)$filters['category_id'];
        }

        if (!empty($filters['tag_id'])) {
            $join .= " INNER JOIN blog_post_revisions rev_tag ON rev_tag.id = {$revIdExpression}
                       INNER JOIN blog_revision_tags rt ON rt.revision_id = rev_tag.id AND rt.tag_id = :tag_id";
            $params['tag_id'] = (int)$filters['tag_id'];
        }

        return $join;
    }

    private function buildSearchScopeConditions(array $filters, string $revIdExpression, array &$where, array &$params): string
    {
        if (empty($filters['search'])) {
            return '';
        }

        $scope = BlogSearchScope::fromOrDefault($filters['scope'] ?? 'general');
        $join = " LEFT JOIN blog_post_revisions rev_search ON rev_search.id = {$revIdExpression}";

        switch ($scope) {
            case BlogSearchScope::TITLE:
                $where[] = 'rev_search.title LIKE :search';
                $params['search'] = '%' . $filters['search'] . '%';
                break;
            case BlogSearchScope::CONTENT:
                $where[] = 'rev_search.content LIKE :search';
                $params['search'] = '%' . $filters['search'] . '%';
                break;
            case BlogSearchScope::AUTHOR:
                $join .= ' LEFT JOIN users u_author ON u_author.id = p.author_id';
                $where[] = 'u_author.username LIKE :search';
                $params['search'] = '%' . $filters['search'] . '%';
                break;
            case BlogSearchScope::TAG:
                $join .= " LEFT JOIN blog_revision_tags rt_search ON rt_search.revision_id = {$revIdExpression}
                           LEFT JOIN blog_tags t_search ON t_search.id = rt_search.tag_id";
                $where[] = 't_search.name LIKE :search';
                $params['search'] = '%' . $filters['search'] . '%';
                break;
            case BlogSearchScope::GENERAL:
            default:
                $join .= " LEFT JOIN users u_author ON u_author.id = p.author_id
                           LEFT JOIN blog_revision_tags rt_search ON rt_search.revision_id = {$revIdExpression}
                           LEFT JOIN blog_tags t_search ON t_search.id = rt_search.tag_id";
                $where[] = '(rev_search.title LIKE :search_title OR rev_search.content LIKE :search_content OR p.slug LIKE :search_slug OR u_author.username LIKE :search_author OR t_search.name LIKE :search_tag)';
                $searchVal = '%' . $filters['search'] . '%';
                $params['search_title'] = $searchVal;
                $params['search_content'] = $searchVal;
                $params['search_slug'] = $searchVal;
                $params['search_author'] = $searchVal;
                $params['search_tag'] = $searchVal;
                break;
        }

        return $join;
    }

    private function buildOrderSql(array $filters, string &$join, string $revIdExpression): string
    {
        $orderBy = (string)($filters['order_by'] ?? 'newest');

        if ($orderBy === 'views' || $orderBy === 'most_viewed') {
            return 'ORDER BY p.view_count DESC, p.published_at DESC';
        }

        if ($orderBy === 'created_asc' || $orderBy === 'oldest') {
            return 'ORDER BY p.published_at ASC, p.created_at ASC';
        }

        if ($orderBy === 'title_asc' || $orderBy === 'title') {
            if (!str_contains($join, 'rev_search')) {
                $join .= " LEFT JOIN blog_post_revisions rev_sort ON rev_sort.id = {$revIdExpression}";
                return 'ORDER BY rev_sort.title ASC, p.id ASC';
            }
            return 'ORDER BY rev_search.title ASC, p.id ASC';
        }

        return 'ORDER BY p.published_at DESC, p.created_at DESC';
    }
}
