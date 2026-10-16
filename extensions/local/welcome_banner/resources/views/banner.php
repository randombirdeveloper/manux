<div class="welcome-banner card p-4 my-4 bg-gradient-to-r from-red-950/40 to-slate-900 border border-red-500/20 rounded-2xl">
    <div class="welcome-banner__content flex items-center justify-between">
        <div>
            <h3 class="text-lg font-bold text-white"><?= htmlspecialchars((string)($title ?? ''), ENT_QUOTES, 'UTF-8') ?></h3>
            <p class="text-sm text-slate-300 mt-1"><?= htmlspecialchars((string)($message ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </div>
</div>
