<?php

declare(strict_types=1);

namespace Manux\Extension\MigrationVBulletin56\Reader;

use App\Modules\Migration\Domain\Contract\SourceConnectionInterface;
use App\Modules\Migration\Domain\Contract\StreamReaderInterface;

final class VBulletin56StreamReader implements StreamReaderInterface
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
            'users' => $this->findExistingTable([$p . 'user', 'user']),
            'forums' => $this->findExistingTable([$p . 'channel', 'channel', $p . 'node', 'node']),
            'threads' => $this->findExistingTable([$p . 'node', 'node', $p . 'thread', 'thread']),
            'posts' => $this->findExistingTable([$p . 'text', 'text', $p . 'node', 'node']),
            'direct_messages' => $this->findExistingTable([$p . 'message', 'message', $p . 'pmtext', 'pmtext']),
            'attachments' => $this->findExistingTable([$p . 'attach', 'attach', $p . 'attachment', 'attachment']),
            'polls' => $this->findExistingTable([$p . 'poll', 'poll']),
            'reactions' => $this->findExistingTable([$p . 'reputation', 'reputation']),
            'subscriptions' => $this->findExistingTable([$p . 'subscribediscussion', 'subscribediscussion']),
            'moderation' => $this->findExistingTable([$p . 'userban', 'userban']),
            'branding' => $this->findExistingTable([$p . 'setting', 'setting']),
            default => '',
        };
    }

    private function resolvePrimaryKey(): string
    {
        return match ($this->entityType) {
            'users' => 'userid',
            'forums' => 'nodeid',
            'threads' => 'nodeid',
            'posts' => 'nodeid',
            'direct_messages' => 'nodeid',
            'attachments' => 'nodeid',
            'polls' => 'nodeid',
            'reactions' => 'reputationid',
            'subscriptions' => 'subscribediscussionid',
            'moderation' => 'userid',
            'branding' => 'varname',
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
                'source_id' => (string)($row['userid'] ?? ''),
                'username' => (string)($row['username'] ?? ''),
                'email' => (string)($row['email'] ?? ''),
                'password_hash' => (string)($row['password'] ?? $row['token'] ?? ''),
                'salt' => (string)($row['salt'] ?? $row['secret'] ?? ''),
                'password_scheme' => 'vbulletin56',
                'usergroup' => (int)($row['usergroupid'] ?? 2),
                'avatar' => (string)($row['avatarid'] ?? ''),
                'signature' => '',
                'usertitle' => (string)($row['usertitle'] ?? ''),
                'birthday' => (string)($row['birthday'] ?? ''),
                'regdate' => (int)($row['joindate'] ?? time()),
                'lastactive' => (int)($row['lastactivity'] ?? time()),
                'postnum' => (int)($row['posts'] ?? 0),
                'reputation' => (int)($row['reputation'] ?? 0),
            ],
            'forums' => [
                'source_id' => (string)($row['nodeid'] ?? $row['channelid'] ?? ''),
                'name' => (string)($row['title'] ?? ''),
                'description' => (string)($row['description'] ?? ''),
                'parent_id' => (int)($row['parentid'] ?? 0),
                'display_order' => (int)($row['displayorder'] ?? 0),
                'type' => 'f',
                'is_active' => (int)($row['open'] ?? 1) > 0,
                'threads_count' => (int)($row['textcount'] ?? 0),
                'posts_count' => (int)($row['totalcount'] ?? 0),
            ],
            'threads' => [
                'source_id' => (string)($row['nodeid'] ?? ''),
                'forum_id' => (string)($row['parentid'] ?? ''),
                'user_id' => (string)($row['userid'] ?? ''),
                'title' => (string)($row['title'] ?? ''),
                'views' => (int)($row['views'] ?? 0),
                'replies' => (int)($row['textcount'] ?? 0),
                'closed' => (int)($row['open'] ?? 1) === 0,
                'sticky' => (int)($row['sticky'] ?? 0) === 1,
                'dateline' => (int)($row['publishdate'] ?? $row['created'] ?? time()),
                'lastpost' => (int)($row['lastcontent'] ?? time()),
                'poll_id' => 0,
                'prefix_id' => (int)($row['prefixid'] ?? 0),
            ],
            'posts' => [
                'source_id' => (string)($row['nodeid'] ?? ''),
                'thread_id' => (string)($row['parentid'] ?? ''),
                'user_id' => (string)($row['userid'] ?? ''),
                'username' => (string)($row['authorname'] ?? ''),
                'message' => (string)($row['rawtext'] ?? $row['pagetext'] ?? ''),
                'dateline' => (int)($row['publishdate'] ?? $row['created'] ?? time()),
                'ipaddress' => (string)($row['ipaddress'] ?? '0.0.0.0'),
                'includesig' => true,
            ],
            'direct_messages' => [
                'source_id' => (string)($row['nodeid'] ?? ''),
                'from_user_id' => (string)($row['userid'] ?? ''),
                'to_user_id' => (string)($row['parentid'] ?? ''),
                'subject' => (string)($row['title'] ?? ''),
                'message' => (string)($row['rawtext'] ?? ''),
                'dateline' => (int)($row['created'] ?? time()),
                'is_read' => true,
            ],
            'attachments' => [
                'source_id' => (string)($row['nodeid'] ?? $row['attachmentid'] ?? ''),
                'post_id' => (string)($row['parentid'] ?? ''),
                'user_id' => (string)($row['userid'] ?? ''),
                'filename' => (string)($row['filename'] ?? ''),
                'filetype' => (string)($row['filetype'] ?? 'application/octet-stream'),
                'filesize' => (int)($row['filesize'] ?? 0),
                'attachname' => (string)($row['filename'] ?? ''),
                'downloads' => (int)($row['counter'] ?? 0),
                'dateuploaded' => (int)($row['dateline'] ?? time()),
            ],
            'polls' => [
                'source_id' => (string)($row['nodeid'] ?? ''),
                'thread_id' => (string)($row['parentid'] ?? ''),
                'question' => (string)($row['question'] ?? ''),
                'numoptions' => 0,
                'options' => '',
                'votes' => (string)($row['votes'] ?? '0'),
                'multiple' => (int)($row['multiple'] ?? 0) === 1,
                'public' => (int)($row['public'] ?? 0) === 1,
                'timeout' => 0,
                'dateline' => (int)($row['created'] ?? time()),
            ],
            'reactions' => [
                'source_id' => (string)($row['reputationid'] ?? ''),
                'user_id' => (string)($row['whoadded'] ?? ''),
                'post_id' => (string)($row['nodeid'] ?? ''),
                'reaction_type' => 'reputation',
                'dateline' => (int)($row['dateline'] ?? time()),
            ],
            'subscriptions' => [
                'source_id' => (string)($row['subscribediscussionid'] ?? ''),
                'thread_id' => (string)($row['discussionid'] ?? ''),
                'user_id' => (string)($row['userid'] ?? ''),
                'notification' => (int)($row['emailupdate'] ?? 1),
                'dateline' => time(),
            ],
            'moderation' => [
                'source_id' => (string)($row['userbanid'] ?? $row['userid'] ?? ''),
                'user_id' => (string)($row['userid'] ?? ''),
                'admin_id' => (string)($row['adminid'] ?? '1'),
                'reason' => (string)($row['reason'] ?? 'Banned'),
                'lifted' => (int)($row['liftdate'] ?? 0),
                'dateline' => (int)($row['bandate'] ?? time()),
            ],
            'branding' => [
                'source_id' => (string)($row['varname'] ?? ''),
                'name' => (string)($row['varname'] ?? ''),
                'value' => (string)($row['value'] ?? ''),
            ],
            default => $row,
        };
    }
}
