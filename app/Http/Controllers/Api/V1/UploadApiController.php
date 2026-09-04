<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Storage\FilesystemInterface;

class UploadApiController extends ApiController
{
    private FilesystemInterface $storage;
    private Translator $translator;
    private array $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];
    private array $dangerousExtensions = ['php', 'phtml', 'php3', 'php4', 'php5', 'phar', 'inc', 'sh', 'bash', 'exe', 'cgi', 'pl', 'htaccess'];

    public function __construct(?FilesystemInterface $storage = null, ?Translator $translator = null)
    {
        if ($storage !== null) {
            $this->storage = $storage;
        } elseif (function_exists('app') && app()->has(FilesystemInterface::class)) {
            $this->storage = app(FilesystemInterface::class);
        } else {
            $this->storage = new \App\Storage\LocalDriver(__DIR__ . '/../../../../public/uploads');
        }

        if ($translator !== null) {
            $this->translator = $translator;
        } elseif (function_exists('app') && app()->has(Translator::class)) {
            $this->translator = app(Translator::class);
        } else {
            $this->translator = new Translator();
        }
    }

    public function upload(Psr7Request $request): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $rawFilename = trim((string)($body['filename'] ?? ''));
        $encodedContent = $body['content_base64'] ?? null;
        if ($rawFilename === '' || !is_string($encodedContent)) {
            return $this->jsonError($this->translator->trans('validation.file'), 422);
        }

        $contentString = base64_decode($encodedContent, true);
        if ($contentString === false || $contentString === '') {
            return $this->jsonError($this->translator->trans('validation.file'), 422);
        }

        $sanitizedFilename = \App\Security\PathSanitizer::sanitizeFilename($rawFilename);

        $parts = explode('.', strtolower($sanitizedFilename));
        foreach ($parts as $part) {
            if (in_array($part, $this->dangerousExtensions, true)) {
                return $this->jsonError($this->translator->trans('validation.file'), 422);
            }
        }

        $ext = strtolower(pathinfo($sanitizedFilename, PATHINFO_EXTENSION));
        if (!in_array($ext, $this->allowedExtensions, true)) {
            return $this->jsonError($this->translator->trans('validation.file'), 422);
        }

        if (strlen($contentString) > 10 * 1024 * 1024) {
            return $this->jsonError($this->translator->trans('validation.max', ['max' => '10 MB']), 422);
        }

        try {
            \App\Security\FileUploadSanitizer::inspectBinaryContent($contentString, $ext);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($this->translator->trans('validation.file'), 422);
        }

        $uniqueName = bin2hex(random_bytes(16)) . '.' . $ext;
        $targetPath = 'uploads/' . date('Y/m/') . $uniqueName;

        if (!$this->storage->put($targetPath, $contentString)) {
            return $this->jsonError($this->translator->trans('errors.storage_write_failed'), 503);
        }

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.uploaded_successfully'),
            'path' => $targetPath,
            'url' => $this->storage->url($targetPath),
        ], 201);
    }
}
