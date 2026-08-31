<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Specifications\ActiveThreadSpecification;
use App\Domain\Specifications\SpamPostSpecification;
use App\Domain\ValueObjects\Email;
use App\Domain\ValueObjects\PostContent;
use App\Domain\ValueObjects\ReputationPoints;
use App\Domain\ValueObjects\Slug;
use InvalidArgumentException;

final class ValueObjectsAndSpecificationsTest extends TestCase
{
    public function testEmailValueObjectValidAndInvalid(): void
    {
        $email = new Email('Test.User@Domain.Com');
        $this->assertTrue($email->getValue() === 'test.user@domain.com', 'Email should be lowercase normalized');
        $this->assertTrue($email->getDomain() === 'domain.com', 'Email domain should be domain.com');

        $sameEmail = new Email('test.user@domain.com');
        $this->assertTrue($email->equals($sameEmail), 'Emails should be equal');

        try {
            new Email('invalid-email-string');
            $this->assertTrue(false, 'Should throw InvalidArgumentException for invalid email');
        } catch (InvalidArgumentException) {
            
        }
    }

    public function testPostContentSanitizationAndLimits(): void
    {
        $raw = '<script>alert("xss")</script>Hello World!';
        $content = new PostContent($raw, 5, 100);
        $this->assertTrue(!str_contains($content->getSanitized(), '<script>'), 'XSS script tag should be sanitized');
        $this->assertTrue(str_contains($content->getSanitized(), 'Hello World!'), 'Clean text should be preserved');

        try {
            new PostContent('hi', 5, 100);
            $this->assertTrue(false, 'Should throw exception if content is under minimum length');
        } catch (InvalidArgumentException) {
            
        }
    }

    public function testSlugGenerationAndTurkishCharHandling(): void
    {
        $slug = new Slug('Çok Gizli Ve Özel Konu #123');
        $this->assertTrue($slug->getValue() === 'cok-gizli-ve-ozel-konu-123', 'Slug should convert Turkish characters and sanitize');
    }

    public function testReputationPointsAdditionAndSubtraction(): void
    {
        $rep = new ReputationPoints(10);
        $added = $rep->add(15);
        $this->assertTrue($added->getValue() === 25, 'Reputation points should be 25 after adding 15');

        $subtracted = $added->subtract(40);
        $this->assertTrue($subtracted->getValue() === 0, 'Reputation points should not drop below 0');
    }

    public function testActiveThreadAndSpamSpecifications(): void
    {
        $thread = new Thread();
        $thread->setIsLocked(false);

        $spec = new ActiveThreadSpecification();
        $this->assertTrue($spec->isSatisfiedBy($thread) === true, 'Thread should satisfy active thread specification');

        $thread->setIsLocked(true);
        $this->assertTrue($spec->isSatisfiedBy($thread) === false, 'Locked thread should not satisfy active specification');

        $spamPost = new Post();
        $spamPost->setContent('Check http://site1.com http://site2.com http://site3.com http://site4.com');

        $spamSpec = new SpamPostSpecification(3);
        $this->assertTrue($spamSpec->isSatisfiedBy($spamPost) === true, 'Post with 4 links should satisfy spam specification');
    }
}
