<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Api\resources\CategoryResource;
use App\Database\EntityManager;
use App\Domain\Entities\Category;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class CategoryApiController extends ApiController
{
    private EntityManager $em;
    private Translator $translator;

    public function __construct(?EntityManager $em = null, ?Translator $translator = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->translator = $translator ?? new Translator();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $categories = $this->em->findAll(Category::class);
        return $this->jsonResponse(['data' => CategoryResource::collection($categories)]);
    }

    public function show(Psr7Request $request, int $id): Psr7Response
    {
        /** @var Category|null $category */
        $category = $this->em->find(Category::class, $id);
        if (!$category) {
            return $this->jsonError($this->translator->trans('error.not_found'), 404);
        }
        return $this->jsonResponse(['data' => CategoryResource::toArray($category)]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $name = trim($body['name'] ?? '');
        $description = trim($body['description'] ?? '');

        if (!$name) {
            return $this->jsonError($this->translator->trans('validation.required', ['field' => 'name']), 422);
        }

        $category = new Category();
        $category->name = $name;
        $category->slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
        $category->description = $description;
        $this->em->save($category);

        return $this->jsonResponse(['data' => CategoryResource::toArray($category)], 201);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        /** @var Category|null $category */
        $category = $this->em->find(Category::class, $id);
        if (!$category) {
            return $this->jsonError($this->translator->trans('error.not_found'), 404);
        }

        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        if (isset($body['name'])) {
            $category->name = trim($body['name']);
            $category->slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $category->name), '-'));
        }
        if (isset($body['description'])) {
            $category->description = trim($body['description']);
        }
        $this->em->save($category);

        return $this->jsonResponse(['data' => CategoryResource::toArray($category)]);
    }

    public function delete(Psr7Request $request, int $id): Psr7Response
    {
        /** @var Category|null $category */
        $category = $this->em->find(Category::class, $id);
        if (!$category) {
            return $this->jsonError($this->translator->trans('error.not_found'), 404);
        }

        $this->em->delete($category);
        return $this->jsonResponse(['message' => $this->translator->trans('messages.deleted_successfully')]);
    }
}
