<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Cqrs\Commands\RateThreadCommand;
use App\Cqrs\Commands\RateThreadHandler;
use App\Domain\Entities\Thread;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Forum\Domain\Repository\ThreadRatingRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;

class ThreadRatingApiController extends ApiController
{
    private RateThreadHandler $handler;
    private ThreadRepositoryInterface $threads;
    private ThreadRatingRepositoryInterface $ratings;
    private Translator $translator;

    public function __construct(
        ?RateThreadHandler $handler = null,
        ?ThreadRepositoryInterface $threads = null,
        ?ThreadRatingRepositoryInterface $ratings = null,
        ?Translator $translator = null
    ) {
        $this->handler = $handler ?? ($this->resolveOptionalService(RateThreadHandler::class) ?: new RateThreadHandler());
        $this->threads = $threads ?? $this->resolveService(ThreadRepositoryInterface::class);
        $this->ratings = $ratings ?? $this->resolveService(ThreadRatingRepositoryInterface::class);
        $this->translator = $translator ?? $this->resolveService(Translator::class);
    }

    public function rate(Psr7Request $request, int $threadId): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $rating = (int)($body['rating'] ?? 0);

        if ($rating < 1 || $rating > 5) {
            return $this->jsonError('validation.invalid_rating', 422);
        }

        $command = new RateThreadCommand($threadId, $userId, $rating, $tenantId);
        $result = $this->handler->handle($command);

        return $this->jsonResponse([
            'status' => 'success',
            'message' => $this->translator->trans('messages.rating_recorded'),
            'data' => $result,
        ]);
    }

    public function getRatings(Psr7Request $request, int $threadId): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $thread = $this->threads->find($threadId);

        if (!$thread instanceof Thread) {
            return $this->jsonError('messages.not_found', 404);
        }

        $userId = (int)($request->getAttribute('auth_user_id') ?? 0);
        $userRating = null;
        if ($userId > 0) {
            $userRating = $this->ratings->findUserRating($threadId, $userId, $tenantId);
        }

        return $this->jsonResponse([
            'status' => 'success',
            'data' => [
                'thread_id' => $thread->id,
                'rating_count' => $thread->rating_count,
                'rating_sum' => $thread->rating_sum,
                'bayesian_rating' => $thread->bayesian_rating,
                'average_rating' => $thread->rating_count > 0 ? round($thread->rating_sum / $thread->rating_count, 2) : 0.0,
                'my_rating' => $userRating?->rating,
            ],
        ]);
    }
}
