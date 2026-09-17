<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\HTTP\Controllers;

use App\Http\Controllers\Admin\AbstractAdminController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Plugins\BlogPlugin\Application\Services\BlogCategoryService;
use App\Plugins\BlogPlugin\Application\Services\BlogTagService;

class AdminBlogTaxonomyAction extends AbstractAdminController
{
    public function __construct(
        private readonly BlogCategoryService $categoryService,
        private readonly BlogTagService $tagService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function categories(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $tree = $this->categoryService->getTree($tenantId);
        $allCategories = $this->categoryService->getAll($tenantId);

        return $this->render('plugin.blog::admin/categories/index', [
            'pageTitle' => $this->trans('blog.admin.categories'),
            'activeRoute' => 'admin.blog.categories',
            'tree' => $tree,
            'categories' => $allCategories,
        ]);
    }

    public function saveCategory(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = $request->getParsedBody();
        $id = isset($body['id']) && (int)$body['id'] > 0 ? (int)$body['id'] : null;

        $data = [
            'name' => (string)($body['name'] ?? ''),
            'slug' => (string)($body['slug'] ?? ''),
            'parent_id' => isset($body['parent_id']) && (int)$body['parent_id'] > 0 ? (int)$body['parent_id'] : null,
            'description' => (string)($body['description'] ?? ''),
            'color' => (string)($body['color'] ?? '#6366f1'),
            'display_order' => (int)($body['display_order'] ?? 0),
        ];

        if ($id === null) {
            $this->categoryService->createCategory($data, $tenantId);
        } else {
            $this->categoryService->updateCategory($id, $data, $tenantId);
        }

        return $this->redirect('admin.blog.categories');
    }

    public function deleteCategory(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = $request->getParsedBody();
        $id = (int)($body['id'] ?? 0);
        $reassignToId = isset($body['reassign_to_id']) && (int)$body['reassign_to_id'] > 0 ? (int)$body['reassign_to_id'] : null;

        $this->categoryService->deleteCategory($id, $reassignToId, $tenantId);

        return $this->redirect('admin.blog.categories');
    }

    public function tags(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $tags = $this->tagService->getAll($tenantId);

        return $this->render('plugin.blog::admin/tags/index', [
            'pageTitle' => $this->trans('blog.admin.tags'),
            'activeRoute' => 'admin.blog.tags',
            'tags' => $tags,
        ]);
    }

    public function saveTag(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = $request->getParsedBody();
        $id = isset($body['id']) && (int)$body['id'] > 0 ? (int)$body['id'] : null;

        $data = [
            'name' => (string)($body['name'] ?? ''),
            'slug' => (string)($body['slug'] ?? ''),
            'color' => (string)($body['color'] ?? '#64748b'),
            'style' => (string)($body['style'] ?? 'light'),
        ];

        if ($id === null) {
            $this->tagService->createTag($data, $tenantId);
        } else {
            $this->tagService->updateTag($id, $data, $tenantId);
        }

        return $this->redirect('admin.blog.tags');
    }

    public function deleteTag(Psr7Request $request): Psr7Response
    {
        $body = $request->getParsedBody();
        $id = (int)($body['id'] ?? 0);

        $this->tagService->deleteTag($id);

        return $this->redirect('admin.blog.tags');
    }
}
