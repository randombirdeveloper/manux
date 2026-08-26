<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Database\EntityManager;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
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
        $users = $this->em->findBy(User::class, [], ['id' => 'DESC'], 50);

        $rolesMap = [];
        try {
            $dbRoles = $this->em->findAll(Role::class);
            foreach ($dbRoles as $r) {
                $rolesMap[$r->id] = $r;
            }
        } catch (\Throwable) {
        }

        $editLabel = htmlspecialchars($this->translator->trans('admin.common.edit'));
        $banLabel = htmlspecialchars($this->translator->trans('admin.modules.members.ban'));

        $queryParams = $request->getQueryParams();
        $perPage = (int)($queryParams['per_page'] ?? 10);
        $page = (int)($queryParams['page'] ?? 1);

        $tableBuilder = TableBuilder::create()
            ->addColumn('id', $this->translator->trans('admin.common.id'), null, 'left')
            ->addColumn('username', $this->translator->trans('admin.modules.members.username'), function($val) {
                $initials = mb_strtoupper(mb_substr((string)$val, 0, 2, 'UTF-8'), 'UTF-8');
                return "<div class='flex items-center gap-3'>
                    <div class='w-8 h-8 rounded-full bg-brand-600/20 border border-brand-600/40 text-brand-400 font-bold text-xs flex items-center justify-center flex-shrink-0'>{$initials}</div>
                    <span class='text-white font-bold'>" . htmlspecialchars((string)$val) . "</span>
                </div>";
            })
            ->addColumn('email', $this->translator->trans('admin.modules.members.email'), function($val) {
                return "<span class='text-dark-muted'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('role', $this->translator->trans('admin.modules.members.role'), function($val) use ($rolesMap) {
                $roleId = (int)$val;
                $role = $rolesMap[$roleId] ?? null;
                $name = $role?->name ?? 'Member';
                if ($role !== null && !empty($role->slug)) {
                    $transKey = 'admin.modules.roles.' . $role->slug;
                    if ($this->translator->has($transKey)) {
                        $name = $this->translator->trans($transKey);
                    }
                }
                $badgeInfo = $role?->getBadgeData() ?? ['text' => $name, 'css' => 'bg-slate-500/15 text-slate-400 border-slate-500/30'];
                $badgeText = htmlspecialchars((string)($badgeInfo['text'] ?? $name));
                $badgeCss = htmlspecialchars((string)($badgeInfo['css'] ?? 'bg-slate-500/15 text-slate-400 border-slate-500/30'));
                return "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold uppercase border {$badgeCss}'>{$badgeText}</span>";
            }, 'center')
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function() use ($editLabel, $banLabel) {
                return "<div class='flex justify-end gap-2'>
                    <button type='button' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg hover:bg-dark-hover text-white transition-all'>{$editLabel}</button>
                    <button type='button' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all'>{$banLabel}</button>
                </div>";
            }, 'right')
            ->enableBulkActions(route('admin.members'), [
                'activate' => ['label' => $this->translator->trans('admin.common.activate'), 'confirm' => false],
                'deactivate' => ['label' => $this->translator->trans('admin.common.deactivate'), 'confirm' => false],
                'ban' => ['label' => $this->translator->trans('admin.modules.members.ban'), 'confirm' => true],
                'unban' => ['label' => $this->translator->trans('admin.common.unban'), 'confirm' => false],
                'delete' => ['label' => $this->translator->trans('admin.common.delete'), 'confirm' => true],
            ])
            ->enablePagination($perPage, $page);

        if (!empty($users)) {
            foreach ($users as $u) {
                $tableBuilder->addRow([
                    'id' => $u->id,
                    'username' => $u->username,
                    'email' => $u->email,
                    'role' => $u->role_id ?? 5,
                ]);
            }
        }

        $html = $this->view->render('admin/members/index', [
            'pageTitle' => $this->translator->trans('admin.modules.members.title'),
            'activeRoute' => 'members',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function ban(Psr7Request $request): Psr7Response
    {
        $body = $request->getParsedBody() ?? [];
        $id = (int)($body['id'] ?? $request->getQueryParams()['id'] ?? 0);
        $user = $this->em->find(User::class, $id);
        if ($user !== null && !empty($user->id)) {
            $user->role_id = 6;
            $user->updated_at = date('Y-m-d H:i:s');
            $this->em->save($user);
        }
        return new Psr7Response(302, ['Location' => route('admin.members')]);
    }

    public function unban(Psr7Request $request): Psr7Response
    {
        $body = $request->getParsedBody() ?? [];
        $id = (int)($body['id'] ?? $request->getQueryParams()['id'] ?? 0);
        $user = $this->em->find(User::class, $id);
        if ($user !== null && !empty($user->id)) {
            $user->role_id = 5;
            $user->updated_at = date('Y-m-d H:i:s');
            $this->em->save($user);
        }
        return new Psr7Response(302, ['Location' => route('admin.members')]);
    }

    public function delete(Psr7Request $request): Psr7Response
    {
        $body = $request->getParsedBody() ?? [];
        $id = (int)($body['id'] ?? $request->getQueryParams()['id'] ?? 0);
        $user = $this->em->find(User::class, $id);
        if ($user !== null && !empty($user->id)) {
            $this->em->delete($user);
        }
        return new Psr7Response(302, ['Location' => route('admin.members')]);
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        $body = $request->getParsedBody() ?? [];
        $action = (string)($body['bulk_action'] ?? '');
        $ids = (array)($body['selected_ids'] ?? []);

        foreach ($ids as $rawId) {
            $user = $this->em->find(User::class, (int)$rawId);
            if ($user === null) {
                continue;
            }
            if ($action === 'ban') {
                $user->role_id = 6;
                $this->em->save($user);
            } elseif ($action === 'unban' || $action === 'activate') {
                $user->role_id = 5;
                $this->em->save($user);
            } elseif ($action === 'delete') {
                $this->em->delete($user);
            }
        }
        return new Psr7Response(302, ['Location' => route('admin.members')]);
    }
}
