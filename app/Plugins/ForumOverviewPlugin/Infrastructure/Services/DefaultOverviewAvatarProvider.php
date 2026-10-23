<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\Infrastructure\Services;

use App\Plugins\ForumOverviewPlugin\Ports\OverviewAvatarProviderInterface;
use App\View\SlotRegistry;

final class DefaultOverviewAvatarProvider implements OverviewAvatarProviderInterface
{
    public function getAvatar(int $userId, string $username, string $size = 'sm', ?string $photoUrl = null): string
    {
        $displayName = trim($username) !== '' ? trim($username) : (string)(function_exists('__') ? __('threads.anonymous_author') : '?');
        $escapedUsername = htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8');
        $resolvedUrl = $photoUrl ?? $this->getAvatarUrl($userId, $displayName);
        if ($resolvedUrl !== null && $resolvedUrl !== '') {
            $resolvedUrl = \App\Core\UploadPathConfig::getAvatarUrl($resolvedUrl);
        }

        $sizeClasses = match ($size) {
            'xs' => 'overview-avatar--xs',
            'md' => 'overview-avatar--md',
            'lg' => 'overview-avatar--lg',
            default => 'overview-avatar--sm',
        };

        if ($resolvedUrl !== null && $resolvedUrl !== '') {
            if (SlotRegistry::hasSlot('user.avatar')) {
                $slotOutput = SlotRegistry::render('user.avatar', [
                    'avatar_url' => $resolvedUrl,
                    'username' => $displayName,
                    'user_id' => $userId,
                    'size' => $size,
                ]);
                if ($slotOutput !== '') {
                    return $slotOutput;
                }
            }

            $escapedUrl = htmlspecialchars($resolvedUrl, ENT_QUOTES, 'UTF-8');
            return "<img src='{$escapedUrl}' alt='{$escapedUsername}' title='{$escapedUsername}' data-tooltip='{$escapedUsername}' data-username='{$escapedUsername}' class='overview-avatar {$sizeClasses}' loading='lazy' data-no-data-saver>";
        }

        $paletteIndex = ($userId > 0 ? $userId : abs(crc32($displayName))) % 6;
        $paletteClass = 'overview-avatar--palette-' . ($paletteIndex + 1);

        $initials = htmlspecialchars($this->getInitials($displayName), ENT_QUOTES, 'UTF-8');
        return "<span class='overview-avatar {$sizeClasses} {$paletteClass}' title='{$escapedUsername}' data-tooltip='{$escapedUsername}' data-username='{$escapedUsername}' aria-hidden='true'>{$initials}</span>";
    }

    public function getAvatarUrl(int $userId, string $username): ?string
    {
        return null;
    }

    private function getInitials(string $username): string
    {
        $clean = trim((string)preg_replace('/[^\p{L}\p{N}]+/u', ' ', $username));
        if ($clean === '') {
            return '?';
        }

        $parts = preg_split('/\s+/u', $clean, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($parts) > 1) {
            $raw = mb_substr($parts[0], 0, 1, 'UTF-8') . mb_substr($parts[count($parts) - 1], 0, 1, 'UTF-8');
        } else {
            $raw = mb_substr($parts[0] ?? $clean, 0, 2, 'UTF-8');
        }

        return mb_strtoupper(strtr($raw, ['i' => 'İ', 'ı' => 'I']), 'UTF-8');
    }
}
