<?php

declare(strict_types=1);

use App\Domain\Enums\SocialPlatform;

$id = $link['id'] ?? '';
$updateUrl = route('admin.social.update', ['id' => $id]);
$backUrl = route('admin.social');

$currentPlatformKey = strtolower((string)($link['platform'] ?? 'github'));
$currentPlatform = SocialPlatform::tryFrom($currentPlatformKey) ?? SocialPlatform::Website;
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-pen-to-square text-brand-600"></i>
                <span><?= htmlspecialchars(__('admin.modules.social.edit_link'), ENT_QUOTES, 'UTF-8') ?></span>
            </h1>
            <p class="text-xs text-dark-muted m-0 mt-1"><?= htmlspecialchars(__('admin.modules.social.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div>
            <a href="<?= $backUrl ?>" class="px-4 py-2 rounded-xl text-xs font-bold bg-dark-surface border border-dark-border text-dark-muted hover:text-white transition-all flex items-center gap-2 no-underline">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= htmlspecialchars(__('admin.common.back'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md">
            <form action="<?= $updateUrl ?>" method="POST" class="space-y-5" id="social-form">
                <?= csrf_field() ?>
                <div>
                    <label class="block text-xs font-bold text-dark-muted uppercase tracking-wider mb-2">
                        <?= htmlspecialchars(__('admin.modules.social.platform'), ENT_QUOTES, 'UTF-8') ?> <span class="text-rose-400">*</span>
                    </label>
                    <input type="hidden" name="platform" id="selected-platform" value="<?= htmlspecialchars($currentPlatform->value, ENT_QUOTES, 'UTF-8') ?>" required>

                    <div class="relative" id="custom-platform-dropdown">
                        <button type="button" id="platform-dropdown-btn" class="w-full bg-dark-bg border border-dark-border hover:border-brand-500 rounded-xl px-4 py-3 text-left text-white flex items-center justify-between transition-all cursor-pointer focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                            <div class="flex items-center gap-3" id="platform-selected-display">
                                <span class="w-8 h-8 rounded-lg flex items-center justify-center text-white text-sm shadow-sm flex-shrink-0 bg-brand-600">
                                    <i class="<?= htmlspecialchars($currentPlatform->iconClass(), ENT_QUOTES, 'UTF-8') ?>"></i>
                                </span>
                                <span class="font-bold text-sm text-white"><?= htmlspecialchars($currentPlatform->label(), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <i class="fa-solid fa-chevron-down text-dark-muted text-xs transition-transform duration-200" id="dropdown-arrow"></i>
                        </button>

                        <div id="platform-dropdown-menu" class="hidden absolute left-0 right-0 top-full mt-2 bg-dark-surface border border-dark-border rounded-xl shadow-2xl z-50 overflow-hidden backdrop-blur-xl max-h-72 flex flex-col">
                            <div class="p-2.5 border-b border-dark-border/60 bg-dark-bg/60">
                                <div class="relative">
                                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-dark-muted text-xs"></i>
                                    <input type="text" id="platform-search-input" placeholder="<?= htmlspecialchars(__('admin.modules.social.search_platform'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-dark-bg border border-dark-border text-white text-xs rounded-lg pl-8 pr-3 py-2 focus:outline-none focus:border-brand-500 transition-colors">
                                </div>
                            </div>
                            <div class="overflow-y-auto p-1.5 space-y-1 custom-scrollbar" id="platform-options-container">
                                <?php foreach ($platforms as $p): ?>
                                    <button type="button" class="platform-option-item w-full flex items-center justify-between px-3 py-2 rounded-lg hover:bg-dark-bg/80 text-left transition-colors cursor-pointer border-0 bg-transparent" data-value="<?= htmlspecialchars($p['value'], ENT_QUOTES, 'UTF-8') ?>" data-label="<?= htmlspecialchars($p['label'], ENT_QUOTES, 'UTF-8') ?>" data-icon="<?= htmlspecialchars($p['icon'], ENT_QUOTES, 'UTF-8') ?>" data-color="<?= htmlspecialchars($p['color'], ENT_QUOTES, 'UTF-8') ?>" data-text-color="<?= htmlspecialchars($p['textColor'] ?? '#ffffff', ENT_QUOTES, 'UTF-8') ?>">
                                        <div class="flex items-center gap-3">
                                            <span class="platform-icon-badge w-7 h-7 rounded-lg flex items-center justify-center text-xs shadow-sm flex-shrink-0" data-dynamic-bg="<?= htmlspecialchars($p['color'], ENT_QUOTES, 'UTF-8') ?>" data-dynamic-text="<?= htmlspecialchars($p['textColor'] ?? '#ffffff', ENT_QUOTES, 'UTF-8') ?>">
                                                <i class="<?= htmlspecialchars($p['icon'], ENT_QUOTES, 'UTF-8') ?>"></i>
                                            </span>
                                            <span class="font-semibold text-xs text-white"><?= htmlspecialchars($p['label'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                        <span class="font-mono text-[10px] text-dark-muted"><?= htmlspecialchars($p['value'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <label for="social-url-input" class="block text-xs font-bold text-dark-muted uppercase tracking-wider mb-2">
                        <?= htmlspecialchars(__('admin.modules.social.url'), ENT_QUOTES, 'UTF-8') ?> <span class="text-rose-400">*</span>
                    </label>
                    <div class="relative">
                        <i class="fa-solid fa-link absolute left-4 top-1/2 -translate-y-1/2 text-dark-muted text-sm"></i>
                        <input type="url" name="url" id="social-url-input" required value="<?= htmlspecialchars((string)($link['url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="https://..." class="w-full bg-dark-bg border border-dark-border text-white text-sm rounded-xl pl-11 pr-4 py-3 focus:outline-none focus:border-brand-500 transition-colors font-mono">
                    </div>
                </div>

                <div>
                    <label for="social-order-input" class="block text-xs font-bold text-dark-muted uppercase tracking-wider mb-2">
                        <?= htmlspecialchars(__('admin.modules.social.sort_order'), ENT_QUOTES, 'UTF-8') ?>
                    </label>
                    <div class="relative max-w-xs">
                        <i class="fa-solid fa-arrow-down-1-9 absolute left-4 top-1/2 -translate-y-1/2 text-dark-muted text-sm"></i>
                        <input type="number" name="sort_order" id="social-order-input" value="<?= (int)($link['sort_order'] ?? 1) ?>" min="1" class="w-full bg-dark-bg border border-dark-border text-white text-sm rounded-xl pl-11 pr-4 py-3 focus:outline-none focus:border-brand-500 transition-colors font-mono">
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" <?= !empty($link['is_active']) ? 'checked' : '' ?> class="sr-only peer">
                        <div class="w-11 h-6 bg-dark-bg peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-600"></div>
                        <span class="ml-3 text-xs font-bold text-white"><?= htmlspecialchars(__('admin.common.active'), ENT_QUOTES, 'UTF-8') ?></span>
                    </label>
                </div>

                <div class="pt-4 border-t border-dark-border/60 flex items-center gap-3">
                    <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs px-6 py-3 rounded-xl transition-all cursor-pointer border-0 shadow-md shadow-brand-600/30 flex items-center gap-2">
                        <i class="fa-solid fa-check"></i>
                        <span><?= htmlspecialchars(__('admin.common.save'), ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                    <a href="<?= $backUrl ?>" class="px-5 py-3 rounded-xl text-xs font-semibold bg-dark-bg hover:bg-dark-surface border border-dark-border text-dark-muted hover:text-white transition-all no-underline">
                        <?= htmlspecialchars(__('admin.common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </div>
            </form>
        </div>

        <div class="bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md flex flex-col justify-between">
            <div>
                <h3 class="text-sm font-bold text-white m-0 mb-4 pb-3 border-b border-dark-border/60 flex items-center gap-2">
                    <i class="fa-solid fa-eye text-brand-500"></i>
                    <span><?= htmlspecialchars(__('admin.modules.social.preview'), ENT_QUOTES, 'UTF-8') ?></span>
                </h3>
                <div class="p-6 rounded-2xl bg-dark-bg border border-dark-border/80 text-center space-y-4">
                    <div id="preview-icon-wrapper" class="w-16 h-16 rounded-2xl mx-auto flex items-center justify-center text-white text-2xl shadow-lg transition-all bg-brand-600">
                        <i id="preview-icon" class="<?= htmlspecialchars($currentPlatform->iconClass(), ENT_QUOTES, 'UTF-8') ?>"></i>
                    </div>
                    <div>
                        <h4 id="preview-label" class="text-white font-bold text-base m-0"><?= htmlspecialchars($currentPlatform->label(), ENT_QUOTES, 'UTF-8') ?></h4>
                        <p id="preview-url" class="text-dark-muted text-xs font-mono m-0 mt-1 truncate"><?= htmlspecialchars((string)($link['url'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>
            </div>
            <div class="mt-6 p-4 rounded-xl bg-brand-600/10 border border-brand-600/20 text-brand-300 text-xs flex items-start gap-2.5">
                <i class="fa-solid fa-shield-halved text-sm mt-0.5 flex-shrink-0 text-brand-400"></i>
                <span><?= htmlspecialchars(__('admin.modules.social.subtitle'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </div>
    </div>
</div>
