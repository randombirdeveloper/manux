<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\RichEditorManagerInterface;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use App\Security\XssFilter;
use Throwable;

class DefaultRichEditorManager implements RichEditorManagerInterface
{
    private UserRepositoryInterface $users;

    public function __construct(?UserRepositoryInterface $users = null)
    {
        if ($users !== null) {
            $this->users = $users;
        } elseif (function_exists('app') && app()->has(UserRepositoryInterface::class)) {
            $this->users = app(UserRepositoryInterface::class);
        } else {
            $this->users = new EntityManagerUserRepository();
        }
    }

    public function handleUpload(array $fileData, ?string $base64Data = null): array
    {
        $uploadDir = dirname(__DIR__, 4) . '/public/assets/uploads';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        if ($base64Data !== null && $base64Data !== '') {
            if (preg_match('/^data:image\/(png|jpeg|gif|webp);base64,(.+)$/', $base64Data, $matches)) {
                $ext = $matches[1];
                $decoded = base64_decode($matches[2], true);
                if ($decoded !== false) {
                    if (strlen($decoded) > 10 * 1024 * 1024) {
                        return ['error' => 'plugins.rich_editor.file_too_large'];
                    }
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
            $origName = (string)($fileData['name'] ?? 'image.png');
            $fileSize = (int)($fileData['size'] ?? 0);
            $mimeType = (string)(mime_content_type($tmpPath) ?: 'application/octet-stream');

            if ($fileSize > 10 * 1024 * 1024) {
                return ['error' => 'plugins.rich_editor.file_too_large'];
            }

            if (!str_starts_with($mimeType, 'image/')) {
                return ['error' => 'plugins.rich_editor.invalid_image_type'];
            }

            $ext = pathinfo($origName, PATHINFO_EXTENSION);
            if ($ext === '') {
                $ext = 'png';
            }
            $fileName = bin2hex(random_bytes(16)) . '.' . strtolower($ext);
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
        $text = (string)preg_replace('/```(\w*)\n([\s\S]*?)```/u', '<pre><code class="language-$1">$2</code></pre>', $markdown);
        $text = (string)preg_replace('/`([^`]+)`/u', '<code>$1</code>', $text);
        $text = (string)preg_replace('/!\[([^\]]*)\]\((https?:\/\/[^\)]+|\/assets\/[^\)]+)\)/u', '<img src="$2" alt="$1" class="img-fluid rounded max-w-full my-2">', $text);
        $text = (string)preg_replace('/\[([^\]]+)\]\((https?:\/\/[^\)]+|\/[^\)]+)\)/u', '<a href="$2" target="_blank" rel="noopener noreferrer" class="text-brand-600 underline">$1</a>', $text);
        $text = (string)preg_replace('/\*\*([^\*]+)\*\*/u', '<strong>$1</strong>', $text);
        $text = (string)preg_replace('/\*([^\*]+)\*/u', '<em>$1</em>', $text);
        $text = (string)preg_replace('/~~([^~]+)~~/u', '<del>$1</del>', $text);
        $text = (string)preg_replace('/(^|\s)@([a-zA-Z0-9_-]+)/u', '$1<span class="mention-tag font-semibold text-brand-600 bg-brand-50 px-1.5 py-0.5 rounded">@$2</span>', $text);
        $text = (string)preg_replace('/^### (.*$)/m', '<h3 class="text-lg font-bold my-2">$1</h3>', $text);
        $text = (string)preg_replace('/^## (.*$)/m', '<h2 class="text-xl font-bold my-2">$1</h2>', $text);
        $text = (string)preg_replace('/^# (.*$)/m', '<h1 class="text-2xl font-black my-3">$1</h1>', $text);
        $text = (string)preg_replace('/^> (.*$)/m', '<blockquote class="border-l-4 border-brand-600 pl-3 py-1 my-2 text-slate-600 bg-slate-50 italic">$1</blockquote>', $text);

        return XssFilter::cleanHtml(nl2br($text));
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
