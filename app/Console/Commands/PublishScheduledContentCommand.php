<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Cqrs\Commands\PublishScheduledContentCommand as CqrsPublishScheduledContentCommand;
use App\Cqrs\Commands\PublishScheduledContentHandler;
use App\I18n\Translator;

final class PublishScheduledContentCommand implements CommandInterface
{
    public function __construct(
        private readonly ?PublishScheduledContentHandler $handler = null,
        private readonly ?Translator $translator = null
    ) {
    }

    public function getName(): string
    {
        return 'content:publish-scheduled';
    }

    public function getDescription(): string
    {
        $trans = $this->translator ?? (function_exists('app') && app()->has(Translator::class) ? app(Translator::class) : null);
        return $trans !== null ? $trans->trans('cli.content_publish_scheduled_desc') : 'Publish scheduled threads and announcements';
    }

    public function execute(array $args): int
    {
        $handler = $this->handler ?? (function_exists('app') && app()->has(PublishScheduledContentHandler::class) ? app(PublishScheduledContentHandler::class) : new PublishScheduledContentHandler());
        $trans = $this->translator ?? (function_exists('app') && app()->has(Translator::class) ? app(Translator::class) : null);

        $command = new CqrsPublishScheduledContentCommand();
        $result = $handler->handle($command);

        $threadsCount = (string)($result['threads_published'] ?? 0);
        $announcementsCount = (string)($result['announcements_published'] ?? 0);

        $message = $trans !== null
            ? $trans->trans('cli.content_published_scheduled_success', [
                'threads' => $threadsCount,
                'announcements' => $announcementsCount,
            ])
            : "Published {$threadsCount} threads and {$announcementsCount} announcements.";

        fwrite(STDOUT, $message . PHP_EOL);
        return 0;
    }
}
