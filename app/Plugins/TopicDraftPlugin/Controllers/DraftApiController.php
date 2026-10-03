<?php

declare(strict_types=1);

namespace App\Plugins\TopicDraftPlugin\Controllers;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Modules\Forum\Domain\Repository\TopicDraftRepositoryInterface;
use App\Plugins\TopicDraftPlugin\Entities\TopicDraft;
use App\Settings\SettingsSchemaManager;

class DraftApiController extends ApiController
{
    private ?TopicDraftRepositoryInterface $repository;
    private ?SettingsSchemaManager $settings;

    public function __construct(
        mixed $repository = null,
        ?SettingsSchemaManager $settings = null
    ) {
        if ($repository instanceof TopicDraftRepositoryInterface) {
            $this->repository = $repository;
        } elseif (function_exists('app') && app()->has(TopicDraftRepositoryInterface::class)) {
            $this->repository = app(TopicDraftRepositoryInterface::class);
        } else {
            $created = \App\Infrastructure\Persistence\RepositoryFactory::create('App\Modules\Forum\Infrastructure\Persistence\DatabaseTopicDraftRepository', $repository);
            $this->repository = $created instanceof TopicDraftRepositoryInterface ? $created : null;
        }

        $this->settings = $settings ?? (function_exists('app') && app()->has(SettingsSchemaManager::class) ? app(SettingsSchemaManager::class) : null);
    }

    public function get(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $query = $request->getQueryParams();
        $type = (string)($query['type'] ?? 'thread');
        $categoryId = !empty($query['category_id']) ? (int)$query['category_id'] : null;

        $draft = $this->repository?->findDraft($userId, $type, $categoryId);

        if (!$draft instanceof TopicDraft) {
            return $this->jsonResponse(['draft' => null]);
        }

        return $this->jsonResponse([
            'draft' => [
                'id' => $draft->id,
                'title' => $draft->title,
                'content' => $draft->content,
                'draft_type' => $draft->draft_type,
                'category_id' => $draft->category_id,
                'updated_at' => $draft->updated_at,
            ],
            'storage_mode' => $this->settings?->getSetting('draft_storage_driver', 'database') ?? 'database',
        ]);
    }

    public function save(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? '1');
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];

        $type = (string)($body['type'] ?? 'thread');
        $categoryId = !empty($body['category_id']) ? (int)$body['category_id'] : null;
        $title = !empty($body['title']) ? trim((string)$body['title']) : null;
        $content = (string)($body['content'] ?? '');
        $clientRevision = isset($body['revision']) ? (int)$body['revision'] : null;

        $existing = $this->repository?->findDraft($userId, $type, $categoryId);
        if ($existing instanceof TopicDraft) {
            if ($clientRevision !== null && (int)$existing->revision !== $clientRevision) {
                return $this->jsonResponse([
                    'success' => false,
                    'error' => 'draft_conflict',
                ], 409);
            }
            $nextRevision = (int)$existing->revision + 1;
        } else {
            $nextRevision = 1;
        }

        if ($this->repository === null) {
            return $this->jsonResponse(['success' => false, 'error' => 'repository_unavailable'], 500);
        }

        try {
            $draft = $this->repository->saveDraft(
                $userId,
                $type,
                $categoryId,
                $title,
                $content,
                $tenantId,
                $nextRevision,
                $clientRevision
            );
        } catch (\App\Exceptions\DraftConflictException) {
            return $this->jsonResponse([
                'success' => false,
                'error' => 'draft_conflict',
            ], 409);
        }

        return $this->jsonResponse([
            'success' => true,
            'message' => __('plugins.topic_draft.saved_success'),
            'draft_id' => $draft->id,
            'revision' => (int)$draft->revision,
            'updated_at' => $draft->updated_at,
        ]);
    }

    public function delete(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $type = (string)($body['type'] ?? 'thread');
        $categoryId = !empty($body['category_id']) ? (int)$body['category_id'] : null;

        $this->repository->deleteDraft($userId, $type, $categoryId);

        return $this->jsonResponse(['message' => __('plugins.topic_draft.deleted_success')]);
    }

    public function discard(Psr7Request $request): Psr7Response
    {
        return $this->delete($request);
    }
}
