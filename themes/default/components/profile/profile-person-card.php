<?php

declare(strict_types=1);

$person = $person ?? [];
if (empty($person)) {
    return;
}

$id = sanitize((string)($person['id'] ?? ''));
$username = sanitize((string)($person['username'] ?? ''));
$displayName = sanitize((string)($person['displayName'] ?? $username));
$avatarUrl = sanitize((string)($person['avatarUrl'] ?? ''));
$role = sanitize((string)($person['role'] ?? ''));
$reputation = (int)($person['reputation'] ?? 0);
$profileUrl = sanitize((string)($person['profileUrl'] ?? "/u/{$username}"));
$isFollowing = !empty($person['isFollowing']);
$followActionUrl = sanitize((string)($person['followActionUrl'] ?? ''));
$csrfToken = sanitize((string)($person['csrfToken'] ?? ''));
$actionLabel = sanitize((string)($person['actionLabel'] ?? ($person['followLabel'] ?? '')));
?>
<div class="profile-person-card flex items-center justify-between p-4 rounded-2xl border border-border bg-surface hover:border-primary/40 transition gap-3" data-user-id="<?= $id ?>">
    <div class="flex items-center gap-3 min-w-0 flex-1">
        <a href="<?= $profileUrl ?>" class="profile-avatar-wrap relative w-10 h-10 rounded-full overflow-hidden shrink-0 bg-surface-variant">
            <?php if ($avatarUrl !== ''): ?>
                <img src="<?= $avatarUrl ?>" alt="<?= $displayName ?>" class="w-full h-full object-cover" loading="lazy" width="40" height="40">
            <?php else: ?>
                <div class="w-full h-full flex items-center justify-center text-muted font-bold text-sm bg-primary/10 text-primary">
                    <?= strtoupper(substr($displayName, 0, 1)) ?>
                </div>
            <?php endif; ?>
        </a>

        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2">
                <a href="<?= $profileUrl ?>" class="font-semibold text-sm text-text hover:text-primary transition truncate block"><?= $displayName ?></a>
                <?php if ($role !== ''): ?>
                    <span class="badge px-1.5 py-0.5 rounded text-[10px] font-semibold bg-surface-variant text-muted uppercase"><?= $role ?></span>
                <?php endif; ?>
            </div>
            <div class="flex items-center gap-2 text-xs text-muted mt-0.5">
                <span>@<?= $username ?></span>
                <span>•</span>
                <span><i class="fa-solid fa-star text-amber-500 text-[10px]" aria-hidden="true"></i> <?= number_format($reputation) ?></span>
            </div>
        </div>
    </div>

    <?php if ($followActionUrl !== '' && $actionLabel !== ''): ?>
        <form action="<?= $followActionUrl ?>" method="POST" class="shrink-0">
            <?php if ($csrfToken !== ''): ?>
                <input type="hidden" name="_csrf_token" value="<?= $csrfToken ?>">
            <?php endif; ?>
            <button type="submit" class="btn px-3 py-1.5 rounded-xl text-xs font-semibold <?= $isFollowing ? 'border border-border text-muted hover:text-danger hover:border-danger' : 'bg-primary text-white hover:bg-primary-hover shadow-sm' ?> transition">
                <?= $actionLabel ?>
            </button>
        </form>
    <?php endif; ?>
</div>
