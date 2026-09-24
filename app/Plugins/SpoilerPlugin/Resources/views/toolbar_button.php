<?php

declare(strict_types=1);

$btnTitle = sanitize((string)__('plugins.spoiler.btn_title'));
$spoilerConfig = [
    'modalTitle' => (string)__('plugins.spoiler.modal_title'),
    'typeCollapse' => (string)__('plugins.spoiler.type_collapse'),
    'typeBlur' => (string)__('plugins.spoiler.type_blur'),
    'typeCollapseDesc' => (string)__('plugins.spoiler.type_collapse_desc'),
    'typeBlurDesc' => (string)__('plugins.spoiler.type_blur_desc'),
    'titlePlaceholder' => (string)__('plugins.spoiler.spoiler_title_placeholder'),
    'insertBtn' => (string)__('plugins.spoiler.insert_btn'),
    'cancelBtn' => (string)__('plugins.spoiler.cancel_btn'),
    'defaultText' => (string)__('plugins.spoiler.default_title'),
];
?>
<button type="button" id="btnInsertSpoiler" class="wysiwyg-btn" title="<?= $btnTitle ?>" aria-label="<?= $btnTitle ?>">
    <i class="fa-solid fa-eye-slash"></i>
</button>
<?= '<script>window._spoilerI18n = ' . json_encode($spoilerConfig, JSON_UNESCAPED_UNICODE) . ';</script>' ?>
<?= '<link rel="stylesheet" href="/plugins/spoiler/spoiler.css">' ?>
<?= '<script src="/plugins/spoiler/spoiler.js" defer></script>' ?>
