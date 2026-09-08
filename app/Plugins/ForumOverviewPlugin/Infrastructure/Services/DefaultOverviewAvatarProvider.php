<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\Infrastructure\Services;

use App\Plugins\ForumOverviewPlugin\Ports\OverviewAvatarProviderInterface;
use App\View\SlotRegistry;

final class DefaultOverviewAvatarProvider implements OverviewAvatarProviderInterface
{
    private const PALETTE = [
        ['#3b82f6', '#1d4ed8'],
        ['#8b5cf6', '#6d28d9'],
        ['#ec4899', '#be185d'],
        ['#10b981', '#047857'],
        ['#f59e0b', '#b45309'],
        ['#06b6d4', '#0e7490'],
        ['#6366f1', '#4338ca'],
        ['#14b8a6', '#0f766e'],
    ];

    public function getAvatar(int $userId, string $username, string $size = 'sm', ?string $photoUrl = null): string
    {
        $escapedUsername = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
        $resolvedUrl = $photoUrl ?? $this->getAvatarUrl($userId, $username);

        $sizeClasses = match ($size) {
            'xs' => 'w-6 h-6 text-[10px]',
            'md' => 'w-10 h-10 text-sm',
            'lg' => 'w-12 h-12 text-base',
            default => 'w-8 h-8 text-xs',
        };

        if ($resolvedUrl !== null && $resolvedUrl !== '') {
            if (SlotRegistry::hasSlot('user.avatar')) {
                $slotOutput = SlotRegistry::render('user.avatar', [
                    'avatar_url' => $resolvedUrl,
                    'username' => $username,
                    'user_id' => $userId,
                    'size' => $size,
                ]);
                if ($slotOutput !== '') {
                    return $slotOutput;
                }
            }

            return "<img src='{$resolvedUrl}' alt='{$escapedUsername}' class='{$sizeClasses} rounded-full object-cover border border-white/10 shrink-0' loading='lazy'>";
        }

        $initials = $this->getInitials($username);
        $pairIndex = abs(crc32($username)) % count(self::PALETTE);
        [$fromColor, $toColor] = self::PALETTE[$pairIndex];

        $gradientClass = "avatar-linear-gradient avatar-gradient-{$pairIndex} " . match ($pairIndex) {
            0 => 'bg-gradient-to-br from-blue-500 to-blue-700',
            1 => 'bg-gradient-to-br from-purple-500 to-purple-700',
            2 => 'bg-gradient-to-br from-pink-500 to-pink-700',
            3 => 'bg-gradient-to-br from-emerald-500 to-emerald-700',
            4 => 'bg-gradient-to-br from-amber-500 to-amber-700',
            5 => 'bg-gradient-to-br from-cyan-500 to-cyan-700',
            6 => 'bg-gradient-to-br from-indigo-500 to-indigo-700',
            default => 'bg-gradient-to-br from-teal-500 to-teal-700',
        };

        return "<span class='{$sizeClasses} rounded-full flex items-center justify-center font-bold text-white shrink-0 shadow-sm border border-white/10 {$gradientClass}' data-avatar-gradient='linear-gradient(135deg, {$fromColor}, {$toColor})' title='{$escapedUsername}'>{$initials}</span>";
    }

    public function getAvatarUrl(int $userId, string $username): ?string
    {
        return null;
    }

    private function getInitials(string $username): string
    {
        $clean = trim((string)preg_replace('/[^a-zA-Z0-9]/', '', $username));
        if ($clean === '') {
            return '?';
        }

        return mb_strtoupper(mb_substr($clean, 0, 2, 'UTF-8'), 'UTF-8');
    }
}
