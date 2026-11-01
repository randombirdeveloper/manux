<?php

declare(strict_types=1);

namespace App\Plugins\ProfileDecorationPlugin\Controllers;

use App\Domain\Entities\Role;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
use App\Form\FormBuilder;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Experience\Domain\Repository\ProfileDecorationRepositoryInterface;
use App\Plugins\ProfileDecorationPlugin\Entities\AvatarFrame;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminAvatarFrameController
{
    private ?ProfileDecorationRepositoryInterface $repository;
    private TemplateEngine $view;
    private Translator $translator;
    private RoleRepositoryInterface $roles;

    public function __construct(
        mixed $repository = null,
        ?TemplateEngine $view = null,
        ?Translator $translator = null,
        ?RoleRepositoryInterface $roles = null
    ) {
        if ($repository instanceof ProfileDecorationRepositoryInterface) {
            $this->repository = $repository;
        } elseif (function_exists('app') && app()->has(ProfileDecorationRepositoryInterface::class)) {
            $this->repository = app(ProfileDecorationRepositoryInterface::class);
        } else {
            $created = \App\Infrastructure\Persistence\RepositoryFactory::create('App\Modules\Experience\Infrastructure\Persistence\DatabaseProfileDecorationRepository', $repository);
            $this->repository = $created instanceof ProfileDecorationRepositoryInterface ? $created : null;
        }

        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->roles = $roles ?? app(RoleRepositoryInterface::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $frames = $this->repository->findAllFrames();

        $editLabel = htmlspecialchars($this->translator->trans('admin.common.edit'));
        $deleteLabel = htmlspecialchars($this->translator->trans('admin.common.delete'));
        $confirmDel = htmlspecialchars($this->translator->trans('plugins.profile_decoration.confirm_delete'));

        $tableBuilder = TableBuilder::create()
            ->addColumn('id', $this->translator->trans('admin.common.id'), null, 'left')
            ->addColumn('preview', $this->translator->trans('plugins.profile_decoration.preview'), function ($val, $row) {
                $asset = htmlspecialchars((string)$row['asset_path'], ENT_QUOTES, 'UTF-8');
                return "<div class='w-10 h-10 rounded-full border border-dark-border bg-dark-bg relative flex items-center justify-center overflow-hidden'>
                    <img src='{$asset}' alt='Frame' class='w-full h-full object-contain'>
                </div>";
            }, 'center')
            ->addColumn('name', $this->translator->trans('plugins.profile_decoration.frame_name'), function ($val) {
                return "<span class='text-white font-bold'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('min_reputation', $this->translator->trans('plugins.profile_decoration.required_reputation'), function ($val) {
                return "<span class='font-mono text-xs text-brand-400 bg-brand-600/10 px-2 py-0.5 rounded'>{$val} RP</span>";
            }, 'center')
            ->addColumn('status', $this->translator->trans('admin.common.status'), function ($val) {
                return $val
                    ? "<span class='px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20'>" . htmlspecialchars($this->translator->trans('admin.common.active')) . "</span>"
                    : "<span class='px-2 py-0.5 rounded text-[11px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20'>" . htmlspecialchars($this->translator->trans('admin.common.inactive')) . "</span>";
            }, 'center')
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function ($val, $row) use ($editLabel, $deleteLabel, $confirmDel) {
                $editUrl = route('admin.avatar_frames.edit', ['id' => $row['id']]);
                $delUrl = route('admin.avatar_frames.delete', ['id' => $row['id']]);

                return "<div class='flex items-center justify-end gap-2'>
                    <a href='{$editUrl}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600/20 hover:bg-brand-600 text-brand-400 hover:text-white transition-all no-underline'>{$editLabel}</a>
                    <form action='{$delUrl}' method='POST' class='inline' data-confirm='{$confirmDel}' " . confirmation_dataset($delUrl, 'DELETE') . ">" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all'>{$deleteLabel}</button>
                    </form>
                </div>";
            }, 'right');

        foreach ($frames as $f) {
            if ($f instanceof AvatarFrame) {
                $tableBuilder->addRow([
                    'id' => $f->id,
                    'name' => $f->name,
                    'asset_path' => $f->asset_path,
                    'min_reputation' => $f->min_reputation,
                    'status' => $f->is_active,
                ]);
            }
        }

        $allRoles = $this->roles->findAll();
        $roleOptions = ['0' => $this->translator->trans('plugins.profile_decoration.any_role')];
        foreach ($allRoles as $role) {
            if ($role instanceof Role && $role->id !== null) {
                $roleOptions[(string)$role->id] = $role->name;
            }
        }

        $form = FormBuilder::create(route('admin.avatar_frames.store'), 'POST')
            ->setSubmitLabel($this->translator->trans('plugins.profile_decoration.add_frame'))
            ->text('name', ['label' => $this->translator->trans('plugins.profile_decoration.frame_name'), 'required' => true])
            ->text('asset_path', ['label' => $this->translator->trans('plugins.profile_decoration.asset_path'), 'required' => true])
            ->text('css_class', ['label' => $this->translator->trans('plugins.profile_decoration.css_class')])
            ->number('min_reputation', ['label' => $this->translator->trans('plugins.profile_decoration.required_reputation'), 'value' => '0'])
            ->select('role_id', $roleOptions, ['label' => $this->translator->trans('plugins.profile_decoration.required_role')])
            ->toggle('is_active', ['label' => $this->translator->trans('admin.common.active'), 'checked' => true]);

        $html = $this->view->render('admin/avatar_frames/index', [
            'pageTitle' => $this->translator->trans('plugins.profile_decoration.admin_title'),
            'activeRoute' => 'avatar_frames',
            'tableHtml' => $tableBuilder->render(),
            'formHtml' => $form->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $name = trim((string)($body['name'] ?? ''));
        $assetPath = trim((string)($body['asset_path'] ?? ''));

        if ($name !== '' && $assetPath !== '') {
            $frame = new AvatarFrame();
            $frame->name = $name;
            $frame->asset_path = $assetPath;
            $frame->css_class = !empty($body['css_class']) ? (string)$body['css_class'] : null;
            $frame->min_reputation = max(0, (int)($body['min_reputation'] ?? 0));
            $roleId = (int)($body['role_id'] ?? 0);
            $frame->role_id = $roleId > 0 ? $roleId : null;
            $frame->is_active = !empty($body['is_active']);

            $this->repository->saveFrame($frame);
        }

        return new Psr7Response(302, ['Location' => route('admin.avatar_frames')]);
    }

    public function edit(Psr7Request $request, int $id): Psr7Response
    {
        $frame = $this->repository->findFrameById($id);
        if (!$frame instanceof AvatarFrame) {
            return new Psr7Response(302, ['Location' => route('admin.avatar_frames')]);
        }

        $allRoles = $this->roles->findAll();
        $roleOptions = ['0' => $this->translator->trans('plugins.profile_decoration.any_role')];
        foreach ($allRoles as $role) {
            if ($role instanceof Role && $role->id !== null) {
                $roleOptions[(string)$role->id] = $role->name;
            }
        }

        $form = FormBuilder::create(route('admin.avatar_frames.update', ['id' => $frame->id]), 'POST')
            ->setSubmitLabel($this->translator->trans('admin.common.save'))
            ->text('name', ['label' => $this->translator->trans('plugins.profile_decoration.frame_name'), 'value' => $frame->name, 'required' => true])
            ->text('asset_path', ['label' => $this->translator->trans('plugins.profile_decoration.asset_path'), 'value' => $frame->asset_path, 'required' => true])
            ->text('css_class', ['label' => $this->translator->trans('plugins.profile_decoration.css_class'), 'value' => $frame->css_class ?? ''])
            ->number('min_reputation', ['label' => $this->translator->trans('plugins.profile_decoration.required_reputation'), 'value' => (string)$frame->min_reputation])
            ->select('role_id', $roleOptions, ['label' => $this->translator->trans('plugins.profile_decoration.required_role'), 'value' => (string)($frame->role_id ?? 0)])
            ->toggle('is_active', ['label' => $this->translator->trans('admin.common.active'), 'checked' => $frame->is_active]);

        $html = $this->view->render('admin/avatar_frames/edit', [
            'pageTitle' => $this->translator->trans('plugins.profile_decoration.edit_frame'),
            'activeRoute' => 'avatar_frames',
            'frame' => $frame,
            'formHtml' => $form->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        $frame = $this->repository->findFrameById($id);
        if ($frame instanceof AvatarFrame) {
            $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
            $frame->name = trim((string)($body['name'] ?? $frame->name));
            $frame->asset_path = trim((string)($body['asset_path'] ?? $frame->asset_path));
            $frame->css_class = !empty($body['css_class']) ? (string)$body['css_class'] : null;
            $frame->min_reputation = max(0, (int)($body['min_reputation'] ?? $frame->min_reputation));
            $roleId = (int)($body['role_id'] ?? 0);
            $frame->role_id = $roleId > 0 ? $roleId : null;
            $frame->is_active = !empty($body['is_active']);

            $this->repository->saveFrame($frame);
        }

        return new Psr7Response(302, ['Location' => route('admin.avatar_frames')]);
    }

    public function destroy(Psr7Request $request, int $id): Psr7Response
    {
        $frame = $this->repository->findFrameById($id);
        if ($frame instanceof AvatarFrame) {
            $this->repository->deleteFrame($frame);
        }

        return new Psr7Response(302, ['Location' => route('admin.avatar_frames')]);
    }
}
