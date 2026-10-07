<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Components;

use App\View\Components\AbstractComponent;

final class BlogUserDropdownComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'blog_user_dropdown';
    }

    public function getCategory(): string
    {
        return 'blog';
    }

    public function getIcon(): string
    {
        return 'newspaper';
    }

    public function getDefaultProps(): array
    {
        return [
            'is_admin' => false,
            'locale' => 'tr',
            'mobile' => false,
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'is_admin' => 'boolean',
            'locale' => 'string',
            'mobile' => 'boolean',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $merged = $this->mergeProps($props);
        $isAdmin = (bool)($merged['is_admin'] ?? false);
        $userRoleId = (int)($_SESSION['role_id'] ?? ($_SESSION['user']['role_id'] ?? 0));

        $rbac = function_exists('app') && app()->has(\App\Auth\RbacEngine::class) ? app(\App\Auth\RbacEngine::class) : null;
        $canCreateBlog = $isAdmin || ($rbac !== null && $userRoleId > 0 && $rbac->roleHasPermission($userRoleId, \App\Plugins\BlogPlugin\BlogPermission::CREATE));
        $canEditOwnBlog = $isAdmin || ($rbac !== null && $userRoleId > 0 && $rbac->roleHasPermission($userRoleId, \App\Plugins\BlogPlugin\BlogPermission::EDIT));

        if (!$canCreateBlog && !$canEditOwnBlog) {
            return '';
        }

        $isMobile = !empty($merged['mobile']);
        $linkClass = $isMobile ? 'mobile-nav-link' : 'dropdown-item';
        $currentLocale = (string)($merged['locale'] ?? (function_exists('current_locale') ? current_locale() : 'tr'));

        $html = '';
        if ($canCreateBlog || $canEditOwnBlog) {
            $myPostsUrl = function_exists('route') ? route('blog.author.my_posts', [], $currentLocale) : '/blog/author/my-posts';
            $label = (string)__('theme.header.my_articles');
            $html .= '<a href="' . $this->sanitize($myPostsUrl) . '" class="' . $linkClass . '" hx-boost="false">'
                . '<i class="fa-solid fa-file-lines text-xs"></i>'
                . '<span>' . $this->sanitize($label) . '</span>'
                . '</a>';
        }

        if ($canCreateBlog) {
            $createUrl = function_exists('route') ? route('blog.author.create', [], $currentLocale) : '/blog/author/create';
            $label = (string)__('theme.header.write_blog');
            $html .= '<a href="' . $this->sanitize($createUrl) . '" class="' . $linkClass . '" hx-boost="false">'
                . '<i class="fa-solid fa-pen-nib text-xs"></i>'
                . '<span>' . $this->sanitize($label) . '</span>'
                . '</a>';
        }

        return $html;
    }
}
