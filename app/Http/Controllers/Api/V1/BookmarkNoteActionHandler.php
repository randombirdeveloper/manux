<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Entities\BookmarkNote;
use App\Domain\Repositories\BookmarkCollectionRepositoryInterface;

final class BookmarkNoteActionHandler
{
    public function __construct(private readonly BookmarkCollectionRepositoryInterface $repo)
    {
    }

    public function getNote(int $userId, string $tenantId, int $threadId): array
    {
        $note = $this->repo->getNote($userId, $threadId, $tenantId);

        return [
            'data' => [
                'thread_id' => $threadId,
                'note' => $note ? $note->note : '',
                'revision' => $note ? $note->revision : 0,
            ],
            'status' => 200,
        ];
    }

    public function saveNote(int $userId, string $tenantId, int $threadId, array $body): array
    {
        $noteText = isset($body['note']) ? trim((string)$body['note']) : '';
        $expectedRev = isset($body['revision']) && is_numeric($body['revision']) ? (int)$body['revision'] : null;

        if ($noteText === '') {
            return [
                'data' => [
                    'error' => 'validation_error',
                    'message' => __('messages.note_empty'),
                ],
                'status' => 422,
            ];
        }

        $existing = $this->repo->getNote($userId, $threadId, $tenantId);
        $currentRev = $existing ? $existing->revision : 0;

        if ($existing !== null && $expectedRev !== null && $expectedRev < $currentRev) {
            return [
                'data' => [
                    'error' => 'revision_conflict',
                    'message' => __('messages.note_conflict'),
                    'current_note' => [
                        'thread_id' => $threadId,
                        'note' => $existing->note,
                        'revision' => $currentRev,
                    ],
                ],
                'status' => 409,
            ];
        }

        $note = $existing;
        if (!$note instanceof BookmarkNote) {
            $note = new BookmarkNote();
        }
        $note->tenant_id = $tenantId;
        $note->user_id = $userId;
        $note->thread_id = $threadId;
        $note->note = $noteText;
        $note->revision = $currentRev + 1;
        $this->repo->saveNote($note);

        return [
            'data' => [
                'message' => __('messages.note_saved'),
                'thread_id' => $threadId,
                'note' => $note->note,
                'revision' => $note->revision,
            ],
            'status' => 200,
        ];
    }
}
