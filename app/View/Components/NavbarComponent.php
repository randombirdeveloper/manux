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

        $brand = $this->sanitize($p['brand']);
        $homeUrl = url($p['home_url']);

        $homeText = __('components.navbar.home');
        $threadsText = __('components.navbar.threads');
        $loginText = __('components.navbar.login');
        $registerText = __('components.navbar.register');

        $urlHome = function_exists('route') ? route('forum.index') : site_url('/');
        $urlThreads = function_exists('route') ? route('forum.index') : site_url('/threads');
        $urlLogin = function_exists('route') ? route('login') : site_url('/login');
        $urlRegister = function_exists('route') ? route('register') : site_url('/register');

        return "<nav class='navbar flex justify--between items--center p-4 mb-6 card--glass'>
            <a href='{$homeUrl}' class='text-xl text-primary text-bold'>{$brand}</a>
            <div class='flex gap--md items--center'>
                <a href='{$urlHome}' class='btn btn--ghost btn--sm'>{$homeText}</a>
                <a href='{$urlThreads}' class='btn btn--ghost btn--sm'>{$threadsText}</a>
                <a href='{$urlLogin}' class='btn btn--ghost btn--sm'>{$loginText}</a>
                <a href='{$urlRegister}' class='btn btn--primary btn--sm'>{$registerText}</a>
            </div>
        </nav>";
    }
}
