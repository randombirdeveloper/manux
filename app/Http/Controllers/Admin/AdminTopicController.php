<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Domain\Entities\ThreadPrefix;
use App\Domain\Entities\User;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminTopicController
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
        $threads = $this->em->findBy(Thread::class, [], ['id' => 'DESC'], 50);

        $dbUsers = $this->em->findAll(User::class);
        $usersMap = [];
        foreach ($dbUsers as $u) {
            $usersMap[$u->id] = $u;
        }

        $lockLabel = htmlspecialchars($this->translator->trans('admin.modules.topics.lock'));
        $unlockLabel = htmlspecialchars($this->translator->trans('admin.modules.topics.unlock'));
        $deleteLabel = htmlspecialchars($this->translator->trans('admin.common.delete'));
        $editLabel = htmlspecialchars($this->translator->trans('admin.common.edit'));
        $openLabel = htmlspecialchars($this->translator->trans('admin.common.open'));
        $confirmDelete = htmlspecialchars($this->translator->trans('admin.modules.topics.confirm_delete'));

        $queryParams = $request->getQueryParams();
        $perPage = (int)($queryParams['per_page'] ?? 10);
        $page = (int)($queryParams['page'] ?? 1);

        $totalTopics = count($threads);
        $pinnedTopics = count(array_filter($threads, fn($t) => !empty($t->is_pinned)));
        $lockedTopics = count(array_filter($threads, fn($t) => !empty($t->is_locked)));
        $totalReplies = array_sum(array_map(fn($t) => (int)($t->reply_count ?? 0), $threads));

        $tableBuilder = TableBuilder::create()
            ->addStatCard('Toplam Konu', $totalTopics, 'fa-comments', 'brand')
            ->addStatCard('Sabitlenmiş', $pinnedTopics, 'fa-thumbtack', 'emerald')
            ->addStatCard('Kilitli Konu', $lockedTopics, 'fa-lock', 'amber')
            ->addStatCard('Toplam Yanıt', $totalReplies, 'fa-reply-all', 'purple')
            ->addColumn('id', $this->translator->trans('admin.common.id'), null, 'left')
            ->addColumn('title', $this->translator->trans('admin.modules.topics.topic_title'), function($val) {
                return "<span class='text-white font-bold'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('author', 'Konu Sahibi / Yazar', function($val, $row) use ($usersMap) {
                $userId = (int)($row['user_id'] ?? 0);
                $user = $usersMap[$userId] ?? null;
                $name = $user?->username ?? ('Kullanıcı #' . $userId);
                $initials = mb_strtoupper(mb_substr($name, 0, 2, 'UTF-8'), 'UTF-8');
                $avatarUrl = !empty($user?->avatar) ? $user->avatar : (!empty($user?->avatar_url) ? $user->avatar_url : null);
                
                $avatarHtml = $avatarUrl 
                    ? "<img src='{$avatarUrl}' class='w-7 h-7 rounded-full object-cover shrink-0 border border-brand-600/30'>"
                    : "<div class='w-7 h-7 rounded-full bg-brand-600/20 border border-brand-600/40 text-brand-400 font-bold text-[10px] flex items-center justify-center shrink-0'>{$initials}</div>";

                return "<div class='flex items-center gap-2.5'>
                    {$avatarHtml}
                    <span class='text-xs font-bold text-white'>" . htmlspecialchars($name) . "</span>
                </div>";
            })
            ->addColumn('views', $this->translator->trans('admin.modules.topics.views'), null, 'center')
            ->addColumn('is_locked', $this->translator->trans('admin.common.status'), function($val) use ($lockLabel, $openLabel) {
                return $val
                    ? "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-500/15 text-amber-400 uppercase'>{$lockLabel}</span>"
                    : "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 uppercase'>{$openLabel}</span>";
            }, 'center')
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function($val, $row) use ($lockLabel, $unlockLabel, $deleteLabel, $editLabel, $confirmDelete) {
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
                'lock' => ['label' => $this->translator->trans('admin.modules.topics.lock'), 'confirm' => false],
                'unlock' => ['label' => $this->translator->trans('admin.modules.topics.unlock'), 'confirm' => false],
                'transfer_owner' => ['label' => $this->translator->trans('admin.common.transfer_ownership'), 'confirm' => false],
                'trash' => ['label' => $this->translator->trans('admin.common.trash'), 'confirm' => false],
                'delete' => ['label' => $this->translator->trans('admin.common.delete'), 'confirm' => true],
            ])
            ->enablePagination($perPage, $page);

        if (!empty($threads)) {
            foreach ($threads as $t) {
                $tableBuilder->addRow([
                    'id' => $t->id,
                    'title' => $t->title,
                    'user_id' => $t->user_id ?? 0,
                    'views' => $t->views ?? 0,
                    'is_locked' => $t->is_locked ?? false,
                ]);
            }
        }

        $html = $this->view->render('admin/topics/index', [
            'pageTitle' => $this->translator->trans('admin.modules.topics.title'),
            'activeRoute' => 'topics',
            'tableHtml' => $tableBuilder->render(),
            'users' => $dbUsers,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        $categories = $this->em->findAll(Category::class);
        $users = $this->em->findAll(User::class);
        $prefixes = $this->em->findAll(ThreadPrefix::class);

        $html = $this->view->render('admin/topics/add', [
            'pageTitle' => $this->translator->trans('admin.modules.topics.create_topic'),
            'activeRoute' => 'topics',
            'categories' => $categories,
            'users' => $users,
            'prefixes' => $prefixes,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $title = trim((string)($body['title'] ?? ''));
        $categoryId = (int)($body['category_id'] ?? 1);
        $content = (string)($body['content'] ?? '');
        $userId = !empty($body['user_id']) ? (int)$body['user_id'] : (int)($_SESSION['user_id'] ?? 1);
        $prefixId = !empty($body['prefix_id']) ? (int)$body['prefix_id'] : null;

        if ($title !== '') {
            $thread = new Thread();
            $thread->title = $title;
            $thread->slug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
            $thread->category_id = $categoryId;
            $thread->user_id = $userId;
            $thread->prefix_id = $prefixId;
            $thread->content = $content;
            $thread->views = 0;
            $thread->is_locked = !empty($body['is_locked']);
            $thread->is_pinned = !empty($body['is_pinned']);

            if ($prefixId !== null && $prefixId > 0) {
                $prefix = $this->em->find(ThreadPrefix::class, $prefixId);
                if ($prefix instanceof ThreadPrefix) {
                    if (!empty($prefix->auto_lock)) {
                        $thread->is_locked = true;
                    }
                    if (!empty($prefix->auto_pin)) {
                        $thread->is_pinned = true;
                    }
                }
            }

            $this->em->persist($thread);
            $this->em->flush();
        }

        return new Psr7Response(302, ['Location' => route('admin.topics')]);
    }

    public function edit(Psr7Request $request, int $id): Psr7Response
    {
        $thread = $this->em->find(Thread::class, $id);
        if (!$thread instanceof Thread) {
            return new Psr7Response(302, ['Location' => route('admin.topics')]);
        }

        $categories = $this->em->findAll(Category::class);
        $users = $this->em->findAll(User::class);
        $prefixes = $this->em->findAll(ThreadPrefix::class);

        $html = $this->view->render('admin/topics/edit', [
            'pageTitle' => $this->translator->trans('admin.modules.topics.edit_topic'),
            'activeRoute' => 'topics',
            'thread' => $thread,
            'categories' => $categories,
            'users' => $users,
            'prefixes' => $prefixes,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        $thread = $this->em->find(Thread::class, $id);
        if (!$thread instanceof Thread) {
            return new Psr7Response(302, ['Location' => route('admin.topics')]);
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];

        if (!empty($body['title'])) {
            $thread->title = (string)$body['title'];
            $thread->slug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $thread->title), '-'));
        }
        if (!empty($body['category_id'])) {
            $thread->category_id = (int)$body['category_id'];
        }
        if (!empty($body['user_id'])) {
            $thread->user_id = (int)$body['user_id'];
        }
        if (isset($body['prefix_id'])) {
            $thread->prefix_id = !empty($body['prefix_id']) ? (int)$body['prefix_id'] : null;
        }
        if (isset($body['content'])) {
            $thread->content = (string)$body['content'];
        }
        $thread->is_locked = !empty($body['is_locked']);
        $thread->is_pinned = !empty($body['is_pinned']);
        $thread->updated_at = date('Y-m-d H:i:s');

        $this->em->persist($thread);
        $this->em->flush();

        return new Psr7Response(302, ['Location' => route('admin.topics')]);
    }

    public function lock(Psr7Request $request, ?int $id = null): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $targetId = $id ?? (int)($body['id'] ?? $request->getQueryParams()['id'] ?? 0);
        $thread = $this->em->find(Thread::class, $targetId);
        if ($thread instanceof Thread && !empty($thread->id)) {
            $thread->is_locked = true;
            $thread->updated_at = date('Y-m-d H:i:s');
            $this->em->save($thread);
        }
        return new Psr7Response(302, ['Location' => route('admin.topics')]);
    }

    public function unlock(Psr7Request $request, ?int $id = null): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $targetId = $id ?? (int)($body['id'] ?? $request->getQueryParams()['id'] ?? 0);
        $thread = $this->em->find(Thread::class, $targetId);
        if ($thread instanceof Thread && !empty($thread->id)) {
            $thread->is_locked = false;
            $thread->updated_at = date('Y-m-d H:i:s');
            $this->em->save($thread);
        }
        return new Psr7Response(302, ['Location' => route('admin.topics')]);
    }

    public function delete(Psr7Request $request, ?int $id = null): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $targetId = $id ?? (int)($body['id'] ?? $request->getQueryParams()['id'] ?? 0);
        $thread = $this->em->find(Thread::class, $targetId);
        if ($thread instanceof Thread && !empty($thread->id)) {
            $this->em->delete($thread);
        }
        return new Psr7Response(302, ['Location' => route('admin.topics')]);
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $action = (string)($body['bulk_action'] ?? '');
        $ids = (array)($body['selected_ids'] ?? []);
        $targetUserId = (int)($body['target_user_id'] ?? $body['user_id'] ?? 0);

        foreach ($ids as $rawId) {
            $thread = $this->em->find(Thread::class, (int)$rawId);
            if (!$thread instanceof Thread) {
                continue;
            }
            if ($action === 'lock') {
                $thread->is_locked = true;
                $this->em->save($thread);
            } elseif ($action === 'unlock') {
                $thread->is_locked = false;
                $this->em->save($thread);
            } elseif ($action === 'transfer_owner' && $targetUserId > 0) {
                $thread->user_id = $targetUserId;
                $this->em->save($thread);
            } elseif ($action === 'trash' || $action === 'delete') {
                $this->em->delete($thread);
            }
        }
        return new Psr7Response(302, ['Location' => route('admin.topics')]);
    }
}
