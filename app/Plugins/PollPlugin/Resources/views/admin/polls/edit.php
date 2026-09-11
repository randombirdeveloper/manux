<?php

declare(strict_types=1);

use App\Form\FormBuilder;

$form = FormBuilder::create(route('admin.polls.update', ['id' => $poll->id]), 'POST')
    ->setSubmitLabel(__('admin.common.save'))
    ->text('question', [
        'label' => __('admin.modules.polls.question'),
        'value' => $poll->question ?? '',
        'required' => true,
        'icon' => 'fa-question',
    ])
    ->text('expires_at', [
        'label' => __('admin.modules.polls.expires_at'),
        'value' => $poll->expires_at ?? '',
        'placeholder' => 'YYYY-MM-DD HH:MM:SS',
        'icon' => 'fa-calendar',
    ])
    ->checkbox('is_closed', [
        'label' => __('admin.modules.polls.closed'),
        'checked' => !empty($poll->is_closed),
    ])
    ->checkbox('is_multiple_choice', [
        'label' => __('admin.modules.polls.multiple_choice'),
        'checked' => !empty($poll->is_multiple_choice),
    ]);
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-pen-to-square text-brand-600"></i>
                <span><?= htmlspecialchars(__('admin.modules.polls.edit_poll'), ENT_QUOTES, 'UTF-8') ?></span>
            </h1>
        </div>
        <div>
            <a href="<?= route('admin.polls') ?>" class="px-4 py-2 rounded-xl text-xs font-bold bg-dark-surface border border-dark-border text-dark-muted hover:text-white transition-all flex items-center gap-2 no-underline">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= htmlspecialchars(__('admin.common.back'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </div>
    </div>

    <div class="bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md">
        <?= $form->render() ?>
    </div>
</div>
