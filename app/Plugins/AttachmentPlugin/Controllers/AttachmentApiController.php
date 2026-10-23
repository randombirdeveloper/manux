<?php

declare(strict_types=1);

namespace App\Plugins\AttachmentPlugin\Controllers;

use App\Application\Contracts\RemoteImageImporterInterface;
use App\Core\Container;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Infrastructure\Services\Media\RemoteImageImporter;
use App\Plugins\AttachmentPlugin\Entities\Attachment;
use App\Plugins\AttachmentPlugin\Services\AttachmentService;
use Throwable;

class AttachmentApiController extends ApiController
{
    private AttachmentService $service;

    public function __construct(?AttachmentService $service = null)
    {
        $this->service = $service ?? new AttachmentService();
    }

    public function store(Psr7Request $request): Psr7Response
    {
        return $this->upload($request);
    }

    public function upload(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $files = $request->getUploadedFiles();

        if (empty($files['file'])) {
            return $this->jsonError('validation.required', 422, ['field' => 'file']);
        }

        $fileData = $files['file'];
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $threadId = !empty($body['thread_id']) ? (int)$body['thread_id'] : null;
        $postId = !empty($body['post_id']) ? (int)$body['post_id'] : null;

        try {
            $attachment = $this->service->storeUpload($userId, $fileData, $threadId, $postId);
        } catch (\App\Exceptions\ValidationException $ve) {
            return $this->jsonError('plugins.attachment.upload_limits', 422, $ve->getErrors());
        }

        $isImg = (bool)($attachment->is_image ?? false);
        $downloadUrl = $this->service->getDownloadUrl($attachment);
        $originalUrl = '/attachments/' . $attachment->id . '/image/original';
        $markdown = $isImg
            ? '![' . $attachment->file_name . '](' . $originalUrl . ' "' . $attachment->file_name . '")'
            : '[' . $attachment->file_name . '](' . $downloadUrl . ')';

        return $this->jsonResponse([
            'message' => __('plugins.attachment.uploaded_success'),
            'attachment' => [
                'id' => $attachment->id,
                'kind' => $isImg ? 'image' : 'file',
                'name' => $attachment->file_name,
                'file_name' => $attachment->file_name,
                'size' => $attachment->file_size,
                'file_size' => $attachment->file_size,
                'mime_type' => $attachment->mime_type,
                'status' => $attachment->status ?? 'pending',
                'urls' => [
                    'original' => $originalUrl,
                    'download' => $downloadUrl,
                ],
                'markdown' => $markdown,
            ],
        ], 201);
    }

    public function import(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $url = trim((string)($body['url'] ?? ''));
        $alt = !empty($body['alt']) ? trim((string)$body['alt']) : null;
        $caption = !empty($body['caption']) ? trim((string)$body['caption']) : null;

        if ($url === '') {
            return $this->jsonError('validation.required', 422, ['field' => 'url']);
        }

        try {
            $container = Container::getInstance();
            $importer = $container->has(RemoteImageImporterInterface::class)
                ? $container->get(RemoteImageImporterInterface::class)
                : new RemoteImageImporter();

            $editorMedia = $importer->import($url, $alt, $caption, $userId);

            return $this->jsonResponse([
                'message' => __('plugins.attachment.uploaded_success'),
                'attachment' => $editorMedia->toArray(),
            ], 201);
        } catch (\App\Exceptions\ValidationException $ve) {
            return $this->jsonError('plugins.rich_editor.upload_failed', 422, $ve->getErrors());
        } catch (Throwable $e) {
            return $this->jsonError('plugins.rich_editor.upload_failed', 500);
        }
    }

    public function download(Psr7Request $request, int $id): Psr7Response
    {
        $attachment = $this->service->getAttachment($id);
        if (!$attachment instanceof Attachment) {
            return $this->jsonError('plugins.attachment.not_found', 404);
        }

        $path = $this->service->getAbsolutePath($attachment);
        if ($path === null || !file_exists($path)) {
            return $this->jsonError('plugins.attachment.file_missing', 404);
        }

        $this->service->incrementDownloadCount($id);

        $content = file_get_contents($path);
        return new Psr7Response(200, [
            'Content-Type' => $attachment->mime_type,
            'Content-Disposition' => 'attachment; filename="' . $attachment->file_name . '"',
            'Content-Length' => (string)filesize($path),
            'X-Content-Type-Options' => 'nosniff',
        ], (string)$content);
    }

    public function destroy(Psr7Request $request, int $id): Psr7Response
    {
        return $this->delete($request, $id);
    }

    public function delete(Psr7Request $request, int $id): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        if ($userId <= 0) {
            return $this->jsonError('errors.unauthorized', 401);
        }

        $attachment = $this->service->getAttachment($id);
        if (!$attachment instanceof Attachment) {
            return $this->jsonError('plugins.attachment.not_found', 404);
        }

        $container = Container::getInstance();
        $authz = $container->has(\App\Application\Contracts\PrincipalAuthorizationInterface::class)
            ? $container->get(\App\Application\Contracts\PrincipalAuthorizationInterface::class)
            : null;
        $canManage = $authz !== null && (
            $authz->allows($userId, \App\Domain\Enums\SystemCapability::THREAD_MANAGE)
            || $authz->allows($userId, \App\Domain\Enums\SystemCapability::ADMIN_ACCESS)
        );

        if ((int)$attachment->user_id !== $userId && !$canManage) {
            return $this->jsonError('errors.forbidden', 403);
        }

        $success = $this->service->deleteAttachment($id);
        if (!$success) {
            return $this->jsonError('plugins.attachment.not_found', 404);
        }

        return $this->jsonResponse(['message' => __('plugins.attachment.deleted_success')]);
    }

    public function image(Psr7Request $request, int $id, string $variant): Psr7Response
    {
        $attachment = $this->service->getAttachment($id);
        if (!$attachment instanceof Attachment) {
            return $this->jsonError('plugins.attachment.not_found', 404);
        }
        if ($variant === 'original') {
            $width = 'original';
            $format = strtolower(pathinfo($attachment->file_path, PATHINFO_EXTENSION));
        } elseif (preg_match('/^(320|640|1280)\.(webp|avif)$/', $variant, $matches) === 1) {
            $width = (int)$matches[1];
            $format = $matches[2];
        } else {
            return $this->jsonError('plugins.attachment.not_found', 404);
        }
        $path = $this->service->getImagePath($attachment, $width, $format);
        if ($path === null) {
            return $this->jsonError('plugins.attachment.file_missing', 404);
        }
        $mime = $width === 'original' ? $attachment->mime_type : 'image/' . $format;
        return new Psr7Response(200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . basename($path) . '"',
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ], (string)file_get_contents($path));
    }
}
