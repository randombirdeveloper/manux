<?php

declare(strict_types=1);

namespace App\Plugins\MiniReviewPlugin\Services;

use App\Plugins\MiniReviewPlugin\Repositories\MiniReviewRepositoryInterface;
use App\Plugins\Ports\UserProgressPort;
use App\Security\XssFilter;

final class MiniReviewService
{
    public function __construct(
        private readonly MiniReviewRepositoryInterface $repository,
        private readonly ?UserProgressPort $progressPort = null
    ) {
    }

    public function getReview(int $id, string $tenantId = 'default'): ?array
    {
        return $this->repository->findById($id, $tenantId);
    }

    public function createReview(array $data): int
    {
        return $this->repository->createReview($data);
    }

    public function renderReviewCard(int $id, ?int $viewerUserId = null, string $tenantId = 'default'): string
    {
        $review = $this->repository->findById($id, $tenantId);
        if ($review === null) {
            return '<div class="minireview-placeholder text-center text-muted p-4"><i class="fa-solid fa-star-half-stroke mr-2"></i>' . XssFilter::escape((string)__('plugins.minireview.unavailable')) . '</div>';
        }

        $spoilerEp = isset($review['spoiler_episode']) ? (float)$review['spoiler_episode'] : null;
        $mediaId = isset($review['media_id']) ? (int)$review['media_id'] : null;

        if ($spoilerEp !== null && $mediaId !== null && $this->progressPort !== null) {
            $canAccess = $viewerUserId ? $this->progressPort->isUserAtOrBeyondEpisode($viewerUserId, $mediaId, $spoilerEp, $tenantId) : false;
            if (!$canAccess) {
                $safeTitle = XssFilter::escape((string)$review['media_title']);
                $thresholdText = XssFilter::escape((string)__('plugins.spoiler.requires_episode', ['ep' => (string)$spoilerEp]));
                return '<div class="minireview-card card p-4 my-3 border border-amber-500/30 bg-amber-500/5 rounded-2xl text-xs text-amber-300 flex items-center justify-between">'
                    . '<div class="flex items-center gap-2"><i class="fa-solid fa-shield-halved text-amber-400"></i><span><strong>' . $safeTitle . '</strong> ' . XssFilter::escape((string)__('plugins.minireview.spoiler_protected')) . '</span><span class="px-2 py-0.5 rounded-full bg-amber-500/20 font-semibold">' . $thresholdText . '</span></div>'
                    . '<button type="button" class="text-xs text-primary hover:underline" data-action="reveal-spoiler">' . XssFilter::escape((string)__('plugins.spoiler.reveal_anyway')) . '</button>'
                    . '</div>';
            }
        }

        $series = XssFilter::escape((string)$review['media_title']);
        $score = number_format((float)$review['score'], 1);
        $summary = XssFilter::escape((string)$review['summary']);

        $pros = json_decode((string)$review['pros_json'], true);
        $cons = json_decode((string)$review['cons_json'], true);

        $prosConsHtml = '';
        if ((is_array($pros) && !empty($pros)) || (is_array($cons) && !empty($cons))) {
            $prosConsHtml = '<div class="minireview-card__points grid grid-cols-1 md:grid-cols-2 gap-3 my-3 pt-3 border-t border-white/5">';
            if (is_array($pros) && !empty($pros)) {
                $prosConsHtml .= '<div class="space-y-1">';
                foreach ($pros as $pro) {
                    $prosConsHtml .= '<div class="text-emerald-400 text-xs flex items-start gap-1.5"><i class="fa-solid fa-plus-circle mt-0.5 text-[11px] shrink-0"></i><span>' . XssFilter::escape((string)$pro) . '</span></div>';
                }
                $prosConsHtml .= '</div>';
            }
            if (is_array($cons) && !empty($cons)) {
                $prosConsHtml .= '<div class="space-y-1">';
                foreach ($cons as $con) {
                    $prosConsHtml .= '<div class="text-rose-400 text-xs flex items-start gap-1.5"><i class="fa-solid fa-minus-circle mt-0.5 text-[11px] shrink-0"></i><span>' . XssFilter::escape((string)$con) . '</span></div>';
                }
                $prosConsHtml .= '</div>';
            }
            $prosConsHtml .= '</div>';
        }

        $scoreColor = (float)$score >= 8.0 ? 'text-emerald-400 border-emerald-500/30 bg-emerald-500/10' : ((float)$score >= 5.0 ? 'text-amber-400 border-amber-500/30 bg-amber-500/10' : 'text-rose-400 border-rose-500/30 bg-rose-500/10');

        return '<div class="minireview-card card p-4 my-4 border border-white/10 bg-dark-card rounded-2xl shadow-lg" data-review-id="' . $id . '">'
            . '<div class="minireview-card__header flex items-center justify-between gap-3 mb-3">'
            . '<div class="flex items-center gap-2"><i class="fa-solid fa-feather text-primary"></i><span class="font-bold text-white text-base">' . $series . '</span></div>'
            . '<div class="review-score-badge flex items-baseline gap-0.5 px-2.5 py-1 rounded-xl border font-black ' . $scoreColor . '"><span class="text-base leading-none">' . $score . '</span><span class="text-xs opacity-60 font-semibold">/10</span></div>'
            . '</div>'
            . '<div class="minireview-card__body text-xs text-dark-muted leading-relaxed mb-2">' . $summary . '</div>'
            . $prosConsHtml
            . '</div>';
    }
}
