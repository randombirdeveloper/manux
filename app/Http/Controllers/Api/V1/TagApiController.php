<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Tag;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class TagApiController extends ApiController
{
    private EntityStoreInterface $em;
    private Translator $translator;

    public function __construct(?EntityStoreInterface $em = null, ?Translator $translator = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->translator = $translator ?? app(Translator::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $tags = $this->em->findAll(Tag::class);
        return $this->jsonResponse(['data' => array_map(fn($t) => [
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
        $this->em->save($tag);

        return $this->jsonResponse(['data' => [
            'id' => $tag->id,
            'name' => $tag->name,
            'slug' => $tag->slug,
            'color' => $tag->color,
            'icon' => $tag->icon,
        ]], 201);
    }
}

