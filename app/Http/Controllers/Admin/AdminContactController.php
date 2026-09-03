<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Contact\ContactService;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;

class AdminContactController extends AbstractAdminController
{
    public function __construct(
        private readonly ContactService $contactService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $contactData = $this->contactService->getContactData();

        return $this->render('admin/contact/index', [
            'pageTitle' => $this->trans('admin.modules.contact.title'),
            'activeRoute' => 'contact',
            'contact' => $contactData,
        ]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);

        $this->contactService->saveContactData($body);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.contact'));
    }
}
