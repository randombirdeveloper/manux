<?php

declare(strict_types=1);

namespace App\Api\resources;

use App\Domain\Entities\Category;

class CategoryResource
{
    public static function toArray(Category $category): array
    {
        return [
            'type' => 'categories',
            'id' => (string)$category->id,
            'attributes' => [
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description,
                'created_at' => $category->created_at ?? '',
            ],
        ];
    }

    public static function collection(array $categories): array
    {
        return array_map([self::class, 'toArray'], $categories);
    }
}

