<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Admin\Categories\CategoryCommandService;
use App\Application\Contracts\EntityStoreInterface;
use App\Cqrs\Queries\Admin\CategoryQueryService;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Infrastructure\Persistence\EntityManagerCategoryRepository;
use App\Infrastructure\Services\LocalCategoryImageUploader;
use App\Infrastructure\Services\NullCategorySeoWriter;
use App\Modules\Forum\Infrastructure\Persistence\DatabaseCategoryAccessRepository;
use App\Table\CategoryTableFactory;
use App\View\TemplateEngine;

final class AdminCategoryControllerFactory
{
    public static function create(EntityStoreInterface $entities): AdminCategoryController
    {
        $translator = new Translator();
        $categories = new EntityManagerCategoryRepository($entities);
        $access = new DatabaseCategoryAccessRepository($entities);

        return new AdminCategoryController(
            new CategoryCommandService($categories, $access),
            new CategoryQueryService($categories, $access),
            new LocalCategoryImageUploader(),
            new NullCategorySeoWriter(),
            new CategoryTableFactory($translator),
            new AdminResponder(new TemplateEngine(), $translator),
            $translator
        );
    }
}
