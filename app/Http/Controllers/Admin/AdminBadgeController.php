<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Badges\BadgeCommandService;
use App\Application\Admin\Badges\BadgeWriteData;
use App\Cqrs\Queries\Admin\BadgeQueryService;
use App\Domain\Entities\Badge;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\TableBuilder;

class AdminBadgeController extends AbstractAdminController
{
    public function __construct(
        private readonly BadgeCommandService $commands,
        private readonly BadgeQueryService $queries,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $badges = $this->queries->getBadgesByMinimumReputation();

        $editLabel = sanitize($this->trans('admin.common.edit'));
        $deleteLabel = sanitize($this->trans('admin.common.delete'));
        $confirmDel = sanitize($this->trans('admin.modules.badges.confirm_delete'));

        $totalBadges = count($badges);
        $activeBadges = count(array_filter($badges, fn ($b) => !empty($b->is_active)));
        $inactiveBadges = $totalBadges - $activeBadges;

        $tableBuilder = TableBuilder::create()
            ->enableBulkActions(route('admin.badges.bulk'))
            ->addStatCard($this->trans('admin.modules.badges.total_badges'), $totalBadges, 'fa-award', 'brand')
            ->addStatCard($this->trans('admin.modules.badges.active_badges'), $activeBadges, 'fa-check-circle', 'emerald')
            ->addStatCard($this->trans('admin.modules.badges.inactive_badges'), $inactiveBadges, 'fa-ban', 'purple')
            ->addColumn('id', $this->trans('admin.common.id'), null, 'left')
            ->addColumn('name', $this->trans('admin.modules.badges.name'), function ($val) {
                return "<span class='text-white font-bold flex items-center gap-2'><i class='fa-solid fa-award text-amber-400'></i>" . sanitize((string)$val) . "</span>";
            })
            ->addColumn('description', $this->trans('admin.modules.badges.description'), function ($val) {
                return "<span class='text-dark-muted text-xs'>" . sanitize((string)($val ?: '-')) . "</span>";
            })
            ->addColumn('min_reputation', $this->trans('admin.modules.badges.min_reputation'), function ($val) {
                return "<span class='font-mono text-xs text-brand-400 bg-brand-600/15 px-2.5 py-1 rounded border border-brand-600/30 font-bold'>" . sanitize($this->trans('admin.modules.badges.reputation_points', ['points' => (string)$val])) . "</span>";
            }, 'center')
            ->addColumn('status', $this->trans('admin.common.status'), function ($val) {
                if (!empty($val)) {
                    return "<span class='inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20'><span class='w-1.5 h-1.5 rounded-full bg-emerald-400'></span>" . sanitize($this->trans('admin.common.active')) . "</span>";
                }
                return "<span class='inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-zinc-500/10 text-zinc-400 border border-zinc-500/20'><span class='w-1.5 h-1.5 rounded-full bg-zinc-400'></span>" . sanitize($this->trans('admin.common.inactive')) . "</span>";
            })
            ->addColumn('actions', $this->trans('admin.common.actions'), function ($val, $row) use ($editLabel, $deleteLabel, $confirmDel) {
                $editUrl = route('admin.badges.edit', ['id' => $row['id']]);
                $delUrl = route('admin.badges.delete', ['id' => $row['id']]);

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

        foreach ($badges as $b) {
            $tableBuilder->addRow([
                'id' => $b->id,
                'name' => $this->trans((string)$b->name),
                'description' => !empty($b->description) ? $this->trans((string)$b->description) : '',
                'min_reputation' => $b->min_reputation ?? 0,
                'status' => !empty($b->is_active),
            ]);
        }

        return $this->render('admin/badges/index', [
            'pageTitle' => $this->trans('admin.modules.badges.title'),
            'activeRoute' => 'badges',
            'tableHtml' => $tableBuilder->render(),
        ]);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        return $this->render('admin/badges/add', [
            'pageTitle' => $this->trans('admin.modules.badges.create_badge'),
            'activeRoute' => 'badges',
        ]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $this->commands->create($this->toWriteData($body, true));
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.badges'));
    }

    public function edit(Psr7Request $request, int $id): Psr7Response
    {
        $badge = $this->queries->getBadgeById($id);
        if (!$badge instanceof Badge) {
            return $this->redirect(route('admin.badges'));
        }

        return $this->render('admin/badges/edit', [
            'pageTitle' => $this->trans('admin.modules.badges.edit_badge') . ': ' . sanitize($this->trans((string)$badge->name)),
            'activeRoute' => 'badges',
            'badge' => $badge,
        ]);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $this->commands->update($id, $this->toWriteData($body, false));
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.badges'));
    }

    public function delete(Psr7Request $request, int $id): Psr7Response
    {
        $this->commands->delete($id);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.badges'));
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $action = (string)($body['bulk_action'] ?? '');
        $ids = (array)($body['selected_ids'] ?? []);

        $this->commands->bulk($action, $ids);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.badges'));
    }

    private function toWriteData(array $body, bool $creating): BadgeWriteData
    {
        return new BadgeWriteData(
            name: trim((string)($body['name'] ?? '')),
            description: (string)($body['description'] ?? ''),
            icon: (string)($body['icon'] ?? 'fa-award'),
            minimumReputation: (int)($body['min_reputation'] ?? 0),
            active: $creating && !array_key_exists('is_active', $body) ? true : !empty($body['is_active'])
        );
    }
}
