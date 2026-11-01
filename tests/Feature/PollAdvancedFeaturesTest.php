<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Entities\Poll;
use App\Domain\Entities\PollOption;
use App\Domain\Entities\Vote;
use App\Http\Controllers\Api\V1\PollApiController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeEntityStore;

final class PollAdvancedFeaturesTest extends TestCase
{
    private FakeEntityStore $store;
    private PollApiController $controller;

    protected function setUp(): void
    {
        $this->store = new FakeEntityStore();
        $translator = new Translator('en');
        $polls = new \App\Modules\Forum\Infrastructure\Persistence\EntityManagerPollRepository($this->store);
        $options = new \App\Modules\Forum\Infrastructure\Persistence\EntityManagerPollOptionRepository($this->store);
        $votes = new \App\Infrastructure\Persistence\EntityManagerVoteRepository($this->store);
        $this->controller = new PollApiController($polls, $options, $votes, $translator, null);

        if (session_status() !== PHP_SESSION_ACTIVE) {
            $_SESSION = [];
        }
        $_SESSION['user_id'] = 42;
    }

    public function testExceedingMaxChoicesReturns422(): void
    {
        $poll = new Poll();
        $poll->id = 1;
        $poll->is_multiple_choice = true;
        $poll->max_choices = 2;
        $this->store->save($poll);

        for ($i = 1; $i <= 4; $i++) {
            $opt = new PollOption();
            $opt->id = $i;
            $opt->poll_id = 1;
            $this->store->save($opt);
        }

        $request = new Psr7Request('POST', route_path('api.v1.post.polls.id.vote', ['id' => 1]), [], json_encode(['option_ids' => [1, 2, 3]]));
        $response = $this->controller->vote($request, 1);

        self::assertSame(422, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertStringContainsString('too many', strtolower($body['error']));
    }

    public function testVotingOnExpiredPollReturns422(): void
    {
        $poll = new Poll();
        $poll->id = 2;
        $poll->expires_at = '2020-01-01 00:00:00';
        $this->store->save($poll);

        $opt = new PollOption();
        $opt->id = 10;
        $opt->poll_id = 2;
        $this->store->save($opt);

        $request = new Psr7Request('POST', route_path('api.v1.post.polls.id.vote', ['id' => 2]), [], json_encode(['option_id' => 10]));
        $response = $this->controller->vote($request, 2);

        self::assertSame(422, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertStringContainsString('expired', strtolower($body['error']));
    }

    public function testAnonymousPollHidesUserIdInVote(): void
    {
        $_SESSION['user_id'] = 77;
        $poll = new Poll();
        $poll->id = 3;
        $poll->is_anonymous = true;
        $this->store->save($poll);

        $opt = new PollOption();
        $opt->id = 20;
        $opt->poll_id = 3;
        $this->store->save($opt);

        $request = new Psr7Request('POST', route_path('api.v1.post.polls.id.vote', ['id' => 3]), [], json_encode(['option_id' => 20]));
        $response = $this->controller->vote($request, 3);

        self::assertSame(200, $response->getStatusCode());

        $votes = $this->store->findBy(Vote::class, ['votable_id' => 20]);
        self::assertNotEmpty($votes);
        $savedVote = $votes[0];
        self::assertInstanceOf(Vote::class, $savedVote);
        self::assertSame(77, $savedVote->user_id);
    }
}
