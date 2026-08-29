<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\DirectMessageManagerInterface;
use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Database\Connection;
use App\Security\XssFilter;
use PDO;
use Throwable;

class DefaultDirectMessageManager implements DirectMessageManagerInterface
{
    private Connection $connection;
    private ?RealtimeStreamProviderInterface $streamProvider;

    public function __construct(?Connection $connection = null, ?RealtimeStreamProviderInterface $streamProvider = null)
    {
        $this->connection = $connection ?? (app()->has(Connection::class) ? app(Connection::class) : new Connection());
        $this->streamProvider = $streamProvider ?? (app()->has(RealtimeStreamProviderInterface::class) ? app(RealtimeStreamProviderInterface::class) : null);
    }

    public function getConversations(int $userId, int $limit = 20): array
    {
        $conversations = [];
        try {
            $this->ensureTables();
            $pdo = $this->connection->getPdo();
            $safeLimit = max(1, min(50, $limit));
            $stmt = $pdo->prepare('SELECT c.id, c.title, c.updated_at, m.body as last_message, m.sender_id as last_sender_id
                FROM dm_conversations c
                INNER JOIN dm_participants p ON p.conversation_id = c.id
                LEFT JOIN dm_messages m ON m.conversation_id = c.id AND m.id = (SELECT MAX(id) FROM dm_messages WHERE conversation_id = c.id)
                WHERE p.user_id = :uid
                ORDER BY c.updated_at DESC LIMIT ' . $safeLimit);
            if ($stmt !== false) {
                $stmt->execute(['uid' => $userId]);
                while ($row = $stmt->fetch()) {
                    $cId = (int)$row['id'];
                    $otherUser = $this->getOtherParticipant($cId, $userId);
                    $conversations[] = [
                        'id' => $cId,
                        'title' => (string)($row['title'] ?: ($otherUser['username'] ?? __('plugins.direct_message.chat_title'))),
                        'last_message' => (string)($row['last_message'] ?? ''),
                        'updated_at' => (string)($row['updated_at'] ?? ''),
                        'recipient' => $otherUser,
                        'unread_count' => $this->getUnreadCount($cId, $userId),
                    ];
                }
            }
        } catch (Throwable $e) {
            return [];
        }

        return $conversations;
    }

    public function getMessages(int $conversationId, int $userId, int $limit = 50): array
    {
        $messages = [];
        try {
            $this->ensureTables();
            $pdo = $this->connection->getPdo();
            $safeLimit = max(1, min(100, $limit));
            $stmt = $pdo->prepare('SELECT id, sender_id, body, created_at, is_read FROM dm_messages WHERE conversation_id = :cid ORDER BY id ASC LIMIT ' . $safeLimit);
            if ($stmt !== false) {
                $stmt->execute(['cid' => $conversationId]);
                while ($row = $stmt->fetch()) {
                    $senderId = (int)$row['sender_id'];
                    $messages[] = [
                        'id' => (int)$row['id'],
                        'sender_id' => $senderId,
                        'body' => (string)$row['body'],
                        'created_at' => (string)$row['created_at'],
                        'is_read' => (bool)$row['is_read'],
                        'is_mine' => $senderId === $userId,
                    ];
                }
            }
        } catch (Throwable $e) {
            return [];
        }

        return $messages;
    }

    public function sendMessage(int $senderId, int $recipientId, int $conversationId, string $content): array
    {
        if ($senderId === $recipientId && $recipientId > 0) {
            return ['error' => 'plugins.direct_message.cannot_message_self'];
        }

        try {
            $this->ensureTables();
            $pdo = $this->connection->getPdo();

            if ($conversationId <= 0 && $recipientId > 0) {
                $conversationId = $this->findOrCreateConversation($senderId, $recipientId);
            }

            if ($conversationId <= 0) {
                return ['error' => 'plugins.direct_message.recipient_not_found'];
            }

            $cleanText = XssFilter::sanitize($content);
            $stmt = $pdo->prepare('INSERT INTO dm_messages (conversation_id, sender_id, body, is_read, created_at) VALUES (:cid, :sid, :body, 0, datetime("now"))');
            if ($stmt !== false) {
                $stmt->execute([
                    'cid' => $conversationId,
                    'sid' => $senderId,
                    'body' => $cleanText,
                ]);
                $msgId = (int)$pdo->lastInsertId();

                $updateStmt = $pdo->prepare('UPDATE dm_conversations SET updated_at = datetime("now") WHERE id = :cid');
                if ($updateStmt !== false) {
                    $updateStmt->execute(['cid' => $conversationId]);
                }

                if ($this->streamProvider !== null) {
                    $this->streamProvider->broadcastEvent("dm_{$conversationId}", 'new_dm', [
                        'message_id' => $msgId,
                        'sender_id' => $senderId,
                        'conversation_id' => $conversationId,
                        'body' => $cleanText,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }

                return [
                    'message_id' => $msgId,
                    'conversation_id' => $conversationId,
                    'body' => $cleanText,
                    'created_at' => date('Y-m-d H:i:s'),
                ];
            }
        } catch (Throwable $e) {
            return ['error' => 'errors.internal_error'];
        }

        return ['error' => 'errors.internal_error'];
    }

    public function markAsRead(int $conversationId, int $userId): bool
    {
        try {
            $this->ensureTables();
            $pdo = $this->connection->getPdo();
            $stmt = $pdo->prepare('UPDATE dm_messages SET is_read = 1 WHERE conversation_id = :cid AND sender_id != :uid');
            if ($stmt !== false) {
                return $stmt->execute(['cid' => $conversationId, 'uid' => $userId]);
            }
        } catch (Throwable $e) {
            return false;
        }

        return false;
    }

    private function findOrCreateConversation(int $user1, int $user2): int
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('SELECT p1.conversation_id FROM dm_participants p1
            INNER JOIN dm_participants p2 ON p1.conversation_id = p2.conversation_id
            WHERE p1.user_id = :u1 AND p2.user_id = :u2 LIMIT 1');
        if ($stmt !== false) {
            $stmt->execute(['u1' => $user1, 'u2' => $user2]);
            $cId = $stmt->fetchColumn();
            if ($cId !== false && (int)$cId > 0) {
                return (int)$cId;
            }
        }

        $pdo->exec('INSERT INTO dm_conversations (title, created_at, updated_at) VALUES ("", datetime("now"), datetime("now"))');
        $newCid = (int)$pdo->lastInsertId();

        $partStmt = $pdo->prepare('INSERT INTO dm_participants (conversation_id, user_id) VALUES (:cid, :uid)');
        if ($partStmt !== false) {
            $partStmt->execute(['cid' => $newCid, 'uid' => $user1]);
            $partStmt->execute(['cid' => $newCid, 'uid' => $user2]);
        }

        return $newCid;
    }

    private function getOtherParticipant(int $conversationId, int $currentUserId): array
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('SELECT u.id, u.username FROM dm_participants p
            INNER JOIN users u ON u.id = p.user_id
            WHERE p.conversation_id = :cid AND p.user_id != :uid LIMIT 1');
        if ($stmt !== false) {
            $stmt->execute(['cid' => $conversationId, 'uid' => $currentUserId]);
            $row = $stmt->fetch();
            if (is_array($row)) {
                $username = (string)$row['username'];
                return [
                    'id' => (int)$row['id'],
                    'username' => $username,
                    'avatar_url' => '/assets/avatars/' . urlencode($username) . '.png',
                ];
            }
        }

        return [
            'id' => 0,
            'username' => __('admin.common.admin_user'),
            'avatar_url' => '/assets/avatars/default.png',
        ];
    }

    private function getUnreadCount(int $conversationId, int $currentUserId): int
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM dm_messages WHERE conversation_id = :cid AND sender_id != :uid AND is_read = 0');
        if ($stmt !== false) {
            $stmt->execute(['cid' => $conversationId, 'uid' => $currentUserId]);
            return (int)$stmt->fetchColumn();
        }
        return 0;
    }

    private function ensureTables(): void
    {
        $pdo = $this->connection->getPdo();
        $pdo->exec('CREATE TABLE IF NOT EXISTS dm_conversations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title VARCHAR(255) DEFAULT "",
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )');

        $pdo->exec('CREATE TABLE IF NOT EXISTS dm_participants (
            conversation_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            PRIMARY KEY (conversation_id, user_id)
        )');

        $pdo->exec('CREATE TABLE IF NOT EXISTS dm_messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            conversation_id INTEGER NOT NULL,
            sender_id INTEGER NOT NULL,
            body TEXT NOT NULL,
            is_read INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )');
    }
}
