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
    private array $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];
    private array $dangerousExtensions = ['php', 'phtml', 'php3', 'php4', 'php5', 'phar', 'inc', 'sh', 'bash', 'exe', 'cgi', 'pl', 'htaccess'];

    public function __construct(?LocalDriver $storage = null, ?Translator $translator = null)
    {
        $this->storage = $storage ?? new LocalDriver();
        $this->translator = $translator ?? new Translator();
    }

    public function upload(Psr7Request $request): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $rawFilename = trim($body['filename'] ?? 'upload_' . time() . '.png');
        $content = $body['content'] ?? 'fake_binary_image_content';
        $contentString = is_string($content) ? $content : json_encode($content);

        // Sanitize original filename against path traversal
        $sanitizedFilename = \App\Security\PathSanitizer::sanitizeFilename($rawFilename);

        // Double extension check (e.g. shell.php.jpg)
        $parts = explode('.', strtolower($sanitizedFilename));
        foreach ($parts as $part) {
            if (in_array($part, $this->dangerousExtensions, true)) {
                return $this->jsonError($this->translator->trans('validation.file'), 422);
            }
        }

        // Single extension check
        $ext = strtolower(pathinfo($sanitizedFilename, PATHINFO_EXTENSION));
        if (!in_array($ext, $this->allowedExtensions, true)) {
            return $this->jsonError($this->translator->trans('validation.file'), 422);
        }

        // Maximum file size limit (10MB)
        if (strlen($contentString) > 10 * 1024 * 1024) {
            return $this->jsonError($this->translator->trans('validation.max'), 422);
        }

        // Polyglot binary inspection & magic byte check
        try {
            \App\Security\FileUploadSanitizer::inspectBinaryContent($contentString, $ext);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($this->translator->trans('validation.file'), 422);
        }

        // Generate safe unique target filename using UUID/hash to prevent path traversal & overwrites
        $uniqueName = bin2hex(random_bytes(16)) . '.' . $ext;
        $targetPath = 'uploads/' . date('Y/m/') . $uniqueName;

        $this->storage->write($targetPath, $contentString);

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.uploaded_successfully'),
            'path' => $targetPath,
            'url' => '/storage/' . $targetPath,
        ], 201);
    }
}
