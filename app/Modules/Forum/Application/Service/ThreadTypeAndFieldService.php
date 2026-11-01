<?php

declare(strict_types=1);

namespace App\Modules\Forum\Application\Service;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use InvalidArgumentException;
use Throwable;

final class ThreadTypeAndFieldService
{
    public const TYPE_DISCUSSION = 'discussion';
    public const TYPE_QUESTION = 'question';
    public const TYPE_SUGGESTION = 'suggestion';
    public const TYPE_ARTICLE = 'article';

    public const VALID_TYPES = [
        self::TYPE_DISCUSSION,
        self::TYPE_QUESTION,
        self::TYPE_SUGGESTION,
        self::TYPE_ARTICLE,
    ];

    public const SUGGESTION_STATUSES = ['open', 'planned', 'implemented', 'declined'];

    private array $categorySchemas = [];
    private ?ThreadRepositoryInterface $threads;
    private ?PostRepositoryInterface $posts;
    private ?EntityStoreInterface $entityStore;

    public function __construct(
        ?ThreadRepositoryInterface $threads = null,
        ?PostRepositoryInterface $posts = null,
        ?EntityStoreInterface $entityStore = null
    ) {
        $this->threads = $threads;
        $this->posts = $posts;
        $this->entityStore = $entityStore;
    }

    public function normalizeThreadType(string $type): string
    {
        $clean = strtolower(trim($type));
        return in_array($clean, self::VALID_TYPES, true) ? $clean : self::TYPE_DISCUSSION;
    }

    public function registerCategoryField(int $categoryId, string $fieldKey, array $definition, string $tenantId = 'default'): void
    {
        $safeKey = preg_replace('/[^a-z0-9_]/i', '', $fieldKey) ?: '';
        if ($safeKey === '') {
            throw new InvalidArgumentException('Invalid custom thread field key.');
        }

        $schemaItem = [
            'key' => $safeKey,
            'label' => (string)($definition['label'] ?? $safeKey),
            'type' => (string)($definition['type'] ?? 'text'),
            'required' => (bool)($definition['required'] ?? false),
            'filterable' => (bool)($definition['filterable'] ?? true),
            'regex' => isset($definition['regex']) && is_string($definition['regex']) ? $definition['regex'] : null,
            'options' => is_array($definition['options'] ?? null) ? $definition['options'] : [],
            'display_position' => (string)($definition['display_position'] ?? 'header'),
        ];
        $this->categorySchemas[$categoryId][$safeKey] = $schemaItem;

        if ($this->entityStore !== null) {
            try {
                $existing = $this->entityStore->query('custom_thread_fields')
                    ->where('category_id', $categoryId)->where('field_key', $safeKey)->where('tenant_id', $tenantId)
                    ->first();
                $payload = [
                    'field_key' => $safeKey,
                    'category_id' => $categoryId,
                    'label' => $schemaItem['label'],
                    'field_type' => $schemaItem['type'],
                    'options_json' => json_encode($schemaItem['options'], JSON_UNESCAPED_UNICODE) ?: '[]',
                    'validation_regex' => $schemaItem['regex'],
                    'is_required' => $schemaItem['required'] ? 1 : 0,
                    'is_filterable' => $schemaItem['filterable'] ? 1 : 0,
                    'display_position' => $schemaItem['display_position'],
                    'tenant_id' => $tenantId,
                    'created_at' => date('Y-m-d H:i:s'),
                ];
                $writeQb = $this->entityStore->query('custom_thread_fields');
                if ($writeQb instanceof \App\Database\Query\QueryBuilder) {
                    if ($existing !== null) {
                        $writeQb->where('category_id', $categoryId)->where('field_key', $safeKey)->where('tenant_id', $tenantId)->update($payload);
                    } else {
                        $writeQb->insert($payload);
                    }
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }
    }

    public function getCategoryFields(int $categoryId, string $tenantId = 'default'): array
    {
        if (!isset($this->categorySchemas[$categoryId]) && $this->entityStore !== null) {
            try {
                $rows = $this->entityStore->query('custom_thread_fields')
                    ->where('category_id', $categoryId)->where('tenant_id', $tenantId)
                    ->orderBy('sort_order', 'ASC')->get();
                foreach ($rows as $row) {
                    $d = is_object($row) ? get_object_vars($row) : $row;
                    $k = (string)($d['field_key'] ?? '');
                    if ($k === '') {
                        continue;
                    }
                    $opts = json_decode((string)($d['options_json'] ?? '[]'), true);
                    $this->categorySchemas[$categoryId][$k] = [
                        'key' => $k,
                        'label' => (string)($d['label'] ?? $k),
                        'type' => (string)($d['field_type'] ?? 'text'),
                        'required' => (bool)($d['is_required'] ?? false),
                        'filterable' => (bool)($d['is_filterable'] ?? true),
                        'regex' => !empty($d['validation_regex']) ? (string)$d['validation_regex'] : null,
                        'options' => is_array($opts) ? $opts : [],
                        'display_position' => (string)($d['display_position'] ?? 'header'),
                    ];
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }
        return $this->categorySchemas[$categoryId] ?? [];
    }

    public function validateAndEncodeCustomFields(int $categoryId, array $submittedValues): string
    {
        $schema = $this->getCategoryFields($categoryId);
        $validated = [];

        foreach ($schema as $key => $def) {
            $rawVal = $submittedValues[$key] ?? null;
            $strVal = is_scalar($rawVal) ? trim((string)$rawVal) : '';

            if ($def['required'] && $strVal === '') {
                throw new InvalidArgumentException("Required custom thread field '{$def['label']}' is missing.");
            }
            if ($strVal === '') {
                continue;
            }
            if (!empty($def['regex']) && is_string($def['regex']) && @preg_match($def['regex'], $strVal) !== 1) {
                throw new InvalidArgumentException("Field '{$def['label']}' does not match required format.");
            }
            if ($def['type'] === 'select' && !empty($def['options']) && !in_array($strVal, $def['options'], true)) {
                throw new InvalidArgumentException("Invalid option for field '{$def['label']}'.");
            }
            if ($def['type'] === 'number') {
                if (!is_numeric($strVal)) {
                    throw new InvalidArgumentException("Field '{$def['label']}' must be numeric.");
                }
                $validated[$key] = $strVal + 0;
            } elseif ($def['type'] === 'boolean') {
                $validated[$key] = in_array(strtolower($strVal), ['1', 'true', 'yes', 'on'], true);
            } else {
                $validated[$key] = $strVal;
            }
        }

        foreach ($submittedValues as $k => $v) {
            $cleanKey = preg_replace('/[^a-z0-9_]/i', '', (string)$k) ?: '';
            if ($cleanKey !== '' && !isset($schema[$cleanKey]) && is_scalar($v) && trim((string)$v) !== '') {
                $validated[$cleanKey] = trim((string)$v);
            }
        }

        return json_encode($validated, JSON_UNESCAPED_UNICODE) ?: '{}';
    }

    public function decodeCustomFields(?string $json): array
    {
        if ($json === null || trim($json) === '') {
            return [];
        }
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function filterThreadsByCustomField(array $threads, string $fieldKey, string $expectedValue): array
    {
        $cleanKey = preg_replace('/[^a-z0-9_]/i', '', $fieldKey) ?: '';
        $normExpected = strtolower(trim($expectedValue));
        if ($cleanKey === '' || $normExpected === '') {
            return $threads;
        }

        return array_values(array_filter($threads, function (mixed $thread) use ($cleanKey, $normExpected): bool {
            if (!$thread instanceof Thread) {
                return false;
            }
            $fields = $this->decodeCustomFields($thread->custom_fields);
            if (!array_key_exists($cleanKey, $fields)) {
                return false;
            }
            $val = $fields[$cleanKey];
            $strVal = is_bool($val) ? ($val ? '1' : '0') : strtolower(trim((string)$val));
            return $strVal === $normExpected;
        }));
    }

    public function markBestAnswer(Thread $thread, Post $post): void
    {
        if ($thread->id !== null && $post->thread_id !== $thread->id) {
            throw new InvalidArgumentException('Post does not belong to the target thread.');
        }
        $thread->thread_type = self::TYPE_QUESTION;
        $thread->is_solved = true;
        $thread->solution_post_id = $post->id;
        $post->is_solution = true;
        $this->posts?->save($post);
        $this->threads?->save($thread);
    }

    public function unmarkBestAnswer(Thread $thread, ?Post $post = null): void
    {
        $thread->is_solved = false;
        $thread->solution_post_id = null;
        if ($post !== null) {
            $post->is_solution = false;
            $this->posts?->save($post);
        }
        $this->threads?->save($thread);
    }

    public function voteSuggestion(Thread $thread, int $delta): int
    {
        $thread->thread_type = self::TYPE_SUGGESTION;
        $thread->suggestion_votes += ($delta >= 0 ? 1 : -1);
        $this->threads?->save($thread);
        return $thread->suggestion_votes;
    }

    public function setSuggestionStatus(Thread $thread, string $status): void
    {
        $clean = strtolower(trim($status));
        if (!in_array($clean, self::SUGGESTION_STATUSES, true)) {
            throw new InvalidArgumentException('Invalid suggestion status.');
        }
        $thread->thread_type = self::TYPE_SUGGESTION;
        $thread->suggestion_status = $clean;
        $this->threads?->save($thread);
    }

    public function renderThreadTypeBadgeHtml(Thread $thread, ?string $locale = null): string
    {
        $loc = $locale ?? (string)($_SESSION['locale'] ?? ($_SESSION['lang'] ?? 'tr'));
        $type = $this->normalizeThreadType($thread->thread_type);
        if ($type === self::TYPE_QUESTION) {
            $variant = $thread->is_solved ? 'success' : 'warning';
            $icon = $thread->is_solved ? 'fa-circle-check' : 'fa-circle-question';
            $label = $thread->is_solved ? __('threads.type_solved', [], $loc) : __('threads.type_question', [], $loc);
            return \App\View\UI\BadgeBuilder::create($label, $variant)->icon($icon)
                ->extraClass('thread-type-badge')->attr('data-thread-type', 'question')->render();
        }
        if ($type === self::TYPE_SUGGESTION) {
            $label = __('threads.type_suggestion_votes', ['votes' => (int)$thread->suggestion_votes], $loc);
            return \App\View\UI\BadgeBuilder::create($label, 'primary')->icon('fa-lightbulb')
                ->extraClass('thread-type-badge')->attr('data-thread-type', 'suggestion')
                ->attr('data-suggestion-status', (string)$thread->suggestion_status)->render();
        }
        if ($type === self::TYPE_ARTICLE) {
            return \App\View\UI\BadgeBuilder::create(__('threads.type_article', [], $loc), 'secondary')
                ->icon('fa-newspaper')->extraClass('thread-type-badge')->attr('data-thread-type', 'article')->render();
        }
        return '';
    }

    public function renderCustomFieldsHtml(Thread $thread, ?string $locale = null): string
    {
        $fields = $this->decodeCustomFields($thread->custom_fields);
        if (empty($fields)) {
            return '';
        }
        $loc = $locale ?? (string)($_SESSION['locale'] ?? ($_SESSION['lang'] ?? 'tr'));
        $schema = $this->getCategoryFields($thread->category_id);
        $items = [];
        foreach ($fields as $key => $val) {
            $label = (string)($schema[$key]['label'] ?? $key);
            $displayVal = is_bool($val)
                ? ($val ? __('threads.custom_field_yes', [], $loc) : __('threads.custom_field_no', [], $loc))
                : (string)$val;
            $items[] = ['key' => (string)$key, 'label' => $label, 'value' => $displayVal];
        }
        return \App\View\UI\CardBuilder::customFieldsBar($items);
    }
}
