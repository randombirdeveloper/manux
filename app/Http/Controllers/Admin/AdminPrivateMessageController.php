<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Database\EntityManager;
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
    private EntityManager $em;

    public function __construct(?TemplateEngine $view = null, ?Translator $translator = null, ?EntityManager $em = null)
    {
        $this->view = $view ?? new TemplateEngine();
        $this->translator = $translator ?? new Translator();
        $this->em = $em ?? new EntityManager();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $dbMessages = $this->em->findAll(ConversationMessage::class);

        $messages = [];
        if (!empty($dbMessages)) {
            foreach ($dbMessages as $msg) {
                $senderName = 'User #' . $msg->sender_id;
                if (!empty($msg->sender_id)) {
                    $senderUser = $this->em->find(User::class, (int)$msg->sender_id);
                    if ($senderUser && !empty($senderUser->username)) {
                        $senderName = $senderUser->username;
                    }
                }

                $messages[] = [
                    'sender' => $senderName,
                    'receiver' => 'Conversation #' . $msg->conversation_id,
                    'content' => $msg->message,
                    'sent_at' => $msg->created_at ?? date('Y-m-d H:i'),
                ];
            }
        }

        $tableBuilder = TableBuilder::create()
            ->addColumn('sender', $this->translator->trans('admin.modules.private_messages.sender'), function($val) {
                return "<span class='text-brand-400 font-semibold'><i class='fa-solid fa-paper-plane text-xs mr-1.5'></i>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('receiver', $this->translator->trans('admin.modules.private_messages.receiver'), function($val) {
                return "<span class='text-white font-semibold'><i class='fa-solid fa-user text-xs mr-1.5 text-dark-muted'></i>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('content', $this->translator->trans('admin.modules.private_messages.content'), function($val) {
                return "<span class='text-dark-muted'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('sent_at', $this->translator->trans('admin.modules.private_messages.sent_at'), function($val) {
                return "<span class='font-mono text-xs text-dark-muted'>" . htmlspecialchars((string)$val) . "</span>";
            }, 'center')
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function($val, $row) {
                $inspectLabel = htmlspecialchars($this->translator->trans('admin.common.inspect'));
                return "<div class='flex justify-end gap-2'>
                    <button type='button' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg hover:bg-dark-hover text-white transition-all'>{$inspectLabel}</button>
                </div>";
            }, 'right');

        foreach ($messages as $msg) {
            $tableBuilder->addRow($msg);
        }

        $html = $this->view->render('admin/private-messages/index', [
            'pageTitle' => $this->translator->trans('admin.modules.private_messages.title'),
            'activeRoute' => 'private_messages',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
