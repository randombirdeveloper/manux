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
        $homeUrl = ($p['home_url'] === '/' || $p['home_url'] === '') ? (function_exists('route') ? route('forum.index') : url('/')) : url($p['home_url']);

        $homeText = __('components.navbar.home');
        $threadsText = __('components.navbar.threads');
        $loginText = __('components.navbar.login');
        $registerText = __('components.navbar.register');

        $urlHome = function_exists('route') ? route('forum.index') : site_url('/');
        $urlThreads = function_exists('route') ? route('threads.index') : site_url('/threads');
        $urlLogin = function_exists('route') ? route('login') : site_url('/login');
        $urlRegister = function_exists('route') ? route('register') : site_url('/register');

        return "<nav class='flex justify-between items-center px-6 py-4 mb-6 bg-dark-surface/60 backdrop-blur-md border border-white/10 rounded-2xl shadow-xl'>
            <a href='{$homeUrl}' class='text-xl font-extrabold text-white hover:text-brand-500 transition-colors tracking-tight'>{$brand}</a>
            <div class='flex gap-3 items-center'>
                <a href='{$urlHome}' class='px-3.5 py-1.5 rounded-xl text-xs font-semibold text-dark-muted hover:text-white bg-white/5 hover:bg-white/10 transition-all'>{$homeText}</a>
                <a href='{$urlThreads}' class='px-3.5 py-1.5 rounded-xl text-xs font-semibold text-dark-muted hover:text-white bg-white/5 hover:bg-white/10 transition-all'>{$threadsText}</a>
                <a href='{$urlLogin}' class='px-3.5 py-1.5 rounded-xl text-xs font-semibold text-dark-muted hover:text-white bg-white/5 hover:bg-white/10 transition-all'>{$loginText}</a>
                <a href='{$urlRegister}' class='px-3.5 py-1.5 rounded-xl text-xs font-semibold text-white bg-brand-600 hover:bg-brand-500 shadow-md shadow-brand-600/20 transition-all'>{$registerText}</a>
            </div>
        </nav>";
    }
}
