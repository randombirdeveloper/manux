<?php

declare(strict_types=1);

?>
<div class="profile-stats-grid">
    <div class="profile-stat-card profile-stat-card--joined">
        <div class="profile-stat-icon profile-stat-icon--joined">
            <i class="fa-regular fa-calendar" aria-hidden="true"></i>
        </div>
        <div class="profile-stat-info">
            <span class="profile-stat-label"><?= sanitize(__('theme.profile.joined_date')) ?></span>
            <span class="profile-stat-value"><?= sanitize(function_exists('format_localized_date') ? format_localized_date($uJoined) : substr($uJoined, 0, 10)) ?></span>
        </div>
    </div>
    <div class="profile-stat-card profile-stat-card--reputation">
        <div class="profile-stat-icon profile-stat-icon--reputation">
            <i class="fa-solid fa-award" aria-hidden="true"></i>
        </div>
        <div class="profile-stat-info">
            <span class="profile-stat-label"><?= sanitize(__('theme.profile.reputation_points')) ?></span>
            <span class="profile-stat-value profile-stat-value--primary"><?= number_format($uRep) ?></span>
        </div>
    </div>
    <div class="profile-stat-card profile-stat-card--threads">
        <div class="profile-stat-icon profile-stat-icon--threads">
            <i class="fa-solid fa-comments" aria-hidden="true"></i>
        </div>
        <div class="profile-stat-info">
            <span class="profile-stat-label"><?= sanitize(__('theme.profile.threads')) ?></span>
            <span class="profile-stat-value"><?= number_format(count($userThreads)) ?></span>
        </div>
    </div>
    <div class="profile-stat-card profile-stat-card--posts">
        <div class="profile-stat-icon profile-stat-icon--posts">
            <i class="fa-solid fa-pen-nib" aria-hidden="true"></i>
        </div>
        <div class="profile-stat-info">
            <span class="profile-stat-label"><?= sanitize(__('theme.profile.total_posts')) ?></span>
            <span class="profile-stat-value"><?= number_format($uPostCount > 0 ? $uPostCount : count($userPosts)) ?></span>
        </div>
    </div>
</div>
