<?php

declare(strict_types=1);

$user = $user ?? null;
$uName = (string)($user->username ?? ($_SESSION['username'] ?? __('admin.common.admin_user')));
$uEmail = (string)($user->email ?? '');
$uRole = (string)($user->role_name ?? __('admin.nav.members'));
$uRep = (int)($user->reputation ?? ($_SESSION['reputation'] ?? 0));
$uAvatar = (string)($user->avatar ?? '');
$uJoined = (string)($user->created_at ?? '');
$initials = mb_strtoupper(mb_substr($uName, 0, 2, 'UTF-8'), 'UTF-8');
?>
<div class="max-w-4xl mx-auto flex flex-col gap-6">
    <div class="card p-6 flex flex-col md:flex-row items-center gap-6">
        <div class="w-24 h-24 rounded-2xl overflow-hidden flex-shrink-0">
            <?php if ($uAvatar !== ''): ?>
                <img src="<?= htmlspecialchars($uAvatar) ?>" alt="<?= htmlspecialchars($uName) ?>" class="w-full h-full object-cover" />
            <?php else: ?>
                <div class="postbit__avatar-fallback w-full h-full text-2xl"><?= htmlspecialchars($initials) ?></div>
            <?php endif; ?>
        </div>

        <div class="flex-1 text-center md:text-left">
            <div class="flex items-center justify-center md:justify-start gap-3 flex-wrap">
                <h1 class="text-2xl font-bold text-white m-0"><?= htmlspecialchars($uName) ?></h1>
                <span class="badge badge--danger"><?= htmlspecialchars($uRole) ?></span>
            </div>
            <?php if ($uEmail !== ''): ?>
                <p class="text-xs text-muted mt-1 mb-3"><?= htmlspecialchars($uEmail) ?></p>
            <?php endif; ?>

            <div class="flex items-center justify-center md:justify-start gap-6 text-xs text-muted pt-3 border-t border-subtle">
                <div>
                    <span class="font-bold text-white"><?= $uRep ?></span>
                    <span class="ml-1"><?= htmlspecialchars(__('gamification.leaderboard.points')) ?></span>
                </div>
                <?php if ($uJoined !== ''): ?>
                    <div>
                        <span class="ml-1"><?= htmlspecialchars(__('messages.created')) ?>:</span>
                        <span class="font-bold text-white"><?= htmlspecialchars(substr($uJoined, 0, 10)) ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="card p-6">
        <h2 class="text-lg font-bold text-white mb-4"><?= htmlspecialchars(__('theme.title')) ?></h2>
        <form id="theme-preferences-form" action="<?= htmlspecialchars(function_exists('route') ? route('api.v1.put.user.theme.preferences') : url('/api/v1/user/theme-preferences')) ?>" method="POST" class="flex flex-col gap-4">
            <?= csrf_field() ?>
            <input type="hidden" name="_method" value="PUT">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-muted mb-1"><?= htmlspecialchars(__('admin.theme_widget.appearance_mode')) ?></label>
                    <select name="mode" class="form-select">
                        <option value="dark"><?= htmlspecialchars(__('admin.theme_widget.dark_mode')) ?></option>
                        <option value="light"><?= htmlspecialchars(__('admin.theme_widget.light_mode')) ?></option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-muted mb-1"><?= htmlspecialchars(__('theme.postbit_orientation')) ?></label>
                    <select name="postbit_orientation" class="form-select">
                        <option value="horizontal"><?= htmlspecialchars(__('theme.orientation_horizontal')) ?></option>
                        <option value="vertical"><?= htmlspecialchars(__('theme.orientation_vertical')) ?></option>
                    </select>
                </div>
            </div>

            <div class="mt-2">
                <button type="submit" class="btn btn--primary">
                    <i class="fa-solid fa-floppy-disk mr-1"></i><?= htmlspecialchars(__('builder.save_layout')) ?>
                </button>
            </div>
        </form>
    </div>
</div>
