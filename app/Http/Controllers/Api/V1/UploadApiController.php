<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Storage\LocalDriver;

class UploadApiController extends ApiController
{
    private LocalDriver $storage;
    private Translator $translator;

    public function __construct(?LocalDriver $storage = null, ?Translator $translator = null)
    {
        $this->storage = $storage ?? new LocalDriver();
        $this->translator = $translator ?? new Translator();
    }

    public function upload(Psr7Request $request): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $filename = trim($body['filename'] ?? 'upload_' . time() . '.png');
        $content = $body['content'] ?? 'fake_binary_image_content';

        // Extension check
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'zip'];
        if (!in_array($ext, $allowed, true)) {
            return $this->jsonError($this->translator->trans('validation.file'), 422);
        }

        $targetPath = 'uploads/' . date('Y/m/') . $filename;
        $this->storage->write($targetPath, is_string($content) ? $content : json_encode($content));

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.uploaded_successfully'),
            'path' => $targetPath,
            'url' => '/storage/' . $targetPath,
        ], 201);
    }
}
