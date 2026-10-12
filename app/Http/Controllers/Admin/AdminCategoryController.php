<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Categories\CategoryCommandService;
use App\Application\Admin\Categories\CategoryImageUploaderInterface;
use App\Application\Admin\Categories\CategorySeoWriterInterface;
use App\Application\Admin\Categories\CategoryWriteData;
use App\Cqrs\Queries\Admin\CategoryQueryService;
use App\Domain\Entities\Category;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\CategoryTableFactory;
use Psr\Http\Message\UploadedFileInterface;

class AdminCategoryController extends AbstractAdminController
{
    public function __construct(
        private readonly CategoryCommandService $commands,
        private readonly CategoryQueryService $queryService,
        private readonly CategoryImageUploaderInterface $imageUploader,
        private readonly CategorySeoWriterInterface $seoWriter,
        private readonly CategoryTableFactory $tableFactory,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $allCategories = $this->queryService->getCategoriesSortedByOrder();
        $treeList = $this->queryService->getCategoryTreeList();
        $roleAccessMap = $this->queryService->getCategoryRoleAccessMap();
        $tableHtml = $this->tableFactory->createTable($allCategories, $treeList, $roleAccessMap)->render();

        return $this->render('admin/categories/index', [
            'pageTitle' => $this->trans('admin.modules.categories.title'),
            'activeRoute' => 'categories',
            'categories' => $allCategories,
            'treeList' => $treeList,
            'roleAccessMap' => $roleAccessMap,
            'tableHtml' => $tableHtml,
            'successMessage' => null,
        ]);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        $allCategories = $this->queryService->getCategoriesSortedByOrder();

        return $this->render('admin/categories/add', [
            'pageTitle' => $this->trans('admin.modules.categories.new_category'),
            'activeRoute' => 'categories',
            'categories' => $allCategories,
            'selectedRoles' => [],
        ]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $uploadedPath = $this->handleImageUpload($request, 'image_file');
        $uploadedBannerPath = $this->handleImageUpload($request, 'banner_file');
        $category = $this->commands->create($this->toWriteData($body, $uploadedPath, $uploadedBannerPath, true));

        if ($category->id !== null) {
            $this->seoWriter->saveSeoForCategory($category->id, $body);
        }

        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.categories'));
    }

    public function edit(Psr7Request $request, int $id): Psr7Response
    {
        $category = $this->queryService->getCategoryById($id);
        if (!$category instanceof Category) {
            return $this->redirect(route('admin.categories'));
        }

        $allCategories = $this->queryService->getCategoriesSortedByOrder();
        $roleAccessMap = $this->queryService->getCategoryRoleAccessMap();
        $selectedRoles = $roleAccessMap[$id] ?? [];

        return $this->render('admin/categories/edit', [
            'pageTitle' => $this->trans('admin.modules.categories.edit_category'),
            'activeRoute' => 'categories',
            'category' => $category,
            'categories' => $allCategories,
            'selectedRoles' => $selectedRoles,
        ]);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $uploadedPath = $this->handleImageUpload($request, 'image_file');
        $uploadedBannerPath = $this->handleImageUpload($request, 'banner_file');
        $category = $this->commands->update($id, $this->toWriteData($body, $uploadedPath, $uploadedBannerPath, false));
        if (!$category instanceof Category) {
            return $this->redirect(route('admin.categories'));
        }
        $this->seoWriter->saveSeoForCategory($id, $body);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.categories'));
    }

    public function moveUp(Psr7Request $request, int $id): Psr7Response
    {
        $this->commands->move($id, 'up');
        return $this->redirect(route('admin.categories'));
    }

    public function moveDown(Psr7Request $request, int $id): Psr7Response
    {
        $this->commands->move($id, 'down');
        return $this->redirect(route('admin.categories'));
    }

    public function reorderAjax(Psr7Request $request): Psr7Response
    {
        $parsedBody = $this->getRequestBody($request);

        if (isset($parsedBody['category_id'])) {
            $catId = (int)$parsedBody['category_id'];
            $pId = isset($parsedBody['parent_id']) ? (int)$parsedBody['parent_id'] : 0;
            if ($this->commands->updateParent($catId, $pId > 0 ? $pId : null)) {
                return $this->json([
                    'success' => true,
                    'message' => $this->trans('admin.modules.categories.parent_updated'),
                ]);
            }
        }

        $orderIds = isset($parsedBody['order']) && is_array($parsedBody['order']) ? $parsedBody['order'] : [];
        $parentMap = isset($parsedBody['parents']) && is_array($parsedBody['parents']) ? $parsedBody['parents'] : [];

        if (!$this->commands->reorder($orderIds, $parentMap)) {
            return $this->errorJson('admin.modules.categories.invalid_order_data', 400);
        }

        return $this->json([
            'success' => true,
            'message' => $this->trans('admin.modules.categories.order_updated'),
        ]);
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $action = (string)($body['bulk_action'] ?? '');
        $ids = array_map('intval', (array)($body['selected_ids'] ?? $body['ids'] ?? []));

        if ($ids !== [] && $action !== '') {
            $this->commands->bulk($action, $ids, $body);
        }

        return $this->redirect(route('admin.categories'));
    }

    public function delete(Psr7Request $request, int $id): Psr7Response
    {
        return $this->destroy($request, $id);
    }

    public function destroy(Psr7Request $request, int $id): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $query = $request->getQueryParams();
        $deleteMode = (string)($body['delete_mode'] ?? $query['delete_mode'] ?? 'reassign');
        $this->commands->delete($id, $deleteMode);

        return $this->redirect(route('admin.categories'));
    }

    private function toWriteData(array $body, ?string $uploadedPath, ?string $uploadedBannerPath, bool $creating): CategoryWriteData
    {
        $parentId = isset($body['parent_id']) ? (int)$body['parent_id'] : 0;
        $imageWasProvided = $creating || $uploadedPath !== null || array_key_exists('image', $body) || array_key_exists('image_url', $body);
        $imageValue = trim((string)($body['image'] ?? $body['image_url'] ?? ''));
        $bannerImageWasProvided = $creating || $uploadedBannerPath !== null || array_key_exists('banner_image', $body) || array_key_exists('banner_image_url', $body);
        $bannerImageValue = trim((string)($body['banner_image'] ?? $body['banner_image_url'] ?? ''));
        $accessType = isset($body['access_type']) && in_array($body['access_type'], ['whitelist', 'blacklist'], true)
            ? (string)$body['access_type']
            : null;

        $rawName = $body['name'] ?? null;
        if (is_array($rawName)) {
            $service = new \App\Plugins\MultiLanguageContentPlugin\Services\MultiLanguageContentService();
            $nameValue = $service->encodeTranslations($rawName);
            if ($nameValue === '') {
                $nameValue = $creating ? $this->trans('admin.modules.categories.new_category') : '';
            }
        } else {
            $nameValue = (string)($rawName ?? ($creating ? $this->trans('admin.modules.categories.new_category') : ''));
        }

        $rawDesc = $body['description'] ?? null;
        if (is_array($rawDesc)) {
            $service = new \App\Plugins\MultiLanguageContentPlugin\Services\MultiLanguageContentService();
            $descValue = $service->encodeTranslations($rawDesc);
            $descValue = $descValue !== '' ? $descValue : null;
        } else {
            $descValue = !empty($rawDesc) ? (string)$rawDesc : null;
        }

        $slugValue = !empty($body['slug']) ? (string)$body['slug'] : null;

        return new CategoryWriteData(
            name: $nameValue,
            slug: $slugValue,
            description: $descValue,
            parentId: $parentId > 0 ? $parentId : null,
            icon: !empty($body['icon']) ? (string)$body['icon'] : ($creating ? 'fa-folder' : null),
            image: $uploadedPath ?? ($imageValue !== '' ? $imageValue : null),
            imageWasProvided: $imageWasProvided,
            iconType: !empty($body['icon_type']) ? (string)$body['icon_type'] : ($creating ? 'emoji' : null),
            layoutType: !empty($body['layout_type']) ? (string)$body['layout_type'] : ($creating ? 'large' : null),
            orderPosition: isset($body['order_position']) ? (int)$body['order_position'] : ($creating ? 0 : null),
            accessType: $accessType ?? ($creating ? 'whitelist' : null),
            active: $creating && !array_key_exists('is_active', $body) ? true : !empty($body['is_active']),
            roles: (array)($body['allowed_roles'] ?? []),
            rolesWereProvided: $creating || array_key_exists('allowed_roles', $body),
            isPopular: !empty($body['is_popular']),
            bannerImage: $uploadedBannerPath ?? ($bannerImageValue !== '' ? $bannerImageValue : null),
            bannerImageWasProvided: $bannerImageWasProvided,
            showOnHomepage: !empty($body['show_on_homepage']),
            homepageOrder: isset($body['homepage_order']) ? (int)$body['homepage_order'] : 0,
            homepageVariant: !empty($body['homepage_variant']) && in_array($body['homepage_variant'], ['standard', 'anime'], true) ? (string)$body['homepage_variant'] : 'standard',
            homepageLabel: !empty($body['homepage_label']) ? trim((string)$body['homepage_label']) : null,
            sectionKey: !empty($body['section_key']) ? trim((string)$body['section_key']) : null,
            allowedContentTypes: !empty($body['allowed_content_types']) ? (is_array($body['allowed_content_types']) ? implode(',', $body['allowed_content_types']) : trim((string)$body['allowed_content_types'])) : null
        );
    }

    private function handleImageUpload(Psr7Request $request, string $field): ?string
    {
        $uploadedFiles = $request->getUploadedFiles();
        $file = $uploadedFiles[$field] ?? null;
        return $file instanceof UploadedFileInterface ? $this->imageUploader->upload($file) : null;
    }
}
