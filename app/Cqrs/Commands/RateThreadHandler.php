<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Thread;
use App\Domain\Entities\ThreadRating;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Modules\Forum\Domain\Repository\ThreadRatingRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;

class RateThreadHandler implements CommandHandlerInterface
{
    private ThreadRepositoryInterface $threads;
    private ThreadRatingRepositoryInterface $ratings;

    public function __construct(
        ?ThreadRepositoryInterface $threads = null,
        ?ThreadRatingRepositoryInterface $ratings = null
    ) {
        $this->threads = $threads ?? app(ThreadRepositoryInterface::class);
        $this->ratings = $ratings ?? app(ThreadRatingRepositoryInterface::class);
    }

    public function handle(object $command): array
    {
        if (!$command instanceof RateThreadCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . RateThreadCommand::class);
        }

        if ($command->rating < 1 || $command->rating > 5) {
            throw new ValidationException(['rating' => __('validation.invalid_rating')]);
        }

        $thread = $this->threads->find($command->threadId);
        if (!$thread instanceof Thread) {
            throw new NotFoundException(__('messages.not_found'));
        }

        $existing = $this->ratings->findUserRating($command->threadId, $command->userId, $command->tenantId);
        $now = date('Y-m-d H:i:s');

        if ($existing instanceof ThreadRating) {
            $diff = $command->rating - $existing->rating;
            $existing->rating = $command->rating;
            $existing->updated_at = $now;
            $this->ratings->save($existing);

            $thread->rating_sum += $diff;
        } else {
            $rating = new ThreadRating();
            $rating->tenant_id = $command->tenantId;
            $rating->thread_id = $command->threadId;
            $rating->user_id = $command->userId;
            $rating->rating = $command->rating;
            $rating->created_at = $now;
            $rating->updated_at = $now;
            $this->ratings->save($rating);

            $thread->rating_sum += $command->rating;
            $thread->rating_count += 1;
        }

        $c = 5.0;
        $m = 3.0;
        $v = (float)$thread->rating_count;
        $bayesian = $v > 0
            ? (($thread->rating_sum + ($c * $m)) / ($v + $c))
            : 0.0;

        $thread->bayesian_rating = round($bayesian, 2);
        $this->threads->save($thread);

        return [
            'thread_id' => $thread->id,
            'rating' => $command->rating,
            'rating_count' => $thread->rating_count,
            'rating_sum' => $thread->rating_sum,
            'bayesian_rating' => $thread->bayesian_rating,
        ];
    }
}
