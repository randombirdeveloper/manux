<?php

declare(strict_types=1);

namespace App\Mail\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MemoryPdo;
use App\Mail\Domain\Contracts\MailTemplateRepositoryInterface;
use App\Mail\Domain\Entities\MailTemplate;
use App\Mail\Domain\Entities\MailTemplateVersion;
use PDO;

class DatabaseMailTemplateRepository implements MailTemplateRepositoryInterface
{
    private PDO|MemoryPdo $pdo;

    public function __construct(EntityStoreInterface|Connection|PDO|null $source = null)
    {
        if ($source instanceof PDO) {
            $this->pdo = $source;
        } elseif ($source instanceof Connection) {
            $this->pdo = $source->getPdo();
        } elseif ($source instanceof EntityManager) {
            $this->pdo = $source->getConnection()->getPdo();
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->pdo = app(Connection::class)->getPdo();
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $store = app(EntityStoreInterface::class);
            $this->pdo = method_exists($store, 'getConnection') ? $store->getConnection()->getPdo() : Connection::getSharedInstance()->getPdo();
        } elseif (Connection::getSharedInstance() !== null) {
            $this->pdo = Connection::getSharedInstance()->getPdo();
        } else {
            $conn = new Connection();
            $this->pdo = $conn->getPdo();
        }
    }

    public function findById(int $id): ?MailTemplate
    {
        $stmt = $this->pdo->prepare('SELECT * FROM mail_templates WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $this->mapTemplateRow($row) : null;
    }

    public function findByPurpose(string $purpose, string $tenantId = 'default'): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM mail_templates WHERE purpose = :purpose AND tenant_id = :tenant_id ORDER BY id ASC'
        );
        $stmt->execute([':purpose' => $purpose, ':tenant_id' => $tenantId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($rows as $row) {
            $result[] = $this->mapTemplateRow($row);
        }

        return $result;
    }

    public function findAll(string $tenantId = 'default'): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM mail_templates WHERE tenant_id = :tenant_id ORDER BY purpose ASC, id ASC'
        );
        $stmt->execute([':tenant_id' => $tenantId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($rows as $row) {
            $result[] = $this->mapTemplateRow($row);
        }

        return $result;
    }

    public function findVersionById(int $versionId): ?MailTemplateVersion
    {
        $stmt = $this->pdo->prepare('SELECT * FROM mail_template_versions WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $versionId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $this->mapVersionRow($row) : null;
    }

    public function findActiveVersion(int $templateId): ?MailTemplateVersion
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM mail_template_versions WHERE template_id = :template_id AND is_published = 1 ORDER BY version DESC LIMIT 1'
        );
        $stmt->execute([':template_id' => $templateId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $this->mapVersionRow($row) : null;
    }

    public function findDraftVersion(int $templateId): ?MailTemplateVersion
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM mail_template_versions WHERE template_id = :template_id AND is_published = 0 ORDER BY version DESC LIMIT 1'
        );
        $stmt->execute([':template_id' => $templateId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $this->mapVersionRow($row) : null;
    }

    public function findLatestVersionNumber(int $templateId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT MAX(version) AS max_v FROM mail_template_versions WHERE template_id = :template_id'
        );
        $stmt->execute([':template_id' => $templateId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return (int)($row['max_v'] ?? 0);
    }

    public function save(MailTemplate $template): int
    {
        $now = date('Y-m-d H:i:s');
        $template->updated_at = $now;

        if ($template->id === null) {
            $stmt = $this->pdo->prepare(
                'INSERT INTO mail_templates (tenant_id, name, purpose, layout_id, draft_version_id, published_version_id, is_system, created_at, updated_at) ' .
                'VALUES (:tenant_id, :name, :purpose, :layout_id, :draft_version_id, :published_version_id, :is_system, :created_at, :updated_at)'
            );
            $stmt->execute([
                ':tenant_id' => $template->tenant_id,
                ':name' => $template->name,
                ':purpose' => $template->purpose,
                ':layout_id' => $template->layout_id,
                ':draft_version_id' => $template->draft_version_id,
                ':published_version_id' => $template->published_version_id,
                ':is_system' => $template->is_system,
                ':created_at' => $template->created_at ?: $now,
                ':updated_at' => $now,
            ]);
            $template->id = (int)$this->pdo->lastInsertId();
            return $template->id;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE mail_templates SET name = :name, purpose = :purpose, layout_id = :layout_id, ' .
            'draft_version_id = :draft_version_id, published_version_id = :published_version_id, ' .
            'is_system = :is_system, updated_at = :updated_at WHERE id = :id'
        );
        $stmt->execute([
            ':name' => $template->name,
            ':purpose' => $template->purpose,
            ':layout_id' => $template->layout_id,
            ':draft_version_id' => $template->draft_version_id,
            ':published_version_id' => $template->published_version_id,
            ':is_system' => $template->is_system,
            ':updated_at' => $now,
            ':id' => $template->id,
        ]);

        return $template->id;
    }

    public function saveVersion(MailTemplateVersion $version): int
    {
        $now = date('Y-m-d H:i:s');

        $subjJson = json_encode($version->subject_translations, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $prehJson = $version->preheader_translations !== null ? json_encode($version->preheader_translations, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
        $docJson = json_encode($version->documents, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($version->id === null) {
            $stmt = $this->pdo->prepare(
                'INSERT INTO mail_template_versions (template_id, version, layout_id, schema_version, subject_translations, preheader_translations, documents, is_published, published_at, created_by, created_at) ' .
                'VALUES (:template_id, :version, :layout_id, :schema_version, :subject_translations, :preheader_translations, :documents, :is_published, :published_at, :created_by, :created_at)'
            );
            $stmt->execute([
                ':template_id' => $version->template_id,
                ':version' => $version->version,
                ':layout_id' => $version->layout_id,
                ':schema_version' => $version->schema_version,
                ':subject_translations' => $subjJson,
                ':preheader_translations' => $prehJson,
                ':documents' => $docJson,
                ':is_published' => $version->is_published,
                ':published_at' => $version->published_at,
                ':created_by' => $version->created_by,
                ':created_at' => $version->created_at ?: $now,
            ]);
            $version->id = (int)$this->pdo->lastInsertId();
            return $version->id;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE mail_template_versions SET layout_id = :layout_id, schema_version = :schema_version, ' .
            'subject_translations = :subject_translations, preheader_translations = :preheader_translations, ' .
            'documents = :documents, is_published = :is_published, published_at = :published_at WHERE id = :id'
        );
        $stmt->execute([
            ':layout_id' => $version->layout_id,
            ':schema_version' => $version->schema_version,
            ':subject_translations' => $subjJson,
            ':preheader_translations' => $prehJson,
            ':documents' => $docJson,
            ':is_published' => $version->is_published,
            ':published_at' => $version->published_at,
            ':id' => $version->id,
        ]);

        return $version->id;
    }

    public function delete(int $id): bool
    {
        $this->pdo->prepare('DELETE FROM mail_template_versions WHERE template_id = :template_id')->execute([':template_id' => $id]);
        $stmt = $this->pdo->prepare('DELETE FROM mail_templates WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    private function mapTemplateRow(array $row): MailTemplate
    {
        $tpl = new MailTemplate();
        $tpl->id = (int)$row['id'];
        $tpl->tenant_id = (string)($row['tenant_id'] ?? 'default');
        $tpl->name = (string)$row['name'];
        $tpl->purpose = (string)$row['purpose'];
        $tpl->layout_id = (string)($row['layout_id'] ?? 'minimal');
        $tpl->draft_version_id = $row['draft_version_id'] !== null ? (int)$row['draft_version_id'] : null;
        $tpl->published_version_id = $row['published_version_id'] !== null ? (int)$row['published_version_id'] : null;
        $tpl->is_system = (int)($row['is_system'] ?? 0);
        $tpl->created_at = (string)($row['created_at'] ?? '');
        $tpl->updated_at = (string)($row['updated_at'] ?? '');

        return $tpl;
    }

    private function mapVersionRow(array $row): MailTemplateVersion
    {
        $ver = new MailTemplateVersion();
        $ver->id = (int)$row['id'];
        $ver->template_id = (int)$row['template_id'];
        $ver->version = (int)$row['version'];
        $ver->layout_id = (string)($row['layout_id'] ?? 'minimal');
        $ver->schema_version = (int)($row['schema_version'] ?? 1);

        $subj = json_decode((string)($row['subject_translations'] ?? '{}'), true);
        $ver->subject_translations = is_array($subj) ? $subj : [];

        if (!empty($row['preheader_translations'])) {
            $preh = json_decode((string)$row['preheader_translations'], true);
            $ver->preheader_translations = is_array($preh) ? $preh : null;
        } else {
            $ver->preheader_translations = null;
        }

        $docs = json_decode((string)($row['documents'] ?? '[]'), true);
        $ver->documents = is_array($docs) ? $docs : [];

        $ver->is_published = (int)($row['is_published'] ?? 0);
        $ver->published_at = $row['published_at'] !== null ? (string)$row['published_at'] : null;
        $ver->created_by = $row['created_by'] !== null ? (int)$row['created_by'] : null;
        $ver->created_at = (string)($row['created_at'] ?? '');

        return $ver;
    }
}
