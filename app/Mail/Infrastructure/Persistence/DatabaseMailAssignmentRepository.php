<?php

declare(strict_types=1);

namespace App\Mail\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Mail\Domain\Contracts\MailAssignmentRepositoryInterface;
use App\Mail\Domain\Entities\MailTemplateAssignment;
use PDO;

class DatabaseMailAssignmentRepository implements MailAssignmentRepositoryInterface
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

    private function assignmentQuery(): QueryBuilder
    {
        return (new QueryBuilder($this->connection))->table('mail_template_assignments');
    }

    public function getAssignment(string $purpose, string $tenantId = 'default'): ?MailTemplateAssignment
    {
        $row = $this->assignmentQuery()
            ->where('purpose', $purpose)
            ->where('tenant_id', $tenantId)
            ->first();

        return is_array($row) ? $this->mapAssignmentRow($row) : null;
    }

    public function getAllAssignments(string $tenantId = 'default'): array
    {
        $rows = $this->assignmentQuery()
            ->where('tenant_id', $tenantId)
            ->get();

        $result = [];
        foreach ($rows as $row) {
            $assignment = $this->mapAssignmentRow($row);
            $result[$assignment->purpose] = $assignment;
        }

        return $result;
    }

    public function setAssignment(string $purpose, int $templateId, string $tenantId = 'default'): void
    {
        $now = date('Y-m-d H:i:s');
        $existing = $this->getAssignment($purpose, $tenantId);

        if ($existing !== null) {
            $this->assignmentQuery()->where('id', $existing->id)->update([
                'template_id' => $templateId,
                'updated_at' => $now,
            ]);
            return;
        }

        $this->assignmentQuery()->insert([
            'tenant_id' => $tenantId,
            'purpose' => $purpose,
            'template_id' => $templateId,
            'updated_at' => $now,
        ]);
    }

    public function isTemplateAssigned(int $templateId, string $tenantId = 'default'): bool
    {
        return $this->assignmentQuery()
            ->where('template_id', $templateId)
            ->where('tenant_id', $tenantId)
            ->exists();
    }

    public function removeAssignment(string $purpose, string $tenantId = 'default'): void
    {
        $this->assignmentQuery()
            ->where('purpose', $purpose)
            ->where('tenant_id', $tenantId)
            ->delete();
    }

    private function mapAssignmentRow(array $row): MailTemplateAssignment
    {
        $item = new MailTemplateAssignment();
        $item->id = (int)$row['id'];
        $item->tenant_id = (string)($row['tenant_id'] ?? 'default');
        $item->purpose = (string)$row['purpose'];
        $item->template_id = (int)$row['template_id'];
        $item->updated_at = (string)($row['updated_at'] ?? '');

        return $item;
    }
}
