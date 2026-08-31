<?php

declare(strict_types=1);

namespace Tests\Integration;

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
        $this->assertTrue(count($userSessions) === 2);

        $sm->revokeSession($s1);
        $this->assertTrue(count($sm->getUserSessions(42)) === 1);

        $revokedCount = $sm->revokeAllUserSessions(42);
        $this->assertTrue($revokedCount === 1);
        $this->assertTrue(count($sm->getUserSessions(42)) === 0);
    }

    public function testGdprExportAndAnonymization(): void
    {
        $conn = new Connection(['driver' => 'memory']);
        $em = new EntityManager($conn);

        $user = new User();
        $user->username = 'johndoe';
        $user->email = 'john@example.com';
        $user->password_hash = 'test-secret-key-value-with-32-bytes';
        $em->save($user);

        $gdpr = new GdprManager($em);
        $exported = $gdpr->exportUserData($user->id);

        $this->assertTrue($exported['user']['username'] === 'johndoe');
        $this->assertTrue($exported['user']['email'] === 'john@example.com');

        $anonymized = $gdpr->anonymizeUser($user->id);
        $this->assertTrue($anonymized === true);

        
        $anonUser = $em->find(User::class, $user->id);
        $this->assertTrue(str_starts_with($anonUser->username, 'anonymized_user_'));
        $this->assertTrue(str_contains($anonUser->email, '@anonymized.local'));
    }
}
