<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\PrivateMessages\PrivateMessageQueryService;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\TableBuilder;

class AdminPrivateMessageController extends AbstractAdminController
{
    public function __construct(
        private readonly PrivateMessageQueryService $queryService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $queryParams = $request->getQueryParams();
        $perPage = $this->sanitizePerPage($queryParams, 20);
        $page = max(1, (int)($queryParams['page'] ?? 1));

        $result = $this->queryService->getPaginatedMessages($page, $perPage);
        $messages = $result['items'];
        $stats = $this->queryService->getStats($result['raw']);

        $inspectLabel = sanitize($this->trans('admin.common.inspect'));

        $tableBuilder = TableBuilder::create()
            ->addStatCard($this->trans('admin.modules.private_messages.stat_total'), $stats['total'], 'fa-envelope', 'brand')
            ->addStatCard($this->trans('admin.modules.private_messages.stat_read'), $stats['read'], 'fa-envelope-open', 'emerald')
            ->addStatCard($this->trans('admin.modules.private_messages.stat_unread'), $stats['unread'], 'fa-envelope-circle-check', 'purple')
            ->addColumn('id', '#', fn ($v) => "<span class='text-dark-muted font-mono text-xs'>#" . (int)$v . "</span>")
            ->addColumn('sender', $this->trans('admin.modules.private_messages.sender'), fn ($v) => "<span class='text-white font-medium text-xs'>" . sanitize((string)$v) . "</span>")
            ->addColumn('body', $this->trans('admin.modules.private_messages.content'), fn ($v) => "<span class='text-dark-muted text-xs truncate max-w-xs block'>" . sanitize((string)$v) . "</span>")
            ->addColumn('created_at', $this->trans('admin.common.date'), fn ($v) => "<span class='text-dark-muted font-mono text-xs'>" . sanitize((string)$v) . "</span>")
            ->addColumn('actions', $this->trans('admin.common.actions'), function ($val, $row) use ($inspectLabel) {
                $url = route('admin.private_messages.view', ['id' => $row['id']]);
                return "<a href='{$url}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg hover:bg-dark-hover text-white transition-all no-underline'>{$inspectLabel}</a>";
            }, 'right');

        foreach ($messages as $m) {
            $tableBuilder->addRow($m);
        }

        $tableBuilder->enablePagination($perPage, $page, (int)($result['total'] ?? count($messages)));

        return $this->render('admin/private-messages/index', [
            'pageTitle' => $this->trans('admin.modules.private_messages.title'),
            'activeRoute' => 'private_messages',
            'tableHtml' => $tableBuilder->render(),
        ]);
    }

    public function view(Psr7Request $request, int $id): Psr7Response
    {
        $msg = $this->queryService->getMessage($id);
        if ($msg === null) {
            return $this->redirect(route('admin.private_messages'));
        }

        $sender = !empty($msg->sender_id) ? $this->queryService->getSender((int)$msg->sender_id) : null;

        try {
            $adminId = (int)($request->getAttribute('auth_user_id') ?? $_SESSION['admin_user_id'] ?? $_SESSION['user_id'] ?? 0);
            (new \App\Security\AuditLogger())->log('admin.private_message.viewed', $adminId > 0 ? $adminId : null, [
                'message_id' => (int)$msg->id,
                'sender_id' => (int)$msg->sender_id,
            ]);
        } catch (\Throwable $e) {
            unset($e);
        }

        return $this->render('admin/private-messages/view', [
            'pageTitle' => $this->trans('admin.common.inspect') . ' #' . $msg->id,
            'activeRoute' => 'private_messages',
            'message' => $msg,
            'sender' => $sender,
        ]);
    }
}
