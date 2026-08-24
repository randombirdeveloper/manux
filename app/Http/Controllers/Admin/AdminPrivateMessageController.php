<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Security\SuperAdminGuard;
use App\View\Components\DataTableComponent;
use App\View\TemplateEngine;

class AdminPrivateMessageController
{
    private TemplateEngine $view;
    private Translator $translator;
    private DataTableComponent $dataTable;

    public function __construct(?TemplateEngine $view = null, ?Translator $translator = null, ?DataTableComponent $dataTable = null)
    {
        $this->view = $view ?? new TemplateEngine();
        $this->translator = $translator ?? new Translator();
        $this->dataTable = $dataTable ?? new DataTableComponent($this->translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $columns = [
            ['key' => 'sender', 'label' => $this->translator->trans('admin.modules.private_messages.sender')],
            ['key' => 'receiver', 'label' => $this->translator->trans('admin.modules.private_messages.receiver')],
            ['key' => 'content', 'label' => $this->translator->trans('admin.modules.private_messages.content')],
            ['key' => 'sent_at', 'label' => $this->translator->trans('admin.modules.private_messages.sent_at')],
        ];

        $messages = [
            ['sender' => 'alice', 'receiver' => 'bob', 'content' => 'Hello, can you check the forum rules?', 'sent_at' => '2026-08-24 14:30'],
            ['sender' => 'charlie', 'receiver' => 'david', 'content' => 'Thanks for the moderation update!', 'sent_at' => '2026-08-24 15:10'],
        ];

        $actions = [
            ['label' => 'Inspect', 'type' => 'secondary', 'url' => '#'],
        ];

        $tableHtml = $this->dataTable->render($columns, $messages, $actions);

        $html = $this->view->render('admin/private-messages', [
            'pageTitle' => $this->translator->trans('admin.modules.private_messages.title'),
            'activeRoute' => 'private_messages',
            'tableHtml' => $tableHtml,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
