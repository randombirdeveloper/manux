<?php

declare(strict_types=1);

namespace App\Plugins\ReputationContentConcealPlugin\Services;

use App\Settings\SettingsSchemaManager;

final class ConcealEngine
{
    private SettingsSchemaManager $settings;

    public function __construct(?SettingsSchemaManager $settings = null)
    {
        $this->settings = $settings ?? new SettingsSchemaManager();
    }

    public function filterContent(string $content, int $viewerReputation = 0, int $viewerRoleId = 2): string
    {
        $bypassRoles = [1, 3];
        if (in_array($viewerRoleId, $bypassRoles, true)) {
            return preg_replace('/\[hide(?:\s+(?:score|rep)=["\']?(\d+)["\']?)?\](.*?)\[\/hide\]/is', '$2', $content) ?? $content;
        }

        $defaultMinScore = (int)$this->settings->getSetting('conceal_default_min_score', 50);

        return preg_replace_callback('/\[hide(?:\s+(?:score|rep)=["\']?(\d+)["\']?)?\](.*?)\[\/hide\]/is', function (array $matches) use ($viewerReputation, $defaultMinScore): string {
            $requiredScore = !empty($matches[1]) ? (int)$matches[1] : $defaultMinScore;
            $hiddenText = $matches[2];

            if ($viewerReputation >= $requiredScore) {
                $unlockedLabel = htmlspecialchars(__('plugins.reputation_conceal.unlocked_badge'), ENT_QUOTES, 'UTF-8');
                return "<div class='concealed-unlocked-block my-3 p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-xs text-white space-y-1.5'>
                    <div class='flex items-center gap-1.5 text-emerald-400 font-bold text-[11px] uppercase tracking-wider'>
                        <i class='fa-solid fa-lock-open'></i>
                        <span>{$unlockedLabel} ({$requiredScore} RP)</span>
                    </div>
                    <div>{$hiddenText}</div>
                </div>";
            }

            $lockedTitle = htmlspecialchars(__('plugins.reputation_conceal.locked_title'), ENT_QUOTES, 'UTF-8');
            $lockedMsg = htmlspecialchars(__('plugins.reputation_conceal.locked_message', [
                'required' => $requiredScore,
                'current' => $viewerReputation,
            ]), ENT_QUOTES, 'UTF-8');

            return "<div class='concealed-locked-card my-3 p-4 rounded-2xl bg-dark-surface/90 border border-amber-500/30 text-center space-y-2 shadow-lg'>
                <div class='w-10 h-10 rounded-full bg-amber-500/15 text-amber-400 mx-auto flex items-center justify-center text-base'>
                    <i class='fa-solid fa-lock'></i>
                </div>
                <h4 class='text-xs font-bold text-white m-0'>{$lockedTitle}</h4>
                <p class='text-xs text-dark-muted m-0 font-medium'>{$lockedMsg}</p>
            </div>";
        }, $content) ?? $content;
    }
}
