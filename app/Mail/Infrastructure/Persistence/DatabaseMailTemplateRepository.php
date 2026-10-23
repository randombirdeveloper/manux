<?php

declare(strict_types=1);

namespace App\Mail\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Mail\Domain\Contracts\MailTemplateRepositoryInterface;
use App\Mail\Domain\Entities\MailTemplate;
use App\Mail\Domain\Entities\MailTemplateVersion;
use PDO;

class DatabaseMailTemplateRepository implements MailTemplateRepositoryInterface
{
    private Connection|PDO|MemoryPdo $connection;

    public function __construct(EntityStoreInterface|Connection|PDO|MemoryPdo|null $source = null)
    {
        if ($source instanceof PDO || $source instanceof MemoryPdo || $source instanceof Connection) {
            $this->connection = $source;
        } elseif ($source instanceof EntityManager) {
            $this->connection = $source->getConnection();
        } elseif (function_exists('app') && app()->has(EntityManager::class)) {
            $this->connection = app(EntityManager::class)->getConnection();
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->connection = app(Connection::class);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $store = app(EntityStoreInterface::class);
            $this->connection = method_exists($store, 'getConnection') ? $store->getConnection() : (Connection::getSharedInstance() ?? new Connection());
        } elseif (Connection::getSharedInstance() !== null) {
            $this->connection = Connection::getSharedInstance();
        } else {
            $this->connection = new Connection();
        }
    }

    private function templateQuery(string $table): QueryBuilder
    {
        return (new QueryBuilder($this->connection))->table($table);
    }

    public function findById(int $id): ?MailTemplate
    {
        $row = $this->templateQuery('mail_templates')->where('id', $id)->first();

        return is_array($row) ? $this->mapTemplateRow($row) : null;
    }

    public function findByPurpose(string $purpose, string $tenantId = 'default'): array
    {
        $rows = $this->templateQuery('mail_templates')
            ->where('purpose', $purpose)
            ->where('tenant_id', $tenantId)
            ->orderBy('id', 'ASC')
            ->get();

        $result = [];
        foreach ($rows as $row) {
            $result[] = $this->mapTemplateRow($row);
        }

        return $result;
    }

    public function findAll(string $tenantId = 'default'): array
    {
        $rows = $this->templateQuery('mail_templates')
            ->where('tenant_id', $tenantId)
            ->orderBy('purpose', 'ASC')
            ->orderBy('id', 'ASC')
            ->get();

        $result = [];
        foreach ($rows as $row) {
            $result[] = $this->mapTemplateRow($row);
        }

        return $result;
    }

    public function findVersionById(int $versionId): ?MailTemplateVersion
    {
        $row = $this->templateQuery('mail_template_versions')->where('id', $versionId)->first();

        return is_array($row) ? $this->mapVersionRow($row) : null;
    }

    public function findActiveVersion(int $templateId): ?MailTemplateVersion
    {
        $row = $this->templateQuery('mail_template_versions')
            ->where('template_id', $templateId)
            ->where('is_published', 1)
            ->orderBy('version', 'DESC')
            ->first();

        return is_array($row) ? $this->mapVersionRow($row) : null;
    }

    public function findDraftVersion(int $templateId): ?MailTemplateVersion
    {
        $row = $this->templateQuery('mail_template_versions')
            ->where('template_id', $templateId)
            ->where('is_published', 0)
            ->orderBy('version', 'DESC')
            ->first();

        return is_array($row) ? $this->mapVersionRow($row) : null;
    }

    public function findLatestVersionNumber(int $templateId): int
    {
        $max = $this->templateQuery('mail_template_versions')
            ->where('template_id', $templateId)
            ->max('version');

        return $max !== null ? (int)$max : 0;
    }

    public function save(MailTemplate $template): int
    {
        $now = date('Y-m-d H:i:s');
        $template->updated_at = $now;

        $data = [
            'tenant_id' => $template->tenant_id,
            'name' => $template->name,
            'purpose' => $template->purpose,
            'layout_id' => $template->layout_id,
            'draft_version_id' => $template->draft_version_id,
            'published_version_id' => $template->published_version_id,
            'is_system' => $template->is_system,
            'updated_at' => $now,
        ];

        if ($template->id === null) {
            $data['created_at'] = $template->created_at ?: $now;
            $template->id = (int)$this->templateQuery('mail_templates')->insertGetId($data);
            return $template->id;
        }

        $this->templateQuery('mail_templates')->where('id', $template->id)->update($data);

        return $template->id;
    }

    public function saveVersion(MailTemplateVersion $version): int
    {
        $now = date('Y-m-d H:i:s');

        $subjJson = json_encode($version->subject_translations, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $prehJson = $version->preheader_translations !== null ? json_encode($version->preheader_translations, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
        $docJson = json_encode($version->documents, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $data = [
            'template_id' => $version->template_id,
            'version' => $version->version,
            'layout_id' => $version->layout_id,
            'schema_version' => $version->schema_version,
            'subject_translations' => $subjJson,
            'preheader_translations' => $prehJson,
            'documents' => $docJson,
            'is_published' => $version->is_published,
            'published_at' => $version->published_at,
        ];

        if ($version->id === null) {
            $data['created_by'] = $version->created_by;
            $data['created_at'] = $version->created_at ?: $now;
            $version->id = (int)$this->templateQuery('mail_template_versions')->insertGetId($data);
            return $version->id;
        }

        $this->templateQuery('mail_template_versions')->where('id', $version->id)->update($data);

        return $version->id;
    }

    public function delete(int $id): bool
    {
        $this->templateQuery('mail_template_versions')->where('template_id', $id)->delete();
        $deleted = $this->templateQuery('mail_templates')->where('id', $id)->delete();

        return $deleted > 0;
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
