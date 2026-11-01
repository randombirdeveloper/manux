<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\RichContentRendererInterface;
use App\Application\Contracts\RichEditorManagerInterface;
use App\Application\DTOs\RichContentContext;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use App\Infrastructure\Services\Markdown\RichContentRenderer;
use App\Security\XssFilter;
use Throwable;

class DefaultRichEditorManager implements RichEditorManagerInterface
{
    private UserRepositoryInterface $users;
    private RichContentRendererInterface $renderer;

    public function __construct(
        ?UserRepositoryInterface $users = null,
        ?RichContentRendererInterface $renderer = null
    ) {
        if ($users !== null) {
            $this->users = $users;
        } elseif (function_exists('app') && app()->has(UserRepositoryInterface::class)) {
            $this->users = app(UserRepositoryInterface::class);
        } else {
            $this->users = new EntityManagerUserRepository();
        }

        if ($renderer !== null) {
            $this->renderer = $renderer;
        } elseif (function_exists('app') && app()->has(RichContentRendererInterface::class)) {
            $this->renderer = app(RichContentRendererInterface::class);
        } else {
            $this->renderer = new RichContentRenderer();
        }
    }

    public function handleUpload(array $fileData, ?string $base64Data = null): array
    {
        $uploadDir = \App\Core\Path::public('assets/uploads');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $allowedMimeMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        ];

        if ($base64Data !== null && $base64Data !== '') {
            if (preg_match('/^data:image\/(png|jpeg|jpg|gif|webp);base64,(.+)$/i', $base64Data, $matches)) {
                $decoded = base64_decode($matches[2], true);
                if ($decoded !== false) {
                    if (strlen($decoded) > 10 * 1024 * 1024) {
                        return ['error' => 'plugins.rich_editor.file_too_large'];
                    }
                    $finfo = new \finfo(FILEINFO_MIME_TYPE);
                    $detectedMime = (string)$finfo->buffer($decoded);
                    if (!isset($allowedMimeMap[$detectedMime]) || @getimagesizefromstring($decoded) === false) {
                        return ['error' => 'plugins.rich_editor.invalid_image_type'];
                    }
                    $ext = $allowedMimeMap[$detectedMime];
                    \App\Security\FileUploadSanitizer::inspectBinaryContent($decoded, $ext);
                    $fileName = bin2hex(random_bytes(16)) . '.' . $ext;
                    $targetPath = $uploadDir . '/' . $fileName;
                    file_put_contents($targetPath, $decoded);
                    $url = '/assets/uploads/' . $fileName;
                    return [
                        'url' => $url,
                        'markdown' => "![" . $fileName . "]({$url})",
                        'name' => $fileName,
                        'size' => strlen($decoded),
                    ];
                }
            }
            return ['error' => 'plugins.rich_editor.upload_failed'];
        }

        if (!empty($fileData['tmp_name'])) {
            $tmpPath = (string)$fileData['tmp_name'];
            $origName = \App\Security\PathSanitizer::sanitizeFilename((string)($fileData['name'] ?? 'image.png'));
            $fileSize = (int)($fileData['size'] ?? 0);
            $mimeType = (string)(mime_content_type($tmpPath) ?: 'application/octet-stream');

            if ($fileSize > 10 * 1024 * 1024) {
                return ['error' => 'plugins.rich_editor.file_too_large'];
            }

            if (!isset($allowedMimeMap[$mimeType]) || @getimagesize($tmpPath) === false) {
                return ['error' => 'plugins.rich_editor.invalid_image_type'];
            }

            $ext = $allowedMimeMap[$mimeType];
            $rawContent = (string)@file_get_contents($tmpPath);
            \App\Security\FileUploadSanitizer::inspectBinaryContent($rawContent, $ext);

            $fileName = bin2hex(random_bytes(16)) . '.' . $ext;
            $targetPath = $uploadDir . '/' . $fileName;

            if (move_uploaded_file($tmpPath, $targetPath) || copy($tmpPath, $targetPath)) {
                $url = '/assets/uploads/' . $fileName;
                return [
                    'url' => $url,
                    'markdown' => "![" . $origName . "]({$url})",
                    'name' => $origName,
                    'size' => $fileSize,
                ];
            }
        }

        return ['error' => 'plugins.rich_editor.upload_failed'];
    }

    public function searchMentions(string $query, int $limit = 8): array
    {
        $results = [];
        try {
            $safeLimit = max(1, min(20, $limit));
            if ($query !== '') {
                $users = $this->users->findBy(['username' => ['operator' => 'LIKE', 'value' => $query . '%']], [], $safeLimit);
            } else {
                $users = $this->users->findBy([], ['id' => 'DESC'], $safeLimit);
            }

            foreach ($users as $user) {
                $username = (string)$user->username;
                $results[] = [
                    'id' => (int)$user->id,
                    'username' => $username,
                    'name' => $username,
                    'avatar_url' => '/assets/avatars/' . urlencode($username) . '.png',
                ];
            }
        } catch (Throwable $e) {
            return [];
        }

        return $results;
    }

    public function renderPreview(string $markdown): string
    {
        return $this->renderer->renderPreview($markdown, new RichContentContext(contentFormat: 'markdown_v1'));
    }

    public function getEmojiCatalog(): array
    {
        return [
            'smileys' => [
                ['char' => '😀', 'name' => 'grinning'],
                ['char' => '😃', 'name' => 'smiley'],
                ['char' => '😄', 'name' => 'smile'],
                ['char' => '😁', 'name' => 'grin'],
                ['char' => '😆', 'name' => 'laughing'],
                ['char' => '😅', 'name' => 'sweat_smile'],
                ['char' => '🤣', 'name' => 'rofl'],
                ['char' => '😂', 'name' => 'joy'],
                ['char' => '🙂', 'name' => 'slightly_smiling'],
                ['char' => '😉', 'name' => 'wink'],
                ['char' => '😊', 'name' => 'blush'],
                ['char' => '😍', 'name' => 'heart_eyes'],
                ['char' => '🤩', 'name' => 'star_struck'],
                ['char' => '😎', 'name' => 'sunglasses'],
                ['char' => '🔥', 'name' => 'fire'],
                ['char' => '🎉', 'name' => 'tada'],
                ['char' => '🚀', 'name' => 'rocket'],
                ['char' => '💯', 'name' => '100'],
            ],
            'gestures' => [
                ['char' => '👍', 'name' => '+1'],
                ['char' => '👎', 'name' => '-1'],
                ['char' => '👏', 'name' => 'clap'],
                ['char' => '🙌', 'name' => 'raised_hands'],
                ['char' => '🤝', 'name' => 'handshake'],
                ['char' => '🙏', 'name' => 'pray'],
                ['char' => '✌️', 'name' => 'peace'],
                ['char' => '💪', 'name' => 'muscle'],
            ],
            'symbols' => [
                ['char' => '❤️', 'name' => 'heart'],
                ['char' => '✨', 'name' => 'sparkles'],
                ['char' => '⭐', 'name' => 'star'],
                ['char' => '💡', 'name' => 'bulb'],
                ['char' => '⚡', 'name' => 'zap'],
                ['char' => '📌', 'name' => 'pin'],
                ['char' => '✅', 'name' => 'check'],
                ['char' => '❌', 'name' => 'cross'],
            ],
        ];
    }
}
