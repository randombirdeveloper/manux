<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Tags\TagCommandService;
use App\Application\Admin\Tags\TagQueryService;
use App\Domain\Entities\Tag;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\TableBuilder;

class AdminTagController extends AbstractAdminController
{
    public function __construct(
        private readonly TagCommandService $commands,
        private readonly TagQueryService $queries,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $tags = $this->queries->getAllTags();

        $editLabel = sanitize($this->trans('admin.common.edit'));
        $deleteLabel = sanitize($this->trans('admin.common.delete'));
        $confirmDel = sanitize($this->trans('admin.modules.tags.confirm_delete'));

        $totalTags = count($tags);
        $activeTags = count(array_filter($tags, fn ($t) => $t instanceof Tag && !empty($t->is_active)));
        $inactiveTags = $totalTags - $activeTags;

        $tableBuilder = TableBuilder::create()
            ->enableBulkActions(route('admin.tags.bulk'), [
                ['value' => 'activate', 'label' => __('admin.common.bulk_activate')],
                ['value' => 'deactivate', 'label' => __('admin.common.bulk_deactivate')],
                ['value' => 'delete', 'label' => __('admin.common.bulk_delete')],
            ])
            ->addStatCard($this->trans('admin.modules.tags.stat_total'), $totalTags, 'fa-tags', 'brand')
            ->addStatCard($this->trans('admin.modules.tags.stat_active'), $activeTags, 'fa-check-circle', 'emerald')
            ->addStatCard($this->trans('admin.modules.tags.stat_inactive'), $inactiveTags, 'fa-ban', 'purple')
            ->addColumn('id', $this->trans('admin.common.id'), null, 'left')
            ->addColumn('name', $this->trans('admin.modules.tags.name'), function ($val, $row) {
                $color = sanitize((string)($row['color'] ?? '#3b82f6'));
                $displayName = str_starts_with((string)$val, 'seed.') ? $this->trans((string)$val) : (string)$val;
                return "<span class='tag-color-preview inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold' data-tag-color='{$color}'><i class='fa-solid fa-tag text-[10px]'></i>" . sanitize($displayName) . "</span>";
            })
            ->addColumn('slug', $this->trans('admin.modules.tags.slug'), function ($val) {
                return "<span class='font-mono text-xs text-dark-muted'>" . sanitize((string)$val) . "</span>";
            })
            ->addColumn('status', $this->trans('admin.common.status'), function ($val) {
                if (!empty($val)) {
                    return "<span class='inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20'><span class='w-1.5 h-1.5 rounded-full bg-emerald-400'></span>" . sanitize(__('admin.common.active')) . "</span>";
                }
                return "<span class='inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-purple-500/10 text-purple-400 border border-purple-500/20'><span class='w-1.5 h-1.5 rounded-full bg-purple-400'></span>" . sanitize(__('admin.common.inactive')) . "</span>";
            })
            ->addColumn('actions', $this->trans('admin.common.actions'), function ($val, $row) use ($editLabel, $deleteLabel, $confirmDel) {
                $editUrl = route('admin.tags.edit', ['id' => $row['id']]);
                $delUrl = route('admin.tags.delete', ['id' => $row['id']]);
                return "<div class='flex items-center justify-end gap-2'>
                    <a href='{$editUrl}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600/20 hover:bg-brand-600 text-brand-400 hover:text-white transition-all no-underline'>{$editLabel}</a>
                    <form action='{$delUrl}' method='POST' class='inline' data-confirm='{$confirmDel}' " . confirmation_dataset($delUrl, 'DELETE') . ">" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all'>{$deleteLabel}</button>
                    </form>
                </div>";
            }, 'right');

        foreach ($tags as $t) {
            if ($t instanceof Tag) {
                $tableBuilder->addRow([
                    'id' => $t->id,
                    'name' => $t->name,
                    'slug' => $t->slug,
                    'color' => $t->color,
                    'status' => $t->is_active,
                ]);
            }
        }

        return $this->render('admin/tags/index', [
            'pageTitle' => $this->trans('admin.modules.tags.title'),
            'activeRoute' => 'tags',
            'tableHtml' => $tableBuilder->render(),
        ]);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        return $this->render('admin/tags/add', [
            'pageTitle' => $this->trans('admin.modules.tags.create_tag'),
            'activeRoute' => 'tags',
        ]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $name = trim((string)($body['name'] ?? ''));

        if ($name !== '') {
            $color = (string)($body['color'] ?? '#3b82f6');
            $isActive = array_key_exists('is_active', $body) ? !empty($body['is_active']) : true;
            $this->commands->createTag($name, $color, $isActive);
            $this->flashSuccess($this->trans('admin.common.success'));
        }

        return $this->redirect(route('admin.tags'));
    }

    public function edit(Psr7Request $request, int $id): Psr7Response
    {
        $tag = $this->queries->getTag($id);
        if ($tag === null) {
            return $this->redirect(route('admin.tags'));
        }

        $displayName = str_starts_with((string)$tag->name, 'seed.') ? $this->trans((string)$tag->name) : (string)$tag->name;

        return $this->render('admin/tags/edit', [
            'pageTitle' => $this->trans('admin.modules.tags.edit_tag') . ': ' . sanitize($displayName),
            'activeRoute' => 'tags',
            'tag' => $tag,
        ]);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $tag = $this->commands->updateTag($id, $body);
        if ($tag !== null) {
            $this->flashSuccess($this->trans('admin.common.success'));
        }

        return $this->redirect(route('admin.tags'));
    }

    public function delete(Psr7Request $request, int $id): Psr7Response
    {
        $this->commands->deleteTag($id);
        $this->flashSuccess($this->trans('admin.common.success'));
        return $this->redirect(route('admin.tags'));
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $action = (string)($body['bulk_action'] ?? '');
        $ids = (array)($body['selected_ids'] ?? []);

        $this->commands->bulkAction($action, $ids);
        return $this->redirect(route('admin.tags'));
    }
}
