<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\PostRevisions\PostRevisionService;
use App\Application\Contracts\DiffRendererInterface;
use App\Domain\Entities\PostRevision;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\TableBuilder;

class AdminPostRevisionController extends AbstractAdminController
{
    public function __construct(
        private readonly PostRevisionService $revisionService,
        private readonly DiffRendererInterface $diffRenderer,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $revisions = $this->revisionService->getAllRevisions(100);

        $inspectLabel = htmlspecialchars($this->trans('admin.common.inspect'));

        $totalRevisions = count($revisions);
        $uniquePosts = count(array_unique(array_map(fn($r) => $r instanceof PostRevision ? $r->post_id : 0, $revisions)));
        $uniqueEditors = count(array_unique(array_map(fn($r) => $r instanceof PostRevision ? $r->user_id : 0, $revisions)));

        $tableBuilder = TableBuilder::create()
            ->addStatCard($this->trans('admin.modules.post_revisions.stat_total'), $totalRevisions, 'fa-clock-rotate-left', 'brand')
            ->addStatCard($this->trans('admin.modules.post_revisions.stat_posts'), $uniquePosts, 'fa-comments', 'emerald')
            ->addStatCard($this->trans('admin.modules.post_revisions.stat_editors'), $uniqueEditors, 'fa-user-pen', 'purple')
            ->addColumn('id', $this->trans('admin.common.id'), null, 'left')
            ->addColumn('post_id', $this->trans('admin.modules.post_revisions.post_id'), function($val) {
                return "<span class='font-mono text-xs font-bold text-brand-400'>#" . htmlspecialchars((string)$val) . "</span>";
            }, 'center')
            ->addColumn('editor_user_id', $this->trans('admin.modules.post_revisions.editor'), function($val) {
                return "<span class='text-white text-xs font-medium'>User #" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('edit_reason', $this->trans('admin.modules.post_revisions.reason'), function($val) {
                return "<span class='text-dark-muted text-xs'>" . htmlspecialchars((string)($val ?: '-')) . "</span>";
            })
            ->addColumn('created_at', $this->trans('admin.common.date'), function($val) {
                return "<span class='text-dark-muted text-xs font-mono'>" . htmlspecialchars((string)$val) . "</span>";
            }, 'center')
            ->addColumn('actions', $this->trans('admin.common.actions'), function($val, $row) use ($inspectLabel) {
                $viewUrl = route('admin.post_revisions.view', ['id' => $row['id']]);
                return "<div class='flex items-center justify-end gap-2'>
                    <a href='{$viewUrl}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600/20 hover:bg-brand-600 text-brand-400 hover:text-white transition-all no-underline'>{$inspectLabel}</a>
                </div>";
            }, 'right');

        foreach ($revisions as $r) {
            if ($r instanceof PostRevision) {
                $tableBuilder->addRow([
                    'id' => $r->id,
                    'post_id' => $r->post_id,
                    'editor_user_id' => $r->user_id,
                    'edit_reason' => $r->edit_reason,
                    'created_at' => $r->created_at,
                ]);
            }
        }

        return $this->render('admin/post-revisions/index', [
            'pageTitle' => $this->trans('admin.modules.post_revisions.title'),
            'activeRoute' => 'post_revisions',
            'tableHtml' => $tableBuilder->render(),
        ]);
    }

    public function view(Psr7Request $request, int $id): Psr7Response
    {
        $revision = $this->revisionService->getRevision($id);
        if ($revision === null) {
            return $this->redirect(route('admin.post_revisions'));
        }

        $post = $this->revisionService->getPost((int)$revision->post_id);
        $diffHtml = $this->diffRenderer->renderLineDiff($revision->old_content, $revision->new_content);
        $wordDiffHtml = $this->diffRenderer->renderWordDiff($revision->old_content, $revision->new_content);

        return $this->render('admin/post-revisions/view', [
            'pageTitle' => $this->trans('admin.modules.post_revisions.title'),
            'activeRoute' => 'post_revisions',
            'revision' => $revision,
            'post' => $post,
            'diffHtml' => $diffHtml,
            'wordDiffHtml' => $wordDiffHtml,
        ]);
    }

    public function revert(Psr7Request $request, int $id): Psr7Response
    {
        $userId = $this->getAuthenticatedUserId($request);
        $this->revisionService->revert($id, $userId);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.post_revisions'));
    }
}
