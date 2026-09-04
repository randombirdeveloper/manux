<?php

declare(strict_types=1);

namespace App\Modules\Experience\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\EntityManager;
use App\Modules\Experience\Domain\Repository\CustomPageRepositoryInterface;
use App\Plugins\PageBuilderPlugin\Entities\CustomPage;

final class DatabaseCustomPageRepository implements CustomPageRepositoryInterface
{
    private readonly EntityStoreInterface $em;

    public function __construct(?EntityStoreInterface $em = null)
    {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : new EntityManager());
    }

    public function find(int $id): ?CustomPage
    {
        $page = $this->em->find(CustomPage::class, $id);
        return $page instanceof CustomPage ? $page : null;
    }

    public function findPublishedBySlug(string $slug): ?CustomPage
    {
        $page = $this->em->findOneBy(CustomPage::class, ['slug' => $slug, 'is_published' => 1]);
        return $page instanceof CustomPage ? $page : null;
    }

    public function findAll(): array
    {
        return $this->em->findBy(CustomPage::class, [], ['id' => 'DESC']);
    }

    public function save(CustomPage $page): void
    {
        $this->em->persist($page);
        $this->em->flush();
    }

    public function delete(CustomPage $page): void
    {
        $this->em->delete($page);
        $this->em->flush();
    }
}
