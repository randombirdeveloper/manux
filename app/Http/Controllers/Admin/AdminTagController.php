<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Tag;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminTagController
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
        $tags = $this->em->findBy(Tag::class, [], ['name' => 'ASC']);

        $editLabel = htmlspecialchars($this->translator->trans('admin.common.edit'));
        $deleteLabel = htmlspecialchars($this->translator->trans('admin.common.delete'));
        $confirmDel = htmlspecialchars($this->translator->trans('admin.modules.tags.confirm_delete'));

        $totalTags = count($tags);
        $activeTags = count(array_filter($tags, fn($t) => !empty($t->is_active)));
        $inactiveTags = $totalTags - $activeTags;

        $tableBuilder = TableBuilder::create()
            ->enableBulkActions(route('admin.tags.bulk'))
            ->addStatCard('Toplam Etiket', $totalTags, 'fa-tags', 'brand')
            ->addStatCard('Aktif Etiket', $activeTags, 'fa-check-circle', 'emerald')
            ->addStatCard('Pasif Etiket', $inactiveTags, 'fa-ban', 'purple')
            ->addColumn('id', $this->translator->trans('admin.common.id'), null, 'left')
            ->addColumn('name', $this->translator->trans('admin.modules.tags.name'), function($val, $row) {
                $color = htmlspecialchars((string)($row['color'] ?? '#3b82f6'));
                $displayName = str_starts_with((string)$val, 'seed.') ? $this->translator->trans((string)$val) : (string)$val;
                return "<span class='tag-color-preview inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold' data-tag-color='{$color}'><i class='fa-solid fa-tag text-[10px]'></i>" . htmlspecialchars($displayName) . "</span>";
            })
            ->addColumn('slug', $this->translator->trans('admin.modules.tags.slug'), function($val) {
                return "<span class='font-mono text-xs text-dark-muted'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('status', $this->translator->trans('admin.common.status'), function($val) {
                if (!empty($val)) {
                    return "<span class='inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20'><span class='w-1.5 h-1.5 rounded-full bg-emerald-400'></span>" . htmlspecialchars(__('admin.common.active')) . "</span>";
                }
                return "<span class='inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-purple-500/10 text-purple-400 border border-purple-500/20'><span class='w-1.5 h-1.5 rounded-full bg-purple-400'></span>" . htmlspecialchars(__('admin.common.inactive')) . "</span>";
            })
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function($val, $row) use ($editLabel, $deleteLabel, $confirmDel) {
                $editUrl = route('admin.tags.edit', ['id' => $row['id']]);
                $delUrl = route('admin.tags.delete', ['id' => $row['id']]);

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

        foreach ($tags as $t) {
            $tagName = str_starts_with((string)$t->name, 'seed.') ? $this->translator->trans((string)$t->name) : $t->name;
            $tableBuilder->addRow([
                'id' => $t->id,
                'name' => $tagName,
                'slug' => $t->slug,
                'color' => $t->color ?? '#3b82f6',
                'status' => !empty($t->is_active),
            ]);
        }

        $html = $this->view->render('admin/tags/index', [
            'pageTitle' => $this->translator->trans('admin.modules.tags.title'),
            'activeRoute' => 'tags',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        $html = $this->view->render('admin/tags/add', [
            'pageTitle' => $this->translator->trans('admin.modules.tags.create_tag'),
            'activeRoute' => 'tags',
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $name = trim((string)($body['name'] ?? ''));

        if ($name !== '') {
            $tag = new Tag();
            $tag->name = $name;
            $tag->slug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
            $tag->color = (string)($body['color'] ?? '#3b82f6');
            $tag->is_active = array_key_exists('is_active', $body) ? !empty($body['is_active']) : true;

            $this->em->persist($tag);
            $this->em->flush();
        }

        return new Psr7Response(302, ['Location' => route('admin.tags')]);
    }

    public function edit(Psr7Request $request, int $id): Psr7Response
    {
        $tag = $this->em->find(Tag::class, $id);
        if (!$tag instanceof Tag) {
            return new Psr7Response(302, ['Location' => route('admin.tags')]);
        }

        $html = $this->view->render('admin/tags/edit', [
            'pageTitle' => $this->translator->trans('admin.modules.tags.edit_tag') . ': ' . htmlspecialchars($tag->name),
            'activeRoute' => 'tags',
            'tag' => $tag,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        $tag = $this->em->find(Tag::class, $id);
        if (!$tag instanceof Tag) {
            return new Psr7Response(302, ['Location' => route('admin.tags')]);
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        if (!empty($body['name'])) {
            $tag->name = (string)$body['name'];
            $tag->slug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $tag->name), '-'));
        }
        if (!empty($body['color'])) {
            $tag->color = (string)$body['color'];
        }
        $tag->is_active = !empty($body['is_active']);

        $this->em->persist($tag);
        $this->em->flush();

        return new Psr7Response(302, ['Location' => route('admin.tags')]);
    }

    public function delete(Psr7Request $request, int $id): Psr7Response
    {
        $tag = $this->em->find(Tag::class, $id);
        if ($tag instanceof Tag) {
            $this->em->delete($tag);
        }

        return new Psr7Response(302, ['Location' => route('admin.tags')]);
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $action = (string)($body['bulk_action'] ?? '');
        $ids = (array)($body['selected_ids'] ?? []);

        foreach ($ids as $rawId) {
            $tag = $this->em->find(Tag::class, (int)$rawId);
            if (!$tag instanceof Tag) {
                continue;
            }
            if ($action === 'activate') {
                $tag->is_active = true;
                $this->em->persist($tag);
            } elseif ($action === 'deactivate') {
                $tag->is_active = false;
                $this->em->persist($tag);
            } elseif ($action === 'trash' || $action === 'delete') {
                $this->em->delete($tag);
            }
        }
        $this->em->flush();

        return new Psr7Response(302, ['Location' => route('admin.tags')]);
    }
}
