<?php

declare(strict_types=1);

$searchEndpoint = function_exists('route') ? route('admin.search.live') : admin_url('search/live');
$allLabel = (string)__('admin.header.search_category_all');
$toolsLabel = (string)__('admin.header.search_category_tools');
$membersLabel = (string)__('admin.header.search_category_members');
$topicsLabel = (string)__('admin.header.search_category_topics');
$categoriesLabel = (string)__('admin.header.search_category_categories');
$rolesLabel = (string)__('admin.header.search_category_roles');
$placeholder = (string)__('admin.header.search_placeholder');
$closeLabel = (string)__('admin.header.search_hint_close');
$navigateLabel = (string)__('admin.header.search_hint_navigate');
$selectLabel = (string)__('admin.header.search_hint_select');
$escBadge = (string)__('admin.header.search_esc');
$shortcutBadge = (string)__('admin.header.search_shortcut');
?>
<div id="admin-search-modal" class="admin-search-modal" role="dialog" aria-modal="true" aria-label="<?= sanitize($placeholder) ?>" hidden
     data-search-url="<?= sanitize($searchEndpoint) ?>"
     data-all="<?= sanitize($allLabel) ?>"
     data-tools="<?= sanitize($toolsLabel) ?>"
     data-members="<?= sanitize($membersLabel) ?>"
     data-topics="<?= sanitize($topicsLabel) ?>"
     data-categories="<?= sanitize($categoriesLabel) ?>"
     data-roles="<?= sanitize($rolesLabel) ?>"
     data-close="<?= sanitize($closeLabel) ?>">
    <div class="admin-search-dialog">
        <div class="admin-search-header">
            <i class="fa-solid fa-magnifying-glass admin-search-header__icon" aria-hidden="true"></i>
            <input type="text" name="q" id="admin-search-input" class="admin-search-input" placeholder="<?= sanitize($placeholder) ?>" autocomplete="off" spellcheck="false" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="global-search-results">
            <button type="button" id="admin-search-close" class="admin-search-close-btn" aria-label="<?= sanitize($closeLabel) ?>">
                <span class="admin-search-kbd"><?= sanitize($escBadge) ?></span>
            </button>
        </div>

        <div class="admin-search-filters" role="tablist">
            <button type="button" class="admin-search-filter is-active" data-filter="all" role="tab" aria-selected="true"><?= sanitize($allLabel) ?></button>
            <button type="button" class="admin-search-filter" data-filter="tools" role="tab" aria-selected="false"><?= sanitize($toolsLabel) ?></button>
            <button type="button" class="admin-search-filter" data-filter="members" role="tab" aria-selected="false"><?= sanitize($membersLabel) ?></button>
            <button type="button" class="admin-search-filter" data-filter="topics" role="tab" aria-selected="false"><?= sanitize($topicsLabel) ?></button>
            <button type="button" class="admin-search-filter" data-filter="categories" role="tab" aria-selected="false"><?= sanitize($categoriesLabel) ?></button>
            <button type="button" class="admin-search-filter" data-filter="roles" role="tab" aria-selected="false"><?= sanitize($rolesLabel) ?></button>
        </div>

        <div id="global-search-results" class="admin-search-results" role="listbox" aria-live="polite" tabindex="-1"></div>

        <div class="admin-search-footer">
            <div class="admin-search-hints">
                <span class="admin-search-hint"><kbd class="admin-search-kbd">↑↓</kbd> <?= sanitize($navigateLabel) ?></span>
                <span class="admin-search-hint"><kbd class="admin-search-kbd">↵</kbd> <?= sanitize($selectLabel) ?></span>
                <span class="admin-search-hint"><kbd class="admin-search-kbd"><?= sanitize($escBadge) ?></kbd> <?= sanitize($closeLabel) ?></span>
            </div>
            <button type="button" class="admin-search-footer__close-btn" id="admin-search-footer-close" aria-label="<?= sanitize($closeLabel) ?>">
                <?= sanitize($closeLabel) ?>
            </button>
        </div>
    </div>
</div>
