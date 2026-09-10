<?php

declare(strict_types=1);

$langLocale = (string)($currentLocale ?? ($_SESSION['locale'] ?? 'tr'));
$languagesList = function_exists('supported_languages') ? supported_languages($langLocale) : [];
?>
<div class="language-switcher language-selection-area" role="group" aria-label="<?= htmlspecialchars((string)__('theme.footer.language')) ?>">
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
            ?>
            <a href="<?= htmlspecialchars($langUrl) ?>" 
               class="lang-btn language-selection-btn <?= $isActive ? 'lang-btn--active language-selection-btn--active' : '' ?>" 
               title="<?= htmlspecialchars($langName) ?>"
               <?= $isActive ? 'aria-current="true"' : '' ?>>
                <?php if ($flagUrl !== ''): ?>
                    <img src="<?= htmlspecialchars($flagUrl) ?>" alt="" class="lang-btn__flag language-selection-btn__flag" width="16" height="12" />
                <?php endif; ?>
                <span><?= htmlspecialchars($langLabel) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</div>
