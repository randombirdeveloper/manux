<?php

declare(strict_types=1);

$targetInputId = $targetInputId ?? '';
$btnTitle = sanitize((string)__('anime_emotes.picker_btn_title'));
?>
<button type="button" class="btn btn--ghost btn--sm wysiwyg-btn inline-flex items-center justify-center text-pink-400 hover:text-pink-300 hover:bg-pink-500/10 transition-colors" data-anime-emotes-trigger="true" <?php if ($targetInputId !== ''): ?>data-target-input="<?= sanitize($targetInputId) ?>"<?php endif; ?> title="<?= $btnTitle ?>" aria-label="<?= $btnTitle ?>">
    <i class="fa-solid fa-wand-magic-sparkles text-xs"></i>
</button>
