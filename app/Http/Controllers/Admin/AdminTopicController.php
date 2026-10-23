<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Topics\TopicCommandService;
use App\Application\Admin\Topics\TopicQueryService;
use App\Domain\Entities\User;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\TableBuilder;

class AdminTopicController extends AbstractAdminController
{
    public function __construct(
        private readonly TopicCommandService $commands,
        private readonly TopicQueryService $queries,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $queryParams = $request->getQueryParams();
        $perPage = $this->sanitizePerPage($queryParams['per_page'] ?? 10);
        $stats = $this->queries->getStats();
        $totalTopics = (int)($stats['totalTopics'] ?? 0);
        $totalPages = max(1, (int)ceil($totalTopics / $perPage));
        $page = min($totalPages, max(1, (int)($queryParams['page'] ?? 1)));

        $paginated = $this->queries->getPaginatedTopics($page, $perPage);
        $threads = (array)($paginated['items'] ?? []);
        $dbUsers = $this->queries->getAllUsers();
        $usersMap = [];
        foreach ($dbUsers as $u) {
            if ($u instanceof User && $u->id !== null) {
                $usersMap[$u->id] = $u;
            }
        }

        $lockLabel = sanitize($this->trans('admin.modules.topics.lock'));
        $unlockLabel = sanitize($this->trans('admin.modules.topics.unlock'));
        $deleteLabel = sanitize($this->trans('admin.common.delete'));
        $editLabel = sanitize($this->trans('admin.common.edit'));
        $openLabel = sanitize($this->trans('admin.common.open'));
        $confirmDelete = sanitize($this->trans('admin.modules.topics.confirm_delete'));

        $tableBuilder = TableBuilder::create()
            ->addStatCard($this->trans('admin.modules.topics.stat_total'), $totalTopics, 'fa-comments', 'brand')
            ->addStatCard($this->trans('admin.modules.topics.stat_pinned'), (int)($stats['pinnedTopics'] ?? 0), 'fa-thumbtack', 'emerald')
            ->addStatCard($this->trans('admin.modules.topics.stat_locked'), (int)($stats['lockedTopics'] ?? 0), 'fa-lock', 'amber')
            ->addStatCard($this->trans('admin.modules.topics.stat_replies'), (int)($stats['totalReplies'] ?? 0), 'fa-reply-all', 'purple')
            ->addColumn('id', $this->trans('admin.common.id'), null, 'left')
            ->addColumn('title', $this->trans('admin.modules.topics.topic_title'), function ($val) {
                return "<span class='text-white font-bold'>" . sanitize((string)$val) . "</span>";
            })
            ->addColumn('author', $this->trans('admin.modules.topics.author'), function ($val, $row) use ($usersMap) {
                $userId = (int)($row['user_id'] ?? 0);
                $user = $usersMap[$userId] ?? null;
                $name = $user !== null ? $user->username : $this->trans('admin.modules.topics.user_fallback', ['id' => $userId]);
                $initials = mb_strtoupper(mb_substr($name, 0, 2, 'UTF-8'), 'UTF-8');
                $rawAvatar = ($user !== null && !empty($user->avatar)) ? (string)$user->avatar : (($user !== null && !empty($user->avatar_url)) ? (string)$user->avatar_url : '');
                $avatarUrl = $rawAvatar !== '' ? \App\Core\UploadPathConfig::getAvatarUrl($rawAvatar) : null;

                $avatarHtml = $avatarUrl
                    ? "<img src='" . sanitize($avatarUrl) . "' alt='" . sanitize($name) . "' class='w-7 h-7 rounded-full object-cover shrink-0 border border-brand-600/30'>"
                    : "<div class='w-7 h-7 rounded-full bg-brand-600/20 border border-brand-600/40 text-brand-400 font-bold text-[10px] flex items-center justify-center shrink-0'>{$initials}</div>";

                return "<div class='flex items-center gap-2.5'>
                    {$avatarHtml}
                    <span class='text-xs font-bold text-white'>" . sanitize($name) . "</span>
                </div>";
            })
            ->addColumn('views', $this->trans('admin.modules.topics.views'), null, 'center')
            ->addColumn('is_locked', $this->trans('admin.common.status'), function ($val) use ($lockLabel, $openLabel) {
                return $val
                    ? "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-500/15 text-amber-400 uppercase'>{$lockLabel}</span>"
                    : "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 uppercase'>{$openLabel}</span>";
            }, 'center')
            ->addColumn('actions', $this->trans('admin.common.actions'), function ($val, $row) use ($lockLabel, $unlockLabel, $deleteLabel, $editLabel, $confirmDelete) {
                $isLocked = !empty($row['is_locked']);
                $toggleRoute = $isLocked
                    ? route('admin.topics.unlock', ['id' => $row['id']])
                    : route('admin.topics.lock', ['id' => $row['id']]);
                $toggleText = $isLocked ? $unlockLabel : $lockLabel;
                $editRoute = route('admin.topics.edit', ['id' => $row['id']]);
                $delRoute = route('admin.topics.delete', ['id' => $row['id']]);

                return "<div class='flex justify-end items-center gap-2'>
                    <a href='{$editRoute}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600 hover:bg-brand-700 text-white transition-all shadow-sm shadow-brand-600/30 inline-flex items-center gap-1.5 no-underline'>
                        <i class='fa-solid fa-pen-to-square text-[11px]'></i>
                        <span>{$editLabel}</span>
                    </a>
                    <form action='{$toggleRoute}' method='POST' class='inline'>" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg hover:bg-dark-hover text-white transition-all'>{$toggleText}</button>
                    </form>
                    <form action='{$delRoute}' method='POST' class='inline' data-confirm='{$confirmDelete}' " . confirmation_dataset($delRoute, 'DELETE') . ">" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all'>{$deleteLabel}</button>
                    </form>
                </div>";
            }, 'right')
            ->enableBulkActions(route('admin.topics.bulk'), [
                'lock' => ['label' => $this->trans('admin.modules.topics.lock'), 'confirm' => false],
                'unlock' => ['label' => $this->trans('admin.modules.topics.unlock'), 'confirm' => false],
                'transfer_owner' => ['label' => $this->trans('admin.common.transfer_ownership'), 'confirm' => false],
                'trash' => ['label' => $this->trans('admin.common.trash'), 'confirm' => false],
                'delete' => ['label' => $this->trans('admin.common.delete'), 'confirm' => true],
            ])
            ->enablePagination($perPage, $page, $totalTopics);

        foreach ($threads as $t) {
            $tableBuilder->addRow([
                'id' => $t->id,
                'title' => localized_value((string)($t->title ?? '')),
                'user_id' => $t->user_id ?? 0,
                'views' => $t->views ?? 0,
                'is_locked' => $t->is_locked ?? false,
            ]);
        }

        return $this->render('admin/topics/index', [
            'pageTitle' => $this->trans('admin.modules.topics.title'),
            'activeRoute' => 'topics',
            'tableHtml' => $tableBuilder->render(),
            'users' => $dbUsers,
        ]);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        return $this->render('admin/topics/add', [
            'pageTitle' => $this->trans('admin.modules.topics.create_topic'),
            'activeRoute' => 'topics',
            'categories' => $this->queries->getAllCategories(),
            'users' => $this->queries->getAllUsers(),
            'prefixes' => $this->queries->getAllPrefixes(),
        ]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $title = trim((string)($body['title'] ?? ''));
        $categoryId = (int)($body['category_id'] ?? 1);
        $content = (string)($body['content'] ?? '');
        $userId = !empty($body['user_id']) ? (int)$body['user_id'] : $this->getAuthenticatedUserId($request);
        $prefixId = !empty($body['prefix_id']) ? (int)$body['prefix_id'] : null;

        if ($title !== '') {
            $this->commands->createTopic(
                $title,
                $categoryId,
                $userId,
                $prefixId,
                $content,
                !empty($body['is_locked']),
                !empty($body['is_pinned'])
            );
            $this->flashSuccess($this->trans('admin.common.success'));
        }

        return $this->redirect(route('admin.topics'));
    }

    public function edit(Psr7Request $request, int $id): Psr7Response
    {
        $thread = $this->queries->getTopic($id);
        if ($thread === null) {
            return $this->redirect(route('admin.topics'));
        }

        return $this->render('admin/topics/edit', [
            'pageTitle' => $this->trans('admin.modules.topics.edit_topic'),
            'activeRoute' => 'topics',
            'thread' => $thread,
            'categories' => $this->queries->getAllCategories(),
            'users' => $this->queries->getAllUsers(),
            'prefixes' => $this->queries->getAllPrefixes(),
        ]);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $thread = $this->commands->updateTopic($id, $body);
        if ($thread !== null) {
            $this->flashSuccess($this->trans('admin.common.success'));
        }

        return $this->redirect(route('admin.topics'));
    }

    public function lock(Psr7Request $request, ?int $id = null): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $targetId = $id ?? (int)($body['id'] ?? $request->getQueryParams()['id'] ?? 0);
        $this->commands->setLock($targetId, true);
        return $this->redirect(route('admin.topics'));
    }

    public function unlock(Psr7Request $request, ?int $id = null): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $targetId = $id ?? (int)($body['id'] ?? $request->getQueryParams()['id'] ?? 0);
        $this->commands->setLock($targetId, false);
        return $this->redirect(route('admin.topics'));
    }

    public function delete(Psr7Request $request, ?int $id = null): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $targetId = $id ?? (int)($body['id'] ?? $request->getQueryParams()['id'] ?? 0);
        $this->commands->deleteTopic($targetId);
        return $this->redirect(route('admin.topics'));
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $action = (string)($body['bulk_action'] ?? '');
        $ids = (array)($body['selected_ids'] ?? []);
        $targetUserId = !empty($body['target_user_id']) ? (int)$body['target_user_id'] : (!empty($body['user_id']) ? (int)$body['user_id'] : null);

        $this->commands->bulkAction($action, $ids, $targetUserId);
        return $this->redirect(route('admin.topics'));
    }
}
