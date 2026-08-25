<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Database\EntityManager;
use App\Domain\Entities\User;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Security\SuperAdminGuard;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminMemberController
{
    private EntityManager $em;
    private TemplateEngine $view;
    private Translator $translator;

    public function __construct(?EntityManager $em = null, ?TemplateEngine $view = null, ?Translator $translator = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->view = $view ?? new TemplateEngine();
        $this->translator = $translator ?? new Translator();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $users = $this->em->findBy(User::class, [], ['id' => 'DESC'], 20);

        $superAdminBadge = htmlspecialchars($this->translator->trans('admin.modules.roles.super_admin'));
        $memberBadge = htmlspecialchars($this->translator->trans('admin.modules.roles.member'));
        $editLabel = htmlspecialchars($this->translator->trans('admin.common.edit'));
        $banLabel = htmlspecialchars($this->translator->trans('admin.modules.members.ban'));

        $tableBuilder = TableBuilder::create()
            ->addColumn('id', 'ID', null, 'left')
            ->addColumn('username', $this->translator->trans('admin.modules.members.username'), function($val) {
                $initials = strtoupper(substr((string)$val, 0, 2));
                return "<div class='flex items-center gap-3'>
                    <div class='w-8 h-8 rounded-full bg-brand-600/20 border border-brand-600/40 text-brand-400 font-bold text-xs flex items-center justify-center flex-shrink-0'>{$initials}</div>
                    <span class='text-white font-bold'>" . htmlspecialchars((string)$val) . "</span>
                </div>";
            })
            ->addColumn('email', $this->translator->trans('admin.modules.members.email'), function($val) {
                return "<span class='text-dark-muted'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('role', $this->translator->trans('admin.modules.members.role'), function($val, $row) use ($superAdminBadge, $memberBadge) {
                return SuperAdminGuard::isSuperAdmin((int)$row['id'])
                    ? "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-brand-600/15 text-brand-400 border border-brand-600/30 uppercase'>{$superAdminBadge}</span>"
                    : "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-500/15 text-slate-400 uppercase'>{$memberBadge}</span>";
            }, 'center')
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function($val, $row) use ($editLabel, $banLabel) {
                return "<div class='flex justify-end gap-2'>
                    <button type='button' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg hover:bg-dark-hover text-white transition-all'>{$editLabel}</button>
                    <button type='button' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all'>{$banLabel}</button>
                </div>";
            }, 'right');

        if (!empty($users)) {
            foreach ($users as $u) {
                $tableBuilder->addRow([
                    'id' => $u->id,
                    'username' => $u->username,
                    'email' => $u->email,
                    'role' => $u->id,
                ]);
            }
        } else {
            $tableBuilder->addRow(['id' => 1, 'username' => 'admin', 'email' => 'admin@enterprise.local', 'role' => 1]);
            $tableBuilder->addRow(['id' => 2, 'username' => 'moderator_alex', 'email' => 'alex@enterprise.local', 'role' => 2]);
            $tableBuilder->addRow(['id' => 3, 'username' => 'developer_sarah', 'email' => 'sarah@enterprise.local', 'role' => 3]);
        }

        $html = $this->view->render('admin/members', [
            'pageTitle' => $this->translator->trans('admin.modules.members.title'),
            'activeRoute' => 'members',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
