<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Prefixes\PrefixAdminService;
use App\Domain\Entities\Category;
use App\Domain\Entities\Role;
use App\Domain\Entities\ThreadPrefix;
use App\Domain\Enums\ThreadPrefixIcon;
use App\Form\FormBuilder;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\TableBuilder;

class AdminPrefixController extends AbstractAdminController
{
    public function __construct(
        private readonly PrefixAdminService $prefixService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $prefixes = $this->prefixService->getAll();

        $editLabel = htmlspecialchars($this->trans('admin.common.edit'));
        $deleteLabel = htmlspecialchars($this->trans('admin.common.delete'));
        $confirmDel = htmlspecialchars($this->trans('admin.modules.prefixes.confirm_delete'));

        $totalPrefixes = count($prefixes);
        $activePrefixes = count(array_filter($prefixes, fn($p) => $p instanceof ThreadPrefix && !empty($p->is_active)));
        $autoPinPrefixes = count(array_filter($prefixes, fn($p) => $p instanceof ThreadPrefix && !empty($p->auto_pin)));
        $autoLockPrefixes = count(array_filter($prefixes, fn($p) => $p instanceof ThreadPrefix && !empty($p->auto_lock)));

        $tableBuilder = TableBuilder::create()
            ->enableBulkActions(route('admin.prefixes.bulk'))
            ->addStatCard($this->trans('admin.modules.prefixes.title'), $totalPrefixes, 'fa-tags', 'brand')
            ->addStatCard($this->trans('admin.modules.prefixes.active_prefixes'), $activePrefixes, 'fa-circle-check', 'emerald')
            ->addStatCard($this->trans('admin.modules.prefixes.auto_pinned'), $autoPinPrefixes, 'fa-thumbtack', 'purple')
            ->addStatCard($this->trans('admin.modules.prefixes.auto_locked'), $autoLockPrefixes, 'fa-lock', 'amber')
            ->addColumn('id', $this->trans('admin.common.id'), null, 'left')
            ->addColumn('name', $this->trans('admin.modules.prefixes.name'), function($val, $row) {
                $iconHtml = !empty($row['icon']) ? "<i class='fa-solid " . htmlspecialchars((string)$row['icon']) . " mr-1.5'></i>" : "";
                $bg = htmlspecialchars((string)$row['bg_color']);
                $text = htmlspecialchars((string)$row['text_color']);
                return "<span class='inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold' data-dynamic-bg='{$bg}' data-dynamic-text='{$text}'>{$iconHtml}" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('status', $this->trans('admin.common.status'), function($val) {
                return $val
                    ? "<span class='px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20'>" . htmlspecialchars($this->trans('admin.common.active')) . "</span>"
                    : "<span class='px-2 py-0.5 rounded text-[11px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20'>" . htmlspecialchars($this->trans('admin.common.inactive')) . "</span>";
            }, 'center')
            ->addColumn('auto_action', $this->trans('admin.modules.prefixes.auto_action'), function($val, $row) {
                $actions = [];
                if (!empty($row['auto_lock'])) {
                    $actions[] = "<span class='text-amber-400 text-xs font-mono'><i class='fa-solid fa-lock mr-1'></i>Lock</span>";
                }
                if (!empty($row['auto_pin'])) {
                    $actions[] = "<span class='text-brand-400 text-xs font-mono'><i class='fa-solid fa-thumbtack mr-1'></i>Pin</span>";
                }
                return !empty($actions) ? implode(' ', $actions) : "<span class='text-dark-muted text-xs'>-</span>";
            }, 'center')
            ->addColumn('actions', $this->trans('admin.common.actions'), function($val, $row) use ($editLabel, $deleteLabel, $confirmDel) {
                $editUrl = route('admin.prefixes.edit', ['id' => $row['id']]);
                $delUrl = route('admin.prefixes.delete', ['id' => $row['id']]);

                return "<div class='flex items-center justify-end gap-2'>
                    <a href='{$editUrl}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600 hover:bg-brand-700 text-white transition-all shadow-sm shadow-brand-600/30 inline-flex items-center gap-1.5 no-underline'>
                        <i class='fa-solid fa-pen-to-square text-[11px]'></i>
                        <span>{$editLabel}</span>
                    </a>
                    <form action='{$delUrl}' method='POST' class='inline' data-confirm='{$confirmDel}' " . confirmation_dataset($delUrl, 'DELETE') . ">" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all'>{$deleteLabel}</button>
                    </form>
                </div>";
            }, 'right');

        foreach ($prefixes as $p) {
            if ($p instanceof ThreadPrefix) {
                $tableBuilder->addRow([
                    'id' => $p->id,
                    'name' => $p->name,
                    'icon' => $p->icon,
                    'bg_color' => $p->bg_color,
                    'text_color' => $p->text_color,
                    'status' => $p->is_active,
                    'auto_lock' => $p->auto_lock,
                    'auto_pin' => $p->auto_pin,
                ]);
            }
        }

        $createUrl = route('admin.prefixes.add');

        return $this->render('admin/prefixes/index', [
            'pageTitle' => $this->trans('admin.modules.prefixes.title'),
            'activeRoute' => 'prefixes',
            'tableHtml' => $tableBuilder->render(),
            'createUrl' => $createUrl,
        ]);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        $categories = $this->prefixService->getAllCategories();
        $roles = $this->prefixService->getAllRoles();

        $catOptions = [];
        foreach ($categories as $cat) {
            if ($cat instanceof Category) {
                $catOptions[(string)$cat->id] = $cat->name;
            }
        }

        $roleOptions = [];
        foreach ($roles as $r) {
            if ($r instanceof Role) {
                $roleOptions[(string)$r->id] = $r->name;
            }
        }

        $form = FormBuilder::create(route('admin.prefixes.store'), 'POST')
            ->setSubmitLabel($this->trans('admin.common.create'))
            ->text('name', ['label' => $this->trans('admin.modules.prefixes.name'), 'required' => true, 'placeholder' => $this->trans('admin.modules.prefixes.name_placeholder')])
            ->select('icon', ThreadPrefixIcon::options(), ['label' => $this->trans('admin.modules.prefixes.icon'), 'value' => ''])
            ->color('bg_color', ['label' => $this->trans('admin.modules.prefixes.bg_color'), 'value' => '#6366F1'])
            ->color('text_color', ['label' => $this->trans('admin.modules.prefixes.text_color'), 'value' => '#FFFFFF'])
            ->select('categories', $catOptions, ['label' => $this->trans('admin.modules.prefixes.allowed_categories'), 'multiple' => true, 'help' => $this->trans('admin.modules.prefixes.categories_help')])
            ->select('roles', $roleOptions, ['label' => $this->trans('admin.modules.prefixes.allowed_roles'), 'multiple' => true, 'help' => $this->trans('admin.modules.prefixes.roles_help')])
            ->toggle('auto_lock', ['label' => $this->trans('admin.modules.prefixes.auto_lock')])
            ->toggle('auto_pin', ['label' => $this->trans('admin.modules.prefixes.auto_pin')])
            ->toggle('is_active', ['label' => $this->trans('admin.common.active'), 'checked' => true]);

        return $this->render('admin/prefixes/add', [
            'pageTitle' => $this->trans('admin.modules.prefixes.create_prefix'),
            'activeRoute' => 'prefixes',
            'formHtml' => $form->render(),
        ]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $this->prefixService->create($body);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.prefixes'));
    }

    public function edit(Psr7Request $request, int $id): Psr7Response
    {
        $prefix = $this->prefixService->findById($id);
        if (!$prefix instanceof ThreadPrefix) {
            return $this->redirect(route('admin.prefixes'));
        }

        $selectedCats = $this->prefixService->getCategoryIds($prefix->id ?? 0);
        $selectedRoles = $this->prefixService->getRoleIds($prefix->id ?? 0);

        $categories = $this->prefixService->getAllCategories();
        $roles = $this->prefixService->getAllRoles();

        $catOptions = [];
        foreach ($categories as $cat) {
            if ($cat instanceof Category) {
                $catOptions[(string)$cat->id] = $cat->name;
            }
        }

        $roleOptions = [];
        foreach ($roles as $r) {
            if ($r instanceof Role) {
                $roleOptions[(string)$r->id] = $r->name;
            }
        }

        $form = FormBuilder::create(route('admin.prefixes.update', ['id' => $prefix->id]), 'POST')
            ->setSubmitLabel($this->trans('admin.common.save'))
            ->text('name', ['label' => $this->trans('admin.modules.prefixes.name'), 'value' => $prefix->name, 'required' => true])
            ->select('icon', ThreadPrefixIcon::options(), ['label' => $this->trans('admin.modules.prefixes.icon'), 'value' => $prefix->icon ?? ''])
            ->color('bg_color', ['label' => $this->trans('admin.modules.prefixes.bg_color'), 'value' => $prefix->bg_color])
            ->color('text_color', ['label' => $this->trans('admin.modules.prefixes.text_color'), 'value' => $prefix->text_color])
            ->select('categories', $catOptions, ['label' => $this->trans('admin.modules.prefixes.allowed_categories'), 'multiple' => true, 'value' => $selectedCats])
            ->select('roles', $roleOptions, ['label' => $this->trans('admin.modules.prefixes.allowed_roles'), 'multiple' => true, 'value' => $selectedRoles])
            ->toggle('auto_lock', ['label' => $this->trans('admin.modules.prefixes.auto_lock'), 'checked' => $prefix->auto_lock])
            ->toggle('auto_pin', ['label' => $this->trans('admin.modules.prefixes.auto_pin'), 'checked' => $prefix->auto_pin])
            ->toggle('is_active', ['label' => $this->trans('admin.common.active'), 'checked' => $prefix->is_active]);

        return $this->render('admin/prefixes/edit', [
            'pageTitle' => $this->trans('admin.modules.prefixes.edit_prefix'),
            'activeRoute' => 'prefixes',
            'prefix' => $prefix,
            'formHtml' => $form->render(),
        ]);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $this->prefixService->update($id, $body);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.prefixes'));
    }

    public function destroy(Psr7Request $request, int $id): Psr7Response
    {
        $this->prefixService->delete($id);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.prefixes'));
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $action = (string)($body['bulk_action'] ?? '');
        $ids = (array)($body['selected_ids'] ?? []);

        $this->prefixService->bulkAction($action, $ids);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.prefixes'));
    }
}
