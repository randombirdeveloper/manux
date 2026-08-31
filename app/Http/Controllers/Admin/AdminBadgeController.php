<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Badge;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminBadgeController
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
        $badges = $this->em->findBy(Badge::class, [], ['min_reputation' => 'ASC']);

        $editLabel = htmlspecialchars($this->translator->trans('admin.common.edit'));
        $deleteLabel = htmlspecialchars($this->translator->trans('admin.common.delete'));
        $confirmDel = htmlspecialchars($this->translator->trans('admin.modules.badges.confirm_delete'));

        $totalBadges = count($badges);
        $activeBadges = count(array_filter($badges, fn($b) => !empty($b->is_active)));
        $inactiveBadges = $totalBadges - $activeBadges;

        $tableBuilder = TableBuilder::create()
            ->enableBulkActions(route('admin.badges.bulk'))
            ->addStatCard('Toplam Rozet', $totalBadges, 'fa-award', 'brand')
            ->addStatCard('Aktif Rozet', $activeBadges, 'fa-check-circle', 'emerald')
            ->addStatCard('Pasif Rozet', $inactiveBadges, 'fa-ban', 'purple')
            ->addColumn('id', $this->translator->trans('admin.common.id'), null, 'left')
            ->addColumn('name', $this->translator->trans('admin.modules.badges.name'), function($val) {
                return "<span class='text-white font-bold flex items-center gap-2'><i class='fa-solid fa-award text-amber-400'></i>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('description', $this->translator->trans('admin.modules.badges.description'), function($val) {
                return "<span class='text-dark-muted text-xs'>" . htmlspecialchars((string)($val ?: '-')) . "</span>";
            })
            ->addColumn('min_reputation', $this->translator->trans('admin.modules.badges.min_reputation'), function($val) {
                return "<span class='font-mono text-xs text-brand-400 bg-brand-600/15 px-2.5 py-1 rounded border border-brand-600/30 font-bold'>" . htmlspecialchars((string)$val) . " RP</span>";
            }, 'center')
            ->addColumn('status', $this->translator->trans('admin.common.status'), function($val) {
                if (!empty($val)) {
                    return "<span class='inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20'><span class='w-1.5 h-1.5 rounded-full bg-emerald-400'></span>" . htmlspecialchars(__('admin.common.active')) . "</span>";
                }
                return "<span class='inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-zinc-500/10 text-zinc-400 border border-zinc-500/20'><span class='w-1.5 h-1.5 rounded-full bg-zinc-400'></span>" . htmlspecialchars(__('admin.common.inactive')) . "</span>";
            })
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function($val, $row) use ($editLabel, $deleteLabel, $confirmDel) {
                $editUrl = route('admin.badges.edit', ['id' => $row['id']]);
                $delUrl = route('admin.badges.delete', ['id' => $row['id']]);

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

        foreach ($badges as $b) {
            $tableBuilder->addRow([
                'id' => $b->id,
                'name' => $b->name,
                'description' => $b->description,
                'min_reputation' => $b->min_reputation ?? 0,
                'status' => !empty($b->is_active),
            ]);
        }

        $html = $this->view->render('admin/badges/index', [
            'pageTitle' => $this->translator->trans('admin.modules.badges.title'),
            'activeRoute' => 'badges',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        $html = $this->view->render('admin/badges/add', [
            'pageTitle' => $this->translator->trans('admin.modules.badges.create_badge'),
            'activeRoute' => 'badges',
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $name = trim((string)($body['name'] ?? ''));

        if ($name !== '') {
            $badge = new Badge();
            $badge->name = $name;
            $badge->description = (string)($body['description'] ?? '');
            $badge->min_reputation = (int)($body['min_reputation'] ?? 0);
            $badge->icon = (string)($body['icon'] ?? 'fa-award');
            $badge->is_active = array_key_exists('is_active', $body) ? !empty($body['is_active']) : true;

            $this->em->persist($badge);
            $this->em->flush();
        }

        return new Psr7Response(302, ['Location' => route('admin.badges')]);
    }

    public function edit(Psr7Request $request, int $id): Psr7Response
    {
        $badge = $this->em->find(Badge::class, $id);
        if (!$badge instanceof Badge) {
            return new Psr7Response(302, ['Location' => route('admin.badges')]);
        }

        $html = $this->view->render('admin/badges/edit', [
            'pageTitle' => $this->translator->trans('admin.modules.badges.edit_badge') . ': ' . htmlspecialchars($badge->name),
            'activeRoute' => 'badges',
            'badge' => $badge,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        $badge = $this->em->find(Badge::class, $id);
        if (!$badge instanceof Badge) {
            return new Psr7Response(302, ['Location' => route('admin.badges')]);
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        if (!empty($body['name'])) {
            $badge->name = (string)$body['name'];
        }
        $badge->description = (string)($body['description'] ?? '');
        if (isset($body['min_reputation'])) {
            $badge->min_reputation = (int)$body['min_reputation'];
        }
        $badge->is_active = !empty($body['is_active']);

        $this->em->persist($badge);
        $this->em->flush();

        return new Psr7Response(302, ['Location' => route('admin.badges')]);
    }

    public function delete(Psr7Request $request, int $id): Psr7Response
    {
        $badge = $this->em->find(Badge::class, $id);
        if ($badge instanceof Badge) {
            $this->em->remove($badge);
            $this->em->flush();
        }

        return new Psr7Response(302, ['Location' => route('admin.badges')]);
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $action = (string)($body['bulk_action'] ?? '');
        $ids = (array)($body['selected_ids'] ?? []);

        foreach ($ids as $rawId) {
            $badge = $this->em->find(Badge::class, (int)$rawId);
            if (!$badge instanceof Badge) {
                continue;
            }
            if ($action === 'activate') {
                $badge->is_active = true;
                $this->em->persist($badge);
            } elseif ($action === 'deactivate') {
                $badge->is_active = false;
                $this->em->persist($badge);
            } elseif ($action === 'trash' || $action === 'delete') {
                $this->em->remove($badge);
            }
        }
        $this->em->flush();

        return new Psr7Response(302, ['Location' => route('admin.badges')]);
    }
}
