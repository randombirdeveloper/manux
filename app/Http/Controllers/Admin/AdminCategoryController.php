<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Category;
use App\Domain\Entities\CategoryRoleAccess;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;

class AdminCategoryController
{
    private EntityStoreInterface $em;
    private TemplateEngine $view;
    private Translator $translator;

    public function __construct(?EntityStoreInterface $em = null, ?TemplateEngine $view = null, ?Translator $translator = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $allCategories = $this->em->findAll(Category::class);

        
        usort($allCategories, static function (Category $a, Category $b) {
            return $a->order_position <=> $b->order_position;
        });

        
        $treeList = $this->buildTreeList($allCategories);

        
        $roleAccessMap = $this->getCategoryRoleAccessMap();

        $html = $this->view->render('admin/categories/index', [
            'pageTitle' => $this->translator->trans('admin.modules.categories.title'),
            'activeRoute' => 'categories',
            'categories' => $allCategories,
            'treeList' => $treeList,
            'roleAccessMap' => $roleAccessMap,
            'successMessage' => null,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        $allCategories = $this->em->findAll(Category::class);

        $html = $this->view->render('admin/categories/add', [
            'pageTitle' => $this->translator->trans('admin.modules.categories.new_category'),
            'activeRoute' => 'categories',
            'categories' => $allCategories,
            'selectedRoles' => [],
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];

        $category = new Category();
        $category->name = (string)($body['name'] ?? $this->translator->trans('admin.modules.categories.new_category'));
        $slugSource = !empty($body['slug']) ? (string)$body['slug'] : $category->name;
        $tr = ['İ'=>'i', 'I'=>'i', 'ı'=>'i', 'Ğ'=>'g', 'ğ'=>'g', 'Ü'=>'u', 'ü'=>'u', 'Ş'=>'s', 'ş'=>'s', 'Ö'=>'o', 'ö'=>'o', 'Ç'=>'c', 'ç'=>'c'];
        $slugCleaned = strtr($slugSource, $tr);
        $category->slug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $slugCleaned), '-'));
        $category->description = !empty($body['description']) ? (string)$body['description'] : null;
        $parentIdRaw = isset($body['parent_id']) ? (int)$body['parent_id'] : 0;
        $category->parent_id = $parentIdRaw > 0 ? $parentIdRaw : null;
        $category->icon = !empty($body['icon']) ? (string)$body['icon'] : 'fa-folder';

        $uploadedPath = $this->handleImageUpload();
        if ($uploadedPath !== null) {
            $category->image = $uploadedPath;
        } else {
            $imgVal = trim((string)($body['image'] ?? $body['image_url'] ?? ''));
            $category->image = $imgVal !== '' ? $imgVal : null;
        }

        $category->icon_type = !empty($body['icon_type']) ? (string)$body['icon_type'] : 'emoji';
        $category->layout_type = !empty($body['layout_type']) ? (string)$body['layout_type'] : 'large';
        $category->order_position = isset($body['order_position']) ? (int)$body['order_position'] : 0;
        $category->access_type = in_array(($body['access_type'] ?? ''), ['whitelist', 'blacklist'], true) ? (string)$body['access_type'] : 'whitelist';
        $category->is_active = array_key_exists('is_active', $body) ? !empty($body['is_active']) : true;

        $this->em->persist($category);
        $this->em->flush();

        if ($category->id !== null) {
            $allowedRoles = (array)($body['allowed_roles'] ?? []);
            $this->syncCategoryRoles((int)$category->id, $allowedRoles);

            $seoService = new \App\Plugins\ThreadSeoPlugin\Services\CategorySeoService();
            $seoService->saveSeoForCategory((int)$category->id, $body);
        }

        $redirectUrl = route('admin.categories');
        return new Psr7Response(302, ['Location' => $redirectUrl]);
    }

    public function edit(Psr7Request $request, int $id): Psr7Response
    {
        $category = $this->em->find(Category::class, $id);
        if (!$category instanceof Category) {
            return new Psr7Response(302, ['Location' => route('admin.categories')]);
        }

        $allCategories = $this->em->findAll(Category::class);
        $selectedRoles = $this->getRolesForCategory($id);

        $html = $this->view->render('admin/categories/edit', [
            'pageTitle' => $this->translator->trans('admin.modules.categories.edit_category'),
            'activeRoute' => 'categories',
            'category' => $category,
            'categories' => $allCategories,
            'selectedRoles' => $selectedRoles,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        $category = $this->em->find(Category::class, $id);
        if (!$category instanceof Category) {
            return new Psr7Response(302, ['Location' => route('admin.categories')]);
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];

        if (!empty($body['name'])) {
            $category->name = (string)$body['name'];
        }
        if (!empty($body['slug'])) {
            $category->slug = (string)$body['slug'];
        }
        $category->description = !empty($body['description']) ? (string)$body['description'] : null;
        $parentIdRaw = isset($body['parent_id']) ? (int)$body['parent_id'] : 0;
        $category->parent_id = ($parentIdRaw > 0 && $parentIdRaw !== (int)$category->id) ? $parentIdRaw : null;
        if (isset($body['icon'])) {
            $category->icon = (string)$body['icon'];
        }

        $uploadedPath = $this->handleImageUpload();
        if ($uploadedPath !== null) {
            $category->image = $uploadedPath;
        } elseif (array_key_exists('image', $body) || array_key_exists('image_url', $body)) {
            $imgVal = trim((string)($body['image'] ?? $body['image_url'] ?? ''));
            $category->image = $imgVal !== '' ? $imgVal : null;
        }

        if (!empty($body['icon_type'])) {
            $category->icon_type = (string)$body['icon_type'];
        }
        if (!empty($body['layout_type'])) {
            $category->layout_type = (string)$body['layout_type'];
        }
        if (isset($body['order_position'])) {
            $category->order_position = (int)$body['order_position'];
        }
        if (!empty($body['access_type']) && in_array($body['access_type'], ['whitelist', 'blacklist'], true)) {
            $category->access_type = (string)$body['access_type'];
        }
        $category->is_active = !empty($body['is_active']);

        $this->em->persist($category);
        $this->em->flush();

        if (array_key_exists('allowed_roles', $body)) {
            $this->syncCategoryRoles($id, (array)$body['allowed_roles']);
        }

        $seoService = new \App\Plugins\ThreadSeoPlugin\Services\CategorySeoService();
        $seoService->saveSeoForCategory($id, $body);

        $redirectUrl = route('admin.categories');
        return new Psr7Response(302, ['Location' => $redirectUrl]);
    }

    public function moveUp(Psr7Request $request, int $id): Psr7Response
    {
        $this->swapOrder($id, 'up');
        return new Psr7Response(302, ['Location' => route('admin.categories')]);
    }

    public function moveDown(Psr7Request $request, int $id): Psr7Response
    {
        $this->swapOrder($id, 'down');
        return new Psr7Response(302, ['Location' => route('admin.categories')]);
    }

    public function reorderAjax(Psr7Request $request): Psr7Response
    {
        $parsedBody = $request->getParsedBody();
        if (!is_array($parsedBody) || (empty($parsedBody['order']) && empty($parsedBody['category_id']))) {
            $raw = (string)$request->getBody();
            if ($raw === '') {
                $raw = (string)file_get_contents('php://input');
            }
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $parsedBody = $decoded;
            }
        }

        if (isset($parsedBody['category_id'])) {
            $catId = (int)$parsedBody['category_id'];
            $cat = $this->em->find(Category::class, $catId);
            if ($cat instanceof Category) {
                $pId = isset($parsedBody['parent_id']) ? (int)$parsedBody['parent_id'] : 0;
                if ($pId !== $catId) {
                    $cat->parent_id = $pId > 0 ? $pId : null;
                    $this->em->persist($cat);
                    $this->em->flush();
                }
                return new Psr7Response(200, ['Content-Type' => 'application/json'], (string)json_encode([
                    'success' => true,
                    'message' => 'Üst kategori eşleştirmesi başarıyla güncellendi.',
                ]));
            }
        }

        $orderIds = $parsedBody['order'] ?? [];
        $parentMap = $parsedBody['parents'] ?? []; 

        if (!is_array($orderIds) || empty($orderIds)) {
            return new Psr7Response(400, ['Content-Type' => 'application/json'], (string)json_encode([
                'success' => false,
                'error' => 'Invalid order data',
            ]));
        }

        $pos = 1;
        foreach ($orderIds as $rawId) {
            $catId = (int)$rawId;
            $cat = $this->em->find(Category::class, $catId);
            if ($cat instanceof Category) {
                $cat->order_position = $pos++;
                if (isset($parentMap[$catId])) {
                    $newParent = (int)$parentMap[$catId];
                    if ($newParent !== $catId) {
                        $cat->parent_id = $newParent > 0 ? $newParent : null;
                    }
                }
                $this->em->persist($cat);
            }
        }
        $this->em->flush();

        return new Psr7Response(200, ['Content-Type' => 'application/json'], (string)json_encode([
            'success' => true,
            'message' => 'Kategori sıralaması güncellendi.',
        ]));
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $action = (string)($body['bulk_action'] ?? '');
        $ids = array_map('intval', (array)($body['selected_ids'] ?? $body['ids'] ?? []));

        if (!empty($ids) && !empty($action)) {
            foreach ($ids as $id) {
                $cat = $this->em->find(Category::class, $id);
                if (!$cat instanceof Category) {
                    continue;
                }

                switch ($action) {
                    case 'activate':
                        $cat->is_active = true;
                        $this->em->persist($cat);
                        break;

                    case 'deactivate':
                        $cat->is_active = false;
                        $this->em->persist($cat);
                        break;

                    case 'delete':
                        $deleteMode = (string)($body['delete_mode'] ?? 'reassign');
                        if ($deleteMode === 'cascade') {
                            $this->cascadeDeleteCategory($id);
                        } else {
                            $children = $this->em->findBy(Category::class, ['parent_id' => $id]);
                            foreach ($children as $child) {
                                $child->parent_id = $cat->parent_id;
                                $this->em->persist($child);
                            }
                            $this->em->remove($cat);
                        }
                        break;

                    case 'set_parent':
                        $targetParentId = isset($body['target_parent_id']) ? (int)$body['target_parent_id'] : 0;
                        if ($targetParentId !== $id) {
                            $cat->parent_id = $targetParentId > 0 ? $targetParentId : null;
                            $this->em->persist($cat);
                        }
                        break;

                    case 'set_roles':
                        $roles = (array)($body['target_roles'] ?? []);
                        $accessType = (string)($body['target_access_type'] ?? 'whitelist');
                        if (in_array($accessType, ['whitelist', 'blacklist'], true)) {
                            $cat->access_type = $accessType;
                            $this->em->persist($cat);
                        }
                        $this->syncCategoryRoles($id, $roles);
                        break;
                }
            }
            $this->em->flush();
        }

        return new Psr7Response(302, ['Location' => route('admin.categories')]);
    }

    public function delete(Psr7Request $request, int $id): Psr7Response
    {
        return $this->destroy($request, $id);
    }

    public function destroy(Psr7Request $request, int $id): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $deleteMode = (string)($body['delete_mode'] ?? $_GET['delete_mode'] ?? 'reassign');

        $category = $this->em->find(Category::class, $id);
        if ($category !== null) {
            if ($deleteMode === 'cascade') {
                $this->cascadeDeleteCategory($id);
            } else {
                $children = $this->em->findBy(Category::class, ['parent_id' => $id]);
                foreach ($children as $child) {
                    $child->parent_id = $category->parent_id;
                    $this->em->persist($child);
                }
                $this->em->remove($category);
            }
            $this->em->flush();
        }

        $redirectUrl = route('admin.categories');
        return new Psr7Response(302, ['Location' => $redirectUrl]);
    }

    private function cascadeDeleteCategory(int $id): void
    {
        $category = $this->em->find(Category::class, $id);
        if (!$category instanceof Category) {
            return;
        }

        $children = $this->em->findBy(Category::class, ['parent_id' => $id]);
        foreach ($children as $child) {
            $this->cascadeDeleteCategory((int)$child->id);
        }

        $this->em->remove($category);
    }

    private function swapOrder(int $id, string $direction): void
    {
        $cat = $this->em->find(Category::class, $id);
        if (!$cat instanceof Category) {
            return;
        }

        $all = $this->em->findAll(Category::class);
        $targetParent = $cat->parent_id;

        $siblings = array_filter($all, static function (Category $c) use ($targetParent) {
            if ($targetParent === null || $targetParent === 0) {
                return empty($c->parent_id);
            }
            return (int)$c->parent_id === (int)$targetParent;
        });

        usort($siblings, static function (Category $a, Category $b) {
            return $a->order_position <=> $b->order_position;
        });
        $siblings = array_values($siblings);

        $index = -1;
        foreach ($siblings as $i => $s) {
            if ($s->id === $id) {
                $index = $i;
                break;
            }
        }

        if ($index === -1) {
            return;
        }

        $targetIndex = $direction === 'up' ? $index - 1 : $index + 1;
        if (isset($siblings[$targetIndex])) {
            $other = $siblings[$targetIndex];
            $temp = $cat->order_position;
            $cat->order_position = $other->order_position;
            $other->order_position = $temp;

            
            if ($cat->order_position === $other->order_position) {
                if ($direction === 'up') {
                    $cat->order_position = max(1, $cat->order_position - 1);
                } else {
                    $other->order_position = $cat->order_position + 1;
                }
            }

            $this->em->persist($cat);
            $this->em->persist($other);
            $this->em->flush();
        }
    }

    private function buildTreeList(array $categories): array
    {
        $childrenMap = [];
        $byParent = [];

        foreach ($categories as $cat) {
            $pId = $cat->parent_id ?? 0;
            $byParent[$pId][] = $cat;
        }

        $result = [];
        $traverse = function ($parentId, $depth) use (&$traverse, &$byParent, &$result) {
            if (empty($byParent[$parentId])) {
                return;
            }

            foreach ($byParent[$parentId] as $cat) {
                $cat->depth = $depth;
                $result[] = $cat;
                $traverse($cat->id, $depth + 1);
            }
        };

        $traverse(0, 0);

        
        $visited = array_flip(array_map(static fn($c) => $c->id, $result));
        foreach ($categories as $cat) {
            if (!isset($visited[$cat->id])) {
                $cat->depth = 0;
                $result[] = $cat;
            }
        }

        return $result;
    }

    private function getCategoryRoleAccessMap(): array
    {
        $all = $this->em->findAll(CategoryRoleAccess::class);
        $map = [];
        foreach ($all as $access) {
            $map[$access->category_id][] = $access->role;
        }
        return $map;
    }

    private function getRolesForCategory(int $categoryId): array
    {
        $accesses = $this->em->findBy(CategoryRoleAccess::class, ['category_id' => $categoryId]);
        return array_map(static fn($a) => $a->role, $accesses);
    }

    private function syncCategoryRoles(int $categoryId, array $roles): void
    {
        $existing = $this->em->findBy(CategoryRoleAccess::class, ['category_id' => $categoryId]);
        foreach ($existing as $old) {
            $this->em->remove($old);
        }

        foreach (array_unique($roles) as $roleName) {
            $roleName = trim((string)$roleName);
            if ($roleName !== '') {
                $access = new CategoryRoleAccess();
                $access->category_id = $categoryId;
                $access->role = $roleName;
                $this->em->persist($access);
            }
        }
        $this->em->flush();
    }

    private function handleImageUpload(): ?string
    {
        $file = $_FILES['image_file'] ?? null;
        if (is_array($file) && !empty($file['tmp_name']) && $file['error'] === UPLOAD_ERR_OK && is_uploaded_file($file['tmp_name'])) {
            $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
            if (in_array($ext, $allowed, true)) {
                $rootDir = defined('ROOT_DIR') ? ROOT_DIR : dirname(__DIR__, 3);
                $uploadDir = $rootDir . '/public/uploads/categories';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0755, true);
                }
                $filename = 'cat_' . time() . '_' . substr(md5(uniqid()), 0, 8) . '.' . $ext;
                $targetPath = $uploadDir . '/' . $filename;
                if (@move_uploaded_file($file['tmp_name'], $targetPath)) {
                    return '/uploads/categories/' . $filename;
                }
            }
        }
        return null;
    }
}
