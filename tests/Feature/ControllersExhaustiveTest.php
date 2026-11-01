<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;
use App\Http\Controllers\Web\ForumController;
use App\Http\Controllers\Web\ThreadWebController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\Api\V1\NotificationApiController;
use App\Http\Controllers\Api\V1\VoteApiController;
use App\Http\Controllers\Api\V1\BookmarkApiController;
use App\Http\Controllers\Api\V1\SubscriptionApiController;
use App\Http\Controllers\Api\V1\PollApiController;
use App\Http\Controllers\Api\V1\TagApiController;
use App\Http\Controllers\Api\V1\BadgeApiController;
use App\Http\Controllers\Api\V1\ConversationApiController;
use App\Http\Psr7Request;

class ControllersExhaustiveTest extends TestCase
{
    public function testHomeController(): void
    {
        $controller = app(ForumController::class);
        $request = new Psr7Request('GET', '/');
        $response = $controller->index($request);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString('text/html', $response->getHeaderLine('Content-Type'));
    }

    public function testThreadController(): void
    {
        $controller = app(ThreadWebController::class);
        $request = new Psr7Request('GET', route_path('threads.index'));
        $response = $controller->index($request);
        $this->assertEquals(200, $response->getStatusCode());

        $threadPath = function_exists('thread_url') ? (string)parse_url(thread_url(1), PHP_URL_PATH) : route_path('threads.show', ['id' => 1]);
        $showReq = new Psr7Request('GET', $threadPath);
        $showRes = $controller->show($showReq, 1);
        $this->assertContains($showRes->getStatusCode(), [200, 301, 404]);
    }

    public function testAssetController(): void
    {
        $controller = new AssetController();

        $res404 = $controller->servePublicAsset('non_existent_file.css');
        $this->assertEquals(404, $res404->getStatusCode());

        $resTheme404 = $controller->serveThemeAsset('non_existent_theme.css');
        $this->assertEquals(404, $resTheme404->getStatusCode());
    }

    public function testNotificationApiController(): void
    {
        $controller = new NotificationApiController();
        $request = (new Psr7Request('GET', route_path('api.v1.get.notifications')))->withAttribute('auth_user_id', 1);
        $response = $controller->index($request);

        $this->assertEquals(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertIsArray($body['data']);

        $mark404 = $controller->markAsRead($request, 999999);
        $this->assertEquals(404, $mark404->getStatusCode());
    }

    public function testVoteApiController(): void
    {
        $controller = new VoteApiController();
        $request = (new Psr7Request('POST', '/api/v1/votes/thread/1', [], json_encode(['value' => 1])))->withAttribute('auth_user_id', 1);

        $resThread = $controller->voteThread($request, 1);
        $this->assertEquals(200, $resThread->getStatusCode());

        $resPost = $controller->votePost($request, 1);
        $this->assertEquals(200, $resPost->getStatusCode());
    }

    public function testBookmarkApiController(): void
    {
        $controller = new BookmarkApiController();
        $toggleReq = (new Psr7Request('POST', '/api/v1/bookmarks/toggle/1'))->withAttribute('auth_user_id', 1);
        $toggleRes = $controller->toggle($toggleReq, 1);
        $this->assertContains($toggleRes->getStatusCode(), [200, 201]);
    }

    public function testSubscriptionApiController(): void
    {
        $controller = new SubscriptionApiController();
        $request = (new Psr7Request('POST', '/api/v1/subscriptions/toggle/1'))->withAttribute('auth_user_id', 1);
        $response = $controller->toggle($request, 1);
        $this->assertContains($response->getStatusCode(), [200, 201]);
    }

    public function testPollApiController(): void
    {
        $controller = new PollApiController();
        $showReq = new Psr7Request('GET', route_path('api.v1.get.polls.id', ['id' => 1]));
        $showRes = $controller->show($showReq, 1);
        $this->assertContains($showRes->getStatusCode(), [200, 404]);

        $voteReq = (new Psr7Request('POST', route_path('api.v1.post.polls.id.vote', ['id' => 1]), [], json_encode(['option_id' => 1])))->withAttribute('auth_user_id', 1);
        $voteRes = $controller->vote($voteReq, 1);
        $this->assertContains($voteRes->getStatusCode(), [200, 404]);
    }

    public function testTagAndBadgeApiControllers(): void
    {
        $tagCtrl = new TagApiController();
        $tagReq = new Psr7Request('GET', route_path('api.v1.post.tags'));
        $tagRes = $tagCtrl->index($tagReq);
        $this->assertEquals(200, $tagRes->getStatusCode());

        $badgeCtrl = new BadgeApiController();
        $badgeReq = new Psr7Request('GET', route_path('api.v1.get.badges'));
        $badgeRes = $badgeCtrl->index($badgeReq);
        $this->assertEquals(200, $badgeRes->getStatusCode());
    }

    public function testConversationApiController(): void
    {
        $convCtrl = new ConversationApiController();
        $request = (new Psr7Request('GET', route_path('api.v1.post.conversations')))->withAttribute('auth_user_id', 1);
        $response = $convCtrl->index($request);
        $this->assertEquals(200, $response->getStatusCode());
    }
}
