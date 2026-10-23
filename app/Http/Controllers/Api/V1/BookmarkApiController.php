<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Entities\Bookmark;
use App\Domain\Repositories\BookmarkRepositoryInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class BookmarkApiController extends ApiController
{
    private BookmarkRepositoryInterface $bookmarks;
    private Translator $translator;

    public function __construct(
        ?BookmarkRepositoryInterface $bookmarks = null,
        ?Translator $translator = null
    ) {
        $this->bookmarks = $bookmarks ?? $this->resolveService(BookmarkRepositoryInterface::class);
        $this->translator = $translator ?? $this->resolveService(Translator::class);
    }

    public function toggle(Psr7Request $request, int $threadId): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);

        $existing = $this->bookmarks->findOneBy([
            'user_id' => $userId,
            'thread_id' => $threadId,
        ]);

        if ($existing) {
            $this->bookmarks->delete($existing);
            return $this->jsonResponse(['message' => $this->translator->trans('messages.bookmark_removed'), 'bookmarked' => false]);
        }

        $bookmark = new Bookmark();
        $bookmark->user_id = $userId;
        $bookmark->thread_id = $threadId;
        $this->bookmarks->save($bookmark);

        return $this->jsonResponse(['message' => $this->translator->trans('messages.bookmark_added'), 'bookmarked' => true], 201);
    }
}
