<?php

declare(strict_types=1);

namespace App\Application\Admin\Roles;

use App\I18n\Translator;
use App\Table\TableBuilder;

final class RoleTablePresenter
{
    public function __construct(
        private readonly Translator $translator
    ) {}

    public function buildTable(
        array $roles,
        int $defaultMemberRoleId,
        int $defaultGuestRoleId,
        int $defaultBannedRoleId,
        int $perPage,
        int $page
    ): TableBuilder {
        $systemBadgeLabel = htmlspecialchars($this->translator->trans('admin.modules.roles.system_role_badge'));
        $defaultMemberBadgeLabel = htmlspecialchars($this->translator->trans('admin.modules.roles.default_role_badge'));
        $defaultGuestBadgeLabel = htmlspecialchars($this->translator->trans('admin.modules.roles.default_guest_badge'));
        $defaultBannedBadgeLabel = htmlspecialchars($this->translator->trans('admin.modules.roles.default_banned_badge'));

        return TableBuilder::create()
            ->addColumn('id', $this->translator->trans('admin.common.id'), fn($val) => "<span class='font-mono text-dark-muted'>#{$val}</span>", 'left', true)
            ->addColumn('name', $this->translator->trans('admin.modules.roles.role_name'), function ($val, $row) use ($systemBadgeLabel, $defaultMemberBadgeLabel, $defaultGuestBadgeLabel, $defaultBannedBadgeLabel, $defaultMemberRoleId, $defaultGuestRoleId, $defaultBannedRoleId) {
                $roleNameText = htmlspecialchars((string)$val);
                $badgeInfo = $row['badge'] ?? ['text' => (string)$val, 'css' => 'bg-brand-600 text-white border-brand-600'];
                $badgeText = htmlspecialchars((string)($badgeInfo['text'] ?? $val));
                $badgeCss = htmlspecialchars((string)($badgeInfo['css'] ?? 'bg-brand-600 text-white border-brand-600'));

                $roleBadge = "<span class='px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase border {$badgeCss}'>{$badgeText}</span>";
                $sysTag = !empty($row['is_system']) ? "<span class='px-2 py-0.5 rounded text-[10px] bg-dark-bg text-dark-muted border border-dark-border font-mono'>{$systemBadgeLabel}</span>" : "";
                
                $rowId = (int)$row['id'];
                $defMemberTag = ($rowId === $defaultMemberRoleId) ? "<span class='px-2 py-0.5 rounded text-[10px] bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 font-bold'>{$defaultMemberBadgeLabel}</span>" : "";
                $defGuestTag = ($rowId === $defaultGuestRoleId) ? "<span class='px-2 py-0.5 rounded text-[10px] bg-blue-500/15 text-blue-400 border border-blue-500/30 font-bold'>{$defaultGuestBadgeLabel}</span>" : "";
                $defBannedTag = ($rowId === $defaultBannedRoleId) ? "<span class='px-2 py-0.5 rounded text-[10px] bg-rose-500/15 text-rose-400 border border-rose-500/30 font-bold'>{$defaultBannedBadgeLabel}</span>" : "";

                return "<div class='flex flex-col gap-1.5'>
                    <span class='text-white font-bold text-sm'>{$roleNameText}</span>
                    <div class='flex items-center gap-1.5 flex-wrap'>
                        {$roleBadge}
                        {$sysTag}
                        {$defMemberTag}
                        {$defGuestTag}
                        {$defBannedTag}
                    </div>
                </div>";
            }, 'left', true)
            ->addColumn('description', $this->translator->trans('admin.modules.roles.role_description'), fn($val) => "<span class='text-dark-muted text-xs'>" . htmlspecialchars((string)$val) . "</span>", 'left', false)
            ->addColumn('users_count', $this->translator->trans('admin.modules.roles.users_count'), fn($val) => "<span class='px-2.5 py-1 rounded-full text-[11px] font-bold bg-dark-bg text-white border border-dark-border'>{$val}</span>", 'center', true)
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function ($val, $row) {
                $editPermUrl = route('admin.roles.edit', ['id' => $row['id']]);
                $deleteUrl = route('admin.roles.delete', ['id' => $row['id']]);
                $labelPerm = htmlspecialchars($this->translator->trans('admin.common.edit'));
                $labelDelete = htmlspecialchars($this->translator->trans('admin.modules.roles.delete_role'));
                $isSystemAttr = !empty($row['is_system']) ? 'true' : 'false';

                $sysTitle = htmlspecialchars($this->translator->trans('admin.modules.roles.cannot_delete_system_role'));
                $confirmTitle = htmlspecialchars($this->translator->trans('admin.modules.roles.confirm_delete_title'));
                $confirmText = htmlspecialchars($this->translator->trans('admin.modules.roles.confirm_delete_text'));
                $btnYes = htmlspecialchars($this->translator->trans('admin.common.delete'));
                $btnNo = htmlspecialchars($this->translator->trans('admin.common.cancel'));

                $deleteBtnClass = !empty($row['is_system'])
                    ? 'opacity-40 cursor-not-allowed bg-dark-surface border border-dark-border text-dark-muted'
                    : 'bg-rose-600/15 hover:bg-rose-600 text-rose-400 hover:text-white border border-rose-600/30';

                return "<div class='flex items-center justify-end gap-2'>
                    <a href='{$editPermUrl}' class='bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-3 py-1.5 rounded-lg shadow-md shadow-brand-600/30 transition-all inline-flex items-center gap-1.5 no-underline'>
                        <i class='fa-solid fa-pen-to-square text-[11px]'></i>
                        <span>{$labelPerm}</span>
                    </a>
                    <button type='button' data-action='delete-role' data-role-id='{$row['id']}' data-is-system='{$isSystemAttr}' data-delete-url='{$deleteUrl}' data-msg-system-title='{$sysTitle}' data-msg-confirm-title='{$confirmTitle}' data-msg-confirm-text='{$confirmText}' data-msg-confirm-yes='{$btnYes}' data-msg-confirm-no='{$btnNo}' class='font-semibold text-xs px-2.5 py-1.5 rounded-lg transition-all flex items-center gap-1.5 {$deleteBtnClass}'>
                        <i class='fa-solid fa-trash text-[11px]'></i>
                        <span>{$labelDelete}</span>
                    </button>
                </div>";
            }, 'right', false)
            ->setRows($roles)
            ->enableBulkActions(route('admin.roles'), [
                'delete' => ['label' => $this->translator->trans('admin.common.delete'), 'confirm' => true],
            ])
            ->enablePagination($perPage, $page);
    }
}
