<?php

declare(strict_types=1);

$bannerHtml = render_slot('profile.header', [
    'banner_url' => $user->banner_url ?? '',
    'username' => $user->username ?? '',
]);

$avatarHtml = render_slot('user.avatar', [
    'frame_id' => $user->avatar_frame_id ?? 0,
    'avatar_url' => $user->avatar_url ?? ('https://ui-avatars.com/api/?name=' . urlencode((string)($user->username ?? 'User')) . '&background=E0233F&color=fff'),
    'size' => 'lg',
]);

$sidebarHtml = render_slot('profile.sidebar', ['user_id' => (int)($user->id ?? 0)]);
$tabsHtml = render_slot('profile.tabs', ['user_id' => (int)($user->id ?? 0)]);
?>

<div class="space-y-6 max-w-5xl mx-auto">
    <?php if ($bannerHtml !== ''): ?>
        <?= $bannerHtml ?>
    <?php endif; ?>

    <div class="card extracted-style-145dd3f06d6e p-6">
        <div class="extracted-style-af483040a60a flex items-center gap-4">
            <?php if ($avatarHtml !== ''): ?>
                <?= $avatarHtml ?>
            <?php else: ?>
                <div class="extracted-style-7ae09e82568d w-16 h-16 rounded-full bg-brand-600/20 text-brand-400 font-bold flex items-center justify-center text-xl border border-brand-500/30">
                    <?= htmlspecialchars(mb_strtoupper(mb_substr((string)($user->username ?? __('messages.user_profile')), 0, 1, 'UTF-8'), 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>
            <div class="space-y-1">
                <h2 class="extracted-style-ddc71f1e2e33 text-xl font-bold text-white m-0"><?= htmlspecialchars($user->username ?? __('messages.user_profile')) ?></h2>
                <p class="extracted-style-735b93538639 text-xs text-dark-muted m-0"><?= htmlspecialchars($user->email ?? '') ?></p>
                <div class="flex items-center gap-2 pt-1">
                    <span class="badge extracted-style-7ff0105f823e text-[11px] px-2.5 py-0.5 rounded-full font-semibold bg-dark-bg text-dark-muted border border-dark-border"><?= htmlspecialchars(__('admin.modules.members.role'), ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars($user->role ?? __('messages.default_member_role')) ?></span>
                    <?php if (isset($user->reputation)): ?>
                        <span class="badge text-[11px] px-2.5 py-0.5 rounded-full font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20"><?= htmlspecialchars(__('messages.reputation_score', ['score' => (string)$user->reputation]), ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($tabsHtml !== ''): ?>
            <div class="mt-6 border-t border-dark-border/60 pt-4">
                <?= $tabsHtml ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="card extracted-style-8b6b19cac26c p-6">
                <h3 class="text-sm font-bold text-white uppercase tracking-wider mb-4 border-b border-dark-border/60 pb-2"><?= htmlspecialchars(__('messages.recent_threads'), ENT_QUOTES, 'UTF-8') ?></h3>
                <?php if (empty($threads)): ?>
                    <p class="extracted-style-3321ecde3a46 text-xs text-dark-muted"><?= htmlspecialchars(__('messages.no_threads_found'), ENT_QUOTES, 'UTF-8') ?></p>
                <?php else: ?>
                    <div class="space-y-2">
                        <?php foreach ($threads as $thread): ?>
                            <div class="extracted-style-f7698bc1b6d7 p-3 rounded-xl bg-dark-surface hover:bg-dark-elevated border border-dark-border/60 transition-all">
                                <a href="<?= function_exists('route') ? route('threads.show', ['id' => $thread->id]) : "/threads/{$thread->id}" ?>" class="extracted-style-4a14da4abd14 text-sm font-semibold text-white hover:text-brand-400 no-underline transition-colors">
                                    <?= htmlspecialchars($thread->title) ?>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($sidebarHtml !== ''): ?>
            <div class="space-y-6">
                <?= $sidebarHtml ?>
            </div>
        <?php endif; ?>
    </div>
</div>

