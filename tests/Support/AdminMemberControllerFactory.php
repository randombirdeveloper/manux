<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Admin\Members\MemberCommandService;
use App\Application\Admin\Members\MemberQueryService;
use App\Application\Contracts\EntityStoreInterface;
use App\Http\Controllers\Admin\AdminMemberController;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\View\TemplateEngine;

final class AdminMemberControllerFactory
{
    public static function create(EntityStoreInterface $entities): AdminMemberController
    {
        $translator = new Translator();
        return new AdminMemberController(
            new MemberCommandService($entities),
            new MemberQueryService($entities),
            new AdminResponder(new TemplateEngine(), $translator),
            $translator
        );
    }
}
