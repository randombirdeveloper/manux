<?php

declare(strict_types=1);

$langLocale = (string)($currentLocale ?? (function_exists('current_locale') ? current_locale() : ($_SESSION['locale'] ?? 'tr')));
$routeName = $currentRouteName ?? ($activeRoute ?? ($current_route_name ?? ($currentRoute ?? (\App\View\TemplateEngine::getShared('currentRouteName') ?? null))));
$routeParams = (array)($currentRouteParams ?? ($routeParams ?? (\App\View\TemplateEngine::getShared('currentRouteParams') ?? [])));
if (empty($routeParams['slug'])) {
    if (isset($selectedCat)) {
        $routeParams['slug'] = is_object($selectedCat) ? ($selectedCat->slug ?? '') : ($selectedCat['slug'] ?? '');
    } elseif (isset($category)) {
        $routeParams['slug'] = is_object($category) ? ($category->slug ?? '') : ($category['slug'] ?? '');
    } elseif (isset($thread)) {
        $routeParams['slug'] = is_object($thread) ? ($thread->slug ?? '') : ($thread['slug'] ?? '');
    }
}
if (empty($routeParams['id'])) {
    if (isset($selectedCat)) {
        $routeParams['id'] = (string)(is_object($selectedCat) ? ($selectedCat->id ?? '') : ($selectedCat['id'] ?? ''));
    } elseif (isset($category)) {
        $routeParams['id'] = (string)(is_object($category) ? ($category->id ?? '') : ($category['id'] ?? ''));
    } elseif (isset($thread)) {
        $routeParams['id'] = (string)(is_object($thread) ? ($thread->id ?? '') : ($thread['id'] ?? ''));
    }
}
$languagesList = function_exists('supported_languages') ? supported_languages($langLocale, $routeName, $routeParams) : [];
?>
<div class="language-switcher language-selection-area" role="group" aria-label="<?= sanitize((string)__('theme.footer.language')) ?>">
    <span class="language-selection-area__icon" aria-hidden="true">
        <i class="fa-solid fa-globe"></i>
    </span>
    <span class="language-selection-area__divider" aria-hidden="true"></span>
    <div class="language-selection-area__options">
        <?php foreach ($languagesList as $lang): ?>
            <?php
            $isActive = !empty($lang['is_active']);
            $flagUrl = (string)($lang['flag'] ?? '');
            $langLabel = (string)($lang['label'] ?? strtoupper((string)($lang['code'] ?? '')));
            $langName = (string)($lang['name'] ?? $langLabel);
            $langUrl = (string)($lang['url'] ?? '?lang=' . ($lang['code'] ?? 'tr'));
            if (str_contains($langUrl, '{') || str_contains($langUrl, '%7B') || str_contains($langUrl, '}')) {
                $langUrl = '?lang=' . rawurlencode((string)($lang['code'] ?? 'tr'));
            }
            ?>
            <a href="<?= sanitize($langUrl) ?>"
               class="lang-btn language-selection-btn <?= $isActive ? 'lang-btn--active language-selection-btn--active' : '' ?>"
               title="<?= sanitize($langName) ?>"
               hx-boost="false"
               data-full-navigation="true"
               <?= $isActive ? 'aria-current="true"' : '' ?>>
                <?php if ($flagUrl !== ''): ?>
                    <img src="<?= sanitize($flagUrl) ?>" alt="" class="lang-btn__flag language-selection-btn__flag" width="16" height="12" />
                <?php endif; ?>
                <span><?= sanitize($langLabel) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</div>
