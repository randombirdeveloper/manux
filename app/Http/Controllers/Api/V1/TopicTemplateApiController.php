<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Entities\TopicTemplate;
use App\Domain\Repositories\TopicTemplateRepositoryInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;

final class TopicTemplateApiController extends ApiController
{
    private TopicTemplateRepositoryInterface $repository;

    public function __construct(?TopicTemplateRepositoryInterface $repository = null)
    {
        $this->repository = $repository ?? app(TopicTemplateRepositoryInterface::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $params = $request->getQueryParams();
        $categoryId = isset($params['category_id']) && is_numeric($params['category_id']) ? (int)$params['category_id'] : 0;
        $tenantAttr = $request->getAttribute('tenant_id', 1);
        $tenantId = is_numeric($tenantAttr) ? (int)$tenantAttr : 1;

        if ($categoryId <= 0) {
            return $this->jsonResponse([
                'success' => false,
                'error' => 'invalid_category',
                'message' => 'Valid category_id is required',
            ], 422);
        }

        $defaultOnly = !empty($params['default_only']);
        if ($defaultOnly) {
            $template = $this->repository->findDefaultByCategory($categoryId, $tenantId);
            if (!$template instanceof TopicTemplate) {
                return $this->jsonResponse([]);
            }
            return $this->jsonResponse([
                'id' => $template->id,
                'category_id' => $template->category_id,
                'title' => $template->title,
                'name' => $template->title,
                'type' => $template->type,
                'template_content' => $template->template_content,
                'is_default' => (bool)$template->is_default,
            ]);
        }

        $templates = $this->repository->findActiveByCategory($categoryId, $tenantId);
        $data = array_map(static fn (TopicTemplate $t): array => [
            'id' => $t->id,
            'category_id' => $t->category_id,
            'title' => $t->title,
            'name' => $t->title,
            'type' => $t->type,
            'template_content' => $t->template_content,
            'is_default' => (bool)$t->is_default,
        ], $templates);

        return $this->jsonResponse($data);
    }
}
