<?php

declare(strict_types=1);

use App\Form\FormBuilder;

$catOptions = [];
if (!empty($categories)) {
    foreach ($categories as $c) {
        $catOptions[$c->id] = $c->name;
    }
}

$updateUrl = route('admin.topics.update', ['id' => $thread->id]);
$topicForm = FormBuilder::create($updateUrl, 'POST')
    ->setSubmitLabel(__('admin.common.save'))
    ->text('title', [
        'label' => __('admin.modules.topics.topic_title'),
        'value' => $thread->title,
        'required' => true,
        'icon' => 'fa-heading',
    ])
    ->select('category_id', $catOptions, [
        'label' => __('admin.modules.categories.title'),
        'value' => (string)($thread->category_id ?? 1),
        'required' => true,
        'icon' => 'fa-folder',
    ])
    ->textarea('content', [
        'label' => __('admin.modules.topics.content'),
        'value' => $thread->content ?? '',
        'rows' => 6,
    ])
    ->switch('is_pinned', [
        'label' => __('admin.modules.topics.pin'),
        'checked' => !empty($thread->is_pinned),
    ])
    ->switch('is_locked', [
        'label' => __('admin.modules.topics.lock'),
        'checked' => !empty($thread->is_locked),
    ]);
?>

<div class="space-y-6 max-w-4xl mx-auto">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-pen text-brand-600"></i>
                <span><?= htmlspecialchars(__('admin.modules.topics.edit_topic'), ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars($thread->title) ?></span>
            </h1>
        </div>
        <a href="<?= route('admin.topics') ?>" class="bg-dark-surface hover:bg-dark-elevated text-dark-muted hover:text-white text-xs font-semibold px-4 py-2 rounded-lg border border-dark-border transition-all flex items-center gap-2">
            <i class="fa-solid fa-arrow-left"></i>
            <span><?= htmlspecialchars(__('admin.common.cancel'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
    </div>

    <div class="bg-dark-surface border border-dark-border rounded-xl p-6">
        <?= $topicForm->render() ?>
    </div>
</div>
