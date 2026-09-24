<?php

declare(strict_types=1);

namespace App\Plugins\VersusPlugin\Services;

use App\Plugins\VersusPlugin\Repositories\VersusMatchRepositoryInterface;
use App\Security\XssFilter;

final class VersusMatchService
{
    public function __construct(
        private readonly VersusMatchRepositoryInterface $repository
    ) {
    }

    public function getMatch(int $id, string $tenantId = 'default'): ?array
    {
        return $this->repository->findById($id, $tenantId);
    }

    public function createMatch(array $data): int
    {
        return $this->repository->createMatch($data);
    }

    public function castVote(int $matchId, int $userId, int $choice): bool
    {
        return $this->repository->vote($matchId, $userId, $choice);
    }

    public function renderMatchCard(int $id, ?int $viewerUserId = null, string $tenantId = 'default'): string
    {
        $match = $this->repository->findById($id, $tenantId);
        if ($match === null) {
            return '<div class="versus-placeholder text-center text-muted p-4"><i class="fa-solid fa-bolt mr-2"></i>' . XssFilter::escape((string)__('plugins.versus.unavailable')) . '</div>';
        }

        $char1 = XssFilter::escape((string)$match['char1_name']);
        $char2 = XssFilter::escape((string)$match['char2_name']);
        $form1 = $match['char1_form'] ? '<span class="text-xs text-muted block">' . XssFilter::escape((string)$match['char1_form']) . '</span>' : '';
        $form2 = $match['char2_form'] ? '<span class="text-xs text-muted block">' . XssFilter::escape((string)$match['char2_form']) . '</span>' : '';
        $img1 = !empty($match['char1_image']) ? '<img src="' . XssFilter::escape((string)$match['char1_image']) . '" alt="' . $char1 . '" class="w-16 h-16 rounded-full object-cover border-2 border-primary mx-auto mb-2">' : '<div class="w-16 h-16 rounded-full bg-primary/20 flex items-center justify-center mx-auto mb-2 text-primary font-bold text-lg">' . mb_substr($char1, 0, 1) . '</div>';
        $img2 = !empty($match['char2_image']) ? '<img src="' . XssFilter::escape((string)$match['char2_image']) . '" alt="' . $char2 . '" class="w-16 h-16 rounded-full object-cover border-2 border-rose-500 mx-auto mb-2">' : '<div class="w-16 h-16 rounded-full bg-rose-500/20 flex items-center justify-center mx-auto mb-2 text-rose-500 font-bold text-lg">' . mb_substr($char2, 0, 1) . '</div>';

        $conditions = !empty($match['conditions']) ? '<div class="versus-card__conditions text-xs text-muted bg-dark-bg/60 p-2 rounded-lg text-center my-3"><i class="fa-solid fa-scroll mr-1.5 opacity-70"></i>' . XssFilter::escape((string)$match['conditions']) . '</div>' : '';

        $stats = json_decode((string)$match['stats_json'], true);
        $statsHtml = '';
        if (is_array($stats) && !empty($stats)) {
            $statsHtml .= '<div class="versus-card__stats space-y-2 my-3">';
            foreach ($stats as $statName => $statValues) {
                $safeName = XssFilter::escape((string)$statName);
                $c1Val = (int)($statValues['c1'] ?? 50);
                $c2Val = (int)($statValues['c2'] ?? 50);
                $statsHtml .= '<div class="text-xs"><div class="flex justify-between font-medium mb-1"><span class="text-primary">' . $c1Val . '</span><span>' . $safeName . '</span><span class="text-rose-400">' . $c2Val . '</span></div><div class="h-1.5 w-full bg-dark-bg/80 rounded-full flex overflow-hidden"><div class="bg-primary h-full" style="width: ' . $c1Val . '%"></div><div class="bg-rose-500 h-full ml-auto" style="width: ' . $c2Val . '%"></div></div></div>';
            }
            $statsHtml .= '</div>';
        }

        $v1 = (int)$match['char1_votes'];
        $v2 = (int)$match['char2_votes'];
        $totalVotes = $v1 + $v2;
        $pct1 = $totalVotes > 0 ? round(($v1 / $totalVotes) * 100) : 50;
        $pct2 = $totalVotes > 0 ? round(($v2 / $totalVotes) * 100) : 50;

        $userVote = $viewerUserId ? $this->repository->getUserVote($id, $viewerUserId) : null;

        $voteHtml = '<div class="versus-card__voting mt-4 pt-3 border-t border-white/10"><div class="flex justify-between items-center text-xs font-semibold mb-2"><span class="text-primary">' . $v1 . ' ' . XssFilter::escape((string)__('plugins.versus.votes')) . ' (' . $pct1 . '%)</span><span class="text-rose-400">' . $v2 . ' ' . XssFilter::escape((string)__('plugins.versus.votes')) . ' (' . $pct2 . '%)</span></div><div class="h-2 w-full bg-dark-bg/80 rounded-full flex overflow-hidden mb-3"><div class="bg-primary transition-all duration-500" style="width: ' . $pct1 . '%"></div><div class="bg-rose-500 transition-all duration-500" style="width: ' . $pct2 . '%"></div></div>';

        if ($viewerUserId && $userVote === null) {
            $voteHtml .= '<div class="flex gap-2"><button type="button" class="btn btn--sm btn--primary flex-1" data-action="versus-vote" data-match-id="' . $id . '" data-choice="1">' . XssFilter::escape((string)__('plugins.versus.vote_for', ['name' => $char1])) . '</button><button type="button" class="btn btn--sm btn--danger flex-1" data-action="versus-vote" data-match-id="' . $id . '" data-choice="2">' . XssFilter::escape((string)__('plugins.versus.vote_for', ['name' => $char2])) . '</button></div>';
        } elseif ($userVote !== null) {
            $votedName = $userVote === 1 ? $char1 : $char2;
            $voteHtml .= '<div class="text-xs text-center text-emerald-400"><i class="fa-solid fa-check-circle mr-1"></i>' . XssFilter::escape((string)__('plugins.versus.voted_for', ['name' => $votedName])) . '</div>';
        }
        $voteHtml .= '</div>';

        return '<div class="versus-card card p-4 my-4 border border-white/10 bg-dark-card rounded-2xl shadow-lg" data-match-id="' . $id . '">'
            . '<div class="grid grid-cols-5 items-center text-center gap-2">'
            . '<div class="col-span-2">' . $img1 . '<span class="font-bold text-white text-sm block">' . $char1 . '</span>' . $form1 . '</div>'
            . '<div class="col-span-1"><span class="text-rose-500 font-black text-xl italic tracking-wider">VS</span></div>'
            . '<div class="col-span-2">' . $img2 . '<span class="font-bold text-white text-sm block">' . $char2 . '</span>' . $form2 . '</div>'
            . '</div>'
            . $conditions
            . $statsHtml
            . $voteHtml
            . '</div>';
    }
}
