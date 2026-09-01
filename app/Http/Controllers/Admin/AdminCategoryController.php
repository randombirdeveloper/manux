<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Category;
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

        $categoryTree = [];
        $categoryMap = [];

        foreach ($allCategories as $cat) {
            $catId = $cat->id ?? 0;
            $categoryMap[$catId] = $cat;
        }

        foreach ($allCategories as $cat) {
            if ($cat->parent_id === null || $cat->parent_id === 0 || !isset($categoryMap[$cat->parent_id])) {
                $categoryTree[$cat->id] = [
                    'category' => $cat,
                    'children' => [],
                ];
            }
        }

        foreach ($allCategories as $cat) {
            if ($cat->parent_id !== null && $cat->parent_id > 0 && isset($categoryTree[$cat->parent_id])) {
                $categoryTree[$cat->parent_id]['children'][] = $cat;
            }
        }

        $html = $this->view->render('admin/categories/index', [
            'pageTitle' => $this->translator->trans('admin.modules.categories.title'),
            'activeRoute' => 'categories',
            'categories' => $allCategories,
            'categoryTree' => $categoryTree,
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
        $category->parent_id = !empty($body['parent_id']) ? (int)$body['parent_id'] : null;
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
        $category->is_active = array_key_exists('is_active', $body) ? !empty($body['is_active']) : true;

        $this->em->persist($category);
        $this->em->flush();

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

        $html = $this->view->render('admin/categories/edit', [
            'pageTitle' => $this->translator->trans('admin.modules.categories.edit_category'),
            'activeRoute' => 'categories',
            'category' => $category,
            'categories' => $allCategories,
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
        $category->parent_id = !empty($body['parent_id']) ? (int)$body['parent_id'] : null;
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
        $category->is_active = !empty($body['is_active']);

        $this->em->persist($category);
        $this->em->flush();

        $redirectUrl = route('admin.categories');
        return new Psr7Response(302, ['Location' => $redirectUrl]);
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

    public function delete(Psr7Request $request, int $id): Psr7Response
    {
        return $this->destroy($request, $id);
    }

    public function destroy(Psr7Request $request, int $id): Psr7Response
    {
        
        $category = $this->em->find(Category::class, $id);
        if ($category !== null) {
            $this->em->remove($category);
            $this->em->flush();
        }

        $redirectUrl = route('admin.categories');
        return new Psr7Response(302, ['Location' => $redirectUrl]);
    }
}
