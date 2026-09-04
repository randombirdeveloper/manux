<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Admin\Members\MemberCommandService;
use App\Application\Admin\Members\MemberQueryService;
use App\Application\Contracts\EntityStoreInterface;
use App\Http\Controllers\Admin\AdminMemberController;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Infrastructure\Persistence\EntityManagerRoleRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use App\View\TemplateEngine;

final class AdminMemberControllerFactory
{
    public static function create(EntityStoreInterface $entities): AdminMemberController
    {
        $translator = new Translator();
        $users = new EntityManagerUserRepository($entities);
        $roles = new EntityManagerRoleRepository($entities);

        return new AdminMemberController(
            new MemberCommandService($users),
            new MemberQueryService($users, $roles),
            new AdminResponder(new TemplateEngine(), $translator),
            $translator
        );
    }
}
