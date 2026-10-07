<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Domain\Entities\Tag;
use App\Domain\Enums\SystemCapability;
use App\Exceptions\ForbiddenException;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Forum\Domain\Repository\TagRepositoryInterface;

class TagApiController extends ApiController
{
    private TagRepositoryInterface $tags;
    private Translator $translator;
    private ?PrincipalAuthorizationInterface $authorization;

    public function __construct(
        ?TagRepositoryInterface $tags = null,
        ?Translator $translator = null,
        ?PrincipalAuthorizationInterface $authorization = null
    ) {
        $this->tags = $tags ?? app(TagRepositoryInterface::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->authorization = $authorization ?? (function_exists('app') && app()->has(PrincipalAuthorizationInterface::class) ? app(PrincipalAuthorizationInterface::class) : null);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $tags = $this->tags->findAll();
        return $this->jsonResponse(['data' => array_map(fn ($t) => [
            'id' => $t->id,
            'name' => $t->name,
            'slug' => $t->slug,
            'color' => $t->color,
            'icon' => $t->icon,
            'thread_count' => $t->thread_count,
        ], $tags)]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $userId = $this->currentUserId($request);
        $tenantDbId = (int)($request->getAttribute('tenant_database_id') ?? 1);

        if ($userId > 0 && $this->authorization !== null) {
            $allowed = $this->authorization->hasCapability($userId, SystemCapability::ROOT, $tenantDbId)
                || $this->authorization->allows($userId, SystemCapability::TAGS_CREATE, $tenantDbId)
                || $this->authorization->allows($userId, SystemCapability::CATEGORY_CREATE, $tenantDbId)
                || $this->authorization->allows($userId, SystemCapability::THREAD_MANAGE, $tenantDbId)
                || $this->authorization->allows($userId, SystemCapability::MANAGE_SETTINGS, $tenantDbId);

            if (!$allowed) {
                throw new ForbiddenException(__('errors.forbidden'));
            }
        }

        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $name = trim($body['name'] ?? '');
        $color = $body['color'] ?? '#3b82f6';
        $icon = $body['icon'] ?? 'tag';

        if (!$name) {
            return $this->jsonError($this->translator->trans('validation.required', ['field' => __('validation.fields.name')]), 422);
        }

        $tag = new Tag();
        $tag->name = $name;
        $tag->slug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
        $tag->color = $color;
        $tag->icon = $icon;
        $this->tags->save($tag);

        return $this->jsonResponse(['data' => [
            'id' => $tag->id,
            'name' => $tag->name,
            'slug' => $tag->slug,
            'color' => $tag->color,
            'icon' => $tag->icon,
        ]], 201);
    }
}
