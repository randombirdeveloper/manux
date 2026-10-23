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
        $username = (string)$p['username'];

        return $this->renderView('theme.default.block.forum.user_profile_card', [
            'username' => $username,
            'initial' => mb_strtoupper(mb_substr($username !== '' ? $username : 'U', 0, 1, 'UTF-8'), 'UTF-8'),
            'reputation' => (int)$p['reputation'],
            'role' => (string)$p['role'],
            'reputation_label' => (string)__('messages.reputation'),
        ]);
    }
}
