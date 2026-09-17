<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\TopicTemplate;
use App\Domain\Repositories\TopicTemplateRepositoryInterface;

class DatabaseTopicTemplateRepository implements TopicTemplateRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(EntityStoreInterface|Connection|null $entityStoreOrConnection = null)
    {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
        } elseif ($entityStoreOrConnection instanceof Connection) {
            $this->entityStore = new EntityManager($entityStoreOrConnection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = new EntityManager();
        }
    }

    public function findById(int $id): ?TopicTemplate
    {
        $template = $this->entityStore->findOneBy(TopicTemplate::class, ['id' => $id]);
        return $template instanceof TopicTemplate ? $template : null;
    }

    public function findDefaultByCategory(int $categoryId, string|int $tenantId = 'default'): ?TopicTemplate
    {
        $template = $this->entityStore->findOneBy(TopicTemplate::class, [
            'category_id' => $categoryId,
            'tenant_id' => (string)$tenantId,
            'is_default' => 1,
        ]);
        if ($template instanceof TopicTemplate) {
            return $template;
        }

        $fallback = $this->entityStore->findOneBy(TopicTemplate::class, [
            'category_id' => $categoryId,
            'tenant_id' => (string)$tenantId,
        ]);
        return $fallback instanceof TopicTemplate ? $fallback : null;
    }

    public function findActiveByCategory(int $categoryId, string|int $tenantId = 'default'): array
    {
        $results = $this->entityStore->findBy(TopicTemplate::class, [
            'category_id' => $categoryId,
            'tenant_id' => (string)$tenantId,
        ]);
        return $results;
    }

    public function save(TopicTemplate $template): TopicTemplate
    {
        $template->updated_at = date('Y-m-d H:i:s');
        $this->entityStore->save($template);
        return $template;
    }

    public function delete(int $id): bool
    {
        $this->entityStore->deleteWhere(TopicTemplate::class, ['id' => $id]);
        return true;
    }
}
