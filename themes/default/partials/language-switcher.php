<?php

declare(strict_types=1);

$langLocale = (string)($currentLocale ?? ($_SESSION['locale'] ?? 'tr'));
$languagesList = function_exists('supported_languages') ? supported_languages($langLocale) : [];
?>
<div class="language-switcher flex items-center gap-1.5 flex-wrap" aria-label="<?= htmlspecialchars((string)__('theme.footer.language')) ?>">
    <?php foreach ($languagesList as $lang): ?>
        <?php
        $isActive = !empty($lang['is_active']);
        $flagUrl = (string)($lang['flag'] ?? '');
        $langLabel = (string)($lang['label'] ?? strtoupper((string)($lang['code'] ?? '')));
        $langName = (string)($lang['name'] ?? $langLabel);
        $langUrl = (string)($lang['url'] ?? '?lang=' . ($lang['code'] ?? 'tr'));
        $btnClass = $isActive
            ? 'bg-brand-600/20 text-brand-300 border-brand-500/40 shadow-sm font-semibold'
            : 'bg-dark-surface/80 text-dark-muted hover:text-white hover:bg-white/5 border-white/10';
        ?>
        <a href="<?= htmlspecialchars($langUrl) ?>" 
           class="inline-flex items-center gap-2 px-2.5 py-1.5 rounded-lg border text-xs transition-all duration-150 no-underline <?= $btnClass ?>" 
           title="<?= htmlspecialchars($langName) ?>">
            <?php if ($flagUrl !== ''): ?>
                <img src="<?= htmlspecialchars($flagUrl) ?>" alt="<?= htmlspecialchars($langLabel) ?>" class="w-4 h-3 rounded-sm object-cover shrink-0 shadow-xs" width="16" height="12" />
            <?php endif; ?>
            <span><?= htmlspecialchars($langLabel) ?></span>
        </a>
    <?php endforeach; ?>
</div>
