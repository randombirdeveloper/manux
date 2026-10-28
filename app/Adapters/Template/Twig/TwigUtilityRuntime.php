<?php

declare(strict_types=1);

namespace App\Adapters\Template\Twig;

use App\Core\Config;
use App\Core\UploadPathConfig;
use App\Domain\Enums\AvatarPreset;
use App\Domain\Enums\BannerSplashPreset;
use App\Form\FormBuilder;
use App\Navigation\Breadcrumb;
use App\Navigation\MybbHeaderBuilder;
use App\Navigation\SidebarBuilder;
use App\Services\ProfileGradientPresets;
use App\Services\TextPresenter;
use App\Services\UserSlugService;
use App\View\AvatarIdentityResolver;
use App\View\Components\Forum\RichEditorComponent;
use App\View\TemplateEngine;
use App\View\Theme\StyleLoader;
use App\View\UI\BadgeBuilder;

final class TwigUtilityRuntime
{
    public function styleLoader(): StyleLoader
    {
        return StyleLoader::getInstance();
    }
    public function enqueueStyle(string $handle): string
    {
        StyleLoader::getInstance()->enqueue($handle);
        return '';
    }
    public function enqueueScript(string $handle): string
    {
        StyleLoader::getInstance()->enqueue($handle);
        return '';
    }
    public function loadDefaultStyles(?string $scope = null): string
    {
        StyleLoader::getInstance()->loadDefaults($scope);
        return '';
    }
    public function renderStyles(): string
    {
        return StyleLoader::getInstance()->renderStyles();
    }
    public function renderScripts(bool $footer = true): string
    {
        return StyleLoader::getInstance()->renderScripts($footer);
    }
    public function renderNavigationManifest(): string
    {
        return StyleLoader::getInstance()->renderNavigationManifest();
    }
    public function sanitize(mixed $value, string $context = 'text'): string
    {
        return function_exists('sanitize') ? sanitize($value, $context) : htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
    public function jsonDecode(mixed $json, bool $assoc = true): mixed
    {
        if (!is_string($json) || trim($json) === '') {
            return $assoc ? [] : null;
        }
        return json_decode($json, $assoc);
    }
    public function md5Hash(mixed $value): string
    {
        return md5((string)$value);
    }
    public function ceilVal(int|float|string $value): int
    {
        return (int)ceil((float)$value);
    }
    public function floorVal(int|float|string $value): int
    {
        return (int)floor((float)$value);
    }
    public function strtotimeVal(mixed $datetime): int
    {
        if (is_numeric($datetime)) {
            return (int)$datetime;
        }
        if (!is_string($datetime) || trim($datetime) === '') {
            return 0;
        }
        $ts = strtotime($datetime);
        return $ts === false ? 0 : $ts;
    }
    public function timeVal(): int
    {
        return time();
    }
    public function dateVal(string $format = 'Y-m-d H:i:s', ?int $timestamp = null): string
    {
        return date($format, $timestamp ?? time());
    }
    public function httpBuildQuery(array $data): string
    {
        return http_build_query($data);
    }
    public function strStartsWith(mixed $haystack, mixed $needle): bool
    {
        return str_starts_with((string)$haystack, (string)$needle);
    }
    public function strEndsWith(mixed $haystack, mixed $needle): bool
    {
        return str_ends_with((string)$haystack, (string)$needle);
    }
    public function strContains(mixed $haystack, mixed $needle): bool
    {
        return str_contains((string)$haystack, (string)$needle);
    }
    public function inArrayVal(mixed $needle, mixed $haystack, bool $strict = false): bool
    {
        return is_array($haystack) && in_array($needle, $haystack, $strict);
    }
    public function isArrayVal(mixed $value): bool
    {
        return is_array($value);
    }
    public function isStringVal(mixed $value): bool
    {
        return is_string($value);
    }
    public function isNumericVal(mixed $value): bool
    {
        return is_numeric($value);
    }
    public function isObjectVal(mixed $value): bool
    {
        return is_object($value);
    }
    public function pregMatch(string $pattern, mixed $subject): bool
    {
        return preg_match($pattern, (string)$subject) === 1;
    }
    public function pregReplace(string $pattern, string $replacement, mixed $subject): string
    {
        return (string)preg_replace($pattern, $replacement, (string)$subject);
    }
    public function configGet(?string $key = null, mixed $default = null): mixed
    {
        return function_exists('config') ? config($key, $default) : Config::get((string)$key, $default);
    }
    public function sharedGet(?string $key = null, mixed $default = null): mixed
    {
        return TemplateEngine::getShared($key, $default);
    }
    public function sessionGet(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }
    public function requestGet(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }
    public function cookieGet(string $key, mixed $default = null): mixed
    {
        return $_COOKIE[$key] ?? $default;
    }
    public function serverGet(string $key, mixed $default = null): mixed
    {
        $allowed = ['REQUEST_URI', 'REQUEST_METHOD', 'HTTP_HOST', 'HTTP_REFERER', 'HTTP_HX_REQUEST', 'HTTP_HX_BOOSTED', 'HTTP_HX_TARGET', 'HTTPS', 'QUERY_STRING'];
        return in_array(strtoupper($key), $allowed, true) ? ($_SERVER[$key] ?? $default) : $default;
    }
    public function avatarUrl(?string $filename): string
    {
        return UploadPathConfig::getAvatarUrl($filename);
    }
    public function coverUrl(?string $filename): ?string
    {
        return UploadPathConfig::getCoverUrl($filename);
    }
    public function footerUrl(?string $filename): ?string
    {
        return UploadPathConfig::getFooterUrl($filename);
    }
    public function userSlug(string $username, int $id): string
    {
        return UserSlugService::generate($username, $id);
    }
    public function avatarInitials(string $name): string
    {
        return AvatarIdentityResolver::resolveInitials($name);
    }
    public function avatarPaletteIndex(string $name, ?int $userId = null): int
    {
        return AvatarIdentityResolver::resolvePaletteIndex($name, $userId);
    }
    public function normalizeTitle(string $title, ?string $locale = null): string
    {
        return TextPresenter::normalizeTitle($title, $locale);
    }
    public function safeText(string $text, ?string $locale = null): string
    {
        return TextPresenter::safeText($text, $locale);
    }
    public function profileGradientPresets(): array
    {
        return ProfileGradientPresets::all();
    }
    public function profileGradientCss(string $key): string
    {
        return ProfileGradientPresets::getCss($key);
    }
    public function avatarPresetsByGender(string $gender): array
    {
        return AvatarPreset::byGender($gender);
    }
    public function avatarPresetsAll(): array
    {
        return AvatarPreset::allPresets();
    }
    public function bannerSplashPresets(): array
    {
        return BannerSplashPreset::allPresets();
    }
    public function badgeMake(string $label, string $variant = 'primary', ?string $icon = null, string $extraClass = '', array $attrs = []): string
    {
        return BadgeBuilder::make($label, $variant, $icon, $extraClass, $attrs);
    }
    public function breadcrumbRender(string $activeRoute = ''): string
    {
        return Breadcrumb::render($activeRoute);
    }
    public function formBuilder(string $action = '', string $method = 'POST', array $attributes = []): FormBuilder
    {
        return FormBuilder::create($action, $method, $attributes);
    }
    public function sidebarBuilder(string $activeRoute = ''): string
    {
        return SidebarBuilder::create($activeRoute)->render();
    }
    public function mybbHeaderBuilder(string $activeRoute = ''): string
    {
        return MybbHeaderBuilder::create($activeRoute)->render();
    }
    public function renderRichEditor(array $props = []): string
    {
        return (new RichEditorComponent())->render($props);
    }
}
