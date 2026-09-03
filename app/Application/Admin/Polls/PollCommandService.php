<?php

declare(strict_types=1);

namespace App\Application\Admin\Polls;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Poll;
use App\Domain\Entities\PollOption;

final class PollCommandService
{
    public function __construct(
        private readonly EntityStoreInterface $entities
    ) {}

    public function createPoll(
        string $question,
        int $threadId,
        bool $isMultipleChoice,
        bool $isClosed,
        ?string $expiresAt,
        array $options
    ): Poll {
        return $this->entities->transactional(function () use ($question, $threadId, $isMultipleChoice, $isClosed, $expiresAt, $options): Poll {
            $poll = new Poll();
            $poll->question = $question;
            $poll->thread_id = $threadId;
            $poll->is_multiple_choice = $isMultipleChoice;
            $poll->is_closed = $isClosed;
            $poll->expires_at = $expiresAt;

            $this->entities->persist($poll);
            $this->entities->flush();

            foreach ($options as $optText) {
                $text = trim((string)$optText);
                if ($text !== '') {
                    $opt = new PollOption();
                    $opt->poll_id = (int)$poll->id;
                    $opt->option_text = $text;
                    $opt->votes_count = 0;
                    $this->entities->persist($opt);
                }
            }
            $this->entities->flush();

            return $poll;
        });
    }

    public function updatePoll(int $id, array $data): ?Poll
    {
        return $this->entities->transactional(function () use ($id, $data): ?Poll {
            $poll = $this->entities->find(Poll::class, $id);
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

            $this->entities->persist($poll);
            $this->entities->flush();

            return $poll;
        });
    }

    public function deletePoll(int $id): bool
    {
        return $this->entities->transactional(function () use ($id): bool {
            $poll = $this->entities->find(Poll::class, $id);
            if (!$poll instanceof Poll) {
                return false;
            }

            $options = $this->entities->findBy(PollOption::class, ['poll_id' => $poll->id]);
            foreach ($options as $opt) {
                $this->entities->remove($opt);
            }
            $this->entities->remove($poll);
            $this->entities->flush();

            return true;
        });
    }
}
