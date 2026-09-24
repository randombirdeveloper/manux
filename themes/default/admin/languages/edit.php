<?php

declare(strict_types=1);

use App\Form\FormBuilder;

$langForm = FormBuilder::create(route('admin.languages.update', ['id' => sanitize($code)]), 'POST')
    ->setSubmitLabel(__('admin.common.save'))
    ->textarea('translations_json', [
        'label' => __('admin.common.edit_keys'),
        'rows' => 12,
        'value' => "{\n  \"app\": {\n    \"name\": \"Manux\"\n  }\n}",
    ]);
?>

<div class="admin-page-container max-w-4xl">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-language"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize($pageTitle) ?></span>
                </h1>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.languages') ?>" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= sanitize(__('admin.common.cancel')) ?></span>
            </a>
        </div>
    </div>

    <div class="admin-panel">
        <?= $langForm->render() ?>
    </div>
</div>
