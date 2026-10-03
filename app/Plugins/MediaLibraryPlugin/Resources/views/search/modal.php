<?php

declare(strict_types=1);

?>
<div class="media-modal-backdrop hidden" data-media-search-modal hidden>
    <div class="media-modal-content">
        <div class="media-modal-header">
            <h3 class="media-modal-title"><?= sanitize(__('media.tier_editor.search_and_add')) ?></h3>
            <button type="button" class="media-modal-close" data-modal-close><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="media-search-controls">
            <input type="text" data-search-input class="media-filter-input media-filter-input--flex" placeholder="<?= sanitize(__('media.common.search')) ?>..." />
            <select data-search-type class="media-filter-select">
                <option value="anime"><?= sanitize(__('media.type.anime')) ?></option>
                <option value="manga"><?= sanitize(__('media.type.manga')) ?></option>
            </select>
            <select data-search-provider class="media-filter-select">
                <option value=""><?= sanitize(__('media.common.all')) ?></option>
                <option value="jikan"><?= sanitize(__('media.provider.jikan')) ?></option>
                <option value="kitsu"><?= sanitize(__('media.provider.kitsu')) ?></option>
                <option value="mangadex"><?= sanitize(__('media.provider.mangadex')) ?></option>
                <option value="mangaupdates"><?= sanitize(__('media.provider.mangaupdates')) ?></option>
            </select>
        </div>
        <div data-search-results class="media-grid media-grid--search">
        </div>
    </div>
</div>
