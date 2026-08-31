<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\AnnouncementRepositoryInterface;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminAnnouncementController extends ApiController
{
    private TemplateEngine $view;
    private Translator $translator;
    private AnnouncementRepositoryInterface $announcementRepo;

    public function __construct(
        ?TemplateEngine $view = null,
        ?Translator $translator = null,
        ?AnnouncementRepositoryInterface $announcementRepo = null
    ) {
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->announcementRepo = $announcementRepo ?? app(AnnouncementRepositoryInterface::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $accept = $request->getHeaderLine('Accept');
        $banners = $this->announcementRepo->getAll();

        if (str_contains($accept, 'application/json')) {
            return $this->jsonResponse(['announcements' => $banners]);
        }

        $tableBuilder = TableBuilder::create()
            ->enableBulkActions(route('admin.announcements.bulk'))
            ->addColumn('id', $this->translator->trans('admin.common.id'), null, 'left')
            ->addColumn('title', $this->translator->trans('admin.modules.announcements.banner_title'), function ($val) {
                return "<span class='font-bold text-white text-sm'>" . htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8') . "</span>";
            })
            ->addColumn('type', $this->translator->trans('admin.modules.announcements.banner_type'), function ($val) {
                $type = (string)$val;
                $colors = [
                    'info' => 'bg-blue-500/10 text-blue-400 border-blue-500/20',
                    'warning' => 'bg-amber-500/10 text-amber-400 border-amber-500/20',
                    'danger' => 'bg-red-500/10 text-red-400 border-red-500/20',
                    'success' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20',
                ];
                $cls = $colors[$type] ?? $colors['info'];
                return "<span class='px-2.5 py-1 rounded-full text-xs font-semibold border {$cls}'>" . htmlspecialchars(ucfirst($type), ENT_QUOTES, 'UTF-8') . "</span>";
            })
            ->addColumn('target_audience', $this->translator->trans('admin.modules.announcements.target_audience'), function ($val) {
                return "<span class='text-xs text-dark-muted'>" . htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8') . "</span>";
            })
            ->addColumn('is_active', $this->translator->trans('admin.modules.announcements.is_active'), function ($val) {
                $active = (bool)$val;
                if ($active) {
                    return "<span class='inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20'><span class='w-1.5 h-1.5 rounded-full bg-emerald-400'></span>" . htmlspecialchars(__('admin.modules.announcements.active')) . "</span>";
                }
                return "<span class='inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-zinc-500/10 text-zinc-400 border border-zinc-500/20'>" . htmlspecialchars(__('admin.modules.announcements.inactive')) . "</span>";
            })
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function ($val, $row) {
                $deleteUrl = route('admin.announcements.delete', ['id' => (int)($row['id'] ?? 0)]);
                $deleteLabel = htmlspecialchars($this->translator->trans('admin.common.delete'), ENT_QUOTES, 'UTF-8');
                $confirmMsg = htmlspecialchars($this->translator->trans('admin.modules.announcements.confirm_delete'), ENT_QUOTES, 'UTF-8');

                return "<form action='{$deleteUrl}' method='POST' class='inline' data-confirm='{$confirmMsg}' " . confirmation_dataset($deleteUrl, 'DELETE') . ">
                    <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all cursor-pointer'>
                        <i class='fa-solid fa-trash mr-1'></i>{$deleteLabel}
                    </button>
                </form>";
            }, 'right')
            ->setRows($banners);

        $html = $this->view->render('admin/announcements/index', [
            'pageTitle' => $this->translator->trans('admin.modules.announcements.title'),
            'activeRoute' => 'announcements',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function create(Psr7Request $request): Psr7Response
    {
        $body = $request->getParsedBody();
        if (!is_array($body)) {
            $raw = json_decode((string)$request->getBody(), true);
            $body = is_array($raw) ? $raw : [];
        }

        $this->announcementRepo->create($body);

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION['flash_success'] = $this->translator->trans('admin.common.success');

        return new Psr7Response(302, ['Location' => route('admin.announcements')]);
    }

    public function delete(Psr7Request $request, int $id): Psr7Response
    {
        $this->announcementRepo->delete($id);

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION['flash_success'] = $this->translator->trans('admin.common.success');

        return new Psr7Response(302, ['Location' => route('admin.announcements')]);
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $action = (string)($body['bulk_action'] ?? '');
        $ids = (array)($body['selected_ids'] ?? []);

        foreach ($ids as $rawId) {
            $id = (int)$rawId;
            if ($action === 'activate') {
                $this->announcementRepo->updateStatus($id, true);
            } elseif ($action === 'deactivate') {
                $this->announcementRepo->updateStatus($id, false);
            } elseif ($action === 'trash' || $action === 'delete') {
                $this->announcementRepo->delete($id);
            }
        }

        return new Psr7Response(302, ['Location' => route('admin.announcements')]);
    }
}
