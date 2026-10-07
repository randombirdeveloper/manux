<?php

declare(strict_types=1);

namespace App\Modules\Migration\Application\Service;

use App\Modules\Migration\Domain\Contract\MigrationIdMapRepositoryInterface;

final class LegacyRedirectResolver
{
    public function __construct(
        private readonly MigrationIdMapRepositoryInterface $idMapper
    ) {
    }

    public function resolveRedirect(string $uri, string $runUuid, string $platform): ?string
    {
        $parts = parse_url($uri);
        $path = $parts['path'] ?? '';
        $query = [];
        if (isset($parts['query'])) {
            parse_str($parts['query'], $query);
        }

        return match ($platform) {
            'mybb', 'mybb_18' => $this->resolveMyBb($path, $query, $runUuid),
            'xenforo', 'xenforo_v2', 'xenforo_v1' => $this->resolveXenForo($path, $query, $runUuid),
            'vbulletin', 'vbulletin34', 'vbulletin3', 'vbulletin4' => $this->resolveVBulletin34($path, $query, $runUuid),
            'vbulletin56', 'vbulletin5', 'vbulletin6' => $this->resolveVBulletin56($path, $query, $runUuid),
            default => null,
        };
    }

    private function resolveMyBb(string $path, array $query, string $runUuid): ?string
    {
        $base = basename($path);

        if ($base === 'showthread.php' && isset($query['tid'])) {
            $targetId = $this->idMapper->findTargetId($runUuid, 'thread', (string)$query['tid']);
            return $targetId !== null ? "/threads/{$targetId}" : null;
        }

        if ($base === 'forumdisplay.php' && isset($query['fid'])) {
            $targetId = $this->idMapper->findTargetId($runUuid, 'category', (string)$query['fid']);
            return $targetId !== null ? "/categories/{$targetId}" : null;
        }

        if ($base === 'member.php' && isset($query['uid'])) {
            $targetId = $this->idMapper->findTargetId($runUuid, 'user', (string)$query['uid']);
            return $targetId !== null ? "/users/{$targetId}" : null;
        }

        if ($base === 'attachment.php' && isset($query['aid'])) {
            $targetId = $this->idMapper->findTargetId($runUuid, 'attachment', (string)$query['aid']);
            return $targetId !== null ? "/api/v1/attachments/{$targetId}" : null;
        }

        return null;
    }

    private function resolveXenForo(string $path, array $query, string $runUuid): ?string
    {
        if (preg_match('#threads/(?:[\w\-]+\.)?(\d+)/?#i', $path, $matches)) {
            $targetId = $this->idMapper->findTargetId($runUuid, 'thread', $matches[1]);
            return $targetId !== null ? "/threads/{$targetId}" : null;
        }

        if (preg_match('#forums/(?:[\w\-]+\.)?(\d+)/?#i', $path, $matches)) {
            $targetId = $this->idMapper->findTargetId($runUuid, 'category', $matches[1]);
            return $targetId !== null ? "/categories/{$targetId}" : null;
        }

        if (preg_match('#members/(?:[\w\-]+\.)?(\d+)/?#i', $path, $matches)) {
            $targetId = $this->idMapper->findTargetId($runUuid, 'user', $matches[1]);
            return $targetId !== null ? "/users/{$targetId}" : null;
        }

        if (preg_match('#attachments/(?:[\w\-]+\.)?(\d+)/?#i', $path, $matches)) {
            $targetId = $this->idMapper->findTargetId($runUuid, 'attachment', $matches[1]);
            return $targetId !== null ? "/api/v1/attachments/{$targetId}" : null;
        }

        return null;
    }

    private function resolveVBulletin34(string $path, array $query, string $runUuid): ?string
    {
        $base = basename($path);

        if (($base === 'showthread.php' || $base === 'showpost.php') && isset($query['t'])) {
            $targetId = $this->idMapper->findTargetId($runUuid, 'thread', (string)$query['t']);
            return $targetId !== null ? "/threads/{$targetId}" : null;
        }

        if ($base === 'forumdisplay.php' && isset($query['f'])) {
            $targetId = $this->idMapper->findTargetId($runUuid, 'category', (string)$query['f']);
            return $targetId !== null ? "/categories/{$targetId}" : null;
        }

        if ($base === 'member.php' && isset($query['u'])) {
            $targetId = $this->idMapper->findTargetId($runUuid, 'user', (string)$query['u']);
            return $targetId !== null ? "/users/{$targetId}" : null;
        }

        return null;
    }

    private function resolveVBulletin56(string $path, array $query, string $runUuid): ?string
    {
        if (preg_match('#node/(\d+)#i', $path, $matches) || preg_match('#topic/(\d+)#i', $path, $matches)) {
            $targetId = $this->idMapper->findTargetId($runUuid, 'thread', $matches[1]);
            return $targetId !== null ? "/threads/{$targetId}" : null;
        }

        return null;
    }
}
