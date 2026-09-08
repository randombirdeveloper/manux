<?php

declare(strict_types=1);

?>
<?php foreach ($threads as $thread): ?>
    <?php
    $threadId = (int)$thread->id;
    $authorName = (string)($thread->author_name ?? ($thread->username ?? __('admin.common.admin_user')));
    $authorAvatar = (string)($thread->author_avatar ?? ($thread->avatar ?? ''));
    $initials = mb_strtoupper(mb_substr($authorName !== '' ? $authorName : 'M', 0, 2, 'UTF-8'), 'UTF-8');
    $createdAt = substr((string)$thread->created_at, 0, 10);
    $views = (int)$thread->views;
    $threadUrl = route('threads.show', ['id' => $threadId]);
    ?>
    <div class="group bg-white/[0.03] hover:bg-white/[0.06] border border-white/5 hover:border-brand-500/30 rounded-xl p-4 flex items-center justify-between gap-4 w-full transition-all duration-200 shadow-sm hover:shadow-md">
        <div class="flex items-center gap-3.5 min-w-0 flex-1">
            <?php if ($authorAvatar !== ''): ?>
                <img src="<?= htmlspecialchars($authorAvatar, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($authorName, ENT_QUOTES, 'UTF-8') ?>" class="w-10 h-10 rounded-xl object-cover border border-white/10 shrink-0" />
            <?php else: ?>
                <div class="postbit__avatar-fallback w-10 h-10 text-sm rounded-xl shrink-0"><?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <div class="min-w-0 flex-1">
                <h3 class="text-base font-bold mb-1 leading-snug truncate">
                    <a href="<?= htmlspecialchars($threadUrl, ENT_QUOTES, 'UTF-8') ?>" class="text-white hover:text-brand-500 transition-colors"><?= htmlspecialchars((string)$thread->title, ENT_QUOTES, 'UTF-8') ?></a>
                </h3>
                <div class="flex items-center gap-2 text-xs text-dark-muted">
                    <span class="font-medium text-white"><?= htmlspecialchars($authorName, ENT_QUOTES, 'UTF-8') ?></span>
                    <span>&bull;</span>
                    <span><?= htmlspecialchars($createdAt, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </div>
        </div>
        <div class="shrink-0">
            <span class="inline-flex items-center gap-1.5 text-xs font-medium px-2.5 py-1 rounded-lg bg-white/5 border border-white/10 text-dark-muted group-hover:text-white transition-colors">
                <i class="fa-solid fa-eye text-[11px] text-brand-500"></i>
                <span><?= $views ?></span>
            </span>
        </div>
    </div>
<?php endforeach; ?>
<?php if ($hasMore): ?>
    <div class="py-3 text-center text-xs text-muted"
         hx-get="<?= htmlspecialchars(route('forum.index') . '?page=' . ((int)$page + 1), ENT_QUOTES, 'UTF-8') ?>"
         hx-trigger="revealed"
         hx-swap="outerHTML"
         hx-indicator="this"
         aria-live="polite">
        <span class="htmx-indicator"><?= htmlspecialchars(__('messages.loading'), ENT_QUOTES, 'UTF-8') ?></span>
    </div>
<?php endif; ?>
