<?php

declare(strict_types=1);

namespace App\Plugins\AttachmentPlugin\Controllers;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\AttachmentPlugin\Entities\Attachment;
use App\Plugins\AttachmentPlugin\Services\AttachmentService;

class AttachmentApiController extends ApiController
{
    private AttachmentService $service;

    public function __construct(?AttachmentService $service = null)
    {
        $this->service = $service ?? new AttachmentService();
    }

    public function upload(Psr7Request $request): Psr7Response
    {
        $userId = (int)($_SESSION['user_id'] ?? 1);
        $files = $request->getUploadedFiles();

        if (empty($files['file'])) {
            return $this->errorResponse(__('validation.required', ['field' => 'file']), 422);
        }

        $fileData = $files['file'];
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $threadId = !empty($body['thread_id']) ? (int)$body['thread_id'] : null;
        $postId = !empty($body['post_id']) ? (int)$body['post_id'] : null;

        $attachment = $this->service->storeUpload($userId, $fileData, $threadId, $postId);

        return $this->jsonResponse([
            'message' => __('plugins.attachment.uploaded_success'),
            'attachment' => [
                'id' => $attachment->id,
                'file_name' => $attachment->file_name,
                'file_size' => $attachment->file_size,
                'mime_type' => $attachment->mime_type,
            ],
        ], 201);
    }

    public function download(Psr7Request $request, int $id): Psr7Response
    {
        $attachment = $this->service->getAttachment($id);
        if (!$attachment instanceof Attachment) {
            return $this->errorResponse(__('plugins.attachment.not_found'), 404);
        }

        $path = $this->service->getAbsolutePath($attachment);
        if ($path === null || !file_exists($path)) {
            return $this->errorResponse(__('plugins.attachment.file_missing'), 404);
        }

        $this->service->incrementDownloadCount($id);

        $content = file_get_contents($path);
        return new Psr7Response(200, [
            'Content-Type' => $attachment->mime_type,
            'Content-Disposition' => 'attachment; filename="' . $attachment->file_name . '"',
            'Content-Length' => (string)filesize($path),
        ], (string)$content);
    }

    public function delete(Psr7Request $request, int $id): Psr7Response
    {
        $success = $this->service->deleteAttachment($id);
        if (!$success) {
            return $this->errorResponse(__('plugins.attachment.not_found'), 404);
        }

        return $this->jsonResponse(['message' => __('plugins.attachment.deleted_success')]);
    }
}
