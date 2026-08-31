<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\View\Components\ComponentRegistry;
use App\Application\Contracts\PageLayoutRepositoryInterface;
use App\View\PageBuilder\PageBuilderEngine;

class PageBuilderApiController extends ApiController
{
    private PageLayoutRepositoryInterface $layoutManager;
    private ComponentRegistry $registry;
    private PageBuilderEngine $engine;

    public function __construct(
        ?PageLayoutRepositoryInterface $layoutManager = null,
        ?ComponentRegistry $registry = null,
        ?PageBuilderEngine $engine = null
    ) {
        $this->layoutManager = $layoutManager ?? app(PageLayoutRepositoryInterface::class);
        $this->registry = $registry ?? ComponentRegistry::getInstance();
        $this->engine = $engine ?? app(PageBuilderEngine::class);
    }

    public function components(Psr7Request $request): Psr7Response
    {
        return $this->jsonResponse($this->registry->getCatalog());
    }

    public function layouts(Psr7Request $request): Psr7Response
    {
        return $this->jsonResponse($this->layoutManager->getAllLayouts($this->tenantId($request)));
    }

    public function showLayout(Psr7Request $request): Psr7Response
    {
        $slug = (string)$request->getAttribute('slug');
        $layout = $this->layoutManager->getLayoutBySlug($slug, $this->tenantId($request));

        if (!$layout) {
            throw new NotFoundException(__('messages.not_found'));
        }

        return $this->jsonResponse($layout);
    }

    public function saveLayout(Psr7Request $request): Psr7Response
    {
        $data = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];

        $name = trim($data['name'] ?? '');
        $slug = trim($data['slug'] ?? '');
        $layoutData = $data['layout_data'] ?? [];
        $route = trim($data['route_pattern'] ?? '');

        if (empty($name) || empty($slug)) {
            throw new ValidationException(['field' => [__('validation.required', ['field' => __('validation.fields.name_slug')])]]);
        }

        $id = $this->layoutManager->saveLayout($name, $slug, $layoutData, $route, $this->tenantId($request), $this->authenticatedUserId($request));

        return $this->jsonResponse([
            'id' => $id,
            'message' => __('builder.layout_saved'),
        ]);
    }

    public function deleteLayout(Psr7Request $request): Psr7Response
    {
        $slug = (string)$request->getAttribute('slug');
        $this->layoutManager->deleteLayout($slug, $this->tenantId($request));
        return $this->jsonResponse(['status' => 'deleted']);
    }

    public function preview(Psr7Request $request): Psr7Response
    {
        $data = json_decode((string)$request->getBody(), true) ?? [];
        $layoutData = $data['layout_data'] ?? [];
        $html = $this->engine->renderPage($layoutData);

        return $this->jsonResponse(['html' => $html]);
    }

    private function tenantId(Psr7Request $request): string
    {
        return (string)$request->getAttribute('tenant_id', 'default');
    }
}
