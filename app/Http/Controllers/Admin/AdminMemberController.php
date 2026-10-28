<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Members\MemberCommandService;
use App\Application\Admin\Members\MemberQueryService;
use App\Domain\Entities\User;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\TableBuilder;

class AdminMemberController extends AbstractAdminController
{
    public function __construct(
        private readonly MemberCommandService $commandService,
        private readonly MemberQueryService $queryService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $queryParams = $request->getQueryParams();
        $perPage = $this->sanitizePerPage($queryParams);
        $page = max(1, (int)($queryParams['page'] ?? 1));

        $result = $this->queryService->getPaginatedMembers($page, $perPage);
        $users = $result['items'];
        $totalMembers = $result['total'];
        $rolesMap = $this->queryService->getRolesMap();

        $editLabel = sanitize($this->trans('admin.common.edit'));
        $impersonateLabel = sanitize($this->trans('admin.modules.members.impersonate'));
        $banLabel = sanitize($this->trans('admin.modules.members.ban'));
        $unbanLabel = sanitize($this->trans('admin.common.unban'));
        $deleteLabel = sanitize($this->trans('admin.common.delete'));
        $confirmDelete = sanitize($this->trans('admin.modules.members.confirm_delete'));

        $stats = $this->queryService->getStats($totalMembers);

        $tableBuilder = TableBuilder::create()
            ->addStatCard($this->trans('admin.modules.members.stat_total'), $stats['total'], 'fa-users', 'brand')
            ->addStatCard($this->trans('admin.modules.members.stat_active'), $stats['active'], 'fa-user-check', 'emerald')
            ->addStatCard($this->trans('admin.modules.members.stat_banned'), $stats['banned'], 'fa-user-slash', 'rose')
            ->addStatCard($this->trans('admin.modules.members.stat_admins'), $stats['admins'], 'fa-user-shield', 'purple')
            ->addColumn('id', $this->trans('admin.common.id'), null, 'left')
            ->addColumn('username', $this->trans('admin.modules.members.username'), function ($val, $row) {
                $initials = mb_strtoupper(mb_substr((string)$val, 0, 2, 'UTF-8'), 'UTF-8');
                $avatarUrl = (string)($row['avatar_url'] ?? '');
                $avatarHtml = $avatarUrl !== ''
                    ? "<img src='" . sanitize($avatarUrl) . "' alt='" . sanitize((string)$val) . "' class='w-8 h-8 rounded-full object-cover border border-brand-600/40 flex-shrink-0' loading='lazy'>"
                    : "<div class='w-8 h-8 rounded-full bg-brand-600/20 border border-brand-600/40 text-brand-400 font-bold text-xs flex items-center justify-center flex-shrink-0'>{$initials}</div>";
                return "<div class='flex items-center gap-3'>
                    {$avatarHtml}
                    <span class='text-white font-bold'>" . sanitize((string)$val) . "</span>
                </div>";
            })
            ->addColumn('email', $this->trans('admin.modules.members.email'), function ($val) {
                return "<span class='text-dark-muted'>" . sanitize((string)$val) . "</span>";
            })
            ->addColumn('role', $this->trans('admin.modules.members.role'), function ($val) use ($rolesMap) {
                $roleId = (int)($val ?? 0);
                $role = $rolesMap[$roleId] ?? null;
                $name = $role !== null ? $role->name : $this->trans('seed.roles.member.name');
                if ($role !== null) {
                    $code = !empty($role->code) ? $role->code : $role->slug;
                    $key = 'seed.roles.' . $code . '.name';
                    $trans = $this->trans($key);
                    if ($trans !== $key) {
                        $name = $trans;
                    }
                }
                return "<span class='px-2.5 py-0.5 rounded-full text-xs font-semibold bg-brand-500/10 border border-brand-500/20 text-brand-400'>" . sanitize($name) . "</span>";
            })
            ->addColumn('status', $this->trans('admin.common.status'), function ($val, $row) {
                $status = (string)($val ?? \App\Domain\Enums\UserStatus::ACTIVE->toLegacyString());
                $isBanned = ((int)($row['role_id'] ?? 0) === \App\Domain\Enums\UserRole::BANNED->value || $status === \App\Domain\Enums\UserStatus::BANNED->toLegacyString());
                if ($isBanned) {
                    return "<span class='inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-500/10 text-rose-400 border border-rose-500/20'><span class='w-1.5 h-1.5 rounded-full bg-rose-400'></span>" . sanitize($this->trans('admin.modules.members.banned')) . "</span>";
                }
                return "<span class='inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20'><span class='w-1.5 h-1.5 rounded-full bg-emerald-400'></span>" . sanitize($this->trans('admin.common.active')) . "</span>";
            })
            ->addColumn('created_at', $this->trans('admin.common.date'), function ($val) {
                return "<span class='text-dark-muted text-xs font-mono'>" . sanitize((string)$val) . "</span>";
            }, 'center')
            ->addColumn('actions', $this->trans('admin.common.actions'), function ($val, $row) use ($editLabel, $impersonateLabel, $banLabel, $unbanLabel, $deleteLabel, $confirmDelete) {
                $editUrl = route('admin.members.edit', ['id' => $row['id']]);
                $impersonateUrl = route('admin.members.impersonate', ['id' => $row['id']]);
                $banUrl = route('admin.members.ban', ['id' => $row['id']]);
                $unbanUrl = route('admin.members.unban', ['id' => $row['id']]);
                $deleteUrl = route('admin.members.delete', ['id' => $row['id']]);

                $isBanned = ((int)($row['role_id'] ?? 0) === \App\Domain\Enums\UserRole::BANNED->value || (string)($row['status'] ?? '') === \App\Domain\Enums\UserStatus::BANNED->toLegacyString());

                $banButton = $isBanned
                    ? "<form action='{$unbanUrl}' method='POST' class='inline'>" . csrf_field() . "<button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600/20 hover:bg-emerald-600 text-emerald-400 hover:text-white transition-all border-0 cursor-pointer inline-flex items-center gap-1'>{$unbanLabel}</button></form>"
                    : "<form action='{$banUrl}' method='POST' class='inline'>" . csrf_field() . "<button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-amber-600/20 hover:bg-amber-600 text-amber-400 hover:text-white transition-all border-0 cursor-pointer inline-flex items-center gap-1'>{$banLabel}</button></form>";

                return "<div class='flex items-center justify-end gap-2'>
                    <a href='{$editUrl}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600/20 hover:bg-brand-600 text-brand-400 hover:text-white transition-all no-underline border-0 cursor-pointer inline-flex items-center gap-1'>{$editLabel}</a>
                    <form action='{$impersonateUrl}' method='POST' class='inline'>" . csrf_field() . "<button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-purple-600/20 hover:bg-purple-600 text-purple-400 hover:text-white transition-all border-0 cursor-pointer inline-flex items-center gap-1'><i class='fa-solid fa-user-secret'></i> {$impersonateLabel}</button></form>
                    {$banButton}
                    <form action='{$deleteUrl}' method='POST' class='inline' data-confirm='{$confirmDelete}' " . confirmation_dataset($deleteUrl, 'DELETE') . ">" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all border-0 cursor-pointer inline-flex items-center gap-1'>{$deleteLabel}</button>
                    </form>
                </div>";
            }, 'right');

        foreach ($users as $user) {
            if ($user instanceof User) {
                $avatarUrl = \App\Core\UploadPathConfig::getAvatarUrl($user->avatar);
                $tableBuilder->addRow([
                    'id' => $user->id,
                    'username' => $user->username,
                    'avatar_url' => $avatarUrl !== '/assets/avatars/default.png' ? $avatarUrl : '',
                    'email' => $user->email,
                    'role' => $user->role_id,
                    'role_id' => $user->role_id,
                    'status' => $user->status,
                    'created_at' => $user->created_at,
                ]);
            }
        }

        $tableBuilder->enableBulkActions(route('admin.members.bulk'))
            ->enablePagination($page, $result['totalPages'], $perPage);

        return $this->render('admin/members/index', [
            'pageTitle' => $this->trans('admin.modules.members.title'),
            'activeRoute' => 'members',
            'tableHtml' => $tableBuilder->render(),
            'pagination' => [
                'current' => $page,
                'total' => $result['totalPages'],
                'perPage' => $perPage,
            ],
        ]);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        $roles = $this->queryService->getAllRoles();

        return $this->render('admin/members/add', [
            'pageTitle' => $this->trans('admin.modules.members.create_member'),
            'activeRoute' => 'members',
            'roles' => $roles,
        ]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $username = trim((string)($body['username'] ?? ''));
        $email = trim((string)($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');
        $roleId = (int)($body['role_id'] ?? 0);

        if ($roleId <= 0) {
            $roleId = $this->queryService->getDefaultRoleId();
        }

        if ($username !== '' && $email !== '' && $password !== '') {
            $this->commandService->create([
                'username' => $username,
                'email' => $email,
                'password' => $password,
                'role_id' => $roleId,
                'actor_id' => $this->getAuthenticatedUserId($request),
            ]);
            $this->flashSuccess($this->trans('admin.common.success'));
        }

        return $this->redirect(route('admin.members'));
    }

    public function edit(Psr7Request $request, int $id): Psr7Response
    {
        $user = $this->queryService->getMemberById($id);
        if (!$user instanceof User) {
            return $this->redirect(route('admin.members'));
        }

        $roles = $this->queryService->getAllRoles();

        return $this->render('admin/members/edit', [
            'pageTitle' => $this->trans('admin.modules.members.edit_member'),
            'activeRoute' => 'members',
            'user' => $user,
            'roles' => $roles,
        ]);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $body['actor_id'] = $this->getAuthenticatedUserId($request);
        $this->commandService->update($id, $body);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.members'));
    }

    public function ban(Psr7Request $request, ?int $id = null): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $targetId = $id ?? (int)($body['id'] ?? $request->getQueryParams()['id'] ?? 0);

        $bannedRoleId = $this->queryService->getBannedRoleId();
        $this->commandService->update($targetId, ['role_id' => $bannedRoleId]);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.members'));
    }

    public function unban(Psr7Request $request, ?int $id = null): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $targetId = $id ?? (int)($body['id'] ?? $request->getQueryParams()['id'] ?? 0);

        $memberRoleId = $this->queryService->getMemberRoleId();
        $this->commandService->update($targetId, ['role_id' => $memberRoleId]);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.members'));
    }

    public function delete(Psr7Request $request, ?int $id = null): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $targetId = $id ?? (int)($body['id'] ?? $request->getQueryParams()['id'] ?? 0);
        if ($targetId > 0) {
            $this->commandService->delete($targetId);
            $this->flashSuccess($this->trans('admin.common.success'));
        }
        return $this->redirect(route('admin.members'));
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $action = (string)($body['bulk_action'] ?? '');
        $ids = (array)($body['selected_ids'] ?? []);

        $finalBannedId = $this->queryService->getBannedRoleId();
        $finalMemberId = $this->queryService->getMemberRoleId();

        $this->commandService->bulkAction($action, $ids, $finalBannedId, $finalMemberId);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.members'));
    }
}
