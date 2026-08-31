<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminMemberController
{
    private EntityStoreInterface $em;
    private TemplateEngine $view;
    private Translator $translator;

    public function __construct(?EntityStoreInterface $em = null, ?TemplateEngine $view = null, ?Translator $translator = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $users = $this->em->findBy(User::class, [], ['id' => 'DESC'], 50);

        $rolesMap = [];
        $dbRoles = $this->em->findAll(Role::class);
        foreach ($dbRoles as $role) {
            $rolesMap[$role->id] = $role;
        }

        $editLabel = htmlspecialchars($this->translator->trans('admin.common.edit'));
        $banLabel = htmlspecialchars($this->translator->trans('admin.modules.members.ban'));
        $unbanLabel = htmlspecialchars($this->translator->trans('admin.common.unban'));
        $deleteLabel = htmlspecialchars($this->translator->trans('admin.common.delete'));
        $confirmDelete = htmlspecialchars($this->translator->trans('admin.modules.members.confirm_delete'));

        $queryParams = $request->getQueryParams();
        $perPage = (int)($queryParams['per_page'] ?? 10);
        $page = (int)($queryParams['page'] ?? 1);

        $totalMembers = count($users);
        $activeMembers = count(array_filter($users, fn($u) => empty($u->is_banned)));
        $bannedMembers = count(array_filter($users, fn($u) => !empty($u->is_banned)));
        $adminMembers = count(array_filter($users, fn($u) => ($u->role_id ?? 0) === 1));

        $tableBuilder = TableBuilder::create()
            ->addStatCard('Toplam Üye', $totalMembers, 'fa-users', 'brand')
            ->addStatCard('Aktif Üyeler', $activeMembers, 'fa-user-check', 'emerald')
            ->addStatCard('Yasaklı / Banlı', $bannedMembers, 'fa-user-slash', 'rose')
            ->addStatCard('Yöneticiler', $adminMembers, 'fa-user-shield', 'purple')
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
                $roleId = (int)($val ?? 0);
                $role = $rolesMap[$roleId] ?? null;
                $name = $role?->name ?? $this->translator->trans('seed.roles.member.name');
                if ($role !== null) {
                    $code = !empty($role->code) ? $role->code : $role->slug;
                    $key = 'seed.roles.' . $code . '.name';
                    if ($this->translator->has($key)) {
                        $name = $this->translator->trans($key);
                    } else {
                        $name = $this->translator->trans((string)$role->name);
                    }
                }
                $badgeInfo = $role?->getBadgeData() ?? ['text' => $name, 'css' => 'bg-slate-500/15 text-slate-400 border-slate-500/30'];
                $badgeText = htmlspecialchars((string)($badgeInfo['text'] ?? $name));
                $badgeCss = htmlspecialchars((string)($badgeInfo['css'] ?? 'bg-slate-500/15 text-slate-400 border-slate-500/30'));
                return "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold uppercase border {$badgeCss}'>{$badgeText}</span>";
            }, 'center')
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function($val, $row) use ($editLabel, $banLabel, $unbanLabel, $deleteLabel, $confirmDelete, $rolesMap) {
                $editRoute = route('admin.members.edit', ['id' => $row['id']]);
                $delRoute = route('admin.members.delete', ['id' => $row['id']]);
                $roleId = (int)($row['role'] ?? 0);
                $role = $rolesMap[$roleId] ?? null;
                $isBanned = $role !== null && ($role->code === 'banned' || $role->slug === 'banned');

                $banRoute = $isBanned
                    ? route('admin.members.unban', ['id' => $row['id']])
                    : route('admin.members.ban', ['id' => $row['id']]);
                $banText = $isBanned ? $unbanLabel : $banLabel;

                return "<div class='flex justify-end items-center gap-2'>
                    <a href='{$editRoute}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600 hover:bg-brand-700 text-white transition-all shadow-sm shadow-brand-600/30 inline-flex items-center gap-1.5 no-underline'>
                        <i class='fa-solid fa-pen-to-square text-[11px]'></i>
                        <span>{$editLabel}</span>
                    </a>
                    <form action='{$banRoute}' method='POST' class='inline'>" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg hover:bg-dark-hover text-white transition-all'>{$banText}</button>
                    </form>
                    <form action='{$delRoute}' method='POST' class='inline' data-confirm='{$confirmDelete}' " . confirmation_dataset($delRoute, 'DELETE') . ">" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all'>{$deleteLabel}</button>
                    </form>
                </div>";
            }, 'right')
            ->enableBulkActions(route('admin.members.bulk'), [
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

    public function add(Psr7Request $request): Psr7Response
    {
        $roles = $this->em->findAll(Role::class);

        $html = $this->view->render('admin/members/add', [
            'pageTitle' => $this->translator->trans('admin.modules.members.create_member'),
            'activeRoute' => 'members',
            'roles' => $roles,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $username = trim((string)($body['username'] ?? ''));
        $email = trim((string)($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');
        $roleId = (int)($body['role_id'] ?? 0);

        if ($roleId <= 0) {
            $defaultRole = $this->em->findOneBy(Role::class, ['is_default' => true])
                ?? $this->em->findOneBy(Role::class, ['code' => 'member']);
            $roleId = ($defaultRole instanceof Role && $defaultRole->id !== null) ? (int)$defaultRole->id : 5;
        }

        if ($username !== '' && $email !== '' && $password !== '') {
            $user = new User();
            $user->username = $username;
            $user->email = $email;
            $user->password_hash = password_hash($password, PASSWORD_ARGON2ID);
            $user->role_id = $roleId;
            $user->reputation = 0;

            $this->em->persist($user);
            $this->em->flush();
        }

        return new Psr7Response(302, ['Location' => route('admin.members')]);
    }

    public function edit(Psr7Request $request, int $id): Psr7Response
    {
        $user = $this->em->find(User::class, $id);
        if (!$user instanceof User) {
            return new Psr7Response(302, ['Location' => route('admin.members')]);
        }

        $roles = $this->em->findAll(Role::class);

        $html = $this->view->render('admin/members/edit', [
            'pageTitle' => $this->translator->trans('admin.modules.members.edit_member'),
            'activeRoute' => 'members',
            'user' => $user,
            'roles' => $roles,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        $user = $this->em->find(User::class, $id);
        if (!$user instanceof User) {
            return new Psr7Response(302, ['Location' => route('admin.members')]);
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];

        if (!empty($body['username'])) {
            $user->username = trim((string)$body['username']);
        }
        if (!empty($body['email'])) {
            $user->email = trim((string)$body['email']);
        }
        if (!empty($body['password'])) {
            $user->password_hash = password_hash((string)$body['password'], PASSWORD_ARGON2ID);
        }
        if (!empty($body['role_id'])) {
            $user->role_id = (int)$body['role_id'];
        }
        $user->updated_at = date('Y-m-d H:i:s');

        $this->em->persist($user);
        $this->em->flush();

        return new Psr7Response(302, ['Location' => route('admin.members')]);
    }

    public function ban(Psr7Request $request, ?int $id = null): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $targetId = $id ?? (int)($body['id'] ?? $request->getQueryParams()['id'] ?? 0);
        $user = $this->em->find(User::class, $targetId);

        if ($user instanceof User && !empty($user->id)) {
            $settingsManager = class_exists(\App\Settings\SettingsSchemaManager::class) ? app(\App\Settings\SettingsSchemaManager::class) : null;
            $bannedRoleId = $settingsManager ? (int)$settingsManager->getSetting('default_banned_role_id', Role::ROLE_BANNED) : Role::ROLE_BANNED;

            $bannedRole = $this->em->find(Role::class, $bannedRoleId)
                ?? $this->em->findOneBy(Role::class, ['code' => 'banned'])
                ?? $this->em->findOneBy(Role::class, ['slug' => 'banned']);

            $user->role_id = ($bannedRole instanceof Role && $bannedRole->id !== null) ? (int)$bannedRole->id : $bannedRoleId;
            $user->updated_at = date('Y-m-d H:i:s');
            $this->em->save($user);
        }
        return new Psr7Response(302, ['Location' => route('admin.members')]);
    }

    public function unban(Psr7Request $request, ?int $id = null): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $targetId = $id ?? (int)($body['id'] ?? $request->getQueryParams()['id'] ?? 0);
        $user = $this->em->find(User::class, $targetId);

        if ($user instanceof User && !empty($user->id)) {
            $settingsManager = class_exists(\App\Settings\SettingsSchemaManager::class) ? app(\App\Settings\SettingsSchemaManager::class) : null;
            $memberRoleId = $settingsManager ? (int)$settingsManager->getSetting('default_member_role_id', Role::ROLE_MEMBER) : Role::ROLE_MEMBER;

            $memberRole = $this->em->find(Role::class, $memberRoleId)
                ?? $this->em->findOneBy(Role::class, ['code' => 'member'])
                ?? $this->em->findOneBy(Role::class, ['slug' => 'member']);

            $user->role_id = ($memberRole instanceof Role && $memberRole->id !== null) ? (int)$memberRole->id : $memberRoleId;
            $user->updated_at = date('Y-m-d H:i:s');
            $this->em->save($user);
        }
        return new Psr7Response(302, ['Location' => route('admin.members')]);
    }

    public function delete(Psr7Request $request, ?int $id = null): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $targetId = $id ?? (int)($body['id'] ?? $request->getQueryParams()['id'] ?? 0);
        $user = $this->em->find(User::class, $targetId);
        if ($user instanceof User && !empty($user->id)) {
            $this->em->delete($user);
        }
        return new Psr7Response(302, ['Location' => route('admin.members')]);
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $action = (string)($body['bulk_action'] ?? '');
        $ids = (array)($body['selected_ids'] ?? []);

        $settingsManager = class_exists(\App\Settings\SettingsSchemaManager::class) ? app(\App\Settings\SettingsSchemaManager::class) : null;
        $bannedRoleId = $settingsManager ? (int)$settingsManager->getSetting('default_banned_role_id', Role::ROLE_BANNED) : Role::ROLE_BANNED;
        $memberRoleId = $settingsManager ? (int)$settingsManager->getSetting('default_member_role_id', Role::ROLE_MEMBER) : Role::ROLE_MEMBER;

        $bannedRole = $this->em->find(Role::class, $bannedRoleId)
            ?? $this->em->findOneBy(Role::class, ['code' => 'banned'])
            ?? $this->em->findOneBy(Role::class, ['slug' => 'banned']);

        $memberRole = $this->em->find(Role::class, $memberRoleId)
            ?? $this->em->findOneBy(Role::class, ['code' => 'member'])
            ?? $this->em->findOneBy(Role::class, ['slug' => 'member']);

        $finalBannedId = ($bannedRole instanceof Role && $bannedRole->id !== null) ? (int)$bannedRole->id : $bannedRoleId;
        $finalMemberId = ($memberRole instanceof Role && $memberRole->id !== null) ? (int)$memberRole->id : $memberRoleId;

        foreach ($ids as $rawId) {
            $user = $this->em->find(User::class, (int)$rawId);
            if (!$user instanceof User) {
                continue;
            }
            if ($action === 'ban') {
                $user->role_id = $finalBannedId;
                $this->em->save($user);
            } elseif ($action === 'unban' || $action === 'activate') {
                $user->role_id = $finalMemberId;
                $this->em->save($user);
            } elseif ($action === 'delete') {
                $this->em->delete($user);
            }
        }
        return new Psr7Response(302, ['Location' => route('admin.members')]);
    }
}
