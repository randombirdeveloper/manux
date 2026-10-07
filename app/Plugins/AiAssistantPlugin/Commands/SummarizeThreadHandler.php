<?php

declare(strict_types=1);

namespace App\Plugins\AiAssistantPlugin\Commands;

use App\Cqrs\CommandHandlerInterface;
use App\Cqrs\Queries\GetThreadDetailHandler;
use App\Cqrs\Queries\GetThreadDetailQuery;
use App\Exceptions\NotFoundException;
use App\Plugins\AiAssistantPlugin\Entities\AiSummary;
use App\Plugins\AiAssistantPlugin\Repositories\AiSummaryRepositoryInterface;
use App\Plugins\AiAssistantPlugin\Services\AiProviderInterface;

final class SummarizeThreadHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly GetThreadDetailHandler $threads,
        private readonly AiProviderInterface $provider,
        private readonly AiSummaryRepositoryInterface $summaries,
        private readonly array $config
    ) {
    }

    public function handle(object $command): AiSummary
    {
        if (!$command instanceof SummarizeThreadCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . SummarizeThreadCommand::class);
        }
        $detail = $this->threads->handle(new GetThreadDetailQuery($command->thread_id));
        if (!is_array($detail)) {
            throw new NotFoundException(__('messages.thread_not_found'));
        }

        $thread = $detail['thread'];
        $posts = is_array($detail['posts'] ?? null) ? $detail['posts'] : [];
        $parts = [(string)$thread->title, (string)$thread->content];
        foreach ($posts as $post) {
            $parts[] = (string)($post->content ?? '');
        }

        $summary = new AiSummary();
        $summary->thread_id = $command->thread_id;
        $summary->requested_by = $command->user_id;
        $summary->provider = (string)($this->config['provider'] ?? 'ollama');
        $summary->model = (string)($this->config['model'] ?? '');
        $summary->summary = $this->provider->summarize(mb_substr(implode("\n\n", $parts), 0, 60000));
        $this->summaries->save($summary);

        return $summary;
    }
}
