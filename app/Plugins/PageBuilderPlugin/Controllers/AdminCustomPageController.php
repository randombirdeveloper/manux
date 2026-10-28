<?php

declare(strict_types=1);

namespace App\Plugins\PageBuilderPlugin\Controllers;

use App\Form\FormBuilder;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Experience\Domain\Repository\CustomPageRepositoryInterface;
use App\Plugins\PageBuilderPlugin\Entities\CustomPage;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminCustomPageController
{
    private CustomPageRepositoryInterface $pages;
    private TemplateEngine $view;
    private Translator $translator;

    public function __construct(
        ?CustomPageRepositoryInterface $pages = null,
        ?TemplateEngine $view = null,
        ?Translator $translator = null
    ) {
        $this->pages = $pages ?? app(CustomPageRepositoryInterface::class);
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $pages = $this->pages->findAll();

        $editLabel = htmlspecialchars($this->translator->trans('admin.common.edit'));
        $deleteLabel = htmlspecialchars($this->translator->trans('admin.common.delete'));
        $viewLabel = htmlspecialchars($this->translator->trans('admin.common.view'));
        $confirmDel = htmlspecialchars($this->translator->trans('plugins.page_builder.confirm_delete'));

        $totalPages = count($pages);
        $publishedPages = count(array_filter($pages, fn ($p) => $p instanceof CustomPage && !empty($p->is_published)));
        $draftPages = $totalPages - $publishedPages;

        $tableBuilder = TableBuilder::create()
            ->enableBulkActions(route('admin.custom_pages.bulk'))
            ->addStatCard($this->translator->trans('plugins.page_builder.stat_total_pages'), $totalPages, 'fa-file-lines', 'brand')
            ->addStatCard($this->translator->trans('plugins.page_builder.stat_published_pages'), $publishedPages, 'fa-circle-check', 'emerald')
            ->addStatCard($this->translator->trans('plugins.page_builder.stat_draft_pages'), $draftPages, 'fa-file-pen', 'amber')
            ->addColumn('id', $this->translator->trans('admin.common.id'), null, 'left')
            ->addColumn('title', $this->translator->trans('plugins.page_builder.page_title'), function ($val, $row) {
                return "<span class='text-white font-bold'>" . htmlspecialchars((string)$val) . "</span><br><span class='text-[11px] text-dark-muted font-mono'>/pages/" . htmlspecialchars((string)$row['slug']) . "</span>";
            })
            ->addColumn('status', $this->translator->trans('admin.common.status'), function ($val) {
                return $val
                    ? "<span class='px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20'>" . htmlspecialchars($this->translator->trans('admin.common.active')) . "</span>"
                    : "<span class='px-2 py-0.5 rounded text-[11px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20'>" . htmlspecialchars($this->translator->trans('admin.common.inactive')) . "</span>";
            }, 'center')
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function ($val, $row) use ($editLabel, $deleteLabel, $viewLabel, $confirmDel) {
                $editUrl = route('admin.custom_pages.edit', ['id' => $row['id']]);
                $delUrl = route('admin.custom_pages.delete', ['id' => $row['id']]);
                $viewUrl = route('custom_pages.show', ['slug' => (string)$row['slug']]);

                return "<div class='flex items-center justify-end gap-2'>
                    <a href='{$viewUrl}' target='_blank' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg hover:bg-dark-border text-white transition-all no-underline'>{$viewLabel}</a>
                    <a href='{$editUrl}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600 hover:bg-brand-700 text-white transition-all shadow-sm shadow-brand-600/30 inline-flex items-center gap-1.5 no-underline'>
                        <i class='fa-solid fa-pen-to-square text-[11px]'></i>
                        <span>{$editLabel}</span>
                    </a>
                    <form action='{$delUrl}' method='POST' class='inline' data-confirm='{$confirmDel}' " . confirmation_dataset($delUrl, 'DELETE') . ">" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all'>{$deleteLabel}</button>
                    </form>
                </div>";
            }, 'right');

        foreach ($pages as $p) {
            if ($p instanceof CustomPage) {
                $tableBuilder->addRow([
                    'id' => $p->id,
                    'title' => $p->title,
                    'slug' => $p->slug,
                    'status' => $p->is_published,
                ]);
            }
        }

        $createUrl = route('admin.custom_pages.add');
        $html = $this->view->render('admin/custom_pages/index', [
            'pageTitle' => $this->translator->trans('plugins.page_builder.title'),
            'activeRoute' => 'custom_pages',
            'tableHtml' => $tableBuilder->render(),
            'createUrl' => $createUrl,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        $form = FormBuilder::create(route('admin.custom_pages.store'), 'POST')
            ->setSubmitLabel($this->translator->trans('admin.common.create'))
            ->text('title', ['label' => $this->translator->trans('plugins.page_builder.page_title'), 'required' => true])
            ->text('slug', ['label' => $this->translator->trans('plugins.page_builder.page_slug')])
            ->textarea('content', ['label' => $this->translator->trans('plugins.page_builder.content'), 'rows' => 8])
            ->textarea('layout_data', ['label' => $this->translator->trans('plugins.page_builder.layout_data'), 'rows' => 6])
            ->text('meta_title', ['label' => $this->translator->trans('plugins.page_builder.meta_title')])
            ->textarea('meta_description', ['label' => $this->translator->trans('plugins.page_builder.meta_description'), 'rows' => 2])
            ->text('meta_keywords', ['label' => $this->translator->trans('plugins.page_builder.meta_keywords')])
            ->toggle('is_published', ['label' => $this->translator->trans('plugins.page_builder.published'), 'checked' => true]);

        $html = $this->view->render('admin/custom_pages/add', [
            'pageTitle' => $this->translator->trans('plugins.page_builder.create_page'),
            'activeRoute' => 'custom_pages',
            'formHtml' => $form->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $title = trim((string)($body['title'] ?? ''));
        $slug = trim((string)($body['slug'] ?? ''));

        if ($slug === '') {
            $slug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
        }

        if ($title !== '' && $slug !== '') {
            $page = new CustomPage();
            $page->title = $title;
            $page->slug = $slug;
            $page->content_json = (string)($body['content'] ?? '');
            $layoutRaw = trim((string)($body['layout_data'] ?? ''));
            if ($layoutRaw !== '') {
                $decoded = json_decode($layoutRaw, true);
                if (is_array($decoded)) {
                    $page->layout_data = json_encode($decoded, JSON_UNESCAPED_UNICODE) ?: null;
                }
            }
            $page->meta_title = !empty($body['meta_title']) ? (string)$body['meta_title'] : null;
            $page->meta_description = !empty($body['meta_description']) ? (string)$body['meta_description'] : null;
            $page->meta_keywords = !empty($body['meta_keywords']) ? (string)$body['meta_keywords'] : null;
            $page->is_published = !empty($body['is_published']);

            $this->pages->save($page);
        }

        return new Psr7Response(302, ['Location' => route('admin.custom_pages')]);
    }

    public function edit(Psr7Request $request, int $id): Psr7Response
    {
        $page = $this->pages->find($id);
        if (!$page instanceof CustomPage) {
            return new Psr7Response(302, ['Location' => route('admin.custom_pages')]);
        }

        $form = FormBuilder::create(route('admin.custom_pages.update', ['id' => $page->id]), 'POST')
            ->setSubmitLabel($this->translator->trans('admin.common.save'))
            ->text('title', ['label' => $this->translator->trans('plugins.page_builder.page_title'), 'value' => $page->title, 'required' => true])
            ->text('slug', ['label' => $this->translator->trans('plugins.page_builder.page_slug'), 'value' => $page->slug, 'required' => true])
            ->textarea('content', ['label' => $this->translator->trans('plugins.page_builder.content'), 'value' => $page->content_json ?? '', 'rows' => 8])
            ->textarea('layout_data', ['label' => $this->translator->trans('plugins.page_builder.layout_data'), 'value' => $page->layout_data ?? '', 'rows' => 6])
            ->text('meta_title', ['label' => $this->translator->trans('plugins.page_builder.meta_title'), 'value' => $page->meta_title ?? ''])
            ->textarea('meta_description', ['label' => $this->translator->trans('plugins.page_builder.meta_description'), 'value' => $page->meta_description ?? '', 'rows' => 2])
            ->text('meta_keywords', ['label' => $this->translator->trans('plugins.page_builder.meta_keywords'), 'value' => $page->meta_keywords ?? ''])
            ->toggle('is_published', ['label' => $this->translator->trans('plugins.page_builder.published'), 'checked' => $page->is_published]);

        $html = $this->view->render('admin/custom_pages/edit', [
            'pageTitle' => $this->translator->trans('plugins.page_builder.edit_page'),
            'activeRoute' => 'custom_pages',
            'page' => $page,
            'formHtml' => $form->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        $page = $this->pages->find($id);
        if ($page instanceof CustomPage) {
            $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
            $page->title = trim((string)($body['title'] ?? $page->title));
            $page->slug = trim((string)($body['slug'] ?? $page->slug));
            $page->content_json = (string)($body['content'] ?? $page->content_json);
            if (array_key_exists('layout_data', $body)) {
                $layoutRaw = trim((string)$body['layout_data']);
                if ($layoutRaw === '') {
                    $page->layout_data = null;
                } else {
                    $decoded = json_decode($layoutRaw, true);
                    if (is_array($decoded)) {
                        $page->layout_data = json_encode($decoded, JSON_UNESCAPED_UNICODE) ?: null;
                    }
                }
            }
            $page->meta_title = !empty($body['meta_title']) ? (string)$body['meta_title'] : null;
            $page->meta_description = !empty($body['meta_description']) ? (string)$body['meta_description'] : null;
            $page->meta_keywords = !empty($body['meta_keywords']) ? (string)$body['meta_keywords'] : null;
            $page->is_published = !empty($body['is_published']);
            $page->updated_at = date('Y-m-d H:i:s');

            $this->pages->save($page);
        }

        return new Psr7Response(302, ['Location' => route('admin.custom_pages')]);
    }

    public function destroy(Psr7Request $request, int $id): Psr7Response
    {
        $page = $this->pages->find($id);
        if ($page instanceof CustomPage) {
            $this->pages->delete($page);
        }

        return new Psr7Response(302, ['Location' => route('admin.custom_pages')]);
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $action = (string)($body['bulk_action'] ?? '');
        $ids = (array)($body['selected_ids'] ?? []);

        foreach ($ids as $rawId) {
            $page = $this->pages->find((int)$rawId);
            if (!$page instanceof CustomPage) {
                continue;
            }
            if ($action === 'activate') {
                $page->is_published = true;
                $this->pages->save($page);
            } elseif ($action === 'deactivate') {
                $page->is_published = false;
                $this->pages->save($page);
            } elseif ($action === 'trash' || $action === 'delete') {
                $this->pages->delete($page);
            }
        }

        return new Psr7Response(302, ['Location' => route('admin.custom_pages')]);
    }
}
