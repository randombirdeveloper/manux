<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Poll;
use App\Domain\Entities\PollOption;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminPollController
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
        $polls = $this->em->findBy(Poll::class, [], ['id' => 'DESC']);

        $editLabel = htmlspecialchars($this->translator->trans('admin.common.edit'));
        $deleteLabel = htmlspecialchars($this->translator->trans('admin.common.delete'));
        $confirmDel = htmlspecialchars($this->translator->trans('admin.modules.polls.confirm_delete'));

        $totalPolls = count($polls);
        $openPolls = count(array_filter($polls, fn($p) => empty($p->is_closed)));
        $closedPolls = $totalPolls - $openPolls;

        $tableBuilder = TableBuilder::create()
            ->addStatCard('Toplam Anket', $totalPolls, 'fa-poll', 'brand')
            ->addStatCard('Aktif Anketler', $openPolls, 'fa-chart-pie', 'emerald')
            ->addStatCard('Kapanmış / Süresi Dolan', $closedPolls, 'fa-clock-rotate-left', 'amber')
            ->addColumn('id', $this->translator->trans('admin.common.id'), null, 'left')
            ->addColumn('question', $this->translator->trans('admin.modules.polls.question'), function($val) {
                return "<span class='text-white font-bold flex items-center gap-2'><i class='fa-solid fa-square-poll-vertical text-brand-500'></i>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('status', $this->translator->trans('admin.common.status'), function($val) {
                $isClosed = (bool)$val;
                $label = $isClosed ? __('admin.modules.polls.closed') : __('admin.modules.polls.open');
                $class = $isClosed ? 'bg-zinc-700/40 text-zinc-400 border-zinc-600/40' : 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30';
                return "<span class='inline-flex items-center px-2.5 py-1 rounded text-xs font-semibold border {$class}'>" . htmlspecialchars((string)$label) . "</span>";
            }, 'center')
            ->addColumn('expires_at', $this->translator->trans('admin.modules.polls.expires_at'), function($val) {
                return "<span class='text-dark-muted text-xs'>" . htmlspecialchars((string)($val ?: '-')) . "</span>";
            }, 'center')
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function($val, $row) use ($editLabel, $deleteLabel, $confirmDel) {
                $editUrl = route('admin.polls.edit', ['id' => $row['id']]);
                $delUrl = route('admin.polls.delete', ['id' => $row['id']]);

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

        foreach ($polls as $p) {
            $tableBuilder->addRow([
                'id' => $p->id,
                'question' => $p->question,
                'status' => $p->is_closed,
                'expires_at' => $p->expires_at,
            ]);
        }

        $html = $this->view->render('admin/polls/index', [
            'pageTitle' => $this->translator->trans('admin.modules.polls.title'),
            'activeRoute' => 'polls',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        $html = $this->view->render('admin/polls/add', [
            'pageTitle' => $this->translator->trans('admin.modules.polls.create_poll'),
            'activeRoute' => 'polls',
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $question = trim((string)($body['question'] ?? ''));

        if ($question !== '') {
            $poll = new Poll();
            $poll->question = $question;
            $poll->thread_id = (int)($body['thread_id'] ?? 0);
            $poll->is_multiple_choice = !empty($body['is_multiple_choice']);
            $poll->is_closed = !empty($body['is_closed']);
            $poll->expires_at = !empty($body['expires_at']) ? (string)$body['expires_at'] : null;

            $this->em->persist($poll);
            $this->em->flush();

            $options = is_array($body['options'] ?? null) ? $body['options'] : [];
            foreach ($options as $optText) {
                $text = trim((string)$optText);
                if ($text !== '') {
                    $opt = new PollOption();
                    $opt->poll_id = (int)$poll->id;
                    $opt->option_text = $text;
                    $opt->votes_count = 0;
                    $this->em->persist($opt);
                }
            }
            $this->em->flush();
        }

        return new Psr7Response(302, ['Location' => route('admin.polls')], '');
    }

    public function edit(Psr7Request $request, int $id): Psr7Response
    {
        $poll = $this->em->find(Poll::class, $id);
        if (!$poll instanceof Poll) {
            return new Psr7Response(302, ['Location' => route('admin.polls')], '');
        }

        $options = $this->em->findBy(PollOption::class, ['poll_id' => $poll->id]);

        $html = $this->view->render('admin/polls/edit', [
            'pageTitle' => $this->translator->trans('admin.modules.polls.edit_poll'),
            'activeRoute' => 'polls',
            'poll' => $poll,
            'options' => $options,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        $poll = $this->em->find(Poll::class, $id);
        if ($poll instanceof Poll) {
            $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
            $question = trim((string)($body['question'] ?? ''));

            if ($question !== '') {
                $poll->question = $question;
                $poll->is_multiple_choice = !empty($body['is_multiple_choice']);
                $poll->is_closed = !empty($body['is_closed']);
                $poll->expires_at = !empty($body['expires_at']) ? (string)$body['expires_at'] : null;

                $this->em->persist($poll);
                $this->em->flush();
            }
        }

        return new Psr7Response(302, ['Location' => route('admin.polls')], '');
    }

    public function destroy(Psr7Request $request, int $id): Psr7Response
    {
        $poll = $this->em->find(Poll::class, $id);
        if ($poll instanceof Poll) {
            $options = $this->em->findBy(PollOption::class, ['poll_id' => $poll->id]);
            foreach ($options as $opt) {
                $this->em->delete($opt);
            }
            $this->em->delete($poll);
            $this->em->flush();
        }

        return new Psr7Response(302, ['Location' => route('admin.polls')], '');
    }
}
