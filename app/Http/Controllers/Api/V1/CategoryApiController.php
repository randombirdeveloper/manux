<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Database\EntityManager;
use App\Domain\Entities\Category;
use App\Http\Psr7Request;
use App\Http\Psr7Response;

class CategoryApiController extends ApiController
{
    private EntityManager $em;

    public function __construct(?EntityManager $em = null)
    {
        $this->em = $em ?? new EntityManager();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $categories = $this->em->findAll(Category::class);
        $items = array_map(fn(Category $c) => [
            'id' => $c->id,
            'name' => $c->name,
            'slug' => $c->slug,
            'description' => $c->description,
        ], $categories);

        return $this->jsonResponse($items);
    }
}
