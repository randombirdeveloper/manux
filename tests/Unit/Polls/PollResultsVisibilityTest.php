<?php

declare(strict_types=1);

namespace Tests\Unit\Polls;

use App\Domain\Entities\Poll;
use App\Domain\Entities\PollOption;
use App\Domain\Entities\Vote;
use App\Http\Controllers\Api\V1\PollApiController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeEntityStore;

final class PollResultsVisibilityTest extends TestCase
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
    }

    public function testAlwaysVisibilityShowsVoteCountsImmediately(): void
    {
        $_SESSION['user_id'] = 10;
        $poll = new Poll();
        $poll->id = 1;
        $poll->results_visibility = 'always';
        $this->store->save($poll);

        $opt = new PollOption();
        $opt->id = 101;
        $opt->poll_id = 1;
        $opt->votes_count = 5;
        $this->store->save($opt);

        $request = new Psr7Request('GET', route_path('api.v1.get.polls.id.results', ['id' => 1]));
        $response = $this->controller->results($request, 1);

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertSame(5, $body['data']['options'][0]['votes_count']);
        self::assertNull($body['data']['poll']['notice']);
    }

    public function testAfterVoteVisibilityHidesResultsUntilUserVotes(): void
    {
        $_SESSION['user_id'] = 20;
        $poll = new Poll();
        $poll->id = 2;
        $poll->results_visibility = 'after_vote';
        $this->store->save($poll);

        $opt = new PollOption();
        $opt->id = 201;
        $opt->poll_id = 2;
        $opt->votes_count = 10;
        $this->store->save($opt);

        $request = new Psr7Request('GET', route_path('api.v1.get.polls.id.results', ['id' => 2]));
        $response = $this->controller->results($request, 2);

        $body = json_decode((string)$response->getBody(), true);
        self::assertNull($body['data']['options'][0]['votes_count']);
        self::assertNotNull($body['data']['poll']['notice']);

        $vote = new Vote();
        $vote->user_id = 20;
        $vote->votable_type = 'poll_option';
        $vote->votable_id = 201;
        $this->store->save($vote);

        $responseVoted = $this->controller->results($request, 2);
        $bodyVoted = json_decode((string)$responseVoted->getBody(), true);
        self::assertSame(10, $bodyVoted['data']['options'][0]['votes_count']);
    }

    public function testAfterEndVisibilityHidesResultsUntilPollExpires(): void
    {
        $_SESSION['user_id'] = 30;
        $poll = new Poll();
        $poll->id = 3;
        $poll->results_visibility = 'after_end';
        $poll->expires_at = date('Y-m-d H:i:s', time() + 3600);
        $this->store->save($poll);

        $opt = new PollOption();
        $opt->id = 301;
        $opt->poll_id = 3;
        $opt->votes_count = 7;
        $this->store->save($opt);

        $request = new Psr7Request('GET', route_path('api.v1.get.polls.id.results', ['id' => 3]));
        $response = $this->controller->results($request, 3);
        $body = json_decode((string)$response->getBody(), true);
        self::assertNull($body['data']['options'][0]['votes_count']);

        $poll->expires_at = '2020-01-01 00:00:00';
        $this->store->save($poll);

        $responseExpired = $this->controller->results($request, 3);
        $bodyExpired = json_decode((string)$responseExpired->getBody(), true);
        self::assertSame(7, $bodyExpired['data']['options'][0]['votes_count']);
    }
}
