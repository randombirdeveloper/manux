<?php

declare(strict_types=1);
?>
<div class="leaderboard-container">
    <div class="leaderboard-header">
        <h1 class="page-title"><?= htmlspecialchars(__('gamification.leaderboard.title')) ?></h1>
        <div class="period-tabs">
            <a href="/leaderboard?period=all_time" class="tab-link <?= ($period ?? 'all_time') === 'all_time' ? 'active' : '' ?>">
                <?= htmlspecialchars(__('gamification.leaderboard.all_time')) ?>
            </a>
            <a href="/leaderboard?period=monthly" class="tab-link <?= ($period ?? '') === 'monthly' ? 'active' : '' ?>">
                <?= htmlspecialchars(__('gamification.leaderboard.monthly')) ?>
            </a>
            <a href="/leaderboard?period=weekly" class="tab-link <?= ($period ?? '') === 'weekly' ? 'active' : '' ?>">
                <?= htmlspecialchars(__('gamification.leaderboard.weekly')) ?>
            </a>
        </div>
    </div>

    <div class="leaderboard-table-wrapper">
        <table class="leaderboard-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th><?= htmlspecialchars(__('gamification.leaderboard.member')) ?></th>
                    <th><?= htmlspecialchars(__('gamification.leaderboard.points')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($leaderboard)): ?>
                    <tr>
                        <td colspan="3" class="text-center"><?= htmlspecialchars(__('gamification.leaderboard.no_results')) ?></td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($leaderboard as $entry): ?>
                        <tr class="leaderboard-row <?= !empty($entry['is_anonymous']) ? 'anonymous-row' : '' ?>">
                            <td class="rank-col"><?= (int)$entry['rank'] ?></td>
                            <td class="user-col">
                                <?php if (!empty($entry['is_anonymous'])): ?>
                                    <span class="anonymous-label"><?= htmlspecialchars($entry['username']) ?></span>
                                <?php else: ?>
                                    <a href="/user/<?= (int)$entry['user_id'] ?>"><?= htmlspecialchars($entry['username']) ?></a>
                                <?php endif; ?>
                            </td>
                            <td class="points-col"><?= (int)$entry['reputation'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
