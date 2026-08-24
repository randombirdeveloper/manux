<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;

class AdminContactController
{
    private TemplateEngine $view;
    private Translator $translator;

    public function __construct(?TemplateEngine $view = null, ?Translator $translator = null)
    {
        $this->view = $view ?? new TemplateEngine();
        $this->translator = $translator ?? new Translator();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $contactData = [
            'email' => 'support@forum-enterprise.local',
            'phone' => '+90 (212) 555-0199',
            'address' => 'Teknopark Istanbul, Block B No:402, Istanbul / Turkey',
            'hours' => 'Mon-Fri: 09:00 - 18:00 (GMT+3)',
        ];

        $html = $this->view->render('admin/contact', [
            'pageTitle' => $this->translator->trans('admin.modules.contact.title'),
            'activeRoute' => 'contact',
            'contact' => $contactData,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
