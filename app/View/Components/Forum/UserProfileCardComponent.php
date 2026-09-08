<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\View\Components\AbstractComponent;

class UserProfileCardComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'user-profile';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'user';
    }

    public function getDefaultProps(): array
    {
        return [
            'username' => __('admin.common.user'),
            'reputation' => 0,
            'role' => __('admin.modules.roles.member'),
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'username' => 'text',
            'reputation' => 'number',
            'role' => 'text',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $username = $this->sanitize($p['username']);
        $reputation = (int)$p['reputation'];
        $role = $this->sanitize($p['role']);
        $reputationLabel = __('messages.reputation');

        $initial = mb_strtoupper(mb_substr($username !== '' ? $username : 'U', 0, 1, 'UTF-8'), 'UTF-8');

        return "<div class='bg-dark-surface/60 backdrop-blur-md border border-white/10 rounded-2xl text-center p-6 mb-6 shadow-xl'>
            <div class='w-16 h-16 rounded-2xl mx-auto mb-3.5 bg-brand-600/10 border border-brand-500/20 flex items-center justify-center text-2xl font-bold text-brand-500 shadow-inner'>
                {$initial}
            </div>
            <h3 class='text-lg font-bold text-white mb-1.5'>{$username}</h3>
            <span class='inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-brand-600/10 text-brand-500 border border-brand-500/20 mb-3'>{$role}</span>
            <div class='text-xs text-dark-muted mt-2 pt-3 border-t border-white/5'>
                <span>{$reputationLabel}: <strong class='text-white font-semibold'>{$reputation}</strong></span>
            </div>
        </div>";
    }
}

