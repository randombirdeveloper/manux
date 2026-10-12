<?php

declare(strict_types=1);

use App\View\Theme\ThemeHookEngine;

?>
<div class="thread-composer__options" role="group">
    <?php if (empty($isGuest)): ?>
        <label class="thread-composer__checkbox-label thread-composer__option-card <?= $valPinned ? 'is-pinned-checked' : '' ?>">
            <input type="checkbox" id="togglePinned" name="is_pinned" value="1" class="form-checkbox thread-composer__checkbox" <?= $valPinned ? 'checked' : '' ?> />
            <span class="thread-composer__option-icon thread-composer__option-icon--pinned" aria-hidden="true">
                <i class="fa-solid fa-thumbtack"></i>
            </span>
            <span class="thread-composer__option-text"><?= sanitize((string)__('messages.pinned')) ?></span>
        </label>
    <?php endif; ?>

    <label class="thread-composer__checkbox-label thread-composer__option-card <?= $valLocked ? 'is-locked-checked' : '' ?>">
        <input type="checkbox" id="toggleLocked" name="is_locked" value="1" class="form-checkbox thread-composer__checkbox" <?= $valLocked ? 'checked' : '' ?> />
        <span class="thread-composer__option-icon thread-composer__option-icon--locked" aria-hidden="true">
            <i class="fa-solid fa-lock"></i>
        </span>
        <span class="thread-composer__option-text"><?= sanitize((string)__('theme.thread.locked')) ?></span>
    </label>

    <label class="thread-composer__checkbox-label thread-composer__option-card <?= $valAdult ? 'is-adult-checked' : '' ?>">
        <input type="checkbox" id="toggleAdult" name="is_adult" value="1" class="form-checkbox thread-composer__checkbox" <?= $valAdult ? 'checked' : '' ?> />
        <span class="thread-composer__option-icon thread-composer__option-icon--adult" aria-hidden="true">
            <i class="fa-solid fa-shield-halved"></i>
        </span>
        <span class="thread-composer__option-text"><?= sanitize((string)__('adult_content.is_adult_field')) ?></span>
    </label>
</div>

<?= ThemeHookEngine::getInstance()->renderHook('thread_form_seo', isset($thread->id) ? [(int)$thread->id] : []) ?>

<div class="thread-composer__actions">
    <a href="<?= sanitize($cancelUrl) ?>" class="thread-composer__btn thread-composer__btn--cancel">
        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        <span><?= sanitize((string)__('threads.cancel')) ?></span>
    </a>

    <div class="thread-composer__actions-group">
        <button type="button" id="btnTogglePreview" class="thread-composer__btn thread-composer__btn--preview" aria-expanded="false" aria-controls="threadPreviewPanel">
            <i class="fa-solid fa-eye" aria-hidden="true"></i>
            <span id="btnTogglePreviewText"><?= sanitize((string)__('threads.preview_toggle')) ?></span>
        </button>

        <button type="submit" id="btnSubmitThread" class="thread-composer__btn thread-composer__btn--submit" data-submitting-text="<?= sanitize((string)__('threads.submitting')) ?>">
            <i class="fa-solid <?= sanitize($submitButtonIcon) ?>" aria-hidden="true"></i>
            <span id="btnSubmitThreadText"><?= sanitize((string)$submitButtonText) ?></span>
        </button>
    </div>
</div>
