<?php

declare(strict_types=1);

namespace App\Modules\Experience\Application\Service;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Exceptions\ValidationException;
use App\Modules\Experience\Domain\Model\LayoutDocumentV3;
use App\View\Shell\ForumShellPresets;
use RuntimeException;

class DesignDraftService
{
    private EntityManager $em;

    public function __construct(?EntityManager $em = null)
    {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityManager::class)
            ? app(EntityManager::class)
            : new EntityManager(new Connection()));
    }

    public function getOrCreateDraft(string $tenantId, string $theme, int $userId): array
    {
        $pdo = $this->em->getConnection()->getPdo();
        $stmt = $pdo->prepare('SELECT * FROM forum_design_drafts WHERE tenant_id = ? AND theme = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$tenantId, $theme, $userId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        if ($row) {
            return $this->formatDraftRow($row);
        }

        
        $stateStmt = $pdo->prepare('SELECT active_release_version FROM forum_design_state WHERE tenant_id = ? AND theme = ? LIMIT 1');
        $stateStmt->execute([$tenantId, $theme]);
        $baseVer = (int)($stateStmt->fetchColumn() ?: 1);

        $forumShell = function_exists('app') && app()->has(\App\View\Shell\ForumShell::class)
            ? app(\App\View\Shell\ForumShell::class)
            : new \App\View\Shell\ForumShell();
        $initialDoc = $forumShell->resolveShellDocument($tenantId, $theme)->toArray();
        $docs = ['shell' => $initialDoc];

        $pageStmt = $pdo->prepare('SELECT slug, layout_data FROM page_layouts WHERE tenant_id = ? AND theme = ? AND scope != ? AND is_active = 1');
        $pageStmt->execute([$tenantId, $theme, 'shell']);
        while ($pageRow = $pageStmt->fetch(\PDO::FETCH_ASSOC)) {
            $pData = json_decode((string)$pageRow['layout_data'], true);
            if (is_array($pData)) {
                $pageSlug = (string)($pData['slug'] ?? ($pData['scope_key'] ?? $pageRow['slug']));
                $docs[$pageSlug] = $pData;
            }
        }
        $docsJson = json_encode($docs, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $now = date('Y-m-d H:i:s');
        $ins = $pdo->prepare('
            INSERT INTO forum_design_drafts (tenant_id, theme, user_id, base_release_version, draft_version, documents_json, category_mutations_json, created_at, updated_at)
            VALUES (?, ?, ?, ?, 1, ?, NULL, ?, ?)
        ');
        $ins->execute([$tenantId, $theme, $userId, $baseVer, $docsJson, $now, $now]);
        $draftId = (int)$pdo->lastInsertId();

        return [
            'id' => $draftId,
            'tenant_id' => $tenantId,
            'theme' => $theme,
            'user_id' => $userId,
            'base_release_version' => $baseVer,
            'draft_version' => 1,
            'documents' => $docs,
            'category_mutations' => [],
            'resource_mutations' => [],
            'updated_at' => $now,
        ];
    }

    public function getDraftById(int $draftId, int $userId): ?array
    {
        $pdo = $this->em->getConnection()->getPdo();
        $stmt = $pdo->prepare('SELECT * FROM forum_design_drafts WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$draftId, $userId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ? $this->formatDraftRow($row) : null;
    }

    public function saveDraft(int $draftId, int $userId, array $draftData, int $expectedVersion): array
    {
        $pdo = $this->em->getConnection()->getPdo();
        $stmt = $pdo->prepare('SELECT * FROM forum_design_drafts WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$draftId, $userId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$row) {
            throw new RuntimeException(function_exists('__') ? (string)__('builder.draft_not_found', [], 'Taslak bulunamadı.') : 'Taslak bulunamadı.', 404);
        }

        $currentVersion = (int)$row['draft_version'];
        if ($expectedVersion > 0 && $expectedVersion !== $currentVersion) {
            throw new RuntimeException(function_exists('__') ? (string)__('builder.version_conflict_message', [], 'Sürüm çakışması tespit edildi. Başka bir oturumda değişiklik yapılmış.') : 'Sürüm çakışması tespit edildi. Başka bir oturumda değişiklik yapılmış.', 409);
        }

        $nextVersion = $currentVersion + 1;
        $documents = $draftData['documents'] ?? ($draftData['documents_json'] ?? []);
        if (is_string($documents)) {
            $docsJson = $documents;
        } else {
            $docsJson = json_encode($documents, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }

        $catMutations = $draftData['category_mutations'] ?? ($draftData['category_mutations_json'] ?? null);
        $catJson = is_array($catMutations) ? json_encode($catMutations, JSON_UNESCAPED_UNICODE) : (is_string($catMutations) ? $catMutations : null);

        $resMutations = $draftData['resource_mutations'] ?? ($draftData['resource_mutations_json'] ?? null);
        $resJson = is_array($resMutations) ? json_encode($resMutations, JSON_UNESCAPED_UNICODE) : (is_string($resMutations) ? $resMutations : null);

        $now = date('Y-m-d H:i:s');
        $upd = $pdo->prepare('
            UPDATE forum_design_drafts 
            SET draft_version = ?, documents_json = ?, category_mutations_json = ?, resource_mutations_json = ?, updated_at = ?
            WHERE id = ? AND user_id = ? AND draft_version = ?
        ');
        $upd->execute([$nextVersion, $docsJson, $catJson, $resJson, $now, $draftId, $userId, $currentVersion]);

        if ($upd->rowCount() === 0) {
            throw new RuntimeException(function_exists('__') ? (string)__('builder.concurrent_conflict_message', [], 'Taslak kaydedilirken eşzamanlı değişiklik çakışması oluştu.') : 'Taslak kaydedilirken eşzamanlı değişiklik çakışması oluştu.', 409);
        }

        return [
            'id' => $draftId,
            'draft_version' => $nextVersion,
            'updated_at' => $now,
        ];
    }

    public function generatePreviewToken(int $draftId, int $userId): string
    {
        $secret = defined('JWT_SECRET') ? JWT_SECRET : 'forum_preview_secret';
        $timestamp = time();
        $data = "{$draftId}:{$userId}:{$timestamp}";
        $hash = hash_hmac('sha256', $data, $secret);
        return base64_encode("{$data}:{$hash}");
    }

    public function validatePreviewToken(string $token): ?array
    {
        $decoded = base64_decode($token, true);
        if ($decoded === false) {
            return null;
        }
        $parts = explode(':', $decoded);
        if (count($parts) !== 4) {
            return null;
        }
        [$draftIdStr, $userIdStr, $timestampStr, $hash] = $parts;
        $draftId = (int)$draftIdStr;
        $userId = (int)$userIdStr;
        $timestamp = (int)$timestampStr;
        if ($draftId <= 0 || $userId <= 0 || $timestamp <= 0) {
            return null;
        }
        if (abs(time() - $timestamp) > 14400) {
            return null;
        }
        $secret = defined('JWT_SECRET') ? JWT_SECRET : 'forum_preview_secret';
        $expectedHash = hash_hmac('sha256', "{$draftId}:{$userId}:{$timestamp}", $secret);
        if (!hash_equals($expectedHash, $hash)) {
            return null;
        }
        return [
            'draft_id' => $draftId,
            'user_id' => $userId,
            'timestamp' => $timestamp,
        ];
    }

    private function formatDraftRow(array $row): array
    {
        return [
            'id' => (int)$row['id'],
            'tenant_id' => (string)$row['tenant_id'],
            'theme' => (string)$row['theme'],
            'user_id' => (int)$row['user_id'],
            'base_release_version' => (int)$row['base_release_version'],
            'draft_version' => (int)$row['draft_version'],
            'documents' => json_decode((string)($row['documents_json'] ?? '{}'), true) ?: [],
            'category_mutations' => json_decode((string)($row['category_mutations_json'] ?? '[]'), true) ?: [],
            'resource_mutations' => json_decode((string)($row['resource_mutations_json'] ?? '{}'), true) ?: [],
            'updated_at' => (string)$row['updated_at'],
        ];
    }
}
