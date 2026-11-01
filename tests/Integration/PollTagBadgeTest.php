<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Badge;
use App\Domain\Entities\Poll;
use App\Domain\Entities\PollOption;
use App\Domain\Entities\Tag;
use App\Domain\Entities\User;
use App\Gamification\BadgeEngine;
use App\Http\Controllers\Api\V1\BadgeApiController;
use App\Http\Controllers\Api\V1\PollApiController;
use App\Http\Controllers\Api\V1\TagApiController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\Infrastructure\Persistence\EntityManagerBadgeRepository;
use App\Infrastructure\Persistence\EntityManagerTagRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;

class PollTagBadgeTest extends TestCase
{
    private EntityManager $em;
    private Translator $translator;

    public function setUp(): void
    {
        $conn = new Connection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
        $this->em = new EntityManager($conn);
        $runner = new MigrationRunner($conn);
        $runner->runUp();
        $this->translator = new Translator();
    }

    public function testTagManagementApi(): void
    {
        $this->setUp();
        $controller = new TagApiController(new EntityManagerTagRepository($this->em), $this->translator);

        $reqStore = new Psr7Request('POST', route_path('api.v1.post.tags'), [], json_encode([
            'name' => 'Architecture',
            'color' => '#10b981',
            'icon' => 'layers',
        ]));
        $resStore = $controller->store($reqStore);
        $this->assertTrue($resStore->getStatusCode() === 201, 'Tag store should return 201 Created');

        $reqIndex = new Psr7Request('GET', route_path('api.v1.post.tags'));
        $resIndex = $controller->index($reqIndex);
        $this->assertTrue($resIndex->getStatusCode() === 200, 'Tag index should return 200 OK');
        $indexData = json_decode((string)$resIndex->getBody(), true);
        $this->assertTrue(count($indexData['data']['data']) >= 1, 'Tag list should contain at least 1 item');
    }

    public function testPollSystemApi(): void
    {
        $this->setUp();

        $poll = new Poll();
        $poll->thread_id = 1;
        $poll->question = 'Which PHP version do you use?';
        $this->em->save($poll);

        $opt1 = new PollOption();
        $opt1->poll_id = $poll->id;
        $opt1->option_text = 'PHP 8.2';
        $this->em->save($opt1);

        $controller = new PollApiController(
            new \App\Modules\Forum\Infrastructure\Persistence\EntityManagerPollRepository($this->em),
            new \App\Modules\Forum\Infrastructure\Persistence\EntityManagerPollOptionRepository($this->em),
            new \App\Infrastructure\Persistence\EntityManagerVoteRepository($this->em),
            $this->translator
        );

        $reqShow = new Psr7Request('GET', "/api/v1/polls/{$poll->id}");
        $resShow = $controller->show($reqShow, $poll->id);
        $this->assertTrue($resShow->getStatusCode() === 200, 'Poll show should return 200 OK');

        $reqVote = (new Psr7Request('POST', "/api/v1/polls/{$poll->id}/vote", [], json_encode(['option_id' => $opt1->id])))->withAttribute('auth_user_id', 1);
        $resVote = $controller->vote($reqVote, $poll->id);
        $this->assertTrue($resVote->getStatusCode() === 200, 'Poll vote should return 200 OK');

        $updatedOpt = $this->em->find(PollOption::class, $opt1->id);
        $this->assertTrue($updatedOpt->votes_count === 1, 'Option votes count should be incremented');
    }

    public function testBadgeEngineAndApi(): void
    {
        $this->setUp();

        $user = new User();
        $user->username = 'badgeuser';
        $user->email = 'badge@example.com';
        $user->password_hash = '123';
        $this->em->save($user);

        $badge = new Badge();
        $badge->name = 'Veteran Poster';
        $badge->description = 'Awarded for reaching 500 reputation';
        $badge->min_reputation = 500;
        $this->em->save($badge);

        $engine = new BadgeEngine($this->em);
        $awarded = $engine->checkAndAwardBadges($user, 600);
        $this->assertTrue(count($awarded) >= 1, 'Should award badge for 600 rep');

        $userRepo = new EntityManagerUserRepository($this->em);
        $controller = new BadgeApiController(new EntityManagerBadgeRepository($this->em), $this->translator, $userRepo, $engine);
        $resUserBadges = $controller->userBadges(new Psr7Request('GET', "/api/v1/users/{$user->id}/badges"), $user->id);
        $this->assertTrue($resUserBadges->getStatusCode() === 200, 'User badges endpoint should return 200 OK');
        $userBadgesData = json_decode((string)$resUserBadges->getBody(), true);
        $this->assertTrue(count($userBadgesData['data']['data']) >= 1, 'User should have at least 1 badge');

        $resProgress = $controller->userBadgeProgress(new Psr7Request('GET', "/api/v1/users/{$user->id}/badges/progress"), $user->id);
        $this->assertTrue($resProgress->getStatusCode() === 200, 'User badge progress should return 200 OK');
        $progressData = json_decode((string)$resProgress->getBody(), true);
        $this->assertGreaterThanOrEqual(1, count($progressData['data']['badges']));
        $badgeNames = array_column($progressData['data']['badges'], 'name');
        $this->assertContains('Veteran Poster', $badgeNames);

        $resNotFound = $controller->userBadgeProgress(new Psr7Request('GET', '/api/v1/users/9999/badges/progress'), 9999);
        $this->assertSame(404, $resNotFound->getStatusCode());
    }
}
