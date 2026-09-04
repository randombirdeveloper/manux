<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Auth\OAuthAccountLinker;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\OAuthIdentity;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;
use App\Exceptions\OAuthAuthenticationException;
use App\Infrastructure\Persistence\EntityOAuthIdentityRepository;
use PHPUnit\Framework\TestCase;

final class OAuthAccountLinkerTest extends TestCase
{
    private EntityManager $store;
    private OAuthAccountLinker $linker;

    protected function setUp(): void
    {
        $connection = new Connection(['driver' => 'memory']);
        (new MigrationRunner($connection))->runUp();
        $this->store = new EntityManager($connection);
        $role = new Role();
        $role->name = 'Member';
        $role->slug = 'member';
        $role->code = 'member';
        $this->store->save($role);
        $this->linker = new OAuthAccountLinker(
            new \App\Infrastructure\Persistence\EntityManagerUserRepository($this->store),
            new \App\Infrastructure\Persistence\EntityManagerRoleRepository($this->store),
            new EntityOAuthIdentityRepository($this->store),
            $this->store
        );
    }

    public function testVerifiedProfileCreatesUserAndDurableIdentityAtomically(): void
    {
        $user = $this->linker->authenticate('github', [
            'id' => 'provider-user-42',
            'email' => 'oauth-user@example.com',
            'username' => 'oauth-user',
            'email_verified' => true,
        ]);

        self::assertNotNull($user->id);
        self::assertSame('oauth-user@example.com', $user->email);
        $identity = $this->store->findOneBy(OAuthIdentity::class, ['provider_user_id' => 'provider-user-42']);
        self::assertInstanceOf(OAuthIdentity::class, $identity);
        self::assertSame($user->id, $identity->user_id);
    }

    public function testExistingEmailRequiresAuthenticatedLinkingFlow(): void
    {
        $existing = new User();
        $existing->username = 'existing-user';
        $existing->email = 'existing@example.com';
        $existing->password_hash = password_hash('test-password', PASSWORD_ARGON2ID);
        $existing->role_id = 1;
        $this->store->save($existing);

        $profile = [
            'id' => 'provider-existing-42',
            'email' => 'existing@example.com',
            'username' => 'existing-user',
            'email_verified' => true,
        ];

        try {
            $this->linker->authenticate('github', $profile);
            self::fail('oauth_account_link_required');
        } catch (OAuthAuthenticationException) {
            self::assertNull($this->store->findOneBy(OAuthIdentity::class, ['provider_user_id' => 'provider-existing-42']));
        }

        $linked = $this->linker->authenticate('github', $profile, (int)$existing->id);
        self::assertSame($existing->id, $linked->id);
        self::assertInstanceOf(OAuthIdentity::class, $this->store->findOneBy(OAuthIdentity::class, ['provider_user_id' => 'provider-existing-42']));
    }
}
