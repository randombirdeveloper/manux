<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Auth\RbacEngine;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\User;
use App\Domain\Enums\UserRole;
use App\Http\Controllers\Api\V1\ProfileMediaApiController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\Infrastructure\Persistence\EntityManagerPermissionRepository;
use App\Infrastructure\Persistence\EntityManagerRoleRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseRoleInheritanceRepository;
use App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseRolePermissionRepository;
use PHPUnit\Framework\TestCase;

final class ProfileMediaPresetsAndPermissionsTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private EntityManagerUserRepository $userRepo;
    private RbacEngine $rbac;
    private Translator $translator;
    private ProfileMediaApiController $controller;
    private User $memberUser;
    private User $adminUser;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $this->em = new EntityManager($this->connection);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->userRepo = new EntityManagerUserRepository($this->em);
        $this->translator = new Translator();
        $this->rbac = new RbacEngine(
            new EntityManagerRoleRepository($this->em),
            new EntityManagerPermissionRepository($this->em),
            new DatabaseRolePermissionRepository($this->em),
            $this->translator,
            new DatabaseRoleInheritanceRepository($this->em)
        );

        $this->controller = new ProfileMediaApiController(
            $this->userRepo,
            $this->translator,
            $this->rbac
        );

        $this->memberUser = new User();
        $this->memberUser->username = 'regular_member';
        $this->memberUser->email = 'member@example.com';
        $this->memberUser->password_hash = 'hash123';
        $this->memberUser->role_id = UserRole::MEMBER->value;
        $this->userRepo->save($this->memberUser);

        $this->adminUser = new User();
        $this->adminUser->username = 'admin_user';
        $this->adminUser->email = 'admin@example.com';
        $this->adminUser->password_hash = 'hash123';
        $this->adminUser->role_id = UserRole::SUPER_ADMIN->value;
        $this->userRepo->save($this->adminUser);
    }

    public function testPresetsReturnsCatalogAndPermissions(): void
    {
        $request = (new Psr7Request('GET', '/api/v1/social/media/presets'))
            ->withAttribute('auth_user_id', $this->memberUser->id);
        $response = $this->controller->presets($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        $this->assertTrue($body['success']);
        $data = $body['data'];
        $this->assertArrayHasKey('permissions', $data);
        $this->assertArrayHasKey('avatars', $data);
        $this->assertArrayHasKey('banners', $data);
        $this->assertArrayHasKey('male', $data['avatars']);
        $this->assertArrayHasKey('female', $data['avatars']);
        $this->assertArrayHasKey('other', $data['avatars']);
        $this->assertGreaterThan(50, count($data['avatars']['all']));
        $this->assertGreaterThan(50, count($data['banners']));
    }

    public function testSelectPresetAvatarSavesPreset(): void
    {
        $request = (new Psr7Request(
            'POST',
            '/api/v1/social/avatar/preset',
            ['Content-Type' => 'application/json'],
            json_encode(['preset' => 'naruto'])
        ))->withAttribute('auth_user_id', $this->memberUser->id);

        $response = $this->controller->selectPresetAvatar($request);
        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        $this->assertTrue($body['success']);
        $this->assertSame('preset:naruto', $body['data']['filename']);
        $this->assertStringContainsString('/assets/media/avatars/naruto.webp', $body['data']['avatar_url']);

        $refreshed = $this->userRepo->find($this->memberUser->id);
        $this->assertSame('preset:naruto', $refreshed->avatar);
    }

    public function testSelectPresetAvatarRejectsInvalidSlug(): void
    {
        $request = (new Psr7Request(
            'POST',
            '/api/v1/social/avatar/preset',
            ['Content-Type' => 'application/json'],
            json_encode(['preset' => 'non_existent_hero_xyz'])
        ))->withAttribute('auth_user_id', $this->memberUser->id);

        $response = $this->controller->selectPresetAvatar($request);
        $this->assertSame(422, $response->getStatusCode());
    }

    public function testSelectPresetCoverSavesPreset(): void
    {
        $request = (new Psr7Request(
            'POST',
            '/api/v1/social/cover/preset',
            ['Content-Type' => 'application/json'],
            json_encode(['preset' => 'solo_leveling'])
        ))->withAttribute('auth_user_id', $this->memberUser->id);

        $response = $this->controller->selectPresetCover($request);
        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        $this->assertTrue($body['success']);
        $this->assertSame('image', $body['data']['cover_type']);
        $this->assertStringContainsString('/assets/media/banners/solo_leveling.webp', $body['data']['cover_url']);

        $refreshed = $this->userRepo->find($this->memberUser->id);
        $this->assertSame('preset:solo_leveling', $refreshed->cover_image);
        $this->assertSame('image', $refreshed->cover_type);
    }

    public function testUploadAvatarDeniedWithoutPermission(): void
    {
        $request = (new Psr7Request(
            'POST',
            '/api/v1/social/avatar/upload',
            ['Content-Type' => 'application/json'],
            json_encode([
                'content_base64' => base64_encode('fake image content'),
                'filename' => 'avatar.png',
            ])
        ))->withAttribute('auth_user_id', $this->memberUser->id);

        $response = $this->controller->uploadAvatar($request);
        $this->assertSame(403, $response->getStatusCode());
    }

    public function testUploadCoverDeniedWithoutPermission(): void
    {
        $request = (new Psr7Request(
            'POST',
            '/api/v1/social/cover/upload',
            ['Content-Type' => 'application/json'],
            json_encode([
                'content_base64' => base64_encode('fake image content'),
                'filename' => 'cover.png',
            ])
        ))->withAttribute('auth_user_id', $this->memberUser->id);

        $response = $this->controller->uploadCoverImage($request);
        $this->assertSame(403, $response->getStatusCode());
    }
}
