<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Api\resources\CategoryResource;
use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Category;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class CategoryApiController extends ApiController
{
    private EntityStoreInterface $em;
    private Translator $translator;
    private PrincipalAuthorizationInterface $authorization;

    public function __construct(?EntityStoreInterface $em = null, ?Translator $translator = null, ?PrincipalAuthorizationInterface $authorization = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->authorization = $authorization ?? app(PrincipalAuthorizationInterface::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        try {
            $categories = $this->em->findAll(Category::class);
        } catch (\Throwable) {
            $categories = [];
        }
        return $this->jsonResponse(['data' => CategoryResource::collection($categories)]);
    }

    public function show(Psr7Request $request, int $id): Psr7Response
    {
        try {
            $category = $this->em->find(Category::class, $id);
        } catch (\Throwable) {
            $category = null;
        }
        if (!$category instanceof Category) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }
        return $this->jsonResponse(['data' => CategoryResource::toArray($category)]);
    }

    private function isGranted(Psr7Request $request, string $permission): bool
    {
        $userId = $this->authenticatedUserId($request);
        $grantedPermission = (string)$request->getAttribute('granted_permission', '');
        return $grantedPermission === $permission && $this->authorization->allows($userId, $permission);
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
        $this->em->save($category);

        return $this->jsonResponse(['data' => CategoryResource::toArray($category)], 201);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        if (!$this->isGranted($request, 'category.edit')) {
            return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
        }

        $category = $this->em->find(Category::class, $id);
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
        $this->em->save($category);

        return $this->jsonResponse(['data' => CategoryResource::toArray($category)]);
    }

    public function delete(Psr7Request $request, int $id): Psr7Response
    {
        if (!$this->isGranted($request, 'category.delete')) {
            return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
        }

        $category = $this->em->find(Category::class, $id);
        if (!$category) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        $this->em->delete($category);
        return $this->jsonResponse(['message' => $this->translator->trans('messages.deleted_successfully')]);
    }
}
