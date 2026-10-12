<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Application\Admin\Categories\CategoryCommandService;
use App\Application\Admin\Categories\CategoryWriteData;
use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Category;
use App\Infrastructure\Persistence\EntityManagerCategoryRepository;
use App\Modules\Forum\Infrastructure\Persistence\DatabaseCategoryAccessRepository;
use App\Shared\Application\Transaction\TransactionManagerInterface;
use PHPUnit\Framework\TestCase;

final class AdminCategoryCommandServiceTest extends TestCase
{
    public function testCreateAndUpdateOwnCategoryWriteRules(): void
    {
        $store = $this->store();
        $parent = $this->category(1, null, 1);
        $store->persist($parent);
        $service = new CategoryCommandService(
            new EntityManagerCategoryRepository($store),
            new DatabaseCategoryAccessRepository($store),
            $store
        );

        $created = $service->create($this->writeData(
            name: 'Yazılım Geliştirme',
            slug: null,
            parentId: 1,
            roles: ['admin', 'member', 'member']
        ));

        self::assertSame('yazilim-gelistirme', $created->slug);
        self::assertSame(1, $created->parent_id);
        self::assertSame(2, $store->count(\App\Domain\Entities\CategoryRoleAccess::class));

        $updated = $service->update((int)$created->id, $this->writeData(
            name: 'Güncel Kategori',
            slug: 'Güncel Kategori',
            parentId: 999,
            roles: ['moderator']
        ));

        self::assertInstanceOf(Category::class, $updated);
        self::assertSame('guncel-kategori', $updated->slug);
        self::assertSame(1, $updated->parent_id);
        self::assertSame(1, $store->count(\App\Domain\Entities\CategoryRoleAccess::class));
        self::assertGreaterThanOrEqual(2, $store->transactions);
    }

    public function testParentCycleIsRejected(): void
    {
        $store = $this->store();
        $root = $this->category(1, null, 1);
        $child = $this->category(2, 1, 2);
        $grandchild = $this->category(3, 2, 3);
        $store->persist($root);
        $store->persist($child);
        $store->persist($grandchild);

        $service = new CategoryCommandService(
            new EntityManagerCategoryRepository($store),
            new DatabaseCategoryAccessRepository($store),
            $store
        );

        self::assertFalse($service->updateParent(1, 3));
        self::assertNull($root->parent_id);
        self::assertFalse($service->updateParent(2, 2));
        self::assertSame(1, $child->parent_id);
    }

    public function testReorderAndReassignDeleteAreTransactionalUseCases(): void
    {
        $store = $this->store();
        $root = $this->category(1, null, 9);
        $child = $this->category(2, 1, 8);
        $grandchild = $this->category(3, 2, 7);
        $store->persist($root);
        $store->persist($child);
        $store->persist($grandchild);

        $service = new CategoryCommandService(
            new EntityManagerCategoryRepository($store),
            new DatabaseCategoryAccessRepository($store),
            $store
        );

        self::assertTrue($service->reorder([3, 1, 2], [3 => 1]));
        self::assertSame(1, $grandchild->order_position);
        self::assertSame(1, $grandchild->parent_id);

        $service->delete(2, 'reassign');

        self::assertNull($store->find(Category::class, 2));
        self::assertSame(1, $grandchild->parent_id);
        self::assertGreaterThanOrEqual(2, $store->transactions);
    }

    public function testPopularCategoryFlagCanBeCreatedUpdatedAndBulkToggled(): void
    {
        $store = $this->store();
        $service = new CategoryCommandService(
            new EntityManagerCategoryRepository($store),
            new DatabaseCategoryAccessRepository($store),
            $store
        );

        $created = $service->create(new CategoryWriteData(
            name: 'Popüler Yazılım',
            slug: 'populer-yazilim',
            description: null,
            parentId: null,
            icon: 'fa-fire',
            image: null,
            imageWasProvided: true,
            iconType: 'emoji',
            layoutType: 'large',
            orderPosition: 1,
            accessType: 'whitelist',
            active: true,
            roles: [],
            rolesWereProvided: true,
            isPopular: true,
            bannerImage: '/uploads/categories/naruto-banner.webp',
            bannerImageWasProvided: true
        ));

        self::assertTrue($created->is_popular);
        self::assertSame('/uploads/categories/naruto-banner.webp', $created->banner_image);

        $updated = $service->update((int)$created->id, new CategoryWriteData(
            name: 'Popüler Yazılım',
            slug: 'populer-yazilim',
            description: null,
            parentId: null,
            icon: 'fa-fire',
            image: null,
            imageWasProvided: true,
            iconType: 'emoji',
            layoutType: 'large',
            orderPosition: 1,
            accessType: 'whitelist',
            active: true,
            roles: [],
            rolesWereProvided: true,
            isPopular: false
        ));

        self::assertFalse($updated->is_popular);
        self::assertSame('/uploads/categories/naruto-banner.webp', $updated->banner_image);

        $service->bulk('set_popular', [(int)$created->id], []);
        $refreshed = $store->find(Category::class, (int)$created->id);
        self::assertTrue($refreshed->is_popular);

        $service->bulk('unset_popular', [(int)$created->id], []);
        $refreshed2 = $store->find(Category::class, (int)$created->id);
        self::assertFalse($refreshed2->is_popular);
    }

    private function category(int $id, ?int $parentId, int $position): Category
    {
        $category = new Category();
        $category->id = $id;
        $category->parent_id = $parentId;
        $category->order_position = $position;
        return $category;
    }

    private function writeData(string $name, ?string $slug, ?int $parentId, array $roles): CategoryWriteData
    {
        return new CategoryWriteData(
            name: $name,
            slug: $slug,
            description: null,
            parentId: $parentId,
            icon: 'fa-folder',
            image: null,
            imageWasProvided: true,
            iconType: 'emoji',
            layoutType: 'large',
            orderPosition: 0,
            accessType: 'whitelist',
            active: true,
            roles: $roles,
            rolesWereProvided: true
        );
    }

    private function store(): EntityStoreInterface
    {
        return new class () implements EntityStoreInterface, TransactionManagerInterface {
            public array $items = [];
            public int $transactions = 0;

            public function persist(object $entity): void
            {
                $id = $entity->id ?? null;
                if ($id === null) {
                    $id = count($this->items[$entity::class] ?? []) + 1;
                    $entity->id = $id;
                }
                $this->items[$entity::class][$id] = $entity;
            }

            public function remove(object $entity): void
            {
                unset($this->items[$entity::class][$entity->id]);
            }

            public function save(object $entity): void
            {
                $this->persist($entity);
            }

            public function delete(object $entity): void
            {
                $this->remove($entity);
            }

            public function flush(): void
            {
            }

            public function find(string $entityClass, mixed $id): ?object
            {
                return $this->items[$entityClass][(int)$id] ?? null;
            }

            public function findOneBy(string $entityClass, array $criteria = []): ?object
            {
                return $this->findBy($entityClass, $criteria)[0] ?? null;
            }

            public function findAll(string $entityClass, array $criteria = [], array $orderBy = []): array
            {
                return $this->findBy($entityClass, $criteria, $orderBy);
            }

            public function findBy(string $entityClass, array $criteria = [], array $orderBy = [], ?int $limit = null, ?int $offset = null): array
            {
                $items = array_values($this->items[$entityClass] ?? []);
                $items = array_values(array_filter($items, static function (object $item) use ($criteria): bool {
                    foreach ($criteria as $field => $expected) {
                        if (($item->{$field} ?? null) !== $expected) {
                            return false;
                        }
                    }
                    return true;
                }));
                return array_slice($items, $offset ?? 0, $limit);
            }

            public function chunk(string $entityClass, int $chunkSize, callable $callback, array $criteria = []): void
            {
                foreach (array_chunk($this->findBy($entityClass, $criteria), $chunkSize) as $chunk) {
                    $callback($chunk);
                }
            }

            public function count(string $entityClass, array $criteria = []): int
            {
                return count($this->findBy($entityClass, $criteria));
            }

            public function exists(string $entityClass, array $criteria = []): bool
            {
                return $this->count($entityClass, $criteria) > 0;
            }

            public function sum(string $entityClass, string $field, array $criteria = []): int|float
            {
                $sum = 0;
                foreach ($this->findBy($entityClass, $criteria) as $item) {
                    $sum += (float)($item->{$field} ?? 0);
                }
                return $sum;
            }

            public function updateWhere(string $entityClass, array $values, array $criteria = []): int
            {
                $items = $this->findBy($entityClass, $criteria);
                foreach ($items as $item) {
                    foreach ($values as $k => $v) {
                        $item->{$k} = $v;
                    }
                }
                return count($items);
            }

            public function deleteWhere(string $entityClass, array $criteria = []): int
            {
                $items = $this->findBy($entityClass, $criteria);
                foreach ($items as $item) {
                    $this->delete($item);
                }
                return count($items);
            }

            public function query(string $table, ?string $alias = null): \App\Application\Contracts\QueryBuilderInterface
            {
                return new class () implements \App\Application\Contracts\QueryBuilderInterface {
                    public function select(string ...$columns): \App\Application\Contracts\QueryBuilderInterface
                    {
                        return $this;
                    }
                    public function where(string|\Closure $column, mixed $operator = null, mixed $value = null): \App\Application\Contracts\QueryBuilderInterface
                    {
                        return $this;
                    }
                    public function whereIn(string $column, array $values, string $boolean = 'AND', bool $not = false): \App\Application\Contracts\QueryBuilderInterface
                    {
                        return $this;
                    }
                    public function get(): array
                    {
                        return [];
                    }
                    public function first(): ?array
                    {
                        return null;
                    }
                    public function count(string $columns = '*'): int
                    {
                        return 0;
                    }
                };
            }

            public function batchInsert(string $entityClass, array $entities): int
            {
                foreach ($entities as $e) {
                    if (is_object($e)) {
                        $this->persist($e);
                    }
                }
                return count($entities);
            }

            public function run(callable $operation): mixed
            {
                return $this->transactional($operation);
            }

            public function transactional(callable $operation): mixed
            {
                $this->transactions++;
                return $operation();
            }

            public function countGroupedBy(string $entityClass, string $groupByField, array $criteria = []): array
            {
                return [];
            }

            public function findLatestGroupedWithUser(string $entityClass, string $groupField, array $parentIds, string $userField = 'user_id'): array
            {
                return [];
            }

            public function pluck(string $entityClass, string $column, array $criteria = [], array $orderBy = [], ?int $limit = null): array
            {
                return [];
            }

            public function increment(string $entityClass, string $field, int|float $amount = 1, array $criteria = []): int
            {
                return 0;
            }

            public function decrement(string $entityClass, string $field, int|float $amount = 1, array $criteria = []): int
            {
                return 0;
            }

            public function syncPivot(string $table, string $foreignKey, int|string $foreignId, string $relatedKey, array $relatedIds): void
            {
            }

            public function getPivotColumn(string $table, string $foreignKey, int|string $foreignId, string $valueColumn): array
            {
                return [];
            }

            public function deletePivot(string $table, string $foreignKey, int|string $foreignId): int
            {
                return 0;
            }

            public function tableUpsert(string $table, array $data, array $uniqueKeys): void
            {
            }

            public function tableFindOne(string $table, array $criteria = []): ?array
            {
                return null;
            }

            public function tableFind(string $table, array $criteria = [], array $orderBy = [], ?int $limit = null, ?int $offset = null): array
            {
                return [];
            }

            public function tableDelete(string $table, array $criteria = []): int
            {
                return 0;
            }

            public function clear(): void
            {
                $this->items = [];
            }
        };
    }
}
