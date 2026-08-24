<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;

class AdminRoleController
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
        $permissionGroups = [
            'admin_access' => [
                'title' => $this->translator->trans('admin.modules.roles.panel_access'),
                'permissions' => [
                    'admin.dashboard.view' => 'View Admin Dashboard',
                    'admin.logs.view' => 'View Audit Logs',
                ],
            ],
            'content' => [
                'title' => $this->translator->trans('admin.modules.roles.content_mgmt'),
                'permissions' => [
                    'category.create' => 'Create Category',
                    'category.delete' => 'Delete Category',
                    'topic.lock' => 'Lock Topic',
                    'topic.pin' => 'Pin Sticky Topic',
                ],
            ],
            'users' => [
                'title' => $this->translator->trans('admin.modules.roles.user_mgmt'),
                'permissions' => [
                    'user.ban' => 'Ban User Account',
                    'user.edit_role' => 'Change User Role',
                    'user.view_pm' => 'View Private Messages',
                ],
            ],
            'settings' => [
                'title' => $this->translator->trans('admin.modules.roles.settings_access'),
                'permissions' => [
                    'settings.edit' => 'Edit System Settings',
                    'theme.customize' => 'Customize Theme CSS',
                ],
            ],
        ];

        $html = $this->view->render('admin/roles', [
            'pageTitle' => $this->translator->trans('admin.modules.roles.title'),
            'activeRoute' => 'roles',
            'permissionGroups' => $permissionGroups,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
