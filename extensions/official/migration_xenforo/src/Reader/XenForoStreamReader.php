<?php

declare(strict_types=1);

namespace Manux\Extension\MigrationXenForo\Reader;

use App\Modules\Migration\Domain\Contract\SourceConnectionInterface;
use App\Modules\Migration\Domain\Contract\StreamReaderInterface;

final class XenForoStreamReader implements StreamReaderInterface
{
    public function __construct(
        private readonly string $entityType,
        private readonly SourceConnectionInterface $source,
        private readonly string $prefix = 'xf_',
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
            'users' => $this->findExistingTable([$p . 'user', 'xf_user', 'user']),
            'forums' => $this->findExistingTable([$p . 'node', 'xf_node', $p . 'forum', 'xf_forum']),
            'threads' => $this->findExistingTable([$p . 'thread', 'xf_thread']),
            'posts' => $this->findExistingTable([$p . 'post', 'xf_post']),
            'direct_messages' => $this->findExistingTable([$p . 'conversation_message', 'xf_conversation_message']),
            'attachments' => $this->findExistingTable([$p . 'attachment', 'xf_attachment']),
            'polls' => $this->findExistingTable([$p . 'poll', 'xf_poll']),
            'reactions' => $this->findExistingTable([$p . 'reaction_content', 'xf_reaction_content']),
            'subscriptions' => $this->findExistingTable([$p . 'thread_watch', 'xf_thread_watch']),
            'moderation' => $this->findExistingTable([$p . 'user_ban', 'xf_user_ban']),
            'branding' => $this->findExistingTable([$p . 'option', 'xf_option']),
            default => '',
        };
    }

    private function resolvePrimaryKey(): string
    {
        return match ($this->entityType) {
            'users' => 'user_id',
            'forums' => 'node_id',
            'threads' => 'thread_id',
            'posts' => 'post_id',
            'direct_messages' => 'message_id',
            'attachments' => 'attachment_id',
            'polls' => 'poll_id',
            'reactions' => 'reaction_content_id',
            'subscriptions' => 'thread_id',
            'moderation' => 'user_id',
            'branding' => 'option_id',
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
                'source_id' => (string)($row['user_id'] ?? ''),
                'username' => (string)($row['username'] ?? ''),
                'email' => (string)($row['email'] ?? ''),
                'password_hash' => (string)($row['password'] ?? $row['secret'] ?? ''),
                'salt' => (string)($row['salt'] ?? ''),
                'password_scheme' => 'xenforo',
                'usergroup' => (int)($row['user_group_id'] ?? 2),
                'avatar' => (string)($row['avatar_date'] ?? ''),
                'signature' => (string)($row['signature'] ?? ''),
                'usertitle' => (string)($row['custom_title'] ?? ''),
                'birthday' => (string)($row['dob_year'] ?? '') . '-' . (string)($row['dob_month'] ?? '') . '-' . (string)($row['dob_day'] ?? ''),
                'regdate' => (int)($row['register_date'] ?? time()),
                'lastactive' => (int)($row['last_activity'] ?? time()),
                'postnum' => (int)($row['message_count'] ?? 0),
                'reputation' => (int)($row['reaction_score'] ?? 0),
            ],
            'forums' => [
                'source_id' => (string)($row['node_id'] ?? ''),
                'name' => (string)($row['title'] ?? ''),
                'description' => (string)($row['description'] ?? ''),
                'parent_id' => (int)($row['parent_node_id'] ?? 0),
                'display_order' => (int)($row['display_order'] ?? 0),
                'type' => (string)($row['node_type_id'] ?? 'Forum'),
                'is_active' => (int)($row['display_in_list'] ?? 1) === 1,
                'threads_count' => 0,
                'posts_count' => 0,
            ],
            'threads' => [
                'source_id' => (string)($row['thread_id'] ?? ''),
                'forum_id' => (string)($row['node_id'] ?? ''),
                'user_id' => (string)($row['user_id'] ?? ''),
                'title' => (string)($row['title'] ?? ''),
                'views' => (int)($row['view_count'] ?? 0),
                'replies' => (int)($row['reply_count'] ?? 0),
                'closed' => (string)($row['discussion_open'] ?? '1') === '0',
                'sticky' => (int)($row['sticky'] ?? 0) === 1,
                'dateline' => (int)($row['post_date'] ?? time()),
                'lastpost' => (int)($row['last_post_date'] ?? time()),
                'poll_id' => 0,
                'prefix_id' => (int)($row['prefix_id'] ?? 0),
            ],
            'posts' => [
                'source_id' => (string)($row['post_id'] ?? ''),
                'thread_id' => (string)($row['thread_id'] ?? ''),
                'user_id' => (string)($row['user_id'] ?? ''),
                'username' => (string)($row['username'] ?? ''),
                'message' => (string)($row['message'] ?? ''),
                'dateline' => (int)($row['post_date'] ?? time()),
                'ipaddress' => (string)($row['ip_id'] ?? '0.0.0.0'),
                'includesig' => (int)($row['attach_count'] ?? 0) >= 0,
            ],
            'direct_messages' => [
                'source_id' => (string)($row['message_id'] ?? ''),
                'from_user_id' => (string)($row['user_id'] ?? ''),
                'to_user_id' => (string)($row['conversation_id'] ?? ''),
                'subject' => '',
                'message' => (string)($row['message'] ?? ''),
                'dateline' => (int)($row['message_date'] ?? time()),
                'is_read' => true,
            ],
            'attachments' => [
                'source_id' => (string)($row['attachment_id'] ?? ''),
                'post_id' => (string)($row['content_id'] ?? ''),
                'user_id' => (string)($row['user_id'] ?? ''),
                'filename' => (string)($row['filename'] ?? ''),
                'filetype' => 'application/octet-stream',
                'filesize' => (int)($row['file_size'] ?? 0),
                'attachname' => (string)($row['filename'] ?? ''),
                'downloads' => (int)($row['view_count'] ?? 0),
                'dateuploaded' => (int)($row['attach_date'] ?? time()),
            ],
            'polls' => [
                'source_id' => (string)($row['poll_id'] ?? ''),
                'thread_id' => (string)($row['content_id'] ?? ''),
                'question' => (string)($row['question'] ?? ''),
                'numoptions' => 0,
                'options' => '',
                'votes' => (string)($row['voter_count'] ?? '0'),
                'multiple' => (int)($row['multiple'] ?? 0) === 1,
                'public' => (int)($row['public'] ?? 0) === 1,
                'timeout' => (int)($row['close_date'] ?? 0),
                'dateline' => time(),
            ],
            'reactions' => [
                'source_id' => (string)($row['reaction_content_id'] ?? ''),
                'user_id' => (string)($row['reaction_user_id'] ?? ''),
                'post_id' => (string)($row['content_id'] ?? ''),
                'reaction_type' => (string)($row['reaction_id'] ?? '1'),
                'dateline' => (int)($row['reaction_date'] ?? time()),
            ],
            'subscriptions' => [
                'source_id' => (string)($row['thread_id'] ?? ''),
                'thread_id' => (string)($row['thread_id'] ?? ''),
                'user_id' => (string)($row['user_id'] ?? ''),
                'notification' => (string)($row['email_subscribe'] ?? '0') === '1' ? 1 : 0,
                'dateline' => time(),
            ],
            'moderation' => [
                'source_id' => (string)($row['user_id'] ?? ''),
                'user_id' => (string)($row['user_id'] ?? ''),
                'admin_id' => (string)($row['user_reason'] ?? '1'),
                'reason' => (string)($row['user_reason'] ?? 'Banned'),
                'lifted' => (int)($row['end_date'] ?? 0),
                'dateline' => (int)($row['ban_date'] ?? time()),
            ],
            'branding' => [
                'source_id' => (string)($row['option_id'] ?? ''),
                'name' => (string)($row['option_id'] ?? ''),
                'value' => (string)($row['option_value'] ?? ''),
            ],
            default => $row,
        };
    }
}
