<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Bookmark;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class BookmarkApiController extends ApiController
{
    private EntityStoreInterface $em;
    private Translator $translator;

    public function __construct(?EntityStoreInterface $em = null, ?Translator $translator = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->translator = $translator ?? app(Translator::class);
    }

    public function toggle(Psr7Request $request, int $threadId): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);

        $existing = $this->em->findOneBy(Bookmark::class, [
            'user_id' => $userId,
            'thread_id' => $threadId,
        ]);

        if ($existing) {
            $this->em->delete($existing);
            return $this->jsonResponse(['message' => $this->translator->trans('messages.bookmark_removed'), 'bookmarked' => false]);
        }

        $bookmark = new Bookmark();
        $bookmark->user_id = $userId;
        $bookmark->thread_id = $threadId;
        $this->em->save($bookmark);

        return $this->jsonResponse(['message' => $this->translator->trans('messages.bookmark_added'), 'bookmarked' => true], 201);
    }
}
