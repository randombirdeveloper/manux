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

final class PollRevoteTest extends TestCase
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
        $_SESSION['user_id'] = 55;
    }

    public function testRevotingFailsWhenNotAllowed(): void
    {
        $poll = new Poll();
        $poll->id = 1;
        $poll->allow_revote = false;
        $this->store->save($poll);

        $opt1 = new PollOption();
        $opt1->id = 11;
        $opt1->poll_id = 1;
        $this->store->save($opt1);

        $opt2 = new PollOption();
        $opt2->id = 12;
        $opt2->poll_id = 1;
        $this->store->save($opt2);

        $vote = new Vote();
        $vote->user_id = 55;
        $vote->votable_type = 'poll_option';
        $vote->votable_id = 11;
        $this->store->save($vote);

        $request = new Psr7Request('POST', route_path('api.v1.post.polls.id.vote', ['id' => 1]), [], json_encode(['option_id' => 12]));
        $response = $this->controller->vote($request, 1);

        self::assertSame(400, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertStringContainsString('not allowed', strtolower($body['error']));
    }

    public function testRevotingSucceedsWhenAllowed(): void
    {
        $poll = new Poll();
        $poll->id = 2;
        $poll->allow_revote = true;
        $this->store->save($poll);

        $opt1 = new PollOption();
        $opt1->id = 21;
        $opt1->poll_id = 2;
        $opt1->votes_count = 1;
        $this->store->save($opt1);

        $opt2 = new PollOption();
        $opt2->id = 22;
        $opt2->poll_id = 2;
        $opt2->votes_count = 0;
        $this->store->save($opt2);

        $vote = new Vote();
        $vote->id = 99;
        $vote->user_id = 55;
        $vote->votable_type = 'poll_option';
        $vote->votable_id = 21;
        $this->store->save($vote);

        $request = new Psr7Request('POST', route_path('api.v1.post.polls.id.vote', ['id' => 2]), [], json_encode(['option_id' => 22]));
        $response = $this->controller->vote($request, 2);

        self::assertSame(200, $response->getStatusCode());

        $updatedOpt1 = $this->store->find(PollOption::class, 21);
        self::assertInstanceOf(PollOption::class, $updatedOpt1);
        self::assertSame(0, $updatedOpt1->votes_count);

        $updatedOpt2 = $this->store->find(PollOption::class, 22);
        self::assertInstanceOf(PollOption::class, $updatedOpt2);
        self::assertSame(1, $updatedOpt2->votes_count);

        $oldVotes = $this->store->findBy(Vote::class, ['votable_id' => 21, 'user_id' => 55]);
        self::assertEmpty($oldVotes);

        $newVotes = $this->store->findBy(Vote::class, ['votable_id' => 22, 'user_id' => 55]);
        self::assertCount(1, $newVotes);
    }
}
