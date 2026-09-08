<?php

declare(strict_types=1);

namespace App\Plugins\ProfileDecorationPlugin\Components;

use App\View\Components\AbstractComponent;

class ProfileBannerComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'profile_banner';
    }

    public function getCategory(): string
    {
        return 'profile';
    }

    public function getIcon(): string
    {
        return 'fa-image';
    }

    public function getDefaultProps(): array
    {
        return ['banner_url' => '', 'username' => ''];
    }

    public function getEditableProps(): array
    {
        return [];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $bannerUrl = htmlspecialchars((string)($props['banner_url'] ?? ''), ENT_QUOTES, 'UTF-8');
        $username = htmlspecialchars((string)($props['username'] ?? ''), ENT_QUOTES, 'UTF-8');

        if ($bannerUrl === '') {
            return "<div class='profile-banner-header h-40 md:h-52 w-full rounded-2xl bg-gradient-to-r from-brand-600/30 via-purple-600/20 to-dark-surface border border-dark-border relative overflow-hidden'>
                <div class='absolute inset-0 bg-gradient-to-t from-dark-bg/80 via-transparent to-transparent'></div>
            </div>";
        }

        return "<div class='profile-banner-header h-40 md:h-52 w-full rounded-2xl border border-dark-border relative overflow-hidden bg-dark-surface'>
            <img src='{$bannerUrl}' alt='{$username}' class='w-full h-full object-cover absolute inset-0' loading='lazy' />
            <div class='absolute inset-0 bg-gradient-to-t from-dark-bg/90 via-dark-bg/30 to-transparent'></div>
        </div>";
    }
}
