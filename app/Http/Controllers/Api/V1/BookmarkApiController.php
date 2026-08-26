<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Database\EntityManager;
use App\Domain\Entities\Bookmark;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class BookmarkApiController extends ApiController
{
    private EntityManager $em;
    private Translator $translator;

    public function __construct(?EntityManager $em = null, ?Translator $translator = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->translator = $translator ?? new Translator();
    }

    public function toggle(Psr7Request $request, int $threadId): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $userId = (int)($request->getAttribute('auth_user_id') ?? $request->getAttribute('user_id') ?? $body['user_id'] ?? 1);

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

