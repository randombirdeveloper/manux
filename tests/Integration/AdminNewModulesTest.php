<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\OutboxMessage;
use App\Domain\Entities\PersonalAccessTokenEntity;
use App\Domain\Entities\Poll;
use App\Domain\Entities\PollOption;
use App\Domain\Entities\Post;
use App\Domain\Entities\PostRevision;
use App\Domain\Entities\SystemSetting;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Domain\Entities\Webhook;
use App\Http\Controllers\Admin\AdminHoneypotController;
use App\Http\Controllers\Admin\AdminNotificationTemplateController;
use App\Http\Controllers\Admin\AdminOutboxController;
use App\Http\Controllers\Admin\AdminPollController;
use App\Http\Controllers\Admin\AdminPostRevisionController;
use App\Http\Controllers\Admin\AdminTokenController;
use App\Http\Controllers\Admin\AdminWebhookController;
use App\Http\Controllers\Admin\AdminWebhookDeliveryController;
use App\Http\Controllers\Web\AuthOAuthWebController;
use App\Http\Psr7Request;
use Manux\Extension\MeilisearchSearch\MeilisearchDriver;
use App\Storage\LocalDriver;
use Manux\Extension\S3Storage\S3CompatibleDriver;
use PHPUnit\Framework\TestCase;

final class AdminNewModulesTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private ?Post $seededPost = null;

    public function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'memory']);
        $this->em = new EntityManager($this->connection);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $user = new User();
        $user->username = 'admin';
        $user->email = 'admin@example.com';
        $user->password_hash = password_hash('password123', PASSWORD_DEFAULT);
        $user->role_id = 1;
        $user->is_active = true;
        $user->created_at = date('Y-m-d H:i:s');
        $user->updated_at = date('Y-m-d H:i:s');
        $this->em->persist($user);

        $thread = new Thread();
        $thread->user_id = 1;
        $thread->category_id = 1;
        $thread->title = 'Test Thread';
        $thread->content = 'Thread content';
        $thread->created_at = date('Y-m-d H:i:s');
        $this->em->persist($thread);

        $post = new Post();
        $post->thread_id = 1;
        $post->user_id = 1;
        $post->content = 'Original post content';
        $post->created_at = date('Y-m-d H:i:s');
        $this->em->persist($post);

        $this->em->flush();
        $this->seededPost = $post;
    }

    public function testAdminPollControllerLifecycle(): void
    {
        $controller = $this->createPollController();

        $addResp = $controller->add(new Psr7Request('GET', route_path('admin.polls.add')));
        $this->assertSame(200, $addResp->getStatusCode());

        $storeReq = (new Psr7Request('POST', route_path('admin.polls.store')))->withParsedBody([
            'question' => 'Favorite Framework?',
            'thread_id' => 1,
            'is_multiple_choice' => '1',
            'options' => ['PHP', 'TypeScript', 'Rust'],
        ]);
        $storeResp = $controller->store($storeReq);
        $this->assertSame(302, $storeResp->getStatusCode());

        $polls = $this->em->findBy(Poll::class);
        $this->assertNotEmpty($polls);
        $poll = $polls[0];
        $this->assertSame('Favorite Framework?', $poll->question);

        $options = $this->em->findBy(PollOption::class, ['poll_id' => $poll->id]);
        $this->assertCount(3, $options);

        $indexResp = $controller->index(new Psr7Request('GET', route_path('admin.polls.store')));
        $this->assertSame(200, $indexResp->getStatusCode());

        $editResp = $controller->edit(new Psr7Request('GET', "/admin/polls/edit/{$poll->id}"), (int)$poll->id);
        $this->assertSame(200, $editResp->getStatusCode());

        $updateReq = (new Psr7Request('POST', "/admin/polls/update/{$poll->id}"))->withParsedBody([
            'question' => 'Updated Poll Question?',
            'is_closed' => '1',
        ]);
        $updateResp = $controller->update($updateReq, (int)$poll->id);
        $this->assertSame(302, $updateResp->getStatusCode());

        $updated = $this->em->find(Poll::class, $poll->id);
        $this->assertInstanceOf(Poll::class, $updated);
        $this->assertSame('Updated Poll Question?', $updated->question);
        $this->assertTrue($updated->is_closed);

        $delResp = $controller->destroy(new Psr7Request('POST', "/admin/polls/delete/{$poll->id}"), (int)$poll->id);
        $this->assertSame(302, $delResp->getStatusCode());
        $this->assertNull($this->em->find(Poll::class, $poll->id));
    }

    public function testAdminWebhookControllerLifecycle(): void
    {
        $controller = $this->createWebhookController();

        $addResp = $controller->add(new Psr7Request('GET', route_path('admin.webhooks.add')));
        $this->assertSame(200, $addResp->getStatusCode());

        $storeReq = (new Psr7Request('POST', route_path('admin.webhooks.store')))->withParsedBody([
            'target_url' => 'https://example.com/webhook',
            'event' => 'thread.created',
            'secret' => 'supersecret123',
            'is_active' => '1',
        ]);
        $storeResp = $controller->store($storeReq);
        $this->assertSame(302, $storeResp->getStatusCode());

        $webhooks = $this->em->findBy(Webhook::class);
        $this->assertNotEmpty($webhooks);
        $webhook = $webhooks[0];
        $this->assertSame('https://example.com/webhook', $webhook->target_url);

        $indexResp = $controller->index(new Psr7Request('GET', route_path('admin.webhooks.store')));
        $this->assertSame(200, $indexResp->getStatusCode());

        $editResp = $controller->edit(new Psr7Request('GET', "/admin/webhooks/edit/{$webhook->id}"), (int)$webhook->id);
        $this->assertSame(200, $editResp->getStatusCode());

        $updateReq = (new Psr7Request('POST', "/admin/webhooks/update/{$webhook->id}"))->withParsedBody([
            'target_url' => 'https://example.com/webhook-updated',
            'event' => 'post.created',
            'secret' => 'newsecret',
            'is_active' => '0',
        ]);
        $updateResp = $controller->update($updateReq, (int)$webhook->id);
        $this->assertSame(302, $updateResp->getStatusCode());

        $updated = $this->em->find(Webhook::class, $webhook->id);
        $this->assertInstanceOf(Webhook::class, $updated);
        $this->assertSame('https://example.com/webhook-updated', $updated->target_url);
        $this->assertSame('inactive', $updated->getStatus()->toLegacyString());

        $testResp = $controller->test(new Psr7Request('POST', "/admin/webhooks/test/{$webhook->id}"), (int)$webhook->id);
        $this->assertSame(302, $testResp->getStatusCode());

        $delResp = $controller->destroy(new Psr7Request('POST', "/admin/webhooks/delete/{$webhook->id}"), (int)$webhook->id);
        $this->assertSame(302, $delResp->getStatusCode());
        $this->assertNull($this->em->find(Webhook::class, $webhook->id));
    }

    public function testAdminNotificationTemplateControllerLifecycle(): void
    {
        $controller = $this->createNotificationTemplateController();

        $addResp = $controller->add(new Psr7Request('GET', route_path('admin.notification_templates.add')));
        $this->assertSame(200, $addResp->getStatusCode());

        $storeReq = (new Psr7Request('POST', route_path('admin.notification_templates.store')))->withParsedBody([
            'event_key' => 'welcome_email',
            'channel' => 'mail',
            'subject' => 'Welcome to Forum!',
            'body_template' => 'Hello {{username}}, welcome!',
        ]);
        $storeResp = $controller->store($storeReq);
        $this->assertSame(302, $storeResp->getStatusCode());

        $settings = $this->em->findBy(SystemSetting::class, ['key_name' => 'notif_tpl_welcome_email']);
        $this->assertNotEmpty($settings);
        $setting = $settings[0];

        $indexResp = $controller->index(new Psr7Request('GET', route_path('admin.notification_templates.store')));
        $this->assertSame(200, $indexResp->getStatusCode());

        $editResp = $controller->edit(new Psr7Request('GET', "/admin/notification-templates/edit/{$setting->key_name}"), $setting->key_name);
        $this->assertSame(200, $editResp->getStatusCode());

        $updateReq = (new Psr7Request('POST', "/admin/notification-templates/update/{$setting->key_name}"))->withParsedBody([
            'event_key' => 'welcome_email',
            'channel' => 'mail',
            'subject' => 'Welcome Updated!',
            'body_template' => 'Updated text',
        ]);
        $updateResp = $controller->update($updateReq, $setting->key_name);
        $this->assertSame(302, $updateResp->getStatusCode());

        $delResp = $controller->destroy(new Psr7Request('POST', "/admin/notification-templates/delete/{$setting->key_name}"), $setting->key_name);
        $this->assertSame(302, $delResp->getStatusCode());
        $this->assertEmpty($this->em->findBy(SystemSetting::class, ['key_name' => 'notif_tpl_welcome_email']));
    }

    public function testAdminOutboxControllerLifecycle(): void
    {
        $outbox = new OutboxMessage();
        $outbox->event_name = 'thread.created';
        $outbox->payload = '{"id":1}';
        $outbox->processed_at = date('Y-m-d H:i:s');
        $this->em->persist($outbox);
        $this->em->flush();

        $controller = $this->createOutboxController();
        $indexResp = $controller->index(new Psr7Request('GET', route_path('admin.outbox')));
        $this->assertSame(200, $indexResp->getStatusCode());

        $retryResp = $controller->retry(new Psr7Request('POST', "/admin/outbox/retry/{$outbox->id}"), (int)$outbox->id);
        $this->assertSame(302, $retryResp->getStatusCode());

        $reloaded = $this->em->find(OutboxMessage::class, $outbox->id);
        $this->assertInstanceOf(OutboxMessage::class, $reloaded);
        $this->assertNull($reloaded->processed_at);

        $reloaded->processed_at = date('Y-m-d H:i:s');
        $this->em->persist($reloaded);
        $this->em->flush();

        $purgeResp = $controller->purge(new Psr7Request('POST', route_path('admin.outbox.purge')));
        $this->assertSame(302, $purgeResp->getStatusCode());
        $this->assertNull($this->em->find(OutboxMessage::class, $outbox->id));
    }

    public function testAdminPostRevisionControllerLifecycle(): void
    {
        $postId = (int)($this->seededPost ? $this->seededPost->id : 1);
        $revision = new PostRevision();
        $revision->post_id = $postId;
        $revision->user_id = 1;
        $revision->old_content = 'Old content before edit';
        $revision->new_content = 'Original post content';
        $revision->edit_reason = 'Typo fix';
        $revision->created_at = date('Y-m-d H:i:s');
        $this->em->persist($revision);
        $this->em->flush();

        $controller = $this->createPostRevisionController();
        $indexResp = $controller->index(new Psr7Request('GET', route_path('admin.post_revisions')));
        $this->assertSame(200, $indexResp->getStatusCode());

        $viewResp = $controller->view(new Psr7Request('GET', "/admin/post-revisions/view/{$revision->id}"), (int)$revision->id);
        $this->assertSame(200, $viewResp->getStatusCode());

        $revertResp = $controller->revert(new Psr7Request('POST', "/admin/post-revisions/revert/{$revision->id}"), (int)$revision->id);
        $this->assertSame(302, $revertResp->getStatusCode());

        $post = $this->em->find(Post::class, $postId);
        $this->assertInstanceOf(Post::class, $post);
        $this->assertSame('Old content before edit', $post->content);
    }

    public function testAdminWebhookDeliveryController(): void
    {
        $setting = new SystemSetting();
        $setting->key_name = 'wh_deliv_test_1';
        $setting->value_text = (string)json_encode([
            'target_url' => 'https://example.com/webhook',
            'event' => 'thread.created',
            'status_code' => 200,
            'duration_ms' => 120,
            'delivered_at' => date('Y-m-d H:i:s'),
        ]);
        $this->em->persist($setting);
        $this->em->flush();

        $controller = $this->createWebhookDeliveryController();
        $resp = $controller->index(new Psr7Request('GET', route_path('admin.webhook_deliveries')));
        $this->assertSame(200, $resp->getStatusCode());
    }

    public function testAdminHoneypotControllerLifecycle(): void
    {
        $setting = new SystemSetting();
        $setting->key_name = 'honeypot_trap_test_1';
        $setting->value_text = (string)json_encode([
            'ip' => '192.168.1.100',
            'field' => 'hp_website',
            'user_agent' => 'Spambot 1.0',
            'detected_at' => date('Y-m-d H:i:s'),
        ]);
        $this->em->persist($setting);
        $this->em->flush();

        $controller = $this->createHoneypotController();
        $indexResp = $controller->index(new Psr7Request('GET', route_path('admin.honeypot')));
        $this->assertSame(200, $indexResp->getStatusCode());

        $clearResp = $controller->clear(new Psr7Request('POST', route_path('admin.honeypot.clear')));
        $this->assertSame(302, $clearResp->getStatusCode());
        $this->assertEmpty($this->em->findBy(SystemSetting::class, ['key_name' => 'honeypot_trap_test_1']));
    }

    public function testAdminTokenControllerLifecycle(): void
    {
        $token = new PersonalAccessTokenEntity();
        $token->user_id = 1;
        $token->name = 'Test CLI Token';
        $token->token_hash = hash('sha256', 'token-secret');
        $token->abilities_json = (string)json_encode(['thread.read', 'thread.write']);
        $token->created_at = date('Y-m-d H:i:s');
        $this->em->persist($token);
        $this->em->flush();

        $controller = $this->createTokenController();
        $indexResp = $controller->index(new Psr7Request('GET', route_path('admin.tokens')));
        $this->assertSame(200, $indexResp->getStatusCode());

        $revokeResp = $controller->revoke(new Psr7Request('POST', "/admin/tokens/revoke/{$token->id}"), (int)$token->id);
        $this->assertSame(302, $revokeResp->getStatusCode());
        $this->assertNull($this->em->find(PersonalAccessTokenEntity::class, $token->id));
    }

    public function testAuthOAuthWebControllerRedirectAndCallback(): void
    {
        $controller = new AuthOAuthWebController();

        $redResp = $controller->redirect(new Psr7Request('GET', route_path('auth.oauth.redirect', ['provider' => 'github'])), 'github');
        $this->assertSame(302, $redResp->getStatusCode());
        $loc = $redResp->getHeaderLine('Location');
        $this->assertStringContainsString(route_path('login.post'), $loc);

        $invalidResp = $controller->redirect(new Psr7Request('GET', route_path('auth.oauth.redirect', ['provider' => 'unknown'])), 'unknown');
        $this->assertSame(302, $invalidResp->getStatusCode());

        $callbackReq = (new Psr7Request('GET', route_path('auth.oauth.callback', ['provider' => 'github'])))->withQueryParams([
            'code' => 'invalid_code',
            'state' => 'invalid_state',
        ]);
        $callbackResp = $controller->callback($callbackReq, 'github');
        $this->assertSame(302, $callbackResp->getStatusCode());
    }

    public function testStorageDriversTemporaryUrl(): void
    {
        $local = new LocalDriver(__DIR__ . '/../../storage/uploads');
        $tempUrl = $local->temporaryUrl('avatars/user1.png', 3600);
        $this->assertStringContainsString('/storage/uploads/avatars/user1.png?expires=', $tempUrl);
        $this->assertStringContainsString('signature=', $tempUrl);

        $s3 = new S3CompatibleDriver([
            'endpoint' => 'https://s3.amazonaws.com',
            'bucket' => 'test-bucket',
            'key' => 'AKIAIOSFODNN7EXAMPLE',
            'secret' => 'wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY',
            'region' => 'us-east-1',
        ]);
        $s3TempUrl = $s3->temporaryUrl('uploads/doc.pdf', 1800);
        $this->assertStringContainsString('https://s3.amazonaws.com/test-bucket/uploads/doc.pdf?', $s3TempUrl);
        $this->assertStringContainsString('X-Amz-Signature=', $s3TempUrl);
        $this->assertStringContainsString('X-Amz-Expires=1800', $s3TempUrl);
    }

    public function testMeilisearchDriverMethods(): void
    {
        $driver = new MeilisearchDriver([
            'host' => 'http://127.0.0.1:7700',
            'key' => 'masterKey',
        ]);

        $this->assertSame('http://127.0.0.1:7700', $driver->getHost());
        $this->assertSame('masterKey', $driver->getKey());
        $this->assertTrue($driver->bulkIndex('threads', []));
    }

    private function createPollController(): AdminPollController
    {
        $translator = new \App\I18n\Translator();
        $polls = new \App\Modules\Forum\Infrastructure\Persistence\EntityManagerPollRepository($this->em);
        $options = new \App\Modules\Forum\Infrastructure\Persistence\EntityManagerPollOptionRepository($this->em);
        return new AdminPollController(
            new \App\Application\Admin\Polls\PollCommandService($polls, $options),
            new \App\Application\Admin\Polls\PollQueryService($polls, $options),
            new \App\Http\Responders\AdminResponder(new \App\View\TemplateEngine(), $translator),
            $translator
        );
    }

    private function createWebhookController(): AdminWebhookController
    {
        $translator = new \App\I18n\Translator();
        $webhooks = new \App\Modules\Operations\Infrastructure\Persistence\DatabaseWebhookRepository($this->em);
        return new AdminWebhookController(
            new \App\Application\Admin\Webhooks\WebhookCommandService($webhooks, new \App\Webhooks\WebhookDispatcher()),
            new \App\Application\Admin\Webhooks\WebhookQueryService($webhooks),
            new \App\Http\Responders\AdminResponder(new \App\View\TemplateEngine(), $translator),
            $translator
        );
    }

    private function createNotificationTemplateController(): AdminNotificationTemplateController
    {
        $translator = new \App\I18n\Translator();
        $settings = new \App\Infrastructure\Persistence\EntityManagerSettingsRepository($this->em);
        return new AdminNotificationTemplateController(
            new \App\Application\Admin\NotificationTemplates\NotificationTemplateService($settings),
            new \App\Http\Responders\AdminResponder(new \App\View\TemplateEngine(), $translator),
            $translator
        );
    }

    private function createOutboxController(): AdminOutboxController
    {
        $translator = new \App\I18n\Translator();
        $outbox = new \App\Modules\Operations\Infrastructure\Persistence\DatabaseOutboxRepository($this->em);
        return new AdminOutboxController(
            new \App\Application\Admin\Outbox\OutboxCommandService($outbox),
            new \App\Application\Admin\Outbox\OutboxQueryService($outbox),
            new \App\Http\Responders\AdminResponder(new \App\View\TemplateEngine(), $translator),
            $translator
        );
    }

    private function createPostRevisionController(): AdminPostRevisionController
    {
        $translator = new \App\I18n\Translator();
        $revisions = new \App\Modules\Forum\Infrastructure\Persistence\DatabasePostRevisionRepository($this->em);
        $posts = new \App\Infrastructure\Persistence\EntityManagerPostRepository($this->em);
        return new AdminPostRevisionController(
            new \App\Application\Admin\PostRevisions\PostRevisionService($revisions, $posts, $translator),
            new \App\Infrastructure\Services\DiffRenderer(),
            new \App\Http\Responders\AdminResponder(new \App\View\TemplateEngine(), $translator),
            $translator
        );
    }

    private function createWebhookDeliveryController(): AdminWebhookDeliveryController
    {
        $translator = new \App\I18n\Translator();
        $settings = new \App\Infrastructure\Persistence\EntityManagerSettingsRepository($this->em);
        return new AdminWebhookDeliveryController(
            new \App\Application\Admin\Webhooks\WebhookDeliveryQueryService($settings),
            new \App\Http\Responders\AdminResponder(new \App\View\TemplateEngine(), $translator),
            $translator
        );
    }

    private function createHoneypotController(): AdminHoneypotController
    {
        $translator = new \App\I18n\Translator();
        $settings = new \App\Infrastructure\Persistence\EntityManagerSettingsRepository($this->em);
        return new AdminHoneypotController(
            new \App\Application\Admin\Honeypot\HoneypotService($settings),
            new \App\Http\Responders\AdminResponder(new \App\View\TemplateEngine(), $translator),
            $translator
        );
    }

    private function createTokenController(): AdminTokenController
    {
        $translator = new \App\I18n\Translator();
        $tokens = new \App\Infrastructure\Persistence\EntityManagerTokenRepository($this->em);
        $users = new \App\Infrastructure\Persistence\EntityManagerUserRepository($this->em);
        return new AdminTokenController(
            new \App\Application\Admin\Tokens\TokenService($tokens, $users),
            new \App\Http\Responders\AdminResponder(new \App\View\TemplateEngine(), $translator),
            $translator
        );
    }
}
