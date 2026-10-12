<?php

declare(strict_types=1);

$user = $user ?? null;
$uName = (string)($user->username ?? ($_SESSION['username'] ?? __('components.forum.author')));
$initials = mb_strtoupper(mb_substr($uName !== '' ? $uName : 'M', 0, 2, 'UTF-8'), 'UTF-8');
$uAvatar = (string)($avatarUrl ?? ($user->avatar ?? ''));
$userPosts = is_array($posts ?? null) ? $posts : ($userPosts ?? []);
?>
<?php if (empty($userPosts)): ?>
    <?= render_status_card([
        'variant' => 'info',
        'icon' => 'fa-solid fa-pen-nib',
        'title' => __('theme.profile.no_posts'),
        'message' => __('theme.profile.no_posts_desc'),
    ]) ?>
<?php else: ?>
    <div class="card profile-thread-list">
        <?php foreach ($userPosts as $p): ?>
            <?php
            $pObj = is_object($p);
            $pId = (int)($pObj ? ($p->id ?? 0) : ($p['id'] ?? 0));
            $pThreadId = (int)($pObj ? ($p->thread_id ?? 0) : ($p['thread_id'] ?? 0));
            $pContent = (string)($pObj ? ($p->content ?? '') : ($p['content'] ?? ''));
            $pDate = (string)($pObj ? ($p->created_at ?? '') : ($p['created_at'] ?? ''));
            $rawPAvatar = $pObj ? ($p->author_avatar ?? ($p->avatar ?? null)) : ($p['author_avatar'] ?? ($p['avatar'] ?? null));
            $itemPAvatar = !empty($rawPAvatar) ? \App\Core\UploadPathConfig::getAvatarUrl((string)$rawPAvatar) : ($uAvatar !== '' ? \App\Core\UploadPathConfig::getAvatarUrl($uAvatar) : '');
            $pAuthorName = (string)($pObj ? ($p->username ?? ($p->author_username ?? $uName)) : ($p['username'] ?? ($p['author_username'] ?? $uName)));
            $pAuthorInitials = mb_strtoupper(mb_substr($pAuthorName !== '' ? $pAuthorName : 'U', 0, 2, 'UTF-8'), 'UTF-8');
            $localizedContent = function_exists('localized_value') ? localized_value($pContent) : $pContent;
            $snippet = mb_substr(trim(strip_tags(html_entity_decode($localizedContent, ENT_QUOTES | ENT_HTML5, 'UTF-8'))), 0, 140, 'UTF-8');
            $pUrl = thread_url($pThreadId, [], 'post-' . $pId);
            ?>
            <a href="<?= sanitize($pUrl) ?>" class="profile-thread-item">
                <div class="profile-thread-item__avatar user-avatar-wrap relative overflow-hidden inline-flex items-center justify-center">
                    <div class="avatar-fallback profile-item-avatar absolute inset-0 flex items-center justify-center font-bold" data-avatar-fallback aria-hidden="true"><?= sanitize($pAuthorInitials) ?></div>
                    <?php if ($itemPAvatar !== ''): ?>
                        <img src="<?= sanitize($itemPAvatar) ?>" alt="<?= sanitize($pAuthorName) ?>" data-avatar-img class="user-avatar-img profile-item-avatar w-full h-full object-cover absolute inset-0 opacity-0 transition-opacity duration-200" loading="eager" decoding="async" />
                    <?php endif; ?>
                </div>
                <div class="profile-thread-item__main">
                    <span class="profile-thread-item__title text-sm">
                        <?= sanitize($snippet !== '' ? $snippet : '...') ?>
                    </span>
                    <span class="profile-thread-item__date"><?= sanitize(function_exists('format_localized_date') ? format_localized_date($pDate) : substr($pDate, 0, 10)) ?></span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
