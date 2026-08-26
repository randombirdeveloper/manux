<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Database\EntityManager;
use App\Domain\Entities\Category;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;

class AdminCategoryController
{
    private EntityManager $em;
    private TemplateEngine $view;
    private Translator $translator;

    public function __construct(?EntityManager $em = null, ?TemplateEngine $view = null, ?Translator $translator = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->view = $view ?? new TemplateEngine();
        $this->translator = $translator ?? new Translator();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $allCategories = $this->em->findAll(Category::class);

        // Build hierarchical parent-child category tree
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

    public function store(Psr7Request $request): Psr7Response
    {
        $body = $request->getParsedBody() ?? [];

        $category = new Category();
        $category->name = (string)($body['name'] ?? $this->translator->trans('admin.modules.categories.new_category'));
        $category->slug = (string)($body['slug'] ?? strtolower(str_replace(' ', '-', $category->name)));
        $category->description = !empty($body['description']) ? (string)$body['description'] : null;
        $category->parent_id = !empty($body['parent_id']) ? (int)$body['parent_id'] : null;
        $category->icon = !empty($body['icon']) ? (string)$body['icon'] : 'fa-folder';
        $category->icon_type = !empty($body['icon_type']) ? (string)$body['icon_type'] : 'emoji';
        $category->layout_type = !empty($body['layout_type']) ? (string)$body['layout_type'] : 'large';
        $category->order_position = isset($body['order_position']) ? (int)$body['order_position'] : 0;

        $this->em->persist($category);
        $this->em->flush();

        return $this->index($request);
    }

    public function destroy(Psr7Request $request, int $id): Psr7Response
    {
        $category = $this->em->find(Category::class, $id);
        if ($category !== null) {
            $this->em->remove($category);
            $this->em->flush();
        }

        return $this->index($request);
    }
}
