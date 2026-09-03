<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Polls\PollCommandService;
use App\Application\Admin\Polls\PollQueryService;
use App\Domain\Entities\Poll;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\TableBuilder;

class AdminPollController extends AbstractAdminController
{
    public function __construct(
        private readonly PollCommandService $commands,
        private readonly PollQueryService $queries,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $polls = $this->queries->getAllPolls();

        $editLabel = htmlspecialchars($this->trans('admin.common.edit'));
        $deleteLabel = htmlspecialchars($this->trans('admin.common.delete'));
        $confirmDel = htmlspecialchars($this->trans('admin.modules.polls.confirm_delete'));

        $totalPolls = count($polls);
        $openPolls = count(array_filter($polls, fn($p) => $p instanceof Poll && empty($p->is_closed)));
        $closedPolls = $totalPolls - $openPolls;

        $tableBuilder = TableBuilder::create()
            ->addStatCard($this->trans('admin.modules.polls.stat_total'), $totalPolls, 'fa-poll', 'brand')
            ->addStatCard($this->trans('admin.modules.polls.stat_open'), $openPolls, 'fa-chart-pie', 'emerald')
            ->addStatCard($this->trans('admin.modules.polls.stat_closed'), $closedPolls, 'fa-clock-rotate-left', 'amber')
            ->addColumn('id', $this->trans('admin.common.id'), null, 'left')
            ->addColumn('question', $this->trans('admin.modules.polls.question'), function($val) {
                return "<span class='text-white font-bold flex items-center gap-2'><i class='fa-solid fa-square-poll-vertical text-brand-500'></i>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('status', $this->trans('admin.common.status'), function($val) {
                $isClosed = (bool)$val;
                $label = $isClosed ? __('admin.modules.polls.closed') : __('admin.modules.polls.open');
                $class = $isClosed ? 'bg-zinc-700/40 text-zinc-400 border-zinc-600/40' : 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30';
                return "<span class='inline-flex items-center px-2.5 py-1 rounded text-xs font-semibold border {$class}'>" . htmlspecialchars((string)$label) . "</span>";
            }, 'center')
            ->addColumn('expires_at', $this->trans('admin.modules.polls.expires_at'), function($val) {
                return "<span class='text-dark-muted text-xs'>" . htmlspecialchars((string)($val ?: '-')) . "</span>";
            }, 'center')
            ->addColumn('actions', $this->trans('admin.common.actions'), function($val, $row) use ($editLabel, $deleteLabel, $confirmDel) {
                $editUrl = route('admin.polls.edit', ['id' => $row['id']]);
                $delUrl = route('admin.polls.delete', ['id' => $row['id']]);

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

        foreach ($polls as $p) {
            if ($p instanceof Poll) {
                $tableBuilder->addRow([
                    'id' => $p->id,
                    'question' => $p->question,
                    'status' => $p->is_closed,
                    'expires_at' => $p->expires_at,
                ]);
            }
        }

        return $this->render('admin/polls/index', [
            'pageTitle' => $this->trans('admin.modules.polls.title'),
            'activeRoute' => 'polls',
            'tableHtml' => $tableBuilder->render(),
        ]);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        return $this->render('admin/polls/add', [
            'pageTitle' => $this->trans('admin.modules.polls.create_poll'),
            'activeRoute' => 'polls',
        ]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $question = trim((string)($body['question'] ?? ''));

        if ($question !== '') {
            $threadId = (int)($body['thread_id'] ?? 0);
            $isMultipleChoice = !empty($body['is_multiple_choice']);
            $isClosed = !empty($body['is_closed']);
            $expiresAt = !empty($body['expires_at']) ? (string)$body['expires_at'] : null;
            $options = is_array($body['options'] ?? null) ? $body['options'] : [];

            $this->commands->createPoll($question, $threadId, $isMultipleChoice, $isClosed, $expiresAt, $options);
            $this->flashSuccess($this->trans('admin.common.success'));
        }

        return $this->redirect(route('admin.polls'));
    }

    public function edit(Psr7Request $request, int $id): Psr7Response
    {
        $poll = $this->queries->getPoll($id);
        if ($poll === null) {
            return $this->redirect(route('admin.polls'));
        }

        $options = $this->queries->getPollOptions((int)$poll->id);

        return $this->render('admin/polls/edit', [
            'pageTitle' => $this->trans('admin.modules.polls.edit_poll'),
            'activeRoute' => 'polls',
            'poll' => $poll,
            'options' => $options,
        ]);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $poll = $this->commands->updatePoll($id, $body);
        if ($poll !== null) {
            $this->flashSuccess($this->trans('admin.common.success'));
        }

        return $this->redirect(route('admin.polls'));
    }

    public function destroy(Psr7Request $request, int $id): Psr7Response
    {
        $this->commands->deletePoll($id);
        $this->flashSuccess($this->trans('admin.common.success'));
        return $this->redirect(route('admin.polls'));
    }
}
