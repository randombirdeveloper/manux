<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Cqrs\Commands\ThreadPrefix\CreateThreadPrefixCommand;
use App\Cqrs\Commands\ThreadPrefix\CreateThreadPrefixHandler;
use App\Cqrs\Commands\ThreadPrefix\DeleteThreadPrefixCommand;
use App\Cqrs\Commands\ThreadPrefix\DeleteThreadPrefixHandler;
use App\Cqrs\Commands\ThreadPrefix\UpdateThreadPrefixCommand;
use App\Cqrs\Commands\ThreadPrefix\UpdateThreadPrefixHandler;
use App\Domain\Entities\Category;
use App\Domain\Entities\Role;
use App\Domain\Entities\ThreadPrefix;
use App\Domain\Enums\ThreadPrefixIcon;
use App\Domain\Repositories\CategoryRepositoryInterface;
use App\Domain\Repositories\RoleRepositoryInterface;
use App\Domain\Repositories\ThreadPrefixRepositoryInterface;
use App\Form\FormBuilder;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminPrefixController
{
    private ThreadPrefixRepositoryInterface $prefixes;
    private CategoryRepositoryInterface $categories;
    private RoleRepositoryInterface $roles;
    private TemplateEngine $view;
    private Translator $translator;

    public function __construct(
        ?ThreadPrefixRepositoryInterface $prefixes = null,
        ?CategoryRepositoryInterface $categories = null,
        ?RoleRepositoryInterface $roles = null,
        ?TemplateEngine $view = null,
        ?Translator $translator = null
    ) {
        $this->prefixes = $prefixes ?? (app()->has(ThreadPrefixRepositoryInterface::class) ? app(ThreadPrefixRepositoryInterface::class) : new \App\Infrastructure\Persistence\EntityManagerThreadPrefixRepository());
        $this->categories = $categories ?? (app()->has(CategoryRepositoryInterface::class) ? app(CategoryRepositoryInterface::class) : new \App\Infrastructure\Persistence\EntityManagerCategoryRepository());
        $this->roles = $roles ?? (app()->has(RoleRepositoryInterface::class) ? app(RoleRepositoryInterface::class) : new \App\Infrastructure\Persistence\EntityManagerRoleRepository());
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $prefixes = $this->prefixes->findAll();

        $editLabel = htmlspecialchars($this->translator->trans('admin.common.edit'));
        $deleteLabel = htmlspecialchars($this->translator->trans('admin.common.delete'));
        $confirmDel = htmlspecialchars($this->translator->trans('admin.modules.prefixes.confirm_delete'));

        $totalPrefixes = count($prefixes);
        $activePrefixes = count(array_filter($prefixes, fn($p) => $p instanceof ThreadPrefix && !empty($p->is_active)));
        $autoPinPrefixes = count(array_filter($prefixes, fn($p) => $p instanceof ThreadPrefix && !empty($p->auto_pin)));
        $autoLockPrefixes = count(array_filter($prefixes, fn($p) => $p instanceof ThreadPrefix && !empty($p->auto_lock)));

        $tableBuilder = TableBuilder::create()
            ->enableBulkActions(route('admin.prefixes.bulk'))
            ->addStatCard('Konu Ön-Ekleri', $totalPrefixes, 'fa-tags', 'brand')
            ->addStatCard('Aktif Ön-Ekler', $activePrefixes, 'fa-circle-check', 'emerald')
            ->addStatCard('Otomatik Sabitleyen', $autoPinPrefixes, 'fa-thumbtack', 'purple')
            ->addStatCard('Otomatik Kilitleyen', $autoLockPrefixes, 'fa-lock', 'amber')
            ->addColumn('id', $this->translator->trans('admin.common.id'), null, 'left')
            ->addColumn('name', $this->translator->trans('admin.modules.prefixes.name'), function($val, $row) {
                $iconHtml = !empty($row['icon']) ? "<i class='fa-solid " . htmlspecialchars((string)$row['icon']) . " mr-1.5'></i>" : "";
                $bg = htmlspecialchars((string)$row['bg_color']);
                $text = htmlspecialchars((string)$row['text_color']);
                return "<span class='inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold' style='background-color: {$bg}; color: {$text};'>{$iconHtml}" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('status', $this->translator->trans('admin.common.status'), function($val) {
                return $val
                    ? "<span class='px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20'>" . htmlspecialchars($this->translator->trans('admin.common.active')) . "</span>"
                    : "<span class='px-2 py-0.5 rounded text-[11px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20'>" . htmlspecialchars($this->translator->trans('admin.common.inactive')) . "</span>";
            }, 'center')
            ->addColumn('auto_action', $this->translator->trans('admin.modules.prefixes.auto_action'), function($val, $row) {
                $actions = [];
                if (!empty($row['auto_lock'])) {
                    $actions[] = "<span class='text-amber-400 text-xs font-mono'><i class='fa-solid fa-lock mr-1'></i>Lock</span>";
                }
                if (!empty($row['auto_pin'])) {
                    $actions[] = "<span class='text-brand-400 text-xs font-mono'><i class='fa-solid fa-thumbtack mr-1'></i>Pin</span>";
                }
                return !empty($actions) ? implode(' ', $actions) : "<span class='text-dark-muted text-xs'>-</span>";
            }, 'center')
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function($val, $row) use ($editLabel, $deleteLabel, $confirmDel) {
                $editUrl = route('admin.prefixes.edit', ['id' => $row['id']]);
                $delUrl = route('admin.prefixes.delete', ['id' => $row['id']]);

                return "<div class='flex items-center justify-end gap-2'>
                    <a href='{$editUrl}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600 hover:bg-brand-700 text-white transition-all shadow-sm shadow-brand-600/30 inline-flex items-center gap-1.5 no-underline'>
                        <i class='fa-solid fa-pen-to-square text-[11px]'></i>
                        <span>{$editLabel}</span>
                    </a>
                    <form action='{$delUrl}' method='POST' class='inline' data-confirm='{$confirmDel}' " . confirmation_dataset($delUrl, 'DELETE') . ">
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
        $html = $this->view->render('admin/prefixes/index', [
            'pageTitle' => $this->translator->trans('admin.modules.prefixes.title'),
            'activeRoute' => 'prefixes',
            'tableHtml' => $tableBuilder->render(),
            'createUrl' => $createUrl,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        $categories = $this->categories->findAll();
        $roles = $this->roles->findAll();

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
            ->setSubmitLabel($this->translator->trans('admin.common.create'))
            ->text('name', ['label' => $this->translator->trans('admin.modules.prefixes.name'), 'required' => true, 'placeholder' => $this->translator->trans('admin.modules.prefixes.name_placeholder')])
            ->select('icon', ThreadPrefixIcon::options(), ['label' => $this->translator->trans('admin.modules.prefixes.icon'), 'value' => ''])
            ->color('bg_color', ['label' => $this->translator->trans('admin.modules.prefixes.bg_color'), 'value' => '#6366F1'])
            ->color('text_color', ['label' => $this->translator->trans('admin.modules.prefixes.text_color'), 'value' => '#FFFFFF'])
            ->select('categories', $catOptions, ['label' => $this->translator->trans('admin.modules.prefixes.allowed_categories'), 'multiple' => true, 'help' => $this->translator->trans('admin.modules.prefixes.categories_help')])
            ->select('roles', $roleOptions, ['label' => $this->translator->trans('admin.modules.prefixes.allowed_roles'), 'multiple' => true, 'help' => $this->translator->trans('admin.modules.prefixes.roles_help')])
            ->toggle('auto_lock', ['label' => $this->translator->trans('admin.modules.prefixes.auto_lock')])
            ->toggle('auto_pin', ['label' => $this->translator->trans('admin.modules.prefixes.auto_pin')])
            ->toggle('is_active', ['label' => $this->translator->trans('admin.common.active'), 'checked' => true]);

        $html = $this->view->render('admin/prefixes/add', [
            'pageTitle' => $this->translator->trans('admin.modules.prefixes.create_prefix'),
            'activeRoute' => 'prefixes',
            'formHtml' => $form->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $catIds = isset($body['categories']) ? (is_array($body['categories']) ? $body['categories'] : [(int)$body['categories']]) : [];
        $roleIds = isset($body['roles']) ? (is_array($body['roles']) ? $body['roles'] : [(int)$body['roles']]) : [];

        $cmd = new CreateThreadPrefixCommand(
            name: trim((string)($body['name'] ?? '')),
            bgColor: (string)($body['bg_color'] ?? '#6366F1'),
            textColor: (string)($body['text_color'] ?? '#FFFFFF'),
            icon: !empty($body['icon']) ? (string)$body['icon'] : null,
            cssClass: !empty($body['css_class']) ? (string)$body['css_class'] : null,
            isActive: !empty($body['is_active']),
            autoLock: !empty($body['auto_lock']),
            autoPin: !empty($body['auto_pin']),
            orderNum: (int)($body['order_num'] ?? 0),
            categoryIds: array_map('intval', $catIds),
            roleIds: array_map('intval', $roleIds)
        );

        $handler = new CreateThreadPrefixHandler($this->prefixes);
        $handler->handle($cmd);

        return new Psr7Response(302, ['Location' => route('admin.prefixes')]);
    }

    public function edit(Psr7Request $request, int $id): Psr7Response
    {
        $prefix = $this->prefixes->find($id);
        if (!$prefix instanceof ThreadPrefix) {
            return new Psr7Response(302, ['Location' => route('admin.prefixes')]);
        }

        $selectedCats = $this->prefixes->getCategoryIds($prefix->id ?? 0);
        $selectedRoles = $this->prefixes->getRoleIds($prefix->id ?? 0);

        $categories = $this->categories->findAll();
        $roles = $this->roles->findAll();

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
            ->setSubmitLabel($this->translator->trans('admin.common.save'))
            ->text('name', ['label' => $this->translator->trans('admin.modules.prefixes.name'), 'value' => $prefix->name, 'required' => true])
            ->select('icon', ThreadPrefixIcon::options(), ['label' => $this->translator->trans('admin.modules.prefixes.icon'), 'value' => $prefix->icon ?? ''])
            ->color('bg_color', ['label' => $this->translator->trans('admin.modules.prefixes.bg_color'), 'value' => $prefix->bg_color])
            ->color('text_color', ['label' => $this->translator->trans('admin.modules.prefixes.text_color'), 'value' => $prefix->text_color])
            ->select('categories', $catOptions, ['label' => $this->translator->trans('admin.modules.prefixes.allowed_categories'), 'multiple' => true, 'value' => $selectedCats])
            ->select('roles', $roleOptions, ['label' => $this->translator->trans('admin.modules.prefixes.allowed_roles'), 'multiple' => true, 'value' => $selectedRoles])
            ->toggle('auto_lock', ['label' => $this->translator->trans('admin.modules.prefixes.auto_lock'), 'checked' => $prefix->auto_lock])
            ->toggle('auto_pin', ['label' => $this->translator->trans('admin.modules.prefixes.auto_pin'), 'checked' => $prefix->auto_pin])
            ->toggle('is_active', ['label' => $this->translator->trans('admin.common.active'), 'checked' => $prefix->is_active]);

        $html = $this->view->render('admin/prefixes/edit', [
            'pageTitle' => $this->translator->trans('admin.modules.prefixes.edit_prefix'),
            'activeRoute' => 'prefixes',
            'prefix' => $prefix,
            'formHtml' => $form->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $catIds = isset($body['categories']) ? (is_array($body['categories']) ? $body['categories'] : [(int)$body['categories']]) : [];
        $roleIds = isset($body['roles']) ? (is_array($body['roles']) ? $body['roles'] : [(int)$body['roles']]) : [];

        $cmd = new UpdateThreadPrefixCommand(
            id: $id,
            name: trim((string)($body['name'] ?? '')),
            bgColor: (string)($body['bg_color'] ?? '#6366F1'),
            textColor: (string)($body['text_color'] ?? '#FFFFFF'),
            icon: !empty($body['icon']) ? (string)$body['icon'] : null,
            cssClass: !empty($body['css_class']) ? (string)$body['css_class'] : null,
            isActive: !empty($body['is_active']),
            autoLock: !empty($body['auto_lock']),
            autoPin: !empty($body['auto_pin']),
            orderNum: (int)($body['order_num'] ?? 0),
            categoryIds: array_map('intval', $catIds),
            roleIds: array_map('intval', $roleIds)
        );

        $handler = new UpdateThreadPrefixHandler($this->prefixes);
        $handler->handle($cmd);

        return new Psr7Response(302, ['Location' => route('admin.prefixes')]);
    }

    public function destroy(Psr7Request $request, int $id): Psr7Response
    {
        $cmd = new DeleteThreadPrefixCommand($id);
        $handler = new DeleteThreadPrefixHandler($this->prefixes);
        $handler->handle($cmd);

        return new Psr7Response(302, ['Location' => route('admin.prefixes')]);
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $action = (string)($body['bulk_action'] ?? '');
        $ids = (array)($body['selected_ids'] ?? []);

        foreach ($ids as $rawId) {
            $prefix = $this->prefixes->find((int)$rawId);
            if (!$prefix instanceof ThreadPrefix) {
                continue;
            }
            if ($action === 'activate') {
                $prefix->is_active = true;
                $this->prefixes->save($prefix);
            } elseif ($action === 'deactivate') {
                $prefix->is_active = false;
                $this->prefixes->save($prefix);
            } elseif ($action === 'trash' || $action === 'delete') {
                $cmd = new DeleteThreadPrefixCommand((int)$rawId);
                $handler = new DeleteThreadPrefixHandler($this->prefixes);
                $handler->handle($cmd);
            }
        }

        return new Psr7Response(302, ['Location' => route('admin.prefixes')]);
    }
}
