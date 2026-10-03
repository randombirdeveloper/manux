<?php

declare(strict_types=1);

namespace App\Mail\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MemoryPdo;
use App\Mail\Domain\Contracts\MailAssignmentRepositoryInterface;
use App\Mail\Domain\Entities\MailTemplateAssignment;
use PDO;

class DatabaseMailAssignmentRepository implements MailAssignmentRepositoryInterface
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

    public function getAssignment(string $purpose, string $tenantId = 'default'): ?MailTemplateAssignment
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM mail_template_assignments WHERE purpose = :purpose AND tenant_id = :tenant_id LIMIT 1'
        );
        $stmt->execute([':purpose' => $purpose, ':tenant_id' => $tenantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $this->mapAssignmentRow($row) : null;
    }

    public function getAllAssignments(string $tenantId = 'default'): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM mail_template_assignments WHERE tenant_id = :tenant_id'
        );
        $stmt->execute([':tenant_id' => $tenantId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
            $stmt = $this->pdo->prepare(
                'UPDATE mail_template_assignments SET template_id = :template_id, updated_at = :updated_at WHERE id = :id'
            );
            $stmt->execute([
                ':template_id' => $templateId,
                ':updated_at' => $now,
                ':id' => $existing->id,
            ]);
            return;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO mail_template_assignments (tenant_id, purpose, template_id, updated_at) ' .
            'VALUES (:tenant_id, :purpose, :template_id, :updated_at)'
        );
        $stmt->execute([
            ':tenant_id' => $tenantId,
            ':purpose' => $purpose,
            ':template_id' => $templateId,
            ':updated_at' => $now,
        ]);
    }

    public function isTemplateAssigned(int $templateId, string $tenantId = 'default'): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) AS total FROM mail_template_assignments WHERE template_id = :template_id AND tenant_id = :tenant_id'
        );
        $stmt->execute([':template_id' => $templateId, ':tenant_id' => $tenantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return (int)($row['total'] ?? 0) > 0;
    }

    public function removeAssignment(string $purpose, string $tenantId = 'default'): void
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM mail_template_assignments WHERE purpose = :purpose AND tenant_id = :tenant_id'
        );
        $stmt->execute([':purpose' => $purpose, ':tenant_id' => $tenantId]);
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
