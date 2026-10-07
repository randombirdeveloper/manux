<?php

declare(strict_types=1);

namespace Manux\Extension\MigrationMyBb\Reader;

use App\Modules\Migration\Domain\Contract\SourceConnectionInterface;
use App\Modules\Migration\Domain\Contract\StreamReaderInterface;

final class MyBbStreamReader implements StreamReaderInterface
{
    public function __construct(
        private readonly string $entityType,
        private readonly SourceConnectionInterface $source,
        private readonly string $prefix = '',
        private readonly array $options = []
    ) {
    }

    public function getEntityType(): string
    {
        return $this->entityType;
    }

    public function getTotalCount(): int
    {
        $table = $this->resolveTable();
        if ($table === '') {
            return 0;
        }

        try {
            return $this->source->getRowCount($table);
        } catch (\Throwable) {
            return 0;
        }
    }

    public function readBatch(int $limit, ?array $cursor = null): array
    {
        $table = $this->resolveTable();
        if ($table === '') {
            return ['items' => [], 'next_cursor' => null];
        }

        $idCol = $this->resolvePrimaryKey();
        $lastId = isset($cursor['last_id']) ? (int)$cursor['last_id'] : 0;

        $sql = "SELECT * FROM `{$table}` WHERE `{$idCol}` > ? ORDER BY `{$idCol}` ASC LIMIT " . (int)$limit;
        $rows = $this->source->query($sql, [$lastId]);

        $items = array_map([$this, 'normalizeRecord'], $rows);

        $nextCursor = null;
        if (count($rows) === $limit) {
            $lastRow = end($rows);
            $nextCursor = ['last_id' => (int)($lastRow[$idCol] ?? 0)];
        }

        return [
            'items' => $items,
            'next_cursor' => $nextCursor,
        ];
    }

    private function resolveTable(): string
    {
        $p = $this->prefix !== '' ? $this->prefix : $this->source->getTablePrefix();
        return match ($this->entityType) {
            'users' => $this->findExistingTable([$p . 'users', 'users', $p . 'user', 'user']),
            'forums' => $this->findExistingTable([$p . 'forums', 'forums']),
            'threads' => $this->findExistingTable([$p . 'threads', 'threads']),
            'posts' => $this->findExistingTable([$p . 'posts', 'posts']),
            'direct_messages' => $this->findExistingTable([$p . 'privatemessages', 'privatemessages']),
            'attachments' => $this->findExistingTable([$p . 'attachments', 'attachments']),
            'polls' => $this->findExistingTable([$p . 'polls', 'polls']),
            'reactions' => $this->findExistingTable([$p . 'reputation', 'reputation', $p . 'thx', 'thx']),
            'subscriptions' => $this->findExistingTable([$p . 'threadsubscriptions', 'threadsubscriptions']),
            'moderation' => $this->findExistingTable([$p . 'banned', 'banned', $p . 'warnings', 'warnings']),
            'branding' => $this->findExistingTable([$p . 'settings', 'settings']),
            default => '',
        };
    }

    private function resolvePrimaryKey(): string
    {
        return match ($this->entityType) {
            'users' => 'uid',
            'forums' => 'fid',
            'threads' => 'tid',
            'posts' => 'pid',
            'direct_messages' => 'pmid',
            'attachments' => 'aid',
            'polls' => 'pid',
            'reactions' => 'rid',
            'subscriptions' => 'tid',
            'moderation' => 'uid',
            'branding' => 'sid',
            default => 'id',
        };
    }

    private function findExistingTable(array $candidates): string
    {
        $all = $this->source->getTables();
        foreach ($candidates as $candidate) {
            if (in_array($candidate, $all, true)) {
                return $candidate;
            }
        }
        return reset($candidates) ?: '';
    }

    private function normalizeRecord(array $row): array
    {
        return match ($this->entityType) {
            'users' => [
                'source_id' => (string)($row['uid'] ?? $row['id'] ?? ''),
                'username' => (string)($row['username'] ?? ''),
                'email' => (string)($row['email'] ?? ''),
                'password_hash' => (string)($row['password'] ?? ''),
                'salt' => (string)($row['salt'] ?? ''),
                'password_scheme' => 'mybb',
                'usergroup' => (int)($row['usergroup'] ?? 2),
                'avatar' => (string)($row['avatar'] ?? ''),
                'signature' => (string)($row['signature'] ?? ''),
                'usertitle' => (string)($row['usertitle'] ?? ''),
                'birthday' => (string)($row['birthday'] ?? ''),
                'regdate' => (int)($row['regdate'] ?? time()),
                'lastactive' => (int)($row['lastactive'] ?? time()),
                'postnum' => (int)($row['postnum'] ?? 0),
                'reputation' => (int)($row['reputation'] ?? 0),
            ],
            'forums' => [
                'source_id' => (string)($row['fid'] ?? ''),
                'name' => (string)($row['name'] ?? ''),
                'description' => (string)($row['description'] ?? ''),
                'parent_id' => (int)($row['pid'] ?? 0),
                'display_order' => (int)($row['disporder'] ?? 0),
                'type' => (string)($row['type'] ?? 'f'),
                'is_active' => (int)($row['active'] ?? 1) === 1,
                'threads_count' => (int)($row['threads'] ?? 0),
                'posts_count' => (int)($row['posts'] ?? 0),
            ],
            'threads' => [
                'source_id' => (string)($row['tid'] ?? ''),
                'forum_id' => (string)($row['fid'] ?? ''),
                'user_id' => (string)($row['uid'] ?? ''),
                'title' => (string)($row['subject'] ?? ''),
                'views' => (int)($row['views'] ?? 0),
                'replies' => (int)($row['replies'] ?? 0),
                'closed' => (int)($row['closed'] ?? 0) === 1,
                'sticky' => (int)($row['sticky'] ?? 0) === 1,
                'dateline' => (int)($row['dateline'] ?? time()),
                'lastpost' => (int)($row['lastpost'] ?? time()),
                'poll_id' => (int)($row['poll'] ?? 0),
                'prefix_id' => (int)($row['prefix'] ?? 0),
            ],
            'posts' => [
                'source_id' => (string)($row['pid'] ?? ''),
                'thread_id' => (string)($row['tid'] ?? ''),
                'user_id' => (string)($row['uid'] ?? ''),
                'username' => (string)($row['username'] ?? ''),
                'message' => (string)($row['message'] ?? ''),
                'dateline' => (int)($row['dateline'] ?? time()),
                'ipaddress' => (string)($row['ipaddress'] ?? '0.0.0.0'),
                'includesig' => (int)($row['includesig'] ?? 1) === 1,
            ],
            'direct_messages' => [
                'source_id' => (string)($row['pmid'] ?? ''),
                'from_user_id' => (string)($row['fromid'] ?? ''),
                'to_user_id' => (string)($row['toid'] ?? ''),
                'subject' => (string)($row['subject'] ?? ''),
                'message' => (string)($row['message'] ?? ''),
                'dateline' => (int)($row['dateline'] ?? time()),
                'is_read' => (int)($row['status'] ?? 0) === 1 || (int)($row['readtime'] ?? 0) > 0,
            ],
            'attachments' => [
                'source_id' => (string)($row['aid'] ?? ''),
                'post_id' => (string)($row['pid'] ?? ''),
                'user_id' => (string)($row['uid'] ?? ''),
                'filename' => (string)($row['filename'] ?? ''),
                'filetype' => (string)($row['filetype'] ?? 'application/octet-stream'),
                'filesize' => (int)($row['filesize'] ?? 0),
                'attachname' => (string)($row['attachname'] ?? ''),
                'downloads' => (int)($row['downloads'] ?? 0),
                'dateuploaded' => (int)($row['dateuploaded'] ?? time()),
            ],
            'polls' => [
                'source_id' => (string)($row['pid'] ?? ''),
                'thread_id' => (string)($row['tid'] ?? ''),
                'question' => (string)($row['question'] ?? ''),
                'numoptions' => (int)($row['numoptions'] ?? 0),
                'options' => (string)($row['options'] ?? ''),
                'votes' => (string)($row['votes'] ?? ''),
                'multiple' => (int)($row['multiple'] ?? 0) === 1,
                'public' => (int)($row['public'] ?? 0) === 1,
                'timeout' => (int)($row['timeout'] ?? 0),
                'dateline' => (int)($row['dateline'] ?? time()),
            ],
            'reactions' => [
                'source_id' => (string)($row['rid'] ?? $row['id'] ?? ''),
                'user_id' => (string)($row['uid'] ?? ''),
                'post_id' => (string)($row['pid'] ?? ''),
                'reaction_type' => 'like',
                'dateline' => (int)($row['dateline'] ?? time()),
            ],
            'subscriptions' => [
                'source_id' => (string)($row['tid'] ?? ''),
                'thread_id' => (string)($row['tid'] ?? ''),
                'user_id' => (string)($row['uid'] ?? ''),
                'notification' => (int)($row['notification'] ?? 1),
                'dateline' => (int)($row['dateline'] ?? time()),
            ],
            'moderation' => [
                'source_id' => (string)($row['uid'] ?? $row['wid'] ?? ''),
                'user_id' => (string)($row['uid'] ?? ''),
                'admin_id' => (string)($row['admin'] ?? '1'),
                'reason' => (string)($row['reason'] ?? 'Banned'),
                'lifted' => (int)($row['lifted'] ?? 0),
                'dateline' => (int)($row['dateline'] ?? time()),
            ],
            'branding' => [
                'source_id' => (string)($row['sid'] ?? ''),
                'name' => (string)($row['name'] ?? ''),
                'value' => (string)($row['value'] ?? ''),
            ],
            default => $row,
        };
    }
}
