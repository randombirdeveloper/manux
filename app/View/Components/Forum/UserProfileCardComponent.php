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

        return "<div class='card text-center p-6 mb-4 card--glass'>
            <div class='avatar avatar--xl mx-auto mb-3 bg-surface-hover flex items--center justify--center text-2xl text-bold text-primary'>
                " . strtoupper(substr($username, 0, 1)) . "
            </div>
            <h3 class='text-xl mb-1'>{$username}</h3>
            <span class='badge badge--primary mb-2'>{$role}</span>
            <div class='text-sm text-muted mt-2'>
                <span>{$reputationLabel} <strong>{$reputation}</strong></span>
            </div>
        </div>";
    }
}

