<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\ConversationMessage;
use App\Domain\Entities\User;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminPrivateMessageController
{
    private TemplateEngine $view;
    private Translator $translator;
    private EntityStoreInterface $em;

    public function __construct(?TemplateEngine $view = null, ?Translator $translator = null, ?EntityStoreInterface $em = null)
    {
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->em = $em ?? app(EntityStoreInterface::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $queryParams = $request->getQueryParams();
        $perPage = (int)($queryParams['per_page'] ?? 20);
        $page = max(1, (int)($queryParams['page'] ?? 1));
        $offset = ($page - 1) * $perPage;

        $dbMessages = $this->em->findBy(ConversationMessage::class, [], ['id' => 'DESC'], $perPage, $offset);

        $senderIds = [];
        foreach ($dbMessages as $msg) {
            if (!empty($msg->sender_id)) {
                $senderIds[] = (int)$msg->sender_id;
            }
        }

        $userMap = [];
        if (!empty($senderIds)) {
            $uniqueIds = array_unique($senderIds);
            foreach ($uniqueIds as $uid) {
                $user = $this->em->find(User::class, $uid);
                if ($user instanceof User) {
                    $userMap[$uid] = $user->username;
                }
            }
        }

        $messages = [];
        foreach ($dbMessages as $msg) {
            $senderName = $userMap[$msg->sender_id] ?? ('User #' . $msg->sender_id);
            $messages[] = [
                'id' => $msg->id,
                'sender' => $senderName,
                'body' => mb_strimwidth((string)($msg->message ?? ''), 0, 80, '...'),
                'created_at' => $msg->created_at,
            ];
        }

        $inspectLabel = htmlspecialchars($this->translator->trans('admin.common.inspect'));

        $totalPm = count($messages);
        $readPm = count(array_filter($dbMessages, fn($m) => !empty($m->read_at)));
        $unreadPm = $totalPm - $readPm;

        $tableBuilder = TableBuilder::create()
            ->addStatCard('Toplam Özel Mesaj', $totalPm, 'fa-envelope', 'brand')
            ->addStatCard('Okunmuş İletiler', $readPm, 'fa-envelope-open', 'emerald')
            ->addStatCard('Okunmamış Mesajlar', $unreadPm, 'fa-envelope-circle-check', 'purple')
            ->addColumn('id', '#', fn($v) => "<span class='text-dark-muted font-mono text-xs'>#" . (int)$v . "</span>")
            ->addColumn('sender', $this->translator->trans('admin.modules.private_messages.sender'), fn($v) => "<span class='text-white font-medium text-xs'>" . htmlspecialchars((string)$v) . "</span>")
            ->addColumn('body', $this->translator->trans('admin.modules.private_messages.content'), fn($v) => "<span class='text-dark-muted text-xs truncate max-w-xs block'>" . htmlspecialchars((string)$v) . "</span>")
            ->addColumn('created_at', $this->translator->trans('admin.common.date'), fn($v) => "<span class='text-dark-muted font-mono text-xs'>" . htmlspecialchars((string)$v) . "</span>")
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function($val, $row) use ($inspectLabel) {
                $url = route('admin.private_messages.view', ['id' => $row['id']]);
                return "<a href='{$url}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg hover:bg-dark-hover text-white transition-all no-underline'>{$inspectLabel}</a>";
            }, 'right');

        foreach ($messages as $m) {
            $tableBuilder->addRow($m);
        }

        $html = $this->view->render('admin/private-messages/index', [
            'pageTitle' => $this->translator->trans('admin.modules.private_messages.title'),
            'activeRoute' => 'private_messages',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function view(Psr7Request $request, int $id): Psr7Response
    {
        $msg = $this->em->find(ConversationMessage::class, $id);
        if (!$msg instanceof ConversationMessage) {
            return new Psr7Response(302, ['Location' => route('admin.private_messages')]);
        }

        $sender = null;
        if (!empty($msg->sender_id)) {
            $sender = $this->em->find(User::class, (int)$msg->sender_id);
        }

        $html = $this->view->render('admin/private-messages/view', [
            'pageTitle' => $this->translator->trans('admin.common.inspect') . ' #' . $msg->id,
            'activeRoute' => 'private_messages',
            'message' => $msg,
            'sender' => $sender,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
