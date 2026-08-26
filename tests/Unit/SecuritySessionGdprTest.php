<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\User;
use App\Security\GdprManager;
use App\Security\SessionManager;

final class SecuritySessionGdprTest extends TestCase
{
    public function testSessionManagerLifecycleAndRevocation(): void
    {
        $sm = new SessionManager();
        $s1 = $sm->createSession(42, '127.0.0.1', 'Mozilla/5.0');
        $s2 = $sm->createSession(42, '192.168.1.1', 'Chrome/120');

        $userSessions = $sm->getUserSessions(42);
        assert(count($userSessions) === 2);

        $sm->revokeSession($s1);
        assert(count($sm->getUserSessions(42)) === 1);

        $revokedCount = $sm->revokeAllUserSessions(42);
        assert($revokedCount === 1);
        assert(count($sm->getUserSessions(42)) === 0);
    }

    public function testGdprExportAndAnonymization(): void
    {
        $conn = new Connection(['driver' => 'memory']);
        $em = new EntityManager($conn);

        $user = new User();
        $user->username = 'johndoe';
        $user->email = 'john@example.com';
        $user->password_hash = 'secret';
        $em->save($user);

        $gdpr = new GdprManager($em);
        $exported = $gdpr->exportUserData($user->id);

        assert($exported['user']['username'] === 'johndoe');
        assert($exported['user']['email'] === 'john@example.com');

        $anonymized = $gdpr->anonymizeUser($user->id);
        assert($anonymized === true);

        /** @var User|null $anonUser */
        $anonUser = $em->find(User::class, $user->id);
        assert(str_starts_with($anonUser->username, 'anonymized_user_'));
        assert(str_contains($anonUser->email, '@anonymized.local'));
    }
}
