<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Cqrs\Commands\AutoCloseInactiveThreadsCommand;
use App\Cqrs\Commands\AutoCloseInactiveThreadsHandler;
use App\I18n\Translator;

final class AutoCloseThreadsCommand implements CommandInterface
{
    public function __construct(
        private readonly ?AutoCloseInactiveThreadsHandler $handler = null,
        private readonly ?Translator $translator = null
    ) {
    }

    public function getName(): string
    {
        return 'threads:auto-close';
    }

    public function getDescription(): string
    {
        $trans = $this->translator ?? (function_exists('app') && app()->has(Translator::class) ? app(Translator::class) : null);
        return $trans !== null ? $trans->trans('cli.threads_auto_close_desc') : 'Auto-close inactive discussion threads';
    }

    public function execute(array $args): int
    {
        $handler = $this->handler ?? (function_exists('app') && app()->has(AutoCloseInactiveThreadsHandler::class) ? app(AutoCloseInactiveThreadsHandler::class) : new AutoCloseInactiveThreadsHandler());
        $trans = $this->translator ?? (function_exists('app') && app()->has(Translator::class) ? app(Translator::class) : null);

        $categoryId = isset($args['category_id']) ? (int)$args['category_id'] : null;
        $command = new AutoCloseInactiveThreadsCommand($categoryId);

        $count = $handler->handle($command);

        $message = $trans !== null
            ? $trans->trans('cli.threads_auto_closed_success', ['count' => (string)$count])
            : "Auto-closed {$count} inactive threads.";

        fwrite(STDOUT, $message . PHP_EOL);
        return 0;
    }
}
