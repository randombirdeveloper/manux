<?php

declare(strict_types=1);

namespace App\Plugins\NewsletterPlugin\Controllers;

use App\Domain\Entities\Role;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
use App\Form\FormBuilder;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Messaging\Domain\Repository\NewsletterRepositoryInterface;
use App\Plugins\NewsletterPlugin\Entities\NewsletterCampaign;
use App\Plugins\NewsletterPlugin\Services\NewsletterDispatcher;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminNewsletterController
{
    private NewsletterRepositoryInterface $newsletterRepository;
    private TemplateEngine $view;
    private Translator $translator;
    private NewsletterDispatcher $dispatcher;
    private RoleRepositoryInterface $roles;

    public function __construct(
        mixed $newsletterRepository = null,
        ?TemplateEngine $view = null,
        ?Translator $translator = null,
        ?NewsletterDispatcher $dispatcher = null,
        ?RoleRepositoryInterface $roles = null
    ) {
        if ($newsletterRepository instanceof NewsletterRepositoryInterface) {
            $this->newsletterRepository = $newsletterRepository;
        } elseif (function_exists('app') && app()->has(NewsletterRepositoryInterface::class)) {
            $this->newsletterRepository = app(NewsletterRepositoryInterface::class);
        } else {
            $created = \App\Infrastructure\Persistence\RepositoryFactory::create('App\Modules\Messaging\Infrastructure\Persistence\DatabaseNewsletterRepository', $newsletterRepository);
            $this->newsletterRepository = $created instanceof NewsletterRepositoryInterface ? $created : new \App\Modules\Messaging\Infrastructure\Persistence\DatabaseNewsletterRepository();
        }

        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->dispatcher = $dispatcher ?? new NewsletterDispatcher($this->newsletterRepository);
        $this->roles = $roles ?? app(RoleRepositoryInterface::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $campaigns = $this->newsletterRepository->findCampaigns();
        $subscriberCount = $this->newsletterRepository->countActiveSubscribers();

        $tableBuilder = TableBuilder::create()
            ->addColumn('id', $this->translator->trans('admin.common.id'), null, 'left')
            ->addColumn('subject', $this->translator->trans('plugins.newsletter.subject'), function ($val) {
                return "<span class='text-white font-bold'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('audience', $this->translator->trans('plugins.newsletter.audience'), function ($val) {
                return "<span class='font-mono text-xs text-brand-400 bg-brand-600/10 px-2 py-0.5 rounded'>" . htmlspecialchars((string)$val) . "</span>";
            }, 'center')
            ->addColumn('sent', $this->translator->trans('plugins.newsletter.sent_count'), function ($val, $row) {
                return "<span class='font-mono text-xs text-emerald-400'>" . (int)($row['sent_count'] ?? 0) . " / " . (int)($row['total_recipients'] ?? 0) . "</span>";
            }, 'center')
            ->addColumn('date', $this->translator->trans('admin.common.date'), function ($val) {
                return "<span class='text-dark-muted text-xs font-mono'>" . htmlspecialchars((string)$val) . "</span>";
            }, 'center');

        foreach ($campaigns as $c) {
            if ($c instanceof NewsletterCampaign) {
                $tableBuilder->addRow([
                    'id' => $c->id,
                    'subject' => $c->subject,
                    'audience' => $c->target_audience,
                    'sent_count' => $c->sent_count,
                    'total_recipients' => $c->total_recipients,
                    'date' => $c->created_at,
                ]);
            }
        }

        $allRoles = $this->roles->findAll();
        $roleOptions = [];
        foreach ($allRoles as $role) {
            if ($role instanceof Role && $role->id !== null) {
                $roleOptions[(string)$role->id] = $role->name;
            }
        }

        $audienceOptions = [
            'all' => $this->translator->trans('plugins.newsletter.audience_all'),
            'role' => $this->translator->trans('plugins.newsletter.audience_role'),
            'subscribers' => $this->translator->trans('plugins.newsletter.audience_subscribers'),
        ];

        $form = FormBuilder::create(route('admin.newsletter.dispatch'), 'POST')
            ->setSubmitLabel($this->translator->trans('plugins.newsletter.send_campaign'))
            ->text('subject', ['label' => $this->translator->trans('plugins.newsletter.subject'), 'required' => true, 'placeholder' => $this->translator->trans('plugins.newsletter.subject_placeholder')])
            ->select('target_audience', $audienceOptions, ['label' => $this->translator->trans('plugins.newsletter.target_audience')])
            ->select('target_role_id', $roleOptions, ['label' => $this->translator->trans('plugins.newsletter.select_role')])
            ->textarea('content', ['label' => $this->translator->trans('plugins.newsletter.content'), 'rows' => 8, 'required' => true, 'placeholder' => $this->translator->trans('plugins.newsletter.content_placeholder')]);

        $html = $this->view->render('admin/newsletter/index', [
            'pageTitle' => $this->translator->trans('plugins.newsletter.admin_title'),
            'activeRoute' => 'newsletter',
            'tableHtml' => $tableBuilder->render(),
            'formHtml' => $form->render(),
            'subscriberCount' => $subscriberCount,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function dispatch(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $subject = trim((string)($body['subject'] ?? ''));
        $content = trim((string)($body['content'] ?? ''));
        $audience = (string)($body['target_audience'] ?? 'all');
        $roleId = !empty($body['target_role_id']) ? (int)$body['target_role_id'] : null;
        $templateId = !empty($body['template_id']) ? (int)$body['template_id'] : null;

        if ($subject !== '' && $content !== '') {
            $this->dispatcher->dispatchCampaign($subject, $content, $audience, $roleId, $templateId);
        }

        return new Psr7Response(302, ['Location' => route('admin.newsletter')]);
    }
}
