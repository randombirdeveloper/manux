<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\AiAssistant;

use App\Cqrs\Queries\GetThreadDetailHandler;
use App\Cqrs\Queries\GetThreadDetailQuery;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Exceptions\NotFoundException;
use App\Plugins\AiAssistantPlugin\Commands\SummarizeThreadCommand;
use App\Plugins\AiAssistantPlugin\Commands\SummarizeThreadHandler;
use App\Plugins\AiAssistantPlugin\Entities\AiSummary;
use App\Plugins\AiAssistantPlugin\Repositories\AiSummaryRepositoryInterface;
use App\Plugins\AiAssistantPlugin\Services\AiProviderInterface;
use PHPUnit\Framework\TestCase;

final class SummarizeThreadHandlerTest extends TestCase
{
    public function testMissingThreadThrowsNotFoundException(): void
    {
        $threads = $this->createMock(GetThreadDetailHandler::class);
        $threads->method('handle')->willReturn(null);

        $provider = $this->createMock(AiProviderInterface::class);
        $summaries = $this->createMock(AiSummaryRepositoryInterface::class);

        $handler = new SummarizeThreadHandler($threads, $provider, $summaries, ['provider' => 'openai', 'model' => 'gpt-4o']);

        $this->expectException(NotFoundException::class);
        $handler->handle(new SummarizeThreadCommand(999, 1));
    }

    public function testSummarizeAggregatesPostsAndLimitsTo60000Characters(): void
    {
        $thread = new Thread();
        $thread->id = 15;
        $thread->title = 'Massive Discussion Topic';
        $thread->content = str_repeat('A', 35000);

        $post1 = new Post();
        $post1->id = 101;
        $post1->content = str_repeat('B', 35000);

        $threads = $this->createMock(GetThreadDetailHandler::class);
        $threads->method('handle')->willReturn([
            'thread' => $thread,
            'posts' => [$post1],
        ]);

        $passedContent = '';
        $provider = $this->createMock(AiProviderInterface::class);
        $provider->method('summarize')->willReturnCallback(function (string $content) use (&$passedContent): string {
            $passedContent = $content;
            return 'Summary of massive topic';
        });

        $savedSummary = null;
        $summaries = $this->createMock(AiSummaryRepositoryInterface::class);
        $summaries->method('save')->willReturnCallback(function (AiSummary $summary) use (&$savedSummary): void {
            $savedSummary = $summary;
        });

        $handler = new SummarizeThreadHandler($threads, $provider, $summaries, [
            'provider' => 'claude',
            'model' => 'claude-3-5-sonnet',
        ]);

        $result = $handler->handle(new SummarizeThreadCommand(15, 42));

        self::assertSame(15, $result->thread_id);
        self::assertSame(42, $result->requested_by);
        self::assertSame('claude', $result->provider);
        self::assertSame('claude-3-5-sonnet', $result->model);
        self::assertSame('Summary of massive topic', $result->summary);

        self::assertLessThanOrEqual(60000, mb_strlen($passedContent));
        self::assertNotNull($savedSummary);
        self::assertSame($result, $savedSummary);
    }
}
