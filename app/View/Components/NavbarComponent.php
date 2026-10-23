<?php

declare(strict_types=1);

namespace App\View\Components;

class NavbarComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'navbar';
    }

    public function getCategory(): string
    {
        return 'navigation';
    }

    public function getIcon(): string
    {
        return 'menu';
    }

    public function getDefaultProps(): array
    {
        return [
            'brand' => __('components.navbar.brand'),
            'home_url' => '/',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'brand' => 'text',
            'home_url' => 'text',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $brand = $this->sanitize((string)$p['brand']);
        $homeUrl = ($p['home_url'] === '/' || $p['home_url'] === '') ? (route('forum.index')) : url((string)$p['home_url']);

        return $this->renderView('theme.default.block.core.navbar', [
            'brand' => $brand,
            'homeUrl' => $homeUrl,
            'homeText' => __('components.navbar.home'),
            'threadsText' => __('components.navbar.threads'),
            'loginText' => __('components.navbar.login'),
            'registerText' => __('components.navbar.register'),
            'urlHome' => route('forum.index'),
            'urlThreads' => route('threads.index'),
            'urlLogin' => route('login'),
            'urlRegister' => route('register'),
        ]);
    }
}
