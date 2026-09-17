<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Auth\OAuth\DiscordProvider;
use App\Auth\OAuth\GitHubProvider;
use App\Auth\OAuth\GoogleProvider;
use App\Application\Data\HttpResponse;
use Tests\Fixtures\HttpClientFake;
use App\Console\Commands\GenerateApiDocsCommand;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Http\Controllers\Api\V1\ConversationApiController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\Infrastructure\Persistence\EntityManagerConversationRepository;
use App\Modules\Messaging\Infrastructure\Persistence\DatabaseConversationMessageRepository;

class PrivateMessagingAndOAuthProvidersTest extends TestCase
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

    public function testPrivateMessagingApi(): void
    {
        $this->setUp();

        $controller = new ConversationApiController(
            new EntityManagerConversationRepository($this->em),
            new DatabaseConversationMessageRepository($this->em),
            $this->translator
        );

        $reqCreate = (new Psr7Request('POST', route_path('api.v1.post.conversations'), [], json_encode([
            'title' => 'Project Alignment',
            'creator_id' => 1,
            'message' => 'Hello, let us align on the new DDD architecture!',
        ])))->withAttribute('auth_user_id', 1);
        $resCreate = $controller->store($reqCreate);
        $this->assertTrue($resCreate->getStatusCode() === 201, 'Conversation store should return 201 Created');

        $bodyCreate = json_decode((string)$resCreate->getBody(), true);
        $convId = $bodyCreate['data']['conversation']['id'];

        $reqMsg = (new Psr7Request('POST', route_path('api.v1.get.conversations.id.messages', ['id' => $convId]), [], json_encode([
            'message' => 'Sounds great, I reviewed the domain entities!',
        ])))->withAttribute('auth_user_id', 1);
        $resMsg = $controller->sendMessage($reqMsg, $convId);
        $this->assertTrue($resMsg->getStatusCode() === 201, 'Send message should return 201 Created');

        $resList = $controller->messages((new Psr7Request('GET', route_path('api.v1.get.conversations.id.messages', ['id' => $convId])))->withAttribute('auth_user_id', 1), $convId);
        $this->assertTrue($resList->getStatusCode() === 200, 'Get messages should return 200 OK');
        $bodyList = json_decode((string)$resList->getBody(), true);
        $this->assertTrue(count($bodyList['data']['data']) === 2, 'Should contain 2 conversation messages');
    }

    public function testOAuthProvidersClasses(): void
    {
        $httpClient = new HttpClientFake(new HttpResponse(500, ''));
        $github = new GitHubProvider(null, null, null, $httpClient);
        $urlGithub = $github->getAuthorizationUrl('state_gh');
        $this->assertTrue(str_contains($urlGithub, 'github.com'), 'GitHub auth URL match');

        $google = new GoogleProvider(null, null, null, $httpClient);
        $urlGoogle = $google->getAuthorizationUrl('state_goog');
        $this->assertTrue(str_contains($urlGoogle, 'google.com'), 'Google auth URL match');

        $discord = new DiscordProvider(null, null, null, $httpClient);
        $urlDiscord = $discord->getAuthorizationUrl('state_disc');
        $this->assertTrue(str_contains($urlDiscord, 'discord.com'), 'Discord auth URL match');
    }

    public function testGenerateApiDocsCommandExecution(): void
    {
        $cmd = new GenerateApiDocsCommand();
        $this->assertTrue($cmd->getName() === 'generate:apidocs', 'Command name match');
        ob_start();
        $status = $cmd->execute([]);
        $output = ob_get_clean();
        $this->assertSame(0, $status);
        $this->assertStringContainsString(__('cli.apidocs_generated_success'), (string)$output);
    }
}
