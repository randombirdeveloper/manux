<?php

declare(strict_types=1);

$presentation = $loginPresentation ?? get_defined_vars();
$effectiveBgType = (string)($presentation['effective_bg_type'] ?? ($effective_bg_type ?? 'moving_posters'));
$posterTracks = (array)($presentation['poster_tracks'] ?? ($poster_tracks ?? ($presentation['desktop_tracks'] ?? ($desktop_tracks ?? []))));
$sakuraEnabled = !isset($presentation['sakura_enabled']) || !empty($presentation['sakura_enabled']);
$isWallActive = in_array($effectiveBgType, ['moving_posters', 'static_posters', 'auto'], true);
$wallVisibilityClass = $isWallActive ? '' : 'is-hidden';
$canvasVisibilityClass = ($effectiveBgType === 'stars') ? '' : 'is-hidden';
?>

<div class="admin-login-wall-viewport" aria-hidden="true">
    <div class="anime-bg-wall admin-login-wall <?= $wallVisibilityClass ?>" id="anime-bg-wall" aria-hidden="true">
        <?php foreach ($posterTracks as $track): ?>
            <div class="anime-row">
                <div class="anime-row-track poster-track <?= sanitize($track['class'] ?? '') ?>">
                    <?php
                    $items = (array)($track['items'] ?? []);
                    $half = (int)ceil(count($items) / 2);
                    foreach ($items as $idx => $posterUrl):
                        $cycle = $idx >= $half ? '2' : '1';
                    ?>
                        <img src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='170' height='250'%3E%3Crect width='100%25' height='100%25' fill='%2312141a'/%3E%3C/svg%3E" data-src="<?= sanitize((string)$posterUrl) ?>" data-cycle="<?= $cycle ?>" alt="" class="anime-poster-img admin-login-poster-img poster-lazy" loading="lazy" decoding="async" width="170" height="250">
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="anime-bg-overlay admin-login-overlay <?= $wallVisibilityClass ?>" aria-hidden="true"></div>
    <div class="ambient-glow admin-login-spotlight <?= $wallVisibilityClass ?>" aria-hidden="true"></div>

    <canvas id="particles-canvas" class="admin-login-particles-canvas <?= $canvasVisibilityClass ?>" aria-hidden="true"></canvas>
    <?php if ($sakuraEnabled): ?>
        <canvas id="sakura-canvas" class="admin-login-sakura-canvas" aria-hidden="true"></canvas>
    <?php endif; ?>
</div>
