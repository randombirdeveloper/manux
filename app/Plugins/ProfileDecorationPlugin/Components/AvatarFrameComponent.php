<?php

declare(strict_types=1);

namespace App\Plugins\ProfileDecorationPlugin\Components;

use App\Plugins\ProfileDecorationPlugin\Entities\AvatarFrame;
use App\Plugins\ProfileDecorationPlugin\Services\DecorationService;
use App\View\Components\AbstractComponent;

class AvatarFrameComponent extends AbstractComponent
{
    private DecorationService $service;

    public function __construct(?DecorationService $service = null)
    {
        $this->service = $service ?? new DecorationService();
    }

    public function getName(): string
    {
        return 'avatar_frame';
    }

    public function getCategory(): string
    {
        return 'user';
    }

    public function getIcon(): string
    {
        return 'fa-circle-user';
    }

    public function getDefaultProps(): array
    {
        return ['frame_id' => 0, 'avatar_url' => '', 'size' => 'md'];
    }

    public function getEditableProps(): array
    {
        return [];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $frameId = (int)($props['frame_id'] ?? 0);
        $rawAvatarUrl = (string)($props['avatar_url'] ?? '');
        $normalizedAvatarUrl = $rawAvatarUrl !== '' ? \App\Core\UploadPathConfig::getAvatarUrl($rawAvatarUrl) : '';
        $avatarUrl = htmlspecialchars($normalizedAvatarUrl, ENT_QUOTES, 'UTF-8');
        $size = (string)($props['size'] ?? 'md');

        $sizeClasses = match ($size) {
            'sm' => 'w-8 h-8',
            'lg' => 'w-20 h-20',
            'xl' => 'w-28 h-28',
            default => 'w-12 h-12',
        };

        if ($frameId <= 0) {
            return "<div class='relative inline-block {$sizeClasses} rounded-full overflow-hidden border border-white/10'>
                <img src='{$avatarUrl}' alt='Avatar' class='w-full h-full object-cover' loading='lazy' data-no-data-saver>
            </div>";
        }

        $frame = $this->service->getFrame($frameId);
        if (!$frame instanceof AvatarFrame) {
            return "<div class='relative inline-block {$sizeClasses} rounded-full overflow-hidden border border-white/10'>
                <img src='{$avatarUrl}' alt='Avatar' class='w-full h-full object-cover' loading='lazy' data-no-data-saver>
            </div>";
        }

        $frameImg = htmlspecialchars($frame->asset_path, ENT_QUOTES, 'UTF-8');
        $cssClass = htmlspecialchars((string)$frame->css_class, ENT_QUOTES, 'UTF-8');

        return "<div class='relative inline-flex items-center justify-center {$sizeClasses} {$cssClass}'>
            <img src='{$avatarUrl}' alt='Avatar' class='w-[82%] h-[82%] rounded-full object-cover' loading='lazy' data-no-data-saver>
            <img src='{$frameImg}' alt='Frame' class='absolute inset-0 w-full h-full pointer-events-none z-10' loading='lazy' data-no-data-saver>
        </div>";
    }
}
