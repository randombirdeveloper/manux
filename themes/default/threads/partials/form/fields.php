<?php

declare(strict_types=1);

?>
<?php if (!empty($isGuest)): ?>
    <div class="thread-composer__field">
        <label for="inputGuestNickname" class="thread-composer__label required-tooltip" title="<?= sanitize((string)__('errors.required_field')) ?>" data-tooltip="<?= sanitize((string)__('errors.required_field')) ?>">
            <?= sanitize((string)__('auth.guest_nickname_label')) ?> <span class="required" aria-hidden="true">*</span>
        </label>
        <div class="input-icon-wrapper">
            <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-user"></i></span>
            <input type="text" id="inputGuestNickname" name="guest_nickname" required minlength="3" maxlength="30" value="<?= sanitize((string)($guestNickname ?? '')) ?>" placeholder="<?= sanitize((string)__('auth.guest_nickname_placeholder')) ?>" class="form-input input-with-icon" />
        </div>
        <p class="text-xs text-muted mt-1"><?= sanitize((string)__('threads.guest_posting_notice')) ?></p>
    </div>
<?php endif; ?>

<div class="thread-composer__field">
    <label for="inputTitle" class="thread-composer__label required-tooltip" title="<?= sanitize((string)__('errors.required_field')) ?>" data-tooltip="<?= sanitize((string)__('errors.required_field')) ?>">
        <?= sanitize((string)__('threads.title_label')) ?> <span class="required" aria-hidden="true">*</span>
    </label>
    <div class="input-icon-wrapper">
        <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-heading"></i></span>
        <input type="text" id="inputTitle" name="title" required maxlength="255" value="<?= sanitize($valTitle) ?>" placeholder="<?= sanitize((string)__('threads.title_placeholder')) ?>" class="form-input input-with-icon" />
    </div>
</div>

<div class="thread-composer__grid-2">
    <div class="thread-composer__field">
        <label for="selectCategory" class="thread-composer__label required-tooltip" title="<?= sanitize((string)__('errors.required_field')) ?>" data-tooltip="<?= sanitize((string)__('errors.required_field')) ?>">
            <?= sanitize((string)__('components.navbar.categories')) ?> <span class="required" aria-hidden="true">*</span>
        </label>
        <div class="input-icon-wrapper">
            <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-folder"></i></span>
            <select id="selectCategory" name="category_id" required class="form-select input-with-icon">
                <option value=""><?= sanitize((string)__('threads.category_select')) ?></option>
                <?php foreach ($categories as $cat): ?>
                    <?php
                    $cId = (int)($cat->id ?? ($cat['id'] ?? 0));
                    $rawName = $cat->name ?? ($cat['name'] ?? '');
                    $cName = localized_value($rawName);
                    ?>
                    <option value="<?= $cId ?>" <?= $valCategoryId === $cId ? 'selected' : '' ?>>
                        <?= sanitize($cName) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="thread-composer__field">
        <label for="selectPrefix" class="thread-composer__label">
            <?= sanitize((string)__('threads.prefix_label')) ?>
        </label>
        <div class="input-icon-wrapper">
            <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-tag"></i></span>
            <select id="selectPrefix" name="prefix_id" class="form-select input-with-icon">
                <option value=""><?= sanitize((string)__('threads.no_prefix')) ?></option>
                <?php foreach ($prefixes as $prf): ?>
                    <?php
                    $pId = (int)($prf->id ?? ($prf['id'] ?? 0));
                    $pName = (string)($prf->name ?? ($prf['name'] ?? ''));
                    ?>
                    <option value="<?= $pId ?>" <?= $valPrefixId === $pId ? 'selected' : '' ?>>
                        <?= sanitize($pName) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
</div>

<div class="thread-composer__field">
    <label class="thread-composer__label required-tooltip" title="<?= sanitize((string)__('errors.required_field')) ?>" data-tooltip="<?= sanitize((string)__('errors.required_field')) ?>">
    <?= sanitize((string)__('messages.content')) ?> <span class="required" aria-hidden="true">*</span>
    </label>
    <?= (new \App\View\Components\Forum\RichEditorComponent())->render([
        'name' => 'content',
        'id' => 'threadContentEditor',
        'textarea_id' => 'inputContent',
        'value' => $valContent,
        'placeholder' => (string)__('messages.content'),
        'min_height' => '240px',
    ]) ?>
</div>

<?= render_slot('thread.composer.after_content', ['is_edit' => $isEdit, 'thread' => $thread]) ?>
