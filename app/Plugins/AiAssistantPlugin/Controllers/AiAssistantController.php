<?php

declare(strict_types=1);

namespace App\Plugins\AiAssistantPlugin\Controllers;

use App\Cqrs\CommandBus;
use App\Http\Helpers\WebAuthHelper;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\AiAssistantPlugin\Commands\SummarizeThreadCommand;

final class AiAssistantController
{
    public function __construct(private readonly CommandBus $commands)
    {
    }

    public function summarize(Psr7Request $request, int $id): Psr7Response
    {
        $this->commands->dispatch(new SummarizeThreadCommand($id, WebAuthHelper::resolveUserId()));
        $_SESSION['flash_success'] = __('plugins.ai_assistant.summary_created');
        return new Psr7Response(302, ['Location' => route('threads.show', ['id' => $id])], '');
    }
}
