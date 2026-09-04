<?php

declare(strict_types=1);

namespace App\Application\Admin\Polls;

use App\Domain\Entities\Poll;
use App\Domain\Entities\PollOption;
use App\Modules\Forum\Domain\Repository\PollOptionRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PollRepositoryInterface;
use App\Shared\Application\Transaction\TransactionManagerInterface;

final class PollCommandService
{
    public function __construct(
        private readonly PollRepositoryInterface $polls,
        private readonly PollOptionRepositoryInterface $options,
        private readonly ?TransactionManagerInterface $transactionManager = null
    ) {
    }

    public function createPoll(
        string $question,
        int $threadId,
        bool $isMultipleChoice,
        bool $isClosed,
        ?string $expiresAt,
        array $options
    ): Poll {
        $callback = function () use ($question, $threadId, $isMultipleChoice, $isClosed, $expiresAt, $options): Poll {
            $poll = new Poll();
            $poll->question = $question;
            $poll->thread_id = $threadId;
            $poll->is_multiple_choice = $isMultipleChoice;
            $poll->is_closed = $isClosed;
            $poll->expires_at = $expiresAt;

            $this->polls->save($poll);

            foreach ($options as $optText) {
                $text = trim((string)$optText);
                if ($text !== '') {
                    $opt = new PollOption();
                    $opt->poll_id = (int)$poll->id;
                    $opt->option_text = $text;
                    $opt->votes_count = 0;

                    $this->options->save($opt);
                }
            }

            return $poll;
        };

        if ($this->transactionManager !== null) {
            return $this->transactionManager->transactional($callback);
        }
        return $callback();
    }

    public function updatePoll(int $id, array $data): ?Poll
    {
        $poll = $this->polls->find($id);
        if (!$poll instanceof Poll) {
            return null;
        }

        if (!empty($data['question'])) {
            $poll->question = trim((string)$data['question']);
        }
        if (array_key_exists('is_multiple_choice', $data)) {
            $poll->is_multiple_choice = !empty($data['is_multiple_choice']);
        }
        if (array_key_exists('is_closed', $data)) {
            $poll->is_closed = !empty($data['is_closed']);
        }
        if (array_key_exists('expires_at', $data)) {
            $poll->expires_at = !empty($data['expires_at']) ? (string)$data['expires_at'] : null;
        }

        $this->polls->save($poll);
        return $poll;
    }

    public function deletePoll(int $id): bool
    {
        $poll = $this->polls->find($id);
        if (!$poll instanceof Poll) {
            return false;
        }

        $options = $this->options->findByPollId((int)$poll->id);
        foreach ($options as $opt) {
            $this->options->delete($opt);
        }

        $this->polls->delete($poll);
        return true;
    }
}
