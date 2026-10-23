<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Api\resources\CategoryResource;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Core\Container;
use App\Cqrs\CommandBus;
use App\Cqrs\Commands\Category\CreateCategoryCommand;
use App\Cqrs\Commands\Category\CreateCategoryHandler;
use App\Cqrs\Commands\Category\DeleteCategoryCommand;
use App\Cqrs\Commands\Category\DeleteCategoryHandler;
use App\Cqrs\Commands\Category\UpdateCategoryCommand;
use App\Cqrs\Commands\Category\UpdateCategoryHandler;
use App\Domain\Entities\Category;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Shared\Application\Bus\CommandBusInterface;

class CategoryApiController extends ApiController
{
    private CategoryRepositoryInterface $categories;
    private Translator $translator;
    private PrincipalAuthorizationInterface $authorization;
    private CommandBusInterface $commands;

    public function __construct(
        ?CategoryRepositoryInterface $categories = null,
        ?Translator $translator = null,
        ?PrincipalAuthorizationInterface $authorization = null,
        ?CommandBusInterface $commands = null
    ) {
        $container = Container::getInstance();
        $this->categories = $categories ?? $container->get(CategoryRepositoryInterface::class);
        $this->translator = $translator ?? $container->get(Translator::class);
        $this->authorization = $authorization ?? $container->get(PrincipalAuthorizationInterface::class);
        $this->commands = $commands ?? ($categories === null && $container->has(CommandBusInterface::class)
            ? $container->get(CommandBusInterface::class)
            : $this->createScopedCommandBus($container));
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $tenantId = $request->getQueryParams()['tenant_id'] ?? ($_SESSION['tenant_id'] ?? null);
        if ($tenantId !== null && $tenantId !== '' && $tenantId !== 'all') {
            $categories = [];
            try {
                $categories = $this->categories->findBy(['tenant_id' => $tenantId]);
                if (empty($categories) && is_numeric($tenantId)) {
                    $categories = $this->categories->findBy(['tenant_id' => (int)$tenantId]);
                }
            } catch (\Throwable) {
                $categories = [];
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

        $category = $this->commands->dispatch(new CreateCategoryCommand(
            name: $name,
            description: $description,
            image: $this->optionalString($body, 'image'),
            bannerImage: $this->optionalString($body, 'banner_image'),
            enforceUniqueSlug: false
        ));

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

        $name = isset($body['name']) ? trim((string)$body['name']) : (string)$category->name;
        $description = isset($body['description']) ? trim((string)$body['description']) : $category->description;
        $hasImage = array_key_exists('image', $body);
        $hasBanner = array_key_exists('banner_image', $body);
        $parentId = $category->parent_id;
        if (array_key_exists('parent_id', $body)) {
            $rawParent = $body['parent_id'];
            $parentId = ($rawParent !== null && (int)$rawParent > 0 && (int)$rawParent !== $id) ? (int)$rawParent : null;
        }
        $orderPos = isset($body['order_position']) ? (int)$body['order_position'] : null;

        $updated = $this->commands->dispatch(new UpdateCategoryCommand(
            id: $id,
            name: $name,
            description: $description,
            parentId: $parentId,
            sortOrder: (int)($category->sort_order ?? 0),
            color: (string)($category->color ?? '#3b82f6'),
            icon: (string)($category->icon ?? 'folder'),
            image: $hasImage ? $this->optionalString($body, 'image') : $category->image,
            bannerImage: $hasBanner ? $this->optionalString($body, 'banner_image') : $category->banner_image,
            orderPosition: $orderPos,
            hasImagePatch: $hasImage,
            hasBannerImagePatch: $hasBanner
        ));

        return $this->jsonResponse(['data' => CategoryResource::toArray($updated)]);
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

        $this->commands->dispatch(new DeleteCategoryCommand($id));
        return $this->jsonResponse(['message' => $this->translator->trans('messages.deleted_successfully')]);
    }

    private function createScopedCommandBus(Container $container): CommandBusInterface
    {
        $bus = new CommandBus($container);
        $bus->register(CreateCategoryCommand::class, new CreateCategoryHandler($this->categories));
        $bus->register(UpdateCategoryCommand::class, new UpdateCategoryHandler($this->categories));
        $bus->register(DeleteCategoryCommand::class, new DeleteCategoryHandler($this->categories));
        return $bus;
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
