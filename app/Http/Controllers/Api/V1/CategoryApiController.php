<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Api\resources\CategoryResource;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Domain\Entities\Category;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class CategoryApiController extends ApiController
{
    private CategoryRepositoryInterface $categories;
    private Translator $translator;
    private PrincipalAuthorizationInterface $authorization;

    public function __construct(
        ?CategoryRepositoryInterface $categories = null,
        ?Translator $translator = null,
        ?PrincipalAuthorizationInterface $authorization = null
    ) {
        $this->categories = $categories ?? app(CategoryRepositoryInterface::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->authorization = $authorization ?? app(PrincipalAuthorizationInterface::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $tenantId = $request->getQueryParams()['tenant_id'] ?? ($_SESSION['tenant_id'] ?? null);
        if ($tenantId !== null && $tenantId !== '' && $tenantId !== 'all') {
            $categories = $this->categories->findBy(['tenant_id' => $tenantId]);
            if (empty($categories) && is_numeric($tenantId)) {
                $categories = $this->categories->findBy(['tenant_id' => (int)$tenantId]);
            }
            if (empty($categories)) {
                $all = $this->categories->findAll();
                $filtered = array_filter($all, static function ($cat) use ($tenantId) {
                    $cTenant = (string)($cat->tenant_id ?? '');
                    return $cTenant === '' || $cTenant === (string)$tenantId || ($tenantId === 'default' && ($cTenant === '1' || $cTenant === 'default'));
                });
                $categories = !empty($filtered) ? array_values($filtered) : $all;
            }
        } else {
            $categories = $this->categories->findAll();
        }
        return $this->jsonResponse(CategoryResource::collection($categories));
    }

    public function show(Psr7Request $request, int $id): Psr7Response
    {
        $category = $this->categories->find($id);
        if (!$category instanceof Category) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }
        return $this->jsonResponse(['data' => CategoryResource::toArray($category)]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        if (!$this->isGranted($request, 'category.create')) {
            return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
        }

        $body = json_decode((string)$request->getBody(), true);
        if (!is_array($body)) {
            $parsed = $request->getParsedBody();
            $body = is_array($parsed) ? $parsed : [];
        }
        $name = trim((string)($body['name'] ?? ''));
        $description = trim((string)($body['description'] ?? ''));

        if (!$name) {
            return $this->jsonError($this->translator->trans('validation.required', ['field' => __('validation.fields.name')]), 422);
        }

        $category = new Category();
        $category->name = $name;
        $category->slug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
        $category->description = $description;
        $category->image = $this->optionalString($body, 'image');
        $category->banner_image = $this->optionalString($body, 'banner_image');
        $this->categories->save($category);

        return $this->jsonResponse(['data' => CategoryResource::toArray($category)], 201);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        if (!$this->isGranted($request, 'category.edit')) {
            return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
        }

        $category = $this->categories->find($id);
        if (!$category instanceof Category) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        $body = json_decode((string)$request->getBody(), true);
        if (!is_array($body)) {
            $parsed = $request->getParsedBody();
            $body = is_array($parsed) ? $parsed : [];
        }
        if (isset($body['name'])) {
            $category->name = trim((string)$body['name']);
            $category->slug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $category->name), '-'));
        }
        if (isset($body['description'])) {
            $category->description = trim((string)$body['description']);
        }
        if (array_key_exists('image', $body)) {
            $category->image = $this->optionalString($body, 'image');
        }
        if (array_key_exists('banner_image', $body)) {
            $category->banner_image = $this->optionalString($body, 'banner_image');
        }
        if (array_key_exists('parent_id', $body)) {
            $parentId = $body['parent_id'];
            $category->parent_id = ($parentId !== null && (int)$parentId > 0 && (int)$parentId !== $id) ? (int)$parentId : null;
        }
        if (isset($body['order_position'])) {
            $category->order_position = (int)$body['order_position'];
        }
        $this->categories->save($category);

        return $this->jsonResponse(['data' => CategoryResource::toArray($category)]);
    }

    public function delete(Psr7Request $request, int $id): Psr7Response
    {
        if (!$this->isGranted($request, 'category.delete')) {
            return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
        }

        $category = $this->categories->find($id);
        if (!$category) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        $this->categories->delete($category);
        return $this->jsonResponse(['message' => $this->translator->trans('messages.deleted_successfully')]);
    }

    private function isGranted(Psr7Request $request, string $permission): bool
    {
        $userId = $this->authenticatedUserId($request);
        $grantedPermission = (string)$request->getAttribute('granted_permission', '');
        return $grantedPermission === $permission && $this->authorization->allows($userId, $permission);
    }

    private function optionalString(array $body, string $field): ?string
    {
        $value = trim((string)($body[$field] ?? ''));
        return $value !== '' ? $value : null;
    }
}
