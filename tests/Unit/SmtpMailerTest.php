<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Notifications\Drivers\SmtpMailer;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Mime\Email;
use Tests\Fixtures\MailTransportFake;

final class SmtpMailerTest extends TestCase
{
    public function testItBuildsAndDeliversAValidatedSymfonyEmail(): void
    {
        $transport = new MailTransportFake();
        $mailer = new SmtpMailer([
            'from_address' => 'sender@example.com',
            'from_name' => 'Test Sender',
        ], $transport, new NullLogger());

        $result = $mailer->send(
            'recipient@example.com',
            'Delivery subject',
            '<p>Delivery body</p>',
            ['X-Correlation-Id' => 'mail-42']
        );

        self::assertTrue($result);
        self::assertCount(1, $transport->messages);
        self::assertInstanceOf(Email::class, $transport->messages[0]);
        self::assertSame('Delivery subject', $transport->messages[0]->getSubject());
        self::assertSame('recipient@example.com', $transport->messages[0]->getTo()[0]->getAddress());
        self::assertSame('mail-42', $transport->messages[0]->getHeaders()->get('X-Correlation-Id')?->getBodyAsString());
    }

    public function testItRejectsHeaderInjectionBeforeTransportDelivery(): void
    {
        $transport = new MailTransportFake();
        $mailer = new SmtpMailer([
            'from_address' => 'sender@example.com',
            'from_name' => 'Test Sender',
        ], $transport, new NullLogger());

        $result = $mailer->send('recipient@example.com', "Subject\r\nBcc: injected@example.com", '<p>Body</p>');

        self::assertFalse($result);
        self::assertSame([], $transport->messages);
    }
}
