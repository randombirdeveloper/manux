<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Presenters;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Domain\Entities\Poll;
use App\Domain\Entities\PollOption;
use App\Domain\Entities\Thread;
use App\Domain\Entities\Vote;
use App\I18n\Translator;
use App\Modules\Engagement\Domain\Repository\VoteRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PollOptionRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;

final class PollApiPresenter
{
    public function __construct(
        private readonly PollOptionRepositoryInterface $options,
        private readonly VoteRepositoryInterface $votes,
        private readonly Translator $translator,
        private readonly ?ThreadRepositoryInterface $threads = null,
        private readonly ?PrincipalAuthorizationInterface $authorization = null
    ) {
    }

    public function present(Poll $poll, int $userId): array
    {
        $options = $this->options->findByPollId((int)$poll->id);

        $userVoted = false;
        $selectedOptionIds = [];
        if ($userId > 0) {
            foreach ($options as $opt) {
                if ($opt instanceof PollOption) {
                    $v = $this->votes->findByUserAndTarget($userId, 'poll_option', (int)$opt->id);
                    if ($v !== null) {
                        $userVoted = true;
                        $selectedOptionIds[] = (int)$opt->id;
                    }
                }
            }
        }

        $isExpired = !empty($poll->expires_at) && (strtotime($poll->expires_at) ?: 0) < time();
        $isClosed = (bool)$poll->is_closed;
        $status = $isClosed ? 'closed' : ($isExpired ? 'expired' : 'active');

        $visibility = (string)($poll->results_visibility ?? 'always');
        $hideResults = false;
        $notice = null;

        if ($visibility === 'after_vote' && !$userVoted) {
            $hideResults = true;
            $notice = $this->translator->trans('polls.results.hidden_until_voted');
        } elseif ($visibility === 'after_end' && !$isExpired) {
            $hideResults = true;
            $notice = $this->translator->trans('polls.results.hidden_until_ended');
        }

        $totalVotes = 0;
        foreach ($options as $opt) {
            if ($opt instanceof PollOption) {
                $totalVotes += (int)$opt->votes_count;
            }
        }

        $canManage = $this->resolveCanManage($poll, $userId);

        return [
            'poll' => [
                'id' => $poll->id,
                'thread_id' => $poll->thread_id,
                'question' => $poll->question,
                'is_multiple_choice' => (bool)$poll->is_multiple_choice,
                'max_choices' => (int)($poll->max_choices ?? 1),
                'is_anonymous' => (bool)$poll->is_anonymous,
                'is_closed' => $isClosed,
                'allow_revote' => (bool)$poll->allow_revote,
                'expires_at' => $poll->expires_at,
                'results_visibility' => $visibility,
                'status' => $status,
                'notice' => $notice,
                'total_votes' => $totalVotes,
                'has_voted' => $userVoted,
                'selected_option_ids' => $selectedOptionIds,
                'can_manage' => $canManage,
            ],
            'options' => array_map(function (mixed $o) use ($hideResults, $totalVotes): array {
                assert($o instanceof PollOption);
                $votesCount = (int)$o->votes_count;
                $pct = $totalVotes > 0 ? round(($votesCount / $totalVotes) * 100, 1) : 0.0;
                return [
                    'id' => $o->id,
                    'option_text' => $o->option_text,
                    'votes_count' => $hideResults ? null : $votesCount,
                    'percentage' => $hideResults ? null : $pct,
                ];
            }, $options),
        ];
    }

    private function resolveCanManage(Poll $poll, int $userId): bool
    {
        if ($userId <= 0 || (int)$poll->thread_id <= 0 || $this->threads === null) {
            return false;
        }

        $thread = $this->threads->find((int)$poll->thread_id);
        if (!$thread instanceof Thread) {
            return false;
        }

        if ((int)$thread->user_id === $userId) {
            return true;
        }

        if ($this->authorization !== null) {
            return $this->authorization->allows($userId, \App\Domain\Enums\SystemCapability::THREAD_MANAGE) || $this->authorization->allows($userId, \App\Domain\Enums\SystemCapability::THREAD_EDIT_ANY);
        }

        return false;
    }
}
