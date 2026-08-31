<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\DiffRendererInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Post;
use App\Domain\Entities\PostRevision;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminPostRevisionController
{
    private EntityStoreInterface $em;
    private TemplateEngine $view;
    private Translator $translator;
    private DiffRendererInterface $diffRenderer;

    public function __construct(
        ?EntityStoreInterface $em = null,
        ?TemplateEngine $view = null,
        ?Translator $translator = null,
        ?DiffRendererInterface $diffRenderer = null
    ) {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->diffRenderer = $diffRenderer ?? (function_exists('app') && app()->has(DiffRendererInterface::class) ? app(DiffRendererInterface::class) : new class implements DiffRendererInterface {
            public function renderLineDiff(string $oldText, string $newText): string {
                return "<pre class='font-mono text-sm bg-slate-900 text-slate-100 p-4 rounded-lg overflow-x-auto whitespace-pre-wrap'>" . htmlspecialchars($newText, ENT_QUOTES, 'UTF-8') . "</pre>";
            }
            public function renderWordDiff(string $oldText, string $newText): string {
                return "<pre class='font-mono text-sm bg-slate-900 text-slate-100 p-4 rounded-lg overflow-x-auto whitespace-pre-wrap'>" . htmlspecialchars($newText, ENT_QUOTES, 'UTF-8') . "</pre>";
            }
        });
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $revisions = $this->em->findBy(PostRevision::class, [], ['id' => 'DESC'], 100);

        $inspectLabel = htmlspecialchars($this->translator->trans('admin.common.inspect'));

        $totalRevisions = count($revisions);
        $uniquePosts = count(array_unique(array_map(fn($r) => $r->post_id, $revisions)));
        $uniqueEditors = count(array_unique(array_map(fn($r) => $r->user_id, $revisions)));

        $tableBuilder = TableBuilder::create()
            ->addStatCard('Gönderi Revizyonu', $totalRevisions, 'fa-clock-rotate-left', 'brand')
            ->addStatCard('Revize Edilen Konu', $uniquePosts, 'fa-comments', 'emerald')
            ->addStatCard('Farklı Editörler', $uniqueEditors, 'fa-user-pen', 'purple')
            ->addColumn('id', $this->translator->trans('admin.common.id'), null, 'left')
            ->addColumn('post_id', $this->translator->trans('admin.modules.post_revisions.post_id'), function($val) {
                return "<span class='font-mono text-xs font-bold text-brand-400'>#" . htmlspecialchars((string)$val) . "</span>";
            }, 'center')
            ->addColumn('editor_user_id', $this->translator->trans('admin.modules.post_revisions.editor'), function($val) {
                return "<span class='text-white text-xs font-medium'>User #" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('edit_reason', $this->translator->trans('admin.modules.post_revisions.reason'), function($val) {
                return "<span class='text-dark-muted text-xs'>" . htmlspecialchars((string)($val ?: '-')) . "</span>";
            })
            ->addColumn('created_at', $this->translator->trans('admin.common.date'), function($val) {
                return "<span class='text-dark-muted text-xs font-mono'>" . htmlspecialchars((string)$val) . "</span>";
            }, 'center')
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function($val, $row) use ($inspectLabel) {
                $viewUrl = route('admin.post_revisions.view', ['id' => $row['id']]);
                return "<div class='flex items-center justify-end gap-2'>
                    <a href='{$viewUrl}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600/20 hover:bg-brand-600 text-brand-400 hover:text-white transition-all no-underline'>{$inspectLabel}</a>
                </div>";
            }, 'right');

        foreach ($revisions as $r) {
            $tableBuilder->addRow([
                'id' => $r->id,
                'post_id' => $r->post_id,
                'editor_user_id' => $r->user_id,
                'edit_reason' => $r->edit_reason,
                'created_at' => $r->created_at,
            ]);
        }

        $html = $this->view->render('admin/post-revisions/index', [
            'pageTitle' => $this->translator->trans('admin.modules.post_revisions.title'),
            'activeRoute' => 'post_revisions',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function view(Psr7Request $request, int $id): Psr7Response
    {
        $revision = $this->em->find(PostRevision::class, $id);
        if (!$revision instanceof PostRevision) {
            return new Psr7Response(302, ['Location' => route('admin.post_revisions')], '');
        }

        $post = $this->em->find(Post::class, $revision->post_id);
        $diffHtml = $this->diffRenderer->renderLineDiff($revision->old_content, $revision->new_content);
        $wordDiffHtml = $this->diffRenderer->renderWordDiff($revision->old_content, $revision->new_content);

        $html = $this->view->render('admin/post-revisions/view', [
            'pageTitle' => $this->translator->trans('admin.modules.post_revisions.title'),
            'activeRoute' => 'post_revisions',
            'revision' => $revision,
            'post' => $post,
            'diffHtml' => $diffHtml,
            'wordDiffHtml' => $wordDiffHtml,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function revert(Psr7Request $request, int $id): Psr7Response
    {
        $revision = $this->em->find(PostRevision::class, $id);
        if ($revision instanceof PostRevision) {
            $post = $this->em->find(Post::class, $revision->post_id);
            if ($post instanceof Post) {
                $newRev = new PostRevision();
                $newRev->post_id = $post->id ?? 0;
                $newRev->user_id = (int)($_SESSION['user_id'] ?? 1);
                $newRev->old_content = $post->content;
                $newRev->new_content = $revision->old_content;
                $newRev->edit_reason = $this->translator->trans('admin.modules.post_revisions.revert_reason', ['id' => (string)$revision->id]);
                $newRev->created_at = date('Y-m-d H:i:s');
                $this->em->persist($newRev);

                $post->content = $revision->old_content;
                $post->updated_at = date('Y-m-d H:i:s');
                $this->em->persist($post);
                $this->em->flush();
            }
        }

        return new Psr7Response(302, ['Location' => route('admin.post_revisions')], '');
    }
}
