<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Forum;

use App\Application\Contracts\ContentAccessConstraintInterface;
use App\Contracts\Attachment\AttachmentServiceInterface;
use App\Core\Container;
use App\Http\Psr7Request;
use App\Modules\Experience\Domain\Repository\SeoMetadataRepositoryInterface;
use App\Plugins\ThreadSeoPlugin\Services\ThreadSeoService;
use App\Settings\SettingsSchemaManager;

final class ThreadMutationAttachmentHelper
{
    public function getAttachmentSettings(?SettingsSchemaManager $settings): array
    {
        $attachmentSettings = [
            'max_size_mb' => 5,
            'max_files' => 5,
            'allowed_exts' => 'png,jpg,jpeg,webp,gif,pdf,zip,txt',
        ];
        if ($settings !== null) {
            $attachmentSettings['max_size_mb'] = (int)$settings->getSetting('attachment_max_size_mb', 5);
            $attachmentSettings['max_files'] = (int)$settings->getSetting('attachment_max_per_post', 5);
            $attachmentSettings['allowed_exts'] = (string)$settings->getSetting('attachment_allowed_exts', 'png,jpg,jpeg,webp,gif,pdf,zip,txt');
        }
        return $attachmentSettings;
    }

    public function processAttachments(array $body, Psr7Request $request, int $userId, int $threadId, ?AttachmentServiceInterface $attachmentService): void
    {
        if ($attachmentService === null) {
            return;
        }

        $attachmentIds = [];
        if (!empty($body['attachment_ids'])) {
            if (is_array($body['attachment_ids'])) {
                $attachmentIds = array_map('intval', array_filter($body['attachment_ids'], 'is_numeric'));
            } elseif (is_string($body['attachment_ids'])) {
                $attachmentIds = array_map('intval', array_filter(explode(',', $body['attachment_ids']), 'is_numeric'));
            }
        }
        if (!empty($attachmentIds)) {
            $attachmentService->bindAttachmentsToThread($attachmentIds, $threadId, $userId);
        }

        $uploadedFiles = $request->getUploadedFiles();
        if (!empty($uploadedFiles['attachments'])) {
            $rawList = is_array($uploadedFiles['attachments']) ? $uploadedFiles['attachments'] : [$uploadedFiles['attachments']];
            foreach ($rawList as $f) {
                if (is_array($f) && !empty($f['name'])) {
                    try {
                        $attachmentService->storeUpload($userId, $f, $threadId);
                    } catch (\Throwable $e) {
                        error_log('[attachment] ' . $e->getMessage());
                    }
                }
            }
        }
    }

    public function markAdultIfApplicable(int $threadId, array $body, int $userId): void
    {
        $container = Container::getInstance();
        if ($container->has(ContentAccessConstraintInterface::class)) {
            $contentAccess = $container->get(ContentAccessConstraintInterface::class);
            $contentAccess->markThreadAdult($threadId, !empty($body['is_adult']), $userId);
        }
        if ($threadId > 0 && $container->has(SeoMetadataRepositoryInterface::class)) {
            $seoRepo = $container->get(SeoMetadataRepositoryInterface::class);
            if ($seoRepo instanceof SeoMetadataRepositoryInterface) {
                $title = trim((string)($body['title'] ?? ''));
                $content = trim((string)($body['content'] ?? ''));
                $payload = ThreadSeoService::resolveSeoPayload($title, $content, $body);
                $seoRepo->saveThreadSeo($threadId, $payload);
            }
        }
    }
}
