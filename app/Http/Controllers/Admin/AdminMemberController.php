<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Database\EntityManager;
use App\Domain\Entities\User;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Security\SuperAdminGuard;
use App\View\Components\DataTableComponent;
use App\View\TemplateEngine;

class AdminMemberController
{
    private EntityManager $em;
    private TemplateEngine $view;
    private Translator $translator;
    private DataTableComponent $dataTable;

    public function __construct(?EntityManager $em = null, ?TemplateEngine $view = null, ?Translator $translator = null, ?DataTableComponent $dataTable = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->view = $view ?? new TemplateEngine();
        $this->translator = $translator ?? new Translator();
        $this->dataTable = $dataTable ?? new DataTableComponent($this->translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $users = $this->em->findBy(User::class, [], ['id' => 'DESC'], 20);

        $columns = [
            ['key' => 'id', 'label' => 'ID'],
            ['key' => 'username', 'label' => $this->translator->trans('admin.modules.members.username')],
            ['key' => 'email', 'label' => $this->translator->trans('admin.modules.members.email')],
            [
                'key' => 'id',
                'label' => $this->translator->trans('admin.modules.members.role'),
                'formatter' => function ($val) {
                    return SuperAdminGuard::isSuperAdmin($val)
                        ? "<span class=\"badge badge-primary\">Super Admin</span>"
                        : "<span class=\"badge badge-secondary\">Member</span>";
                }
            ],
        ];

        $actions = [
            ['label' => $this->translator->trans('admin.common.edit'), 'type' => 'secondary', 'url' => '#'],
            ['label' => $this->translator->trans('admin.modules.members.ban'), 'type' => 'danger', 'url' => '#'],
        ];

        $tableHtml = $this->dataTable->render($columns, $users, $actions);

        $html = $this->view->render('admin/members', [
            'pageTitle' => $this->translator->trans('admin.modules.members.title'),
            'activeRoute' => 'members',
            'tableHtml' => $tableHtml,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
