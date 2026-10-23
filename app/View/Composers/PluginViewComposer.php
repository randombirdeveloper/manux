<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Auth\RbacEngine;
use App\Core\Config;
use App\Core\Container;
use App\Core\Path;
use App\Domain\Enums\SocialPlatform;
use App\Domain\Enums\SystemCapability;
use App\Events\Hook;
use App\Plugins\BlogPlugin\BlogPermission;
use App\Plugins\BlogPlugin\Domain\Enums\BlogSearchScope;
use App\Plugins\BlogPlugin\Domain\Enums\BlogViewMode;
use App\Plugins\ForumOverviewPlugin\Enums\OverviewBlock;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaLibraryStatus;
use App\Plugins\MultiLanguageContentPlugin\Services\MultiLanguageContentService;
use App\View\Components\Forum\RichEditorComponent;
use App\View\Editor\MarkdownEditorFormatter;
use App\View\SafeHtml;
use App\View\Theme\StyleLoader;
use App\View\Theme\ThemeHookEngine;

final class PluginViewComposer
{
    public static function compose(string $key, array $data): array
    {
        return match ($key) {
            'plugin:BlogPlugin:author/editor', 'ns:blog::author/editor' => self::composeBlogEditor($data),
            'plugin:BlogPlugin:frontend/index', 'ns:blog::frontend/index' => self::composeBlogIndex($data),
            'plugin:BlogPlugin:frontend/show', 'ns:blog::frontend/show' => self::composeBlogShow($data),
            'plugin:ForumOverviewPlugin:admin/settings', 'ns:forum_overview::admin/settings' => self::composeForumOverviewSettings($data),
            'plugin:ForumOverviewPlugin:partials/block_header', 'ns:forum_overview::partials/block_header', 'ns:plugin.forum_overview::partials/block_header' => self::composeForumOverviewHeader($data),
            'plugin:ForumOverviewPlugin:public/tabs', 'ns:forum_overview::public/tabs', 'ns:plugin.forum_overview::public/tabs' => self::composeForumOverviewTabs($data),
            'plugin:MultiLanguageContentPlugin:admin/blog_tabs', 'ns:multilang::admin/blog_tabs' => self::composeMultiLangBlogTabs($data),
            'plugin:MultiLanguageContentPlugin:admin/category_tabs', 'ns:multilang::admin/category_tabs' => self::composeMultiLangCategoryTabs($data),
            'plugin:SocialMediaPlugin:admin/social/edit', 'ns:social::admin/social/edit' => self::composeSocialEdit($data),
            'plugin:HoneypotAuthPlugin:admin/login/honeypot', 'ns:honeypot::admin/login/honeypot' => self::composeHoneypot($data),
            'plugin:MediaLibraryPlugin:library/index', 'ns:media::library/index' => self::composeMediaLibraryIndex($data),
            default => $data,
        };
    }

    private static function composeBlogEditor(array $data): array
    {
        StyleLoader::getInstance()
            ->enqueue('blog_css')->enqueue('blog_editor_js')
            ->enqueue('rich_editor_css')->enqueue('rich_editor_js')
            ->enqueue('sweetalert2')->enqueue('sweetalert2_js');
        $revision = $data['revision'] ?? null;
        $data['blogMultiLangTabs'] = ThemeHookEngine::getInstance()->renderHook('blog_editor_content_tabs', ['revision' => $revision]);
        $data['richEditorHtml'] = (new RichEditorComponent())->render([
            'name' => 'content',
            'id' => 'blogContentEditor',
            'textarea_id' => 'article-content',
            'value' => $revision ? localized_value($revision->getContent()) : '',
            'placeholder' => (string)__('blog.editor.content_placeholder'),
            'min_height' => '420px',
            'preview_url' => route('api.v1.blog.preview'),
            'upload_url' => route('api.v1.blog.media.upload'),
            'upload_role' => 'inline',
            'allow_media' => true,
            'allow_embeds' => true,
            'allow_spoilers' => true,
            'allow_tables' => true,
            'allow_source_mode' => true,
            'show_preview' => true,
        ]);
        return $data;
    }

    private static function composeBlogIndex(array $data): array
    {
        StyleLoader::getInstance()->enqueue('blog_css')->enqueue('blog_slider_js')->enqueue('blog_view_js');
        $viewModeEnum = BlogViewMode::fromOrDefault($_COOKIE['blog_layout_mode'] ?? null);
        $data['viewModeEnum'] = $viewModeEnum;
        $data['layoutMode'] = $viewModeEnum->value;
        $userRoleId = (int)($_SESSION['role_id'] ?? ($_SESSION['user']['role_id'] ?? 0));
        $currentUserId = (int)(function_exists('current_user_id') ? (current_user_id() ?? 0) : 0);
        $isAdmin = function_exists('current_user_has_capability') && (
            current_user_has_capability(SystemCapability::ADMIN_ACCESS, $currentUserId)
            || current_user_has_capability(SystemCapability::ROOT, $currentUserId)
        );
        $container = Container::getInstance();
        $rbac = $container !== null && $container->has(RbacEngine::class) ? $container->get(RbacEngine::class) : null;
        $data['canCreateBlog'] = $isAdmin || ($rbac !== null && $userRoleId > 0 && $rbac->roleHasPermission($userRoleId, BlogPermission::CREATE));
        $data['createBlogUrl'] = route('blog.author.create');
        $scopeRaw = (string)($data['scope'] ?? 'general');
        $scopeEnum = BlogSearchScope::fromOrDefault($scopeRaw);
        $data['scopeCases'] = BlogSearchScope::cases();
        $data['activeScopeLabel'] = $scopeEnum->label();
        return $data;
    }

    private static function composeBlogShow(array $data): array
    {
        StyleLoader::getInstance()->enqueue('blog_css')->enqueue('blog_js');
        $post = $data['post'] ?? null;
        if (isset($data['renderedContent']) && $data['renderedContent'] instanceof SafeHtml) {
            $data['renderedContent'] = $data['renderedContent']->toHtml();
        } elseif (!isset($data['renderedContent']) || trim((string)$data['renderedContent']) === '') {
            if (is_object($post)) {
                if (isset($post->content_html) && $post->content_html instanceof SafeHtml) {
                    $renderedContent = $post->content_html->toHtml();
                } else {
                    $revision = $data['revision']
                        ?? (method_exists($post, 'getLiveRevision') ? $post->getLiveRevision() : null)
                        ?? (method_exists($post, 'getCurrentRevision') ? $post->getCurrentRevision() : null);
                    $rawContent = (string)(is_object($revision) && method_exists($revision, 'getContent')
                        ? $revision->getContent()
                        : (method_exists($post, 'getContent') ? $post->getContent() : ($post->content ?? '')));
                    $renderedContent = (new MarkdownEditorFormatter())->renderBlog($rawContent);
                }
                $data['renderedContent'] = $renderedContent;
            }
        }
        $commentToolbarHtml = '';
        if (class_exists(Hook::class)) {
            $commentToolbarHtml = (string)Hook::applyFilters('editor.toolbar.buttons', '', 'blog-comment-textarea');
        }
        $data['commentToolbarHtml'] = $commentToolbarHtml;
        return $data;
    }

    private static function composeForumOverviewSettings(array $data): array
    {
        $data['overviewBlocks'] = OverviewBlock::cases();
        return $data;
    }

    private static function composeForumOverviewHeader(array $data): array
    {
        $blockKey = (string)($data['blockKey'] ?? '');
        $blockEnum = OverviewBlock::tryFrom($blockKey);
        $data['blockEnum'] = $blockEnum;
        $data['iconClass'] = $blockEnum !== null ? $blockEnum->icon() : 'fa-list';
        $data['labelKey'] = $blockEnum !== null ? $blockEnum->labelKey() : 'plugins.forum_overview.blocks.' . $blockKey;
        return $data;
    }

    private static function composeForumOverviewTabs(array $data): array
    {
        $meta = [];
        foreach (OverviewBlock::cases() as $enum) {
            $meta[$enum->value] = [
                'icon' => $enum->icon(),
                'labelKey' => $enum->labelKey(),
            ];
        }
        $data['resolvedTabMeta'] = $meta;
        return $data;
    }

    private static function composeMultiLangBlogTabs(array $data): array
    {
        $service = new MultiLanguageContentService();
        $languages = $service->getSupportedLanguages();
        $revision = $data['revision'] ?? null;
        $rawTitle = is_object($revision) ? (method_exists($revision, 'getRawTitle') ? $revision->getRawTitle() : (method_exists($revision, 'getTitle') ? $revision->getTitle() : '')) : '';
        $rawContent = is_object($revision) ? (method_exists($revision, 'getRawContent') ? $revision->getRawContent() : (method_exists($revision, 'getContent') ? $revision->getContent() : '')) : '';
        $rawExcerpt = is_object($revision) ? (method_exists($revision, 'getRawExcerpt') ? $revision->getRawExcerpt() : (method_exists($revision, 'getExcerpt') ? ($revision->getExcerpt() ?? '') : '')) : '';
        $data['languages'] = $languages;
        $data['titles'] = $service->decodeTranslations((string)$rawTitle);
        $data['contents'] = $service->decodeTranslations((string)$rawContent);
        $data['excerpts'] = $service->decodeTranslations((string)$rawExcerpt);
        $data['defaultLocale'] = function_exists('current_locale') ? current_locale() : 'tr';
        return $data;
    }

    private static function composeMultiLangCategoryTabs(array $data): array
    {
        $service = new MultiLanguageContentService();
        $languages = $service->getSupportedLanguages();
        $category = $data['category'] ?? null;
        $isEdit = is_object($category);
        $rawName = $isEdit ? (string)($category->name ?? '') : '';
        $rawDesc = $isEdit ? (string)($category->description ?? '') : '';
        $data['languages'] = $languages;
        $data['names'] = $service->decodeTranslations($rawName);
        $data['descriptions'] = $service->decodeTranslations($rawDesc);
        $data['defaultLocale'] = function_exists('current_locale') ? current_locale() : 'tr';
        return $data;
    }

    private static function composeSocialEdit(array $data): array
    {
        $link = $data['link'] ?? [];
        $rawPlatform = is_array($link) ? ($link['platform'] ?? 'github') : (is_object($link) ? ($link->platform ?? 'github') : 'github');
        $currentPlatformKey = strtolower((string)$rawPlatform);
        $platform = $rawPlatform instanceof SocialPlatform
            ? $rawPlatform
            : (SocialPlatform::tryFrom($currentPlatformKey) ?? SocialPlatform::Website);
        $data['currentPlatformKey'] = $currentPlatformKey;
        $data['currentPlatform'] = $platform;
        return $data;
    }

    private static function composeHoneypot(array $data): array
    {
        StyleLoader::getInstance()->enqueue('admin_login');
        $headPartial = Path::themes('default/admin/partials/head.twig');
        if (!is_file($headPartial)) {
            $headPartial = Path::themes('default/admin/partials/head.php');
        }
        $data['headPartial'] = $headPartial;
        $data['siteName'] = (string)Config::get('app.name', 'Manux');
        return $data;
    }

    private static function composeMediaLibraryIndex(array $data): array
    {
        $labels = [];
        foreach (['watching', 'reading', 'completed', 'paused', 'dropped', 'plan_to_watch', 'plan_to_read'] as $st) {
            $labels[$st] = MediaLibraryStatus::tryFrom($st)?->label() ?? $st;
        }
        $data['statusLabels'] = $labels;
        return $data;
    }
}
