<?php

declare(strict_types=1);

namespace App\Plugins\TopicDraftPlugin\Controllers;

use App\Application\Contracts\EntityStoreInterface;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\TopicDraftPlugin\Entities\TopicDraft;
use App\Settings\SettingsSchemaManager;

class DraftApiController extends ApiController
{
    private EntityStoreInterface $em;
    private SettingsSchemaManager $settings;

    public function __construct(
        ?EntityStoreInterface $em = null,
        ?SettingsSchemaManager $settings = null
    ) {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : null);
        $this->settings = $settings ?? new SettingsSchemaManager();
    }

    public function get(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $query = $request->getQueryParams();
        $type = (string)($query['type'] ?? 'thread');
        $categoryId = !empty($query['category_id']) ? (int)$query['category_id'] : null;

        $criteria = ['user_id' => $userId, 'draft_type' => $type];
        if ($categoryId !== null) {
            $criteria['category_id'] = $categoryId;
        }

        $draft = $this->em->findOneBy(TopicDraft::class, $criteria);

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
            'storage_mode' => $this->settings->getSetting('draft_storage_driver', 'database'),
        ]);
    }

    public function save(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];

        $type = (string)($body['type'] ?? 'thread');
        $categoryId = !empty($body['category_id']) ? (int)$body['category_id'] : null;
        $title = !empty($body['title']) ? trim((string)$body['title']) : null;
        $content = (string)($body['content'] ?? '');

        $criteria = ['user_id' => $userId, 'draft_type' => $type];
        if ($categoryId !== null) {
            $criteria['category_id'] = $categoryId;
        }

        $draft = $this->em->findOneBy(TopicDraft::class, $criteria);
        if (!$draft instanceof TopicDraft) {
            $draft = new TopicDraft();
            $draft->user_id = $userId;
            $draft->draft_type = $type;
            $draft->category_id = $categoryId;
        }

        $draft->title = $title;
        $draft->content = $content;
        $draft->updated_at = date('Y-m-d H:i:s');

        $this->em->persist($draft);
        $this->em->flush();

        return $this->jsonResponse([
            'message' => __('plugins.topic_draft.saved_success'),
            'draft_id' => $draft->id,
            'updated_at' => $draft->updated_at,
        ]);
    }

    public function delete(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $type = (string)($body['type'] ?? 'thread');
        $categoryId = !empty($body['category_id']) ? (int)$body['category_id'] : null;

        $criteria = ['user_id' => $userId, 'draft_type' => $type];
        if ($categoryId !== null) {
            $criteria['category_id'] = $categoryId;
        }

        $draft = $this->em->findOneBy(TopicDraft::class, $criteria);
        if ($draft instanceof TopicDraft) {
            $this->em->delete($draft);
            $this->em->flush();
        }

        return $this->jsonResponse(['message' => __('plugins.topic_draft.deleted_success')]);
    }

    public function discard(Psr7Request $request): Psr7Response
    {
        return $this->delete($request);
    }
}
