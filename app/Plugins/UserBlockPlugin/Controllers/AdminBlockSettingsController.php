<?php

declare(strict_types=1);

namespace App\Plugins\UserBlockPlugin\Controllers;

use App\Domain\Entities\Role;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
use App\Form\FormBuilder;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Plugins\UserBlockPlugin\Services\UserBlockManager;
use App\Settings\SettingsSchemaManager;
use App\View\TemplateEngine;

class AdminBlockSettingsController
{
    private TemplateEngine $view;
    private Translator $translator;
    private UserBlockManager $blockManager;
    private SettingsSchemaManager $settings;
    private RoleRepositoryInterface $roles;

    public function __construct(
        ?TemplateEngine $view = null,
        ?Translator $translator = null,
        ?UserBlockManager $blockManager = null,
        ?SettingsSchemaManager $settings = null,
        ?RoleRepositoryInterface $roles = null
    ) {
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->blockManager = $blockManager ?? new UserBlockManager();
        $this->settings = $settings ?? new SettingsSchemaManager();
        $this->roles = $roles ?? app(RoleRepositoryInterface::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $allRoles = $this->roles->findAll();
        $roleLimits = [];
        foreach ($allRoles as $role) {
            if ($role instanceof Role && $role->id !== null) {
                $roleLimits[$role->id] = [
                    'name' => $role->name,
                    'max_blocks' => $this->blockManager->getMaxBlocksForRole($role->id),
                ];
            }
        }

        $hideProfile = (bool)$this->settings->getSetting('block_hide_profile', true);
        $hideReplies = (bool)$this->settings->getSetting('block_hide_replies', true);
        $preventDms = (bool)$this->settings->getSetting('block_prevent_dms', true);

        $form = FormBuilder::create(route('admin.blocks.settings.update'), 'POST')
            ->setSubmitLabel($this->translator->trans('admin.common.save'))
            ->toggle('block_hide_profile', [
                'label' => $this->translator->trans('admin.modules.blocks.hide_profile'),
                'checked' => $hideProfile,
                'help' => $this->translator->trans('admin.modules.blocks.hide_profile_help'),
            ])
            ->toggle('block_hide_replies', [
                'label' => $this->translator->trans('admin.modules.blocks.hide_replies'),
                'checked' => $hideReplies,
                'help' => $this->translator->trans('admin.modules.blocks.hide_replies_help'),
            ])
            ->toggle('block_prevent_dms', [
                'label' => $this->translator->trans('admin.modules.blocks.prevent_dms'),
                'checked' => $preventDms,
                'help' => $this->translator->trans('admin.modules.blocks.prevent_dms_help'),
            ]);

        $html = $this->view->render('admin/blocks/settings', [
            'pageTitle' => $this->translator->trans('admin.modules.blocks.title'),
            'activeRoute' => 'blocks',
            'formHtml' => $form->render(),
            'roleLimits' => $roleLimits,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];

        $this->settings->setSetting('block_hide_profile', !empty($body['block_hide_profile']));
        $this->settings->setSetting('block_hide_replies', !empty($body['block_hide_replies']));
        $this->settings->setSetting('block_prevent_dms', !empty($body['block_prevent_dms']));

        $roleLimits = isset($body['role_limits']) && is_array($body['role_limits']) ? $body['role_limits'] : [];
        foreach ($roleLimits as $roleId => $limit) {
            $this->blockManager->setMaxBlocksForRole((int)$roleId, max(-1, (int)$limit));
        }

        return new Psr7Response(302, ['Location' => route('admin.blocks.settings')]);
    }
}
