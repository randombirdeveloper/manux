<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Bookmark;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Bookmark;
use App\Domain\Repositories\BookmarkRepositoryInterface;

class ToggleBookmarkHandler implements CommandHandlerInterface
{
    private BookmarkRepositoryInterface $bookmarks;

    public function __construct(?BookmarkRepositoryInterface $bookmarks = null)
    {
        $this->bookmarks = $bookmarks ?? app(BookmarkRepositoryInterface::class);
    }

    public function handle(object $command): bool
    {
        if (!$command instanceof ToggleBookmarkCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . ToggleBookmarkCommand::class);
        }

        $existing = $this->bookmarks->findOneBy([
            'user_id' => $command->userId,
            'thread_id' => $command->threadId,
        ]);

        if ($existing !== null) {
            $this->bookmarks->delete($existing);
            return false;
        }

        $bookmark = new Bookmark();
        $bookmark->user_id = $command->userId;
        $bookmark->thread_id = $command->threadId;

        $this->bookmarks->save($bookmark);

        return true;
    }
}
