<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\RichContentRendererInterface;
use App\Application\Contracts\RichEditorManagerInterface;
use App\Application\DTOs\RichContentContext;
use App\Http\Psr7Response;
use Psr\Http\Message\ServerRequestInterface;

final class RichEditorApiController extends ApiController
{
    private RichEditorManagerInterface $manager;
    private RichContentRendererInterface $renderer;

    public function __construct(
        ?RichEditorManagerInterface $manager = null,
        ?RichContentRendererInterface $renderer = null
    ) {
        if ($manager !== null) {
            $this->manager = $manager;
        } elseif (function_exists('app') && app()->has(RichEditorManagerInterface::class)) {
            $this->manager = app(RichEditorManagerInterface::class);
        } else {
            $this->manager = new class () implements RichEditorManagerInterface {
                public function handleUpload(array $fileData, ?string $base64Data = null): array
                {
                    return ['error' => 'errors.bad_request'];
                }
                public function searchMentions(string $query, int $limit = 10): array
                {
                    return [];
                }
                public function renderPreview(string $markdown): string
                {
                    return $markdown;
                }
                public function getEmojiCatalog(): array
                {
                    return [];
                }
            };
        }

        if ($renderer !== null) {
            $this->renderer = $renderer;
        } elseif (function_exists('app') && app()->has(RichContentRendererInterface::class)) {
            $this->renderer = app(RichContentRendererInterface::class);
        } else {
            $this->renderer = new class () implements RichContentRendererInterface {
                public function render(string $content, ?RichContentContext $context = null): string
                {
                    $html = htmlspecialchars($content, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    $html = preg_replace('/#\s+(.+?)(?:\n|$)/', '<h1>$1</h1>', $html) ?? $html;
                    $html = preg_replace('/\*\*(.*?)\*\*/s', '<strong>$1</strong>', $html) ?? $html;
                    return nl2br($html);
                }
                public function renderPreview(string $content, ?RichContentContext $context = null): string
                {
                    $html = htmlspecialchars($content, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    $html = preg_replace('/#\s+(.+?)(?:\n|$)/', '<h1>$1</h1>', $html) ?? $html;
                    $html = preg_replace('/\*\*(.*?)\*\*/s', '<strong>$1</strong>', $html) ?? $html;
                    return nl2br($html);
                }
                public function sanitize(string $html): string
                {
                    return $html;
                }
                public function stripFormatting(string $content): string
                {
                    return strip_tags($content);
                }
            };
        }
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
        if (!is_array($body)) {
            $rawBody = (string)$request->getBody();
            $decoded = json_decode($rawBody, true);
            $body = is_array($decoded) ? $decoded : [];
        }

        $content = (string)($body['content'] ?? '');
        $format = (string)($body['content_format'] ?? 'markdown_v1');

        $context = new RichContentContext(contentFormat: $format);
        $html = $this->renderer->renderPreview($content, $context);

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
