<?php

declare(strict_types=1);

namespace App\Plugins\PollPlugin\Components;

use App\Domain\Entities\Poll;
use App\Domain\Entities\PollOption;
use App\Domain\Entities\Vote;
use App\Modules\Engagement\Domain\Repository\VoteRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PollOptionRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PollRepositoryInterface;
use App\View\Components\AbstractComponent;

final class ThreadPollCardComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'thread-poll-card';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'square-poll-vertical';
    }

    public function getDefaultProps(): array
    {
        return [
            'thread' => null,
            'thread_id' => 0,
        ];
    }

    public function getEditableProps(): array
    {
        return [];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $thread = $props['thread'] ?? ($slots['thread'] ?? null);
        if ($thread === null) {
            return '';
        }

        $threadId = is_object($thread) ? (int)($thread->id ?? 0) : (int)($thread['id'] ?? 0);
        if ($threadId <= 0) {
            return '';
        }

        $pollRepo = function_exists('app') && app()->has(PollRepositoryInterface::class)
            ? app(PollRepositoryInterface::class)
            : null;

        $poll = $pollRepo instanceof PollRepositoryInterface ? $pollRepo->findByThreadId($threadId) : null;
        if (!$poll instanceof Poll) {
            return '';
        }

        $pollId = (int)$poll->id;
        $optRepo = function_exists('app') && app()->has(PollOptionRepositoryInterface::class)
            ? app(PollOptionRepositoryInterface::class)
            : null;

        $options = $optRepo instanceof PollOptionRepositoryInterface ? $optRepo->findByPollId($pollId) : [];
        if (empty($options)) {
            return '';
        }

        $voteRepo = function_exists('app') && app()->has(VoteRepositoryInterface::class)
            ? app(VoteRepositoryInterface::class)
            : null;

        $userId = current_user_id() ?? 0;
        $userVoted = false;
        $selectedOptionIds = [];

        if ($userId > 0 && $voteRepo instanceof VoteRepositoryInterface) {
            foreach ($options as $opt) {
                if ($opt instanceof PollOption) {
                    $v = $voteRepo->findByUserAndTarget($userId, 'poll_option', (int)$opt->id);
                    if ($v instanceof Vote) {
                        $userVoted = true;
                        $selectedOptionIds[] = (int)$opt->id;
                    }
                }
            }
        }

        $isClosed = (bool)$poll->is_closed;
        $isExpired = !empty($poll->expires_at) && (strtotime($poll->expires_at) ?: 0) < time();
        $isActive = !$isClosed && !$isExpired;

        $visibility = (string)($poll->results_visibility ?? 'always');
        $hideResults = false;
        $notice = null;

        if ($visibility === 'after_vote' && !$userVoted) {
            $hideResults = true;
            $notice = (string)__('polls.results.hidden_until_voted');
        } elseif ($visibility === 'after_end' && !$isExpired) {
            $hideResults = true;
            $notice = (string)__('polls.results.hidden_until_ended');
        }

        $totalVotes = 0;
        foreach ($options as $opt) {
            if ($opt instanceof PollOption) {
                $totalVotes += (int)$opt->votes_count;
            }
        }

        $isMultiple = (bool)$poll->is_multiple_choice;
        $maxChoices = $isMultiple ? max(1, (int)$poll->max_choices) : 1;
        $allowRevote = (bool)$poll->allow_revote;
        $isAnon = (bool)$poll->is_anonymous;

        $statusText = $isClosed
            ? (string)__('polls.status.closed')
            : ($isExpired ? (string)__('polls.status.expired') : (string)__('polls.status.active'));
        $statusBadgeClass = $isClosed
            ? 'badge--neutral text-muted'
            : ($isExpired ? 'badge--warning text-amber-400 bg-amber-400/10' : 'badge--primary text-emerald-400 bg-emerald-400/10');

        $canVote = ($userId > 0) && $isActive;
        $showVoteFormInitially = $canVote && !$userVoted;

        $question = sanitize((string)$poll->question);
        $totalVotesText = sanitize((string)__('polls.total_votes', ['count' => $totalVotes]));
        $voteBtnText = sanitize((string)__('polls.vote_button'));
        $changeVoteBtnText = sanitize((string)__('polls.change_vote_button'));
        $viewResultsText = sanitize((string)__('polls.view_results'));
        $hideResultsText = sanitize((string)__('polls.hide_results'));
        $loginToVoteText = sanitize((string)__('polls.login_to_vote'));
        $choiceHint = $isMultiple
            ? sanitize((string)__('polls.max_choices_hint', ['max' => $maxChoices]))
            : sanitize((string)__('polls.single_choice_hint'));

        $expiryText = '';
        if (!empty($poll->expires_at)) {
            $formattedDate = function_exists('format_localized_date')
                ? format_localized_date($poll->expires_at)
                : substr($poll->expires_at, 0, 16);
            $expiryText = $isExpired
                ? sanitize((string)__('polls.ended_at', ['date' => $formattedDate]))
                : sanitize((string)__('polls.expires_in', ['time' => $formattedDate]));
        } else {
            $expiryText = sanitize((string)__('polls.no_expiry'));
        }

        $html = "<div class='poll-card card p-5 rounded-2xl border border-subtle bg-surface-elevated mb-6' data-poll-card data-poll-id='{$pollId}' data-thread-id='{$threadId}' data-is-multiple='{$isMultiple}' data-max-choices='{$maxChoices}' data-user-voted='{$userVoted}' data-can-vote='{$canVote}' data-allow-revote='{$allowRevote}'>";

        $html .= "<div class='flex items-center justify-between gap-3 flex-wrap mb-3'>";
        $html .= "<div class='flex items-center gap-2 flex-wrap'>";
        $html .= "<span class='badge text-xs px-2.5 py-0.5 rounded-full font-bold {$statusBadgeClass}'><i class='fa-solid fa-circle text-[8px] mr-1'></i>{$statusText}</span>";
        if ($isAnon) {
            $anonText = sanitize((string)__('polls.anonymous_badge'));
            $html .= "<span class='badge badge--neutral text-xs px-2 py-0.5 text-muted'><i class='fa-solid fa-user-secret mr-1'></i>{$anonText}</span>";
        }
        if ($isMultiple) {
            $multiText = sanitize((string)__('polls.multiple_choice_badge'));
            $html .= "<span class='badge badge--neutral text-xs px-2 py-0.5 text-muted'><i class='fa-solid fa-list-check mr-1'></i>{$multiText}</span>";
        }
        if ($allowRevote) {
            $revoteText = sanitize((string)__('polls.revote_allowed_badge'));
            $html .= "<span class='badge badge--neutral text-xs px-2 py-0.5 text-muted'><i class='fa-solid fa-arrow-rotate-right mr-1'></i>{$revoteText}</span>";
        }
        $html .= "</div>";
        $html .= "<span class='text-xs text-muted font-medium'>{$choiceHint}</span>";
        $html .= "</div>";

        $html .= "<h3 class='poll-card__title text-lg font-bold text-main mb-3 leading-snug'>{$question}</h3>";

        if ($notice !== null) {
            $html .= renderStatusCard([
                'variant' => 'info',
                'icon' => 'fa-solid fa-circle-info',
                'message' => $notice,
                'compact' => true,
                'minimal' => true,
                'motion' => false,
                'class' => 'mb-4',
                'attrs' => [
                    'data-poll-notice' => 'true',
                ],
            ]);
        }

        $voteFormDisplay = $showVoteFormInitially ? '' : 'hidden';
        $resultsDisplay = $showVoteFormInitially ? 'hidden' : '';

        $html .= "<form class='poll-vote-form space-y-2.5 {$voteFormDisplay}' data-poll-vote-form>";
        $inputType = $isMultiple ? 'checkbox' : 'radio';
        $inputName = $isMultiple ? 'poll_options[]' : 'poll_option';

        foreach ($options as $opt) {
            if (!$opt instanceof PollOption) {
                continue;
            }
            $optId = (int)$opt->id;
            $optText = sanitize((string)$opt->option_text);
            $isChecked = in_array($optId, $selectedOptionIds, true) ? 'checked' : '';

            $html .= "<label class='poll-option-select-row flex items-center gap-3 p-3 rounded-xl border border-subtle bg-subtle/50 hover:bg-subtle hover:border-primary/40 transition-all cursor-pointer select-none group'>
                <input type='{$inputType}' name='{$inputName}' value='{$optId}' class='form-{$inputType} h-4 w-4 text-primary rounded' {$isChecked} data-poll-option-choice />
                <span class='text-sm text-main group-hover:text-primary transition-colors font-medium'>{$optText}</span>
            </label>";
        }

        $html .= "<div class='flex items-center gap-3 pt-3 flex-wrap'>";
        if ($canVote) {
            $html .= "<button type='submit' class='btn btn--primary btn--sm' data-action='submit-vote'>
                <i class='fa-solid fa-check text-xs mr-1.5' aria-hidden='true'></i><span>{$voteBtnText}</span>
            </button>";
        }
        if (!$hideResults && $visibility === 'always') {
            $html .= "<button type='button' class='btn btn--ghost btn--sm text-xs text-muted hover:text-main' data-action='toggle-to-results'>
                <i class='fa-solid fa-chart-bar text-xs mr-1' aria-hidden='true'></i><span>{$viewResultsText}</span>
            </button>";
        }
        $html .= "</div>";
        $html .= "</form>";

        $html .= "<div class='poll-results-view space-y-3 {$resultsDisplay}' data-poll-results-view>";
        foreach ($options as $opt) {
            if (!$opt instanceof PollOption) {
                continue;
            }
            $optId = (int)$opt->id;
            $optText = sanitize((string)$opt->option_text);
            $votesCount = (int)$opt->votes_count;
            $pct = $totalVotes > 0 ? round(($votesCount / $totalVotes) * 100, 1) : 0.0;
            $isMyChoice = in_array($optId, $selectedOptionIds, true);

            $myChoiceBadge = $isMyChoice
                ? "<span class='text-xs font-bold text-primary ml-1' title='Your Vote'><i class='fa-solid fa-check-circle'></i></span>"
                : '';
            $countText = $hideResults ? '' : "{$pct}% ({$votesCount})";

            $html .= "<div class='poll-result-row rounded-xl p-3 bg-subtle/40 border border-subtle relative overflow-hidden'>
                <div class='flex items-center justify-between text-xs font-medium mb-1.5 z-10 relative'>
                    <span class='text-main font-semibold flex items-center gap-1.5'>
                        {$optText} {$myChoiceBadge}
                    </span>
                    <span class='text-muted font-mono'>{$countText}</span>
                </div>
                <div class='w-full bg-subtle rounded-full h-2 overflow-hidden'>
                    <div class='bg-primary h-2 rounded-full transition-all duration-500 ease-out' style='width: " . ($hideResults ? '0%' : "{$pct}%") . ";' data-result-bar='{$optId}'></div>
                </div>
            </div>";
        }

        $html .= "<div class='flex items-center gap-3 pt-2 flex-wrap justify-between'>";
        $html .= "<div class='flex items-center gap-2'>";
        if ($userVoted && $canVote && $allowRevote) {
            $html .= "<button type='button' class='btn btn--outline btn--xs text-xs' data-action='toggle-to-vote'>
                <i class='fa-solid fa-arrow-rotate-right text-xs mr-1' aria-hidden='true'></i><span>{$changeVoteBtnText}</span>
            </button>";
        } elseif (!$userVoted && $canVote) {
            $html .= "<button type='button' class='btn btn--outline btn--xs text-xs' data-action='toggle-to-vote'>
                <i class='fa-solid fa-check text-xs mr-1' aria-hidden='true'></i><span>{$hideResultsText}</span>
            </button>";
        }
        $html .= "</div>";
        $html .= "</div>";
        $html .= "</div>";

        $html .= "<div class='mt-4 pt-3 border-t border-subtle flex items-center justify-between gap-3 text-xs text-muted flex-wrap'>
            <span class='font-medium' data-poll-total-votes>{$totalVotesText}</span>
            <div class='flex items-center gap-3'>
                <span><i class='fa-regular fa-clock mr-1' aria-hidden='true'></i>{$expiryText}</span>";
        if ($userId <= 0) {
            $loginUrl = route('login') . '?return_to=' . urlencode(route('threads.show', ['id' => $threadId]));
            $html .= "<a href='{$loginUrl}' class='btn btn--ghost btn--xs text-primary font-bold hover:underline'>{$loginToVoteText}</a>";
        }
        $html .= "</div></div>";

        $html .= "</div>";

        return $html;
    }
}
