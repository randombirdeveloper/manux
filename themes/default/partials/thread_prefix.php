<?php

declare(strict_types=1);

if (empty($prefix) && empty($prefixId) && empty($thread->prefix_id)) {
    return;
}

$pId = (int)($prefixId ?? ($prefix['id'] ?? ($thread->prefix_id ?? 0)));
if ($pId <= 0) {
    return;
}

$pName = (string)($prefixName ?? ($prefix['name'] ?? ($thread->prefix_name ?? '')));
$pBg = (string)($prefixBg ?? ($prefix['bg_color'] ?? ($thread->prefix_bg ?? '#eb1536')));
$pColor = (string)($prefixColor ?? ($prefix['text_color'] ?? ($thread->prefix_color ?? '#ffffff')));

$prefixKey = 'prefixes.' . $pId;
$translatedName = (string)__($prefixKey);
if ($translatedName === $prefixKey) {
    $translatedName = $pName !== '' ? $pName : (string)__('threads.prefix_label') . ' #' . $pId;
}
?>
<span class="prefix-badge prefix-badge--default" data-prefix-id="<?= $pId ?>" data-prefix-bg="<?= htmlspecialchars($pBg) ?>" data-prefix-color="<?= htmlspecialchars($pColor) ?>">
    <i class="fa-solid fa-tag text-[10px]"></i>
    <span><?= htmlspecialchars($translatedName) ?></span>
</span>
