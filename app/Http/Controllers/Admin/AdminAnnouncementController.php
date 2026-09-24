<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Announcements\AnnouncementService;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\TableBuilder;

class AdminAnnouncementController extends AbstractAdminController
{
    public function __construct(
        private readonly AnnouncementService $announcementService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $accept = $request->getHeaderLine('Accept');
        $banners = $this->announcementService->getAll();

        if (str_contains($accept, 'application/json')) {
            return $this->json([
                'success' => true,
                'data' => [
                    'announcements' => $banners,
                ],
                'announcements' => $banners,
            ]);
        }

        $tableBuilder = TableBuilder::create()
            ->enableBulkActions(route('admin.announcements.bulk'))
            ->addColumn('id', $this->trans('admin.common.id'), null, 'left')
            ->addColumn('title', $this->trans('admin.modules.announcements.banner_title'), function ($val) {
                return "<span class='font-bold text-white text-sm'>" . sanitize((string)$val) . "</span>";
            })
            ->addColumn('type', $this->trans('admin.modules.announcements.banner_type'), function ($val) {
                $type = (string)$val;
                $colors = [
                    'info' => 'bg-blue-500/10 text-blue-400 border-blue-500/20',
                    'warning' => 'bg-amber-500/10 text-amber-400 border-amber-500/20',
                    'danger' => 'bg-red-500/10 text-red-400 border-red-500/20',
                    'success' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20',
                ];
                $cls = $colors[$type] ?? $colors['info'];
                return "<span class='px-2.5 py-1 rounded-full text-xs font-semibold border {$cls}'>" . sanitize(ucfirst($type)) . "</span>";
            })
            ->addColumn('target_audience', $this->trans('admin.modules.announcements.target_audience'), function ($val) {
                return "<span class='text-xs text-dark-muted'>" . sanitize((string)$val) . "</span>";
            })
            ->addColumn('is_active', $this->trans('admin.modules.announcements.is_active'), function ($val) {
                $active = (bool)$val;
                if ($active) {
                    return "<span class='inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20'><span class='w-1.5 h-1.5 rounded-full bg-emerald-400'></span>" . sanitize($this->trans('admin.modules.announcements.active')) . "</span>";
                }
                return "<span class='inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-zinc-500/10 text-zinc-400 border border-zinc-500/20'>" . sanitize($this->trans('admin.modules.announcements.inactive')) . "</span>";
            })
            ->addColumn('actions', $this->trans('admin.common.actions'), function ($val, $row) {
                $deleteUrl = route('admin.announcements.delete', ['id' => (int)($row['id'] ?? 0)]);
                $deleteLabel = sanitize($this->trans('admin.common.delete'));
                $confirmMsg = sanitize($this->trans('admin.modules.announcements.confirm_delete'));

                return "<form action='{$deleteUrl}' method='POST' class='inline' data-confirm='{$confirmMsg}' " . confirmation_dataset($deleteUrl, 'DELETE') . ">" . csrf_field() . "
                    <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all cursor-pointer'>
                        <i class='fa-solid fa-trash mr-1'></i>{$deleteLabel}
                    </button>
                </form>";
            }, 'right')
            ->setRows($banners)
            ->setEmptyState(
                $this->trans('admin.modules.announcements.empty_title'),
                $this->trans('admin.modules.announcements.empty_description'),
                'fa-bullhorn'
            );

        return $this->render('admin/announcements/index', [
            'pageTitle' => $this->trans('admin.modules.announcements.title'),
            'activeRoute' => 'announcements',
            'bannersCount' => count($banners),
            'tableHtml' => $tableBuilder->render(),
        ]);
    }

    public function create(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $this->announcementService->create($body);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.announcements'));
    }

    public function delete(Psr7Request $request, int $id): Psr7Response
    {
        $this->announcementService->delete($id);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.announcements'));
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $action = (string)($body['bulk_action'] ?? '');
        $ids = (array)($body['selected_ids'] ?? []);

        $this->announcementService->bulkAction($action, $ids);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.announcements'));
    }
}
