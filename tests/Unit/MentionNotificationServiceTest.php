<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Entities\User;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Plugins\MentionPlugin\Services\MentionNotificationService;
use PHPUnit\Framework\TestCase;

final class MentionNotificationServiceTest extends TestCase
{
    public function testRenderMentionsWithExistingUserProducesProfileLink(): void
    {
        $targetUser = new User();
        $targetUser->id = 42;
        $targetUser->username = 'validuser';

        $usersMock = $this->createMock(UserRepositoryInterface::class);
        $usersMock->method('findByUsername')->willReturnCallback(function (string $username) use ($targetUser) {
            return $username === 'validuser' ? $targetUser : null;
        });

        $service = new MentionNotificationService(users: $usersMock);
        $result = $service->renderMentions('Hello @validuser!');

        $this->assertStringContainsString('class=\'mention-tag font-semibold text-brand-400 hover:text-brand-300 hover:underline\'', $result);
        $this->assertStringContainsString('@validuser</a>', $result);
        $this->assertStringContainsString('/user/validuser-42', $result);
    }

    public function testRenderMentionsWithMissingOrGuestUserProducesUnlinkedSpan(): void
    {
        $guestUser = new User();
        $guestUser->id = 0;
        $guestUser->username = 'guestuser';

        $usersMock = $this->createMock(UserRepositoryInterface::class);
        $usersMock->method('findByUsername')->willReturnCallback(function (string $username) use ($guestUser) {
            if ($username === 'guestuser') {
                return $guestUser;
            }
            return null;
        });

        $service = new MentionNotificationService(users: $usersMock);
        $result = $service->renderMentions('Hi @unknownuser and @guestuser!');

        $this->assertStringNotContainsString('href=', $result);
        $this->assertStringContainsString("<span class='mention-tag font-semibold text-brand-400'>@unknownuser</span>", $result);
        $this->assertStringContainsString("<span class='mention-tag font-semibold text-brand-400'>@guestuser</span>", $result);
    }
}
