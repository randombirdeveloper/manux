<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Auth\EmailChangeService;
use App\Application\Services\UserSettingsDataProvider;
use App\Core\Container;
use App\Domain\Entities\PendingEmailChange;
use App\Domain\Entities\User;
use App\Domain\Repositories\BookmarkRepositoryInterface;
use App\Domain\Repositories\PendingEmailChangeRepositoryInterface;
use App\Domain\Repositories\SubscriptionRepositoryInterface;
use App\Domain\Repositories\UserFriendshipRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Http\Controllers\Api\V1\UserProfileApiController;
use App\Http\Controllers\Web\UserSettingsWebController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;
use App\View\TemplateEngine;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class UserSettingsIntegrationTest extends TestCase
{
    private Container $container;
    private UserRepositoryInterface $userRepo;
    private PendingEmailChangeRepositoryInterface $pendingRepo;
    private BookmarkRepositoryInterface $bookmarkRepo;
    private SubscriptionRepositoryInterface $subRepo;
    private UserFriendshipRepositoryInterface $friendRepo;
    private SettingsSchemaManager $settingsManager;
    private EmailChangeService $emailChangeService;
    private UserSettingsDataProvider $dataProvider;
    private Translator $translator;
    private array $users = [];
    private array $pendingRecords = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->container = new Container();
        Container::setInstance($this->container);

        $this->users = [];
        $this->pendingRecords = [];

        $user = new User();
        $user->id = 55;
        $user->username = 'settingsuser';
        $user->email = 'settingsuser@example.com';
        $user->password_hash = password_hash('Pass1234!', PASSWORD_BCRYPT);
        $user->version = 3;
        $user->custom_title = 'Old Title';
        $user->signature = 'Old Signature';
        $user->avatar = 'old_avatar.jpg';
        $user->cover_type = 'image';
        $user->cover_image = 'old_cover.jpg';
        $this->users[55] = $user;

        $this->userRepo = $this->createMock(UserRepositoryInterface::class);
        $this->userRepo->method('find')->willReturnCallback(fn ($id) => $this->users[$id] ?? null);
        $this->userRepo->method('findByUsername')->willReturnCallback(function ($username) {
            foreach ($this->users as $u) {
                if ($u->username === $username) {
                    return $u;
                }
            }
            return null;
        });
        $this->userRepo->method('findByEmail')->willReturnCallback(function ($email) {
            foreach ($this->users as $u) {
                if (strtolower($u->email) === strtolower($email)) {
                    return $u;
                }
            }
            return null;
        });
        $this->userRepo->method('save')->willReturnCallback(function (User $u) {
            $this->users[$u->id] = $u;
            return true;
        });

        $this->pendingRepo = new class ($this->pendingRecords) implements PendingEmailChangeRepositoryInterface {
            public function __construct(private array &$records)
            {
            }

            public function find(int $id): ?object
            {
                return $this->records[$id] ?? null;
            }

            public function findAll(): array
            {
                return array_values($this->records);
            }

            public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
            {
                return array_values($this->records);
            }

            public function findOneBy(array $criteria): ?object
            {
                foreach ($this->records as $r) {
                    return $r;
                }
                return null;
            }

            public function save(object $entity): void
            {
                if ($entity instanceof PendingEmailChange) {
                    if (empty($entity->id)) {
                        $entity->id = count($this->records) + 1;
                    }
                    $this->records[$entity->id] = $entity;
                }
            }

            public function delete(object $entity): void
            {
                if ($entity instanceof PendingEmailChange && isset($entity->id)) {
                    unset($this->records[$entity->id]);
                }
            }

            public function findActiveByUserId(int $userId): ?PendingEmailChange
            {
                foreach ($this->records as $r) {
                    if ((int)$r->user_id === $userId && $r->isValid()) {
                        return $r;
                    }
                }
                return null;
            }

            public function findByTokenHash(string $tokenHash): ?PendingEmailChange
            {
                foreach ($this->records as $r) {
                    if ($r->token_hash === $tokenHash) {
                        return $r;
                    }
                }
                return null;
            }

            public function invalidatePreviousForUser(int $userId): void
            {
                foreach ($this->records as $r) {
                    if ((int)$r->user_id === $userId && $r->used_at === null) {
                        $r->used_at = date('Y-m-d H:i:s');
                    }
                }
            }

            public function markAsUsed(int $id): bool
            {
                if (isset($this->records[$id])) {
                    $this->records[$id]->used_at = date('Y-m-d H:i:s');
                    return true;
                }
                return false;
            }
        };

        $this->bookmarkRepo = $this->createMock(BookmarkRepositoryInterface::class);
        $this->bookmarkRepo->method('count')->willReturn(5);

        $this->subRepo = $this->createMock(SubscriptionRepositoryInterface::class);
        $this->subRepo->method('count')->willReturn(12);

        $this->friendRepo = $this->createMock(UserFriendshipRepositoryInterface::class);
        $this->friendRepo->method('getPendingRequests')->willReturn([1, 2, 3]);
        $this->friendRepo->method('getFriends')->willReturn([]);

        $this->settingsManager = $this->createMock(SettingsSchemaManager::class);
        $this->settingsManager->method('getSetting')->willReturn(true);

        $this->translator = new Translator('en', __DIR__ . '/../../lang');

        $this->emailChangeService = new EmailChangeService(
            pendingRepo: $this->pendingRepo,
            userRepo: $this->userRepo,
            translator: $this->translator,
            settings: $this->settingsManager
        );

        $this->dataProvider = new UserSettingsDataProvider(
            userRepo: $this->userRepo,
            bookmarkRepo: $this->bookmarkRepo,
            subscriptionRepo: $this->subRepo,
            friendshipRepo: $this->friendRepo,
            pendingEmailRepo: $this->pendingRepo
        );
    }

    public function testDataProviderAggregatesUserDataAndCounts(): void
    {
        $data = $this->dataProvider->getSidebarData(55);

        $this->assertInstanceOf(User::class, $data['user']);
        $this->assertSame('settingsuser', $data['user']->username);
        $this->assertSame(5, $data['totalBookmarks']);
        $this->assertSame(12, $data['totalSubscriptions']);
        $this->assertSame(3, $data['pendingFriendsCount']);
        $this->assertNull($data['activePendingEmail']);
    }

    public function testPatchProfileUpdatesFieldsAndIncrementsVersion(): void
    {
        $api = new UserProfileApiController(
            userRepo: $this->userRepo,
            emailChangeService: $this->emailChangeService,
            translator: $this->translator
        );

        $request = (new Psr7Request('PATCH', route('api.v1.patch.user.profile')))
            ->withAttribute('user_id', 55)
            ->withParsedBody([
                'custom_title' => 'Senior Developer',
                'signature' => 'My New Signature',
                'birthday' => '1995-05-15',
                'version' => 3,
            ]);

        $response = $api->patchProfile($request);
        $this->assertSame(200, $response->getStatusCode());

        $body = json_decode((string)$response->getBody(), true);
        $this->assertTrue($body['success']);
        $this->assertSame('Senior Developer', $body['user']['custom_title']);
        $this->assertSame('My New Signature', $body['user']['signature']);
        $this->assertSame('1995-05-15', $body['user']['birthday']);
        $this->assertSame(4, $body['user']['version']);
    }

    public function testPatchProfileRejectsConcurrencyConflict(): void
    {
        $api = new UserProfileApiController(
            userRepo: $this->userRepo,
            emailChangeService: $this->emailChangeService,
            translator: $this->translator
        );

        $request = (new Psr7Request('PATCH', route('api.v1.patch.user.profile')))
            ->withAttribute('user_id', 55)
            ->withParsedBody([
                'custom_title' => 'Conflict Test',
                'version' => 2,
            ]);

        $response = $api->patchProfile($request);
        $this->assertSame(409, $response->getStatusCode());
    }

    public function testRemoveAvatarAndCover(): void
    {
        $api = new UserProfileApiController(
            userRepo: $this->userRepo,
            emailChangeService: $this->emailChangeService,
            translator: $this->translator
        );

        $avatarReq = (new Psr7Request('DELETE', route('api.v1.delete.user.avatar')))->withAttribute('user_id', 55);
        $avatarRes = $api->removeAvatar($avatarReq);
        $this->assertSame(200, $avatarRes->getStatusCode());
        $this->assertNull($this->users[55]->avatar);

        $coverReq = (new Psr7Request('DELETE', route('api.v1.delete.user.cover')))->withAttribute('user_id', 55);
        $coverRes = $api->removeCover($coverReq);
        $this->assertSame(200, $coverRes->getStatusCode());
        $this->assertSame('gradient', $this->users[55]->cover_type);
        $this->assertSame('sunset_blaze', $this->users[55]->cover_gradient);
        $this->assertNull($this->users[55]->cover_image);
    }

    public function testWebControllerRendersPages(): void
    {
        $_SESSION['user_id'] = 55;

        $view = $this->createMock(TemplateEngine::class);
        $view->method('render')->willReturn('<html>rendered content</html>');

        $web = new UserSettingsWebController(
            dataProvider: $this->dataProvider,
            view: $view,
            translator: $this->translator,
            userRepo: $this->userRepo,
            emailChangeService: $this->emailChangeService
        );

        $request = (new Psr7Request('GET', '/user/settings/general'))->withAttribute('user_id', 55);
        $res = $web->general($request);
        $this->assertSame(200, $res->getStatusCode());

        $requestSec = (new Psr7Request('GET', '/user/settings/security'))->withAttribute('user_id', 55);
        $resSec = $web->security($requestSec);
        $this->assertSame(200, $resSec->getStatusCode());

        $requestApp = (new Psr7Request('GET', '/user/settings/appearance'))->withAttribute('user_id', 55);
        $resApp = $web->appearance($requestApp);
        $this->assertSame(200, $resApp->getStatusCode());
    }
}
