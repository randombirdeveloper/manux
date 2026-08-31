<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\RichEditorManagerInterface;
use App\Infrastructure\Services\DefaultRichEditorManager;
use App\Http\Psr7Response;
use Psr\Http\Message\ServerRequestInterface;

final class RichEditorApiController extends ApiController
{
    private RichEditorManagerInterface $manager;

    public function __construct(?RichEditorManagerInterface $manager = null)
    {
        $this->manager = $manager ?? (function_exists('app') && app()->has(RichEditorManagerInterface::class) ? app(RichEditorManagerInterface::class) : new DefaultRichEditorManager());
    }

    public function upload(ServerRequestInterface $request): Psr7Response
    {
        $uploadedFiles = $request->getUploadedFiles();
        $file = $uploadedFiles['file'] ?? ($uploadedFiles['image'] ?? null);

        $fileData = [];
        if (!empty($_FILES['file'])) {
            $fileData = $_FILES['file'];
        }

        $body = $request->getParsedBody();
        $base64 = is_array($body) ? (string)($body['image_base64'] ?? '') : null;

        $res = $this->manager->handleUpload($fileData, $base64);

        if (!empty($res['error'])) {
            return $this->jsonError((string)$res['error'], 422);
        }

        return $this->jsonResponse($res, 201);
    }

    public function mentionSearch(ServerRequestInterface $request): Psr7Response
    {
        $params = $request->getQueryParams();
        $query = trim((string)($params['q'] ?? $params['query'] ?? ''));

        $results = $this->manager->searchMentions($query);

        return $this->jsonResponse([
            'count' => count($results),
            'users' => $results,
        ]);
    }

    public function preview(ServerRequestInterface $request): Psr7Response
    {
        $body = $request->getParsedBody();
        $content = is_array($body) ? (string)($body['content'] ?? '') : '';

        $html = $this->manager->renderPreview($content);

        return $this->jsonResponse([
            'html' => $html,
        ]);
    }

    public function emojis(ServerRequestInterface $request): Psr7Response
    {
        $catalog = $this->manager->getEmojiCatalog();
        return $this->jsonResponse($catalog);
    }
}
