<?php

declare(strict_types=1);

namespace App\Modules\Forum\Application\Service;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Query\QueryBuilder;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use Throwable;

final class ForumNodeTypeService
{
    public const NODE_DISCUSSION = 'discussion';
    public const NODE_QUESTION = 'question';
    public const NODE_SUGGESTION = 'suggestion';
    public const NODE_ARTICLE = 'article';
    public const NODE_LINK = 'link';
    public const NODE_SEARCH = 'search';
    public const NODE_CATEGORY = 'category';

    public const VALID_NODE_TYPES = [
        self::NODE_DISCUSSION,
        self::NODE_QUESTION,
        self::NODE_SUGGESTION,
        self::NODE_ARTICLE,
        self::NODE_LINK,
        self::NODE_SEARCH,
        self::NODE_CATEGORY,
    ];

    public function __construct(
        private readonly ?EntityStoreInterface $entityStore = null
    ) {
    }

    public function normalizeNodeType(string $nodeType): string
    {
        $clean = strtolower(trim($nodeType));
        return in_array($clean, self::VALID_NODE_TYPES, true) ? $clean : self::NODE_DISCUSSION;
    }

    public function resolveNodeBehavior(Category $category): array
    {
        $nodeType = $this->normalizeNodeType($category->node_type);
        $allowsNewThreads = !in_array($nodeType, [self::NODE_LINK, self::NODE_SEARCH, self::NODE_CATEGORY], true);
        $defaultThreadType = match ($nodeType) {
            self::NODE_QUESTION => ThreadTypeAndFieldService::TYPE_QUESTION,
            self::NODE_SUGGESTION => ThreadTypeAndFieldService::TYPE_SUGGESTION,
            self::NODE_ARTICLE => ThreadTypeAndFieldService::TYPE_ARTICLE,
            default => ThreadTypeAndFieldService::TYPE_DISCUSSION,
        };

        return [
            'node_type' => $nodeType,
            'allows_new_threads' => $allowsNewThreads,
            'default_thread_type' => $defaultThreadType,
            'is_external_redirect' => $nodeType === self::NODE_LINK && !empty($category->link_url),
            'redirect_url' => $nodeType === self::NODE_LINK ? $category->link_url : null,
            'supports_solution_marking' => $nodeType === self::NODE_QUESTION,
            'supports_upvoting' => $nodeType === self::NODE_SUGGESTION,
        ];
    }

    public function applyNodeDefaultsToThread(Category $category, Thread $thread): void
    {
        $behavior = $this->resolveNodeBehavior($category);
        if ($thread->thread_type === '' || $thread->thread_type === ThreadTypeAndFieldService::TYPE_DISCUSSION) {
            $thread->thread_type = (string)$behavior['default_thread_type'];
        }
    }

    public function persistThreadCustomFieldValues(
        int $threadId,
        array $decodedValues,
        string $tenantId = 'default'
    ): void {
        if ($threadId <= 0 || $this->entityStore === null) {
            return;
        }

        try {
            $delQb = $this->entityStore->query('custom_thread_field_values');
            if ($delQb instanceof QueryBuilder) {
                $delQb
                    ->where('thread_id', $threadId)
                    ->where('tenant_id', $tenantId)
                    ->delete();
            }

            $now = date('Y-m-d H:i:s');
            foreach ($decodedValues as $key => $val) {
                $cleanKey = preg_replace('/[^a-z0-9_]/i', '', (string)$key) ?: '';
                if ($cleanKey === '' || (!is_scalar($val) && !is_bool($val))) {
                    continue;
                }
                $strVal = is_bool($val) ? ($val ? '1' : '0') : trim((string)$val);
                if ($strVal === '') {
                    continue;
                }

                $insQb = $this->entityStore->query('custom_thread_field_values');
                if ($insQb instanceof QueryBuilder) {
                    $insQb->insert([
                        'thread_id' => $threadId,
                        'field_key' => $cleanKey,
                        'field_value' => $strVal,
                        'tenant_id' => $tenantId,
                        'updated_at' => $now,
                    ]);
                }
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }
    }

    public function findMatchingThreadIdsByCustomField(
        string $fieldKey,
        string $fieldValue,
        string $tenantId = 'default'
    ): array {
        $cleanKey = preg_replace('/[^a-z0-9_]/i', '', $fieldKey) ?: '';
        if ($cleanKey === '' || $this->entityStore === null) {
            return [];
        }

        try {
            $rows = $this->entityStore->query('custom_thread_field_values')
                ->select('thread_id')
                ->where('field_key', $cleanKey)
                ->where('field_value', trim($fieldValue))
                ->where('tenant_id', $tenantId)
                ->get();

            $ids = [];
            foreach ($rows as $row) {
                $data = is_object($row) ? get_object_vars($row) : (array)$row;
                $tid = (int)($data['thread_id'] ?? 0);
                if ($tid > 0) {
                    $ids[$tid] = $tid;
                }
            }
            return array_values($ids);
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return [];
        }
    }
}
