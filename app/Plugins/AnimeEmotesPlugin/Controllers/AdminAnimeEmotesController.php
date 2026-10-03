<?php

declare(strict_types=1);

namespace App\Plugins\AnimeEmotesPlugin\Controllers;

use App\Http\Response;
use App\Plugins\AnimeEmotesPlugin\Domain\AnimeEmote;
use App\Plugins\AnimeEmotesPlugin\Domain\AnimeEmoteCategory;
use App\Plugins\AnimeEmotesPlugin\Domain\AnimeEmoteRepositoryInterface;
use App\Plugins\AnimeEmotesPlugin\Services\EmoteCatalogService;
use App\Plugins\AnimeEmotesPlugin\Services\EmoteUploader;
use App\View\TemplateEngine;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class AdminAnimeEmotesController
{
    private AnimeEmoteRepositoryInterface $repository;
    private EmoteCatalogService $catalogService;
    private EmoteUploader $uploader;
    private TemplateEngine $view;

    public function __construct(
        ?AnimeEmoteRepositoryInterface $repository = null,
        ?EmoteCatalogService $catalogService = null,
        ?EmoteUploader $uploader = null,
        ?TemplateEngine $view = null
    ) {
        $this->repository = $repository ?? app(AnimeEmoteRepositoryInterface::class);
        $this->catalogService = $catalogService ?? app(EmoteCatalogService::class);
        $this->uploader = $uploader ?? app(EmoteUploader::class);
        $this->view = $view ?? app(TemplateEngine::class);
    }

    public function index(ServerRequestInterface $request): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $emotes = $this->repository->findAll($tenantId, 200, 0);
        $categories = $this->repository->findAllCategories($tenantId);
        $totalEmotes = $this->repository->countAll($tenantId);

        $html = $this->view->render('plugin.anime_emotes::admin/index', [
            'emotes' => $emotes,
            'categories' => $categories,
            'totalEmotes' => $totalEmotes,
            'pageTitle' => (string)__('anime_emotes.admin_title'),
            'activeRoute' => 'anime_emotes',
        ], 'layouts/admin');

        return Response::html($html);
    }

    public function create(ServerRequestInterface $request): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $categories = $this->repository->findAllCategories($tenantId);

        $html = $this->view->render('plugin.anime_emotes::admin/form', [
            'emote' => null,
            'categories' => $categories,
            'pageTitle' => (string)__('anime_emotes.create_title'),
            'activeRoute' => 'anime_emotes',
        ], 'layouts/admin');

        return Response::html($html);
    }

    public function store(ServerRequestInterface $request): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $files = $request->getUploadedFiles();

        $code = trim((string)($body['code'] ?? ''));
        if (!str_starts_with($code, ':')) {
            $code = ':' . $code;
        }
        if (!str_ends_with($code, ':')) {
            $code = $code . ':';
        }

        $name = trim((string)($body['name'] ?? ''));
        $type = (string)($body['type'] ?? 'emoji');
        $categoryId = !empty($body['category_id']) ? (int)$body['category_id'] : null;
        $orderNum = (int)($body['order_num'] ?? 0);
        $url = trim((string)($body['url'] ?? ''));
        $thumbnailUrl = null;
        $width = (int)($body['width'] ?? ($type === 'gif' ? 120 : 32));
        $height = (int)($body['height'] ?? ($type === 'gif' ? 120 : 32));
        $isAnimated = !empty($body['is_animated']) || $type === 'gif';

        if (isset($_FILES['file']) && !empty($_FILES['file']['tmp_name'])) {
            try {
                $uploadResult = $this->uploader->upload($_FILES['file'], $tenantId);
                $url = $uploadResult['url'];
                $thumbnailUrl = $uploadResult['thumbnail_url'];
                $isAnimated = $uploadResult['is_animated'];
                $width = $uploadResult['width'];
                $height = $uploadResult['height'];
            } catch (\Throwable $e) {
                return Response::redirect(route('admin.anime_emotes.create') . '?error=' . urlencode($e->getMessage()));
            }
        }

        if ($code === '' || $name === '' || $url === '') {
            return Response::redirect(route('admin.anime_emotes.create') . '?error=missing_fields');
        }

        $emote = new AnimeEmote(
            tenantId: $tenantId,
            categoryId: $categoryId,
            code: $code,
            name: $name,
            type: $type,
            url: $url,
            thumbnailUrl: $thumbnailUrl,
            width: $width,
            height: $height,
            isAnimated: $isAnimated,
            isActive: true,
            orderNum: $orderNum
        );

        $this->repository->save($emote);
        $this->catalogService->invalidateCache($tenantId);

        return Response::redirect(route('admin.anime_emotes.index') . '?success=created');
    }

    public function edit(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $id = (int)($vars['id'] ?? 0);
        $emote = $this->repository->findById($id, $tenantId);

        if (!$emote) {
            return Response::redirect(route('admin.anime_emotes.index'));
        }

        $categories = $this->repository->findAllCategories($tenantId);

        $html = $this->view->render('plugin.anime_emotes::admin/form', [
            'emote' => $emote,
            'categories' => $categories,
            'pageTitle' => (string)__('anime_emotes.edit_title'),
            'activeRoute' => 'anime_emotes',
        ], 'layouts/admin');

        return Response::html($html);
    }

    public function update(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $id = (int)($vars['id'] ?? 0);
        $emote = $this->repository->findById($id, $tenantId);

        if (!$emote) {
            return Response::redirect(route('admin.anime_emotes.index'));
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $code = trim((string)($body['code'] ?? ''));
        if (!str_starts_with($code, ':')) {
            $code = ':' . $code;
        }
        if (!str_ends_with($code, ':')) {
            $code = $code . ':';
        }

        $emote->code = $code;
        $emote->name = trim((string)($body['name'] ?? ''));
        $emote->type = (string)($body['type'] ?? 'emoji');
        $emote->categoryId = !empty($body['category_id']) ? (int)$body['category_id'] : null;
        $emote->orderNum = (int)($body['order_num'] ?? 0);
        $emote->isActive = !empty($body['is_active']);

        if (!empty($body['url'])) {
            $emote->url = trim((string)$body['url']);
        }

        if (isset($_FILES['file']) && !empty($_FILES['file']['tmp_name'])) {
            try {
                $uploadResult = $this->uploader->upload($_FILES['file'], $tenantId);
                $emote->url = $uploadResult['url'];
                $emote->thumbnailUrl = $uploadResult['thumbnail_url'];
                $emote->isAnimated = $uploadResult['is_animated'];
                $emote->width = $uploadResult['width'];
                $emote->height = $uploadResult['height'];
            } catch (\Throwable $e) {
                return Response::redirect(route('admin.anime_emotes.edit', ['id' => $id]) . '?error=' . urlencode($e->getMessage()));
            }
        }

        $this->repository->save($emote);
        $this->catalogService->invalidateCache($tenantId);

        return Response::redirect(route('admin.anime_emotes.index') . '?success=updated');
    }

    public function destroy(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $id = (int)($vars['id'] ?? 0);

        $this->repository->delete($id, $tenantId);
        $this->catalogService->invalidateCache($tenantId);

        if ($request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
            return Response::json(['success' => true]);
        }

        return Response::redirect(route('admin.anime_emotes.index') . '?success=deleted');
    }

    public function categories(ServerRequestInterface $request): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $categories = $this->repository->findAllCategories($tenantId);

        $html = $this->view->render('plugin.anime_emotes::admin/categories', [
            'categories' => $categories,
            'pageTitle' => (string)__('anime_emotes.categories_title'),
            'activeRoute' => 'anime_emotes',
        ], 'layouts/admin');

        return Response::html($html);
    }

    public function storeCategory(ServerRequestInterface $request): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];

        $name = trim((string)($body['name'] ?? ''));
        $slug = trim((string)($body['slug'] ?? ''));
        if ($slug === '') {
            $slug = strtolower(preg_replace('/[^a-zA-Z0-9_\-]+/', '-', $name) ?? 'category');
        }

        $category = new AnimeEmoteCategory(
            tenantId: $tenantId,
            name: $name,
            slug: $slug,
            icon: !empty($body['icon']) ? trim((string)$body['icon']) : null,
            orderNum: (int)($body['order_num'] ?? 0),
            isActive: !empty($body['is_active'])
        );

        $this->repository->saveCategory($category);
        $this->catalogService->invalidateCache($tenantId);

        return Response::redirect(route('admin.anime_emotes.categories') . '?success=category_saved');
    }

    public function destroyCategory(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $id = (int)($vars['id'] ?? 0);

        $this->repository->deleteCategory($id, $tenantId);
        $this->catalogService->invalidateCache($tenantId);

        if ($request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
            return Response::json(['success' => true]);
        }

        return Response::redirect(route('admin.anime_emotes.categories') . '?success=category_deleted');
    }

    public function reorder(ServerRequestInterface $request): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $order = (array)($body['order'] ?? []);

        foreach ($order as $orderNum => $id) {
            $this->repository->updateOrder((int)$id, (int)$orderNum, $tenantId);
        }

        $this->catalogService->invalidateCache($tenantId);

        return Response::json(['success' => true]);
    }
}
