<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Ui\UiShowcaseService;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;

class AdminUiShowcaseController extends AbstractAdminController
{
    public function __construct(
        private readonly UiShowcaseService $showcaseService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function showcase(Psr7Request $request): Psr7Response
    {
        $demoForm = $this->showcaseService->buildDemoForm();
        $demoTable = $this->showcaseService->buildDemoTable();

        return $this->render('admin/ui-showcase/index', [
            'pageTitle' => $this->trans('admin.nav.ui_showcase'),
            'activeRoute' => 'ui_showcase',
            'demoForm' => $demoForm,
            'demoTable' => $demoTable,
        ]);
    }
}
