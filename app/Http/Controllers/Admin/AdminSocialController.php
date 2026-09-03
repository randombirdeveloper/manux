<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Social\SocialLinkService;
use App\Domain\Enums\SocialPlatform;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\TableBuilder;

class AdminSocialController extends AbstractAdminController
{
    public function __construct(
        private readonly SocialLinkService $socialService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $socialLinks = $this->socialService->getLinks();

        $editLabel = htmlspecialchars($this->trans('admin.common.edit'));
        $deleteLabel = htmlspecialchars($this->trans('admin.common.delete'));
        $confirmDel = htmlspecialchars($this->trans('admin.modules.social.confirm_delete'));
        $moveUpLabel = htmlspecialchars($this->trans('admin.modules.social.move_up'));
        $moveDownLabel = htmlspecialchars($this->trans('admin.modules.social.move_down'));

        $totalSocial = count($socialLinks);
        $activeSocial = count(array_filter($socialLinks, fn($l) => !empty($l['url'])));
        $supportedPlatforms = count(SocialPlatform::cases());

        $tableBuilder = TableBuilder::create()
            ->enableBulkActions(route('admin.social.bulk'))
            ->addStatCard($this->trans('admin.modules.social.title'), $totalSocial, 'fa-share-nodes', 'brand')
            ->addStatCard($this->trans('admin.modules.social.active_links'), $activeSocial, 'fa-link', 'emerald')
            ->addStatCard($this->trans('admin.modules.social.supported_platforms'), $supportedPlatforms, 'fa-globe', 'purple')
            ->addColumn('order', $this->trans('admin.modules.social.order'), function($val, $row) use ($moveUpLabel, $moveDownLabel) {
                $reorderUpUrl = route('admin.social.reorder');
                $reorderDownUrl = route('admin.social.reorder');
                $id = htmlspecialchars((string)$row['id']);

                return "<div class='flex items-center gap-2' data-sort-id='{$id}'>
                    <button type='button' class='p-1 text-dark-muted hover:text-white cursor-grab active:cursor-grabbing transition-colors' data-drag-handle title='{$this->trans('admin.modules.social.order')}'>
                        <i class='fa-solid fa-grip-vertical text-sm'></i>
                    </button>
                    <span class='font-mono text-xs font-bold text-dark-muted px-2 py-0.5 bg-dark-bg rounded border border-dark-border data-order-badge'>#{$val}</span>
                    <div class='hidden sm:flex flex-col gap-0.5 opacity-40 hover:opacity-100 transition-opacity'>
                        <form action='{$reorderUpUrl}' method='POST' class='inline m-0 p-0'>" . csrf_field() . "
                            <input type='hidden' name='id' value='{$id}'>
                            <input type='hidden' name='direction' value='up'>
                            <button type='submit' title='{$moveUpLabel}' class='px-1.5 py-0.5 text-[10px] bg-dark-bg hover:bg-brand-600/30 text-dark-muted hover:text-white rounded border border-dark-border cursor-pointer transition-all leading-none'>
                                <i class='fa-solid fa-chevron-up'></i>
                            </button>
                        </form>
                        <form action='{$reorderDownUrl}' method='POST' class='inline m-0 p-0'>" . csrf_field() . "
                            <input type='hidden' name='id' value='{$id}'>
                            <input type='hidden' name='direction' value='down'>
                            <button type='submit' title='{$moveDownLabel}' class='px-1.5 py-0.5 text-[10px] bg-dark-bg hover:bg-brand-600/30 text-dark-muted hover:text-white rounded border border-dark-border cursor-pointer transition-all leading-none'>
                                <i class='fa-solid fa-chevron-down'></i>
                            </button>
                        </form>
                    </div>
                </div>";
            }, 'left')
            ->addColumn('platform', $this->trans('admin.modules.social.platform'), function($val, $row) {
                $icon = htmlspecialchars((string)($row['icon'] ?? 'fa-solid fa-globe'));
                $color = htmlspecialchars((string)($row['color'] ?? '#6366F1'));
                $textColor = htmlspecialchars((string)($row['textColor'] ?? (($color === '#FFFC00' || $color === '#53FC18') ? '#000000' : '#ffffff')));
                $label = htmlspecialchars((string)$val);
                return "<div class='flex items-center gap-3'>
                    <div class='platform-icon-badge w-8 h-8 rounded-lg flex items-center justify-center shadow-sm' data-dynamic-bg='{$color}' data-dynamic-text='{$textColor}' data-color='{$color}'>
                        <i class='{$icon} text-sm'></i>
                    </div>
                    <span class='font-bold text-white text-xs'>{$label}</span>
                </div>";
            })
            ->addColumn('url', $this->trans('admin.modules.social.url'), function($val) {
                $safeUrl = htmlspecialchars((string)$val);
                return "<a href='{$safeUrl}' target='_blank' rel='noopener noreferrer' class='font-mono text-xs text-brand-400 hover:text-brand-300 hover:underline inline-flex items-center gap-1.5 max-w-[180px] sm:max-w-xs truncate min-w-0'>
                    <span class='truncate min-w-0'>{$safeUrl}</span>
                    <i class='fa-solid fa-arrow-up-right-from-square text-[10px] opacity-70 shrink-0'></i>
                </a>";
            })
            ->addColumn('status', $this->trans('admin.common.status'), function($val) {
                if (!empty($val)) {
                    return "<span class='inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20'><span class='w-1.5 h-1.5 rounded-full bg-emerald-400'></span>" . htmlspecialchars(__('admin.common.active')) . "</span>";
                }
                return "<span class='inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-zinc-500/10 text-zinc-400 border border-zinc-500/20'><span class='w-1.5 h-1.5 rounded-full bg-zinc-400'></span>" . htmlspecialchars(__('admin.common.inactive')) . "</span>";
            })
            ->addColumn('actions', $this->trans('admin.common.actions'), function($val, $row) use ($editLabel, $deleteLabel, $confirmDel) {
                $editUrl = route('admin.social.edit', ['id' => $row['id']]);
                $delUrl = route('admin.social.delete', ['id' => $row['id']]);

                return "<div class='flex items-center justify-end gap-2'>
                    <a href='{$editUrl}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600 hover:bg-brand-700 text-white transition-all shadow-sm shadow-brand-600/30 inline-flex items-center gap-1.5 no-underline'>
                        <i class='fa-solid fa-pen-to-square text-[11px]'></i>
                        <span>{$editLabel}</span>
                    </a>
                    <form action='{$delUrl}' method='POST' class='inline' data-confirm='{$confirmDel}' " . confirmation_dataset($delUrl, 'DELETE') . ">" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all cursor-pointer border-0'>{$deleteLabel}</button>
                    </form>
                </div>";
            }, 'right');

        foreach ($socialLinks as $link) {
            $tableBuilder->addRow([
                'id' => $link['id'],
                'order' => $link['sort_order'],
                'platform' => $link['label'],
                'icon' => $link['icon'],
                'color' => $link['color'],
                'url' => $link['url'],
                'status' => !empty($link['is_active']),
            ]);
        }

        return $this->render('admin/social/index', [
            'pageTitle' => $this->trans('admin.modules.social.title'),
            'activeRoute' => 'social',
            'socialLinks' => $socialLinks,
            'tableHtml' => $tableBuilder->render(),
        ]);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        $platforms = SocialPlatform::options();

        return $this->render('admin/social/add', [
            'pageTitle' => $this->trans('admin.modules.social.add_link'),
            'activeRoute' => 'social',
            'platforms' => $platforms,
        ]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);

        if (isset($body['social']) && is_array($body['social'])) {
            $existing = $this->socialService->getLinks();
            foreach ($body['social'] as $index => $item) {
                if (isset($existing[$index]) && isset($item['url'])) {
                    $existing[$index]['url'] = (string)$item['url'];
                }
            }
            $this->socialService->saveLinks($existing);
            return $this->redirect(route('admin.social'));
        }

        $platform = trim((string)($body['platform'] ?? ''));
        if (!SocialPlatform::isValid($platform)) {
            $this->flashError($this->trans('admin.modules.social.invalid_platform'));
            return $this->redirect(route('admin.social.add'));
        }

        $url = trim((string)($body['url'] ?? ''));
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            $this->flashError($this->trans('admin.modules.social.invalid_url'));
            return $this->redirect(route('admin.social.add'));
        }

        $sortOrder = isset($body['sort_order']) ? (int)$body['sort_order'] : null;
        $isActive = array_key_exists('is_active', $body) ? !empty($body['is_active']) : true;

        $this->socialService->addLink($platform, $url, $sortOrder, $isActive);
        $this->flashSuccess($this->trans('admin.modules.social.link_added'));

        return $this->redirect(route('admin.social'));
    }

    public function edit(Psr7Request $request, string $id): Psr7Response
    {
        $links = $this->socialService->getLinks();
        $target = null;

        foreach ($links as $link) {
            if ($link['id'] === $id) {
                $target = $link;
                break;
            }
        }

        if ($target === null) {
            return $this->redirect(route('admin.social'));
        }

        $platforms = SocialPlatform::options();

        return $this->render('admin/social/edit', [
            'pageTitle' => $this->trans('admin.modules.social.edit_link'),
            'activeRoute' => 'social',
            'link' => $target,
            'platforms' => $platforms,
        ]);
    }

    public function update(Psr7Request $request, string $id): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $platform = trim((string)($body['platform'] ?? ''));

        if (!SocialPlatform::isValid($platform)) {
            $this->flashError($this->trans('admin.modules.social.invalid_platform'));
            return $this->redirect(route('admin.social.edit', ['id' => $id]));
        }

        $url = trim((string)($body['url'] ?? ''));
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            $this->flashError($this->trans('admin.modules.social.invalid_url'));
            return $this->redirect(route('admin.social.edit', ['id' => $id]));
        }

        $sortOrder = isset($body['sort_order']) ? (int)$body['sort_order'] : null;
        $isActive = !empty($body['is_active']);

        $updated = $this->socialService->updateLink($id, $platform, $url, $sortOrder, $isActive);
        if (!$updated) {
            return $this->redirect(route('admin.social'));
        }

        $this->flashSuccess($this->trans('admin.modules.social.link_updated'));

        return $this->redirect(route('admin.social'));
    }

    public function destroy(Psr7Request $request, string $id): Psr7Response
    {
        $this->socialService->deleteLink($id);
        $this->flashSuccess($this->trans('admin.modules.social.link_deleted'));

        return $this->redirect(route('admin.social'));
    }

    public function reorder(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $id = trim((string)($body['id'] ?? ''));
        $direction = strtolower(trim((string)($body['direction'] ?? '')));

        if ($id !== '' && ($direction === 'up' || $direction === 'down')) {
            $reordered = $this->socialService->reorderDirection($id, $direction);
            if ($reordered) {
                $this->flashSuccess($this->trans('admin.modules.social.order_updated'));
            }
        }

        return $this->redirect(route('admin.social'));
    }

    public function reorderAjax(Psr7Request $request): Psr7Response
    {
        $parsedBody = $this->getRequestBody($request);
        $orderIds = isset($parsedBody['order']) && is_array($parsedBody['order']) ? $parsedBody['order'] : [];

        if (empty($orderIds)) {
            return $this->errorJson('admin.modules.social.invalid_order_data', 400);
        }

        $this->socialService->reorderOrderIds($orderIds);

        return $this->json([
            'success' => true,
            'message' => $this->trans('admin.modules.social.order_updated'),
        ]);
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $action = (string)($body['bulk_action'] ?? '');
        $ids = (array)($body['selected_ids'] ?? []);

        $this->socialService->bulkAction($action, $ids);

        return $this->redirect(route('admin.social'));
    }

    public function getLinks(): array
    {
        return $this->socialService->getLinks();
    }

    public function saveLinks(array $links): void
    {
        $this->socialService->saveLinks($links);
    }
}
