<?php

declare(strict_types=1);
?>
<div class='rich-editor-toolbar flex items-center justify-between border-b border-slate-200 pb-2 mb-2'>
    <div class='flex items-center gap-1.5'>
        <button type='button' class='btn btn-xs btn-outline' data-editor-action='bold' title='<?= htmlspecialchars($labels['bold'] ?? '', ENT_QUOTES, 'UTF-8') ?>'><i class='fa-solid fa-bold'></i></button>
        <button type='button' class='btn btn-xs btn-outline' data-editor-action='italic' title='<?= htmlspecialchars($labels['italic'] ?? '', ENT_QUOTES, 'UTF-8') ?>'><i class='fa-solid fa-italic'></i></button>
        <button type='button' class='btn btn-xs btn-outline' data-editor-action='link' title='<?= htmlspecialchars($labels['link'] ?? '', ENT_QUOTES, 'UTF-8') ?>'><i class='fa-solid fa-link'></i></button>
        <button type='button' class='btn btn-xs btn-outline' data-editor-action='code' title='<?= htmlspecialchars($labels['code'] ?? '', ENT_QUOTES, 'UTF-8') ?>'><i class='fa-solid fa-code'></i></button>
        <button type='button' class='btn btn-xs btn-outline' data-editor-action='quote' title='<?= htmlspecialchars($labels['quote'] ?? '', ENT_QUOTES, 'UTF-8') ?>'><i class='fa-solid fa-quote-left'></i></button>
        <button type='button' class='btn btn-xs btn-outline' data-editor-action='image' title='<?= htmlspecialchars($labels['upload'] ?? '', ENT_QUOTES, 'UTF-8') ?>'><i class='fa-solid fa-image'></i></button>
        <button type='button' class='btn btn-xs btn-outline' data-editor-action='emoji' title='<?= htmlspecialchars($labels['emoji'] ?? '', ENT_QUOTES, 'UTF-8') ?>'><i class='fa-solid fa-face-smile'></i></button>
    </div>
    <div class='flex items-center gap-1'>
        <button type='button' class='btn btn-xs btn-primary active' data-editor-tab='write'><?= htmlspecialchars($labels['write'] ?? '', ENT_QUOTES, 'UTF-8') ?></button>
        <button type='button' class='btn btn-xs btn-ghost' data-editor-tab='preview'><?= htmlspecialchars($labels['preview'] ?? '', ENT_QUOTES, 'UTF-8') ?></button>
    </div>
</div>
