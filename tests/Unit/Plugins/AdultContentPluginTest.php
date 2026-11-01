<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Application\Services\ContentAccessService;
use App\Domain\Entities\User;
use App\Domain\Repositories\ThreadAdultContentRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use DateTime;
use PHPUnit\Framework\TestCase;

final class AdultContentPluginTest extends TestCase
{
    private ThreadAdultContentRepositoryInterface $adultRepo;
    private UserRepositoryInterface $users;
    private ContentAccessService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adultRepo = $this->createMock(ThreadAdultContentRepositoryInterface::class);
        $this->users = $this->createMock(UserRepositoryInterface::class);
        $this->service = new ContentAccessService($this->adultRepo, $this->users);

        (new \App\Plugins\AdultContentPlugin\AdultContentPluginServiceProvider())->boot(new \Framework\Engine\ExtensionRuntimeContext(new \App\Core\Container(), 'adult_content', ''));
    }

    protected function tearDown(): void
    {
        \App\Events\Hook::removeHooksByOwner('adult_content');
        parent::tearDown();
    }

    public function testNonAdultThreadAllowsAnyUser(): void
    {
        $this->adultRepo->method('isAdult')
            ->with(10)
            ->willReturn(false);

        self::assertFalse($this->service->isThreadAdult(10));
        self::assertTrue($this->service->canAccessThread(0, 10));
        self::assertNull($this->service->getAccessDenialReason(0, 10));
    }

    public function testGuestAccessDeniedOnAdultThread(): void
    {
        $this->adultRepo->method('isAdult')
            ->with(10)
            ->willReturn(true);

        self::assertSame('guest', $this->service->getAccessDenialReason(0, 10));
        self::assertFalse($this->service->canAccessThread(0, 10));
    }

    public function testMissingOrEmptyBirthdayDenied(): void
    {
        $this->adultRepo->method('isAdult')->willReturn(true);

        $userNoBday = new User(['id' => 5, 'birthday' => null]);
        $userEmptyBday = new User(['id' => 6, 'birthday' => '   ']);

        $this->users->method('find')->willReturnCallback(function (int|string $id) use ($userNoBday, $userEmptyBday) {
            if ($id === 5) {
                return $userNoBday;
            }
            if ($id === 6) {
                return $userEmptyBday;
            }
            return null;
        });

        self::assertSame('birthday_missing', $this->service->getAccessDenialReason(5, 10));
        self::assertSame('birthday_missing', $this->service->getAccessDenialReason(6, 10));
    }

    public function testFutureOrMalformedBirthdayDenied(): void
    {
        $this->adultRepo->method('isAdult')->willReturn(true);

        $tomorrow = (new DateTime('+1 day'))->format('Y-m-d');
        $userFuture = new User(['id' => 7, 'birthday' => $tomorrow]);
        $userMalformed = new User(['id' => 8, 'birthday' => 'invalid-date-string']);

        $this->users->method('find')->willReturnCallback(function (int|string $id) use ($userFuture, $userMalformed) {
            if ($id === 7) {
                return $userFuture;
            }
            if ($id === 8) {
                return $userMalformed;
            }
            return null;
        });

        self::assertSame('invalid_birthday', $this->service->getAccessDenialReason(7, 10));
        self::assertSame('invalid_birthday', $this->service->getAccessDenialReason(8, 10));
    }

    public function testExactEighteenthBirthdayCalculation(): void
    {
        $this->adultRepo->method('isAdult')->willReturn(true);

        $exact18 = (new DateTime('today -18 years'))->format('Y-m-d');
        $underage17 = (new DateTime('today -18 years +1 day'))->format('Y-m-d');

        $user18 = new User(['id' => 20, 'birthday' => $exact18]);
        $user17 = new User(['id' => 21, 'birthday' => $underage17]);

        $this->users->method('find')->willReturnCallback(function (int|string $id) use ($user18, $user17) {
            return $id === 20 ? $user18 : $user17;
        });

        self::assertNull($this->service->getAccessDenialReason(20, 10));
        self::assertTrue($this->service->canAccessThread(20, 10));

        self::assertSame('underage', $this->service->getAccessDenialReason(21, 10));
        self::assertFalse($this->service->canAccessThread(21, 10));
    }

    public function testLeapYearBirthdayHandling(): void
    {
        $this->adultRepo->method('isAdult')->willReturn(true);

        $leapUser = new User(['id' => 30, 'birthday' => '2000-02-29']);
        $this->users->method('find')->with(30)->willReturn($leapUser);

        self::assertNull($this->service->getAccessDenialReason(30, 10));
        self::assertTrue($this->service->canAccessThread(30, 10));
    }

    public function testStaffRolesDoNotBypassAgeRequirement(): void
    {
        $this->adultRepo->method('isAdult')->willReturn(true);

        $underageAdmin = new User([
            'id' => 40,
            'role' => 'admin',
            'birthday' => (new DateTime('today -15 years'))->format('Y-m-d'),
        ]);

        $superAdminNoBday = new User([
            'id' => 1,
            'role' => 'super_admin',
            'birthday' => null,
        ]);

        $this->users->method('find')->willReturnCallback(function (int|string $id) use ($underageAdmin, $superAdminNoBday) {
            return $id === 40 ? $underageAdmin : $superAdminNoBday;
        });

        self::assertSame('underage', $this->service->getAccessDenialReason(40, 10));
        self::assertFalse($this->service->canAccessThread(40, 10));

        self::assertSame('birthday_missing', $this->service->getAccessDenialReason(1, 10));
        self::assertFalse($this->service->canAccessThread(1, 10));
    }

    public function testPluginDisabledFailsafeDeniesAccess(): void
    {
        $this->adultRepo->method('isAdult')->willReturn(true);

        \App\Events\Hook::removeHooksByOwner('adult_content');

        try {
            $adultUser = new User([
                'id' => 50,
                'birthday' => '1990-01-01',
            ]);
            $this->users->method('find')->with(50)->willReturn($adultUser);

            self::assertSame('plugin_disabled', $this->service->getAccessDenialReason(50, 10));
            self::assertFalse($this->service->canAccessThread(50, 10));
        } finally {
            (new \App\Plugins\AdultContentPlugin\AdultContentPluginServiceProvider())->boot(new \Framework\Engine\ExtensionRuntimeContext(new \App\Core\Container(), 'adult_content', ''));
        }
    }

    public function testMaskAdultExcerpt(): void
    {
        $this->adultRepo->method('isAdult')->willReturnCallback(function (int $threadId) {
            return $threadId === 10;
        });

        $this->users->method('find')->willReturnCallback(function (int|string $id) {
            if ($id === 50) {
                return new User(['id' => 50, 'birthday' => '1990-01-01']);
            }
            return null;
        });

        $originalText = 'This is a sample excerpt.';

        $unmasked = $this->service->maskAdultExcerpt($originalText, 10, 50);
        self::assertSame($originalText, $unmasked);

        $masked = $this->service->maskAdultExcerpt($originalText, 10, 0);
        self::assertNotSame($originalText, $masked);

        $safeThreadExcerpt = $this->service->maskAdultExcerpt($originalText, 999, 0);
        self::assertSame($originalText, $safeThreadExcerpt);
    }
}
