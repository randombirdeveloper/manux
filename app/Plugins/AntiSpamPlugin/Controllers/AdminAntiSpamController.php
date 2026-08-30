<?php

declare(strict_types=1);

namespace App\Plugins\AntiSpamPlugin\Controllers;

use App\Form\FormBuilder;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;
use App\View\TemplateEngine;

class AdminAntiSpamController
{
    private TemplateEngine $view;
    private Translator $translator;
    private SettingsSchemaManager $settings;

    public function __construct(
        ?TemplateEngine $view = null,
        ?Translator $translator = null,
        ?SettingsSchemaManager $settings = null
    ) {
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->settings = $settings ?? new SettingsSchemaManager();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $captchaProvider = (string)$this->settings->getSetting('antispam_captcha_driver', 'gd2');
        $rateLimitEnabled = (bool)$this->settings->getSetting('antispam_rate_limit_enabled', true);
        $maxPerMinute = (int)$this->settings->getSetting('antispam_rate_limit_max', 30);
        $abuseDetectionEnabled = (bool)$this->settings->getSetting('antispam_abuse_detection_enabled', true);
        $abuseThreshold = (int)$this->settings->getSetting('antispam_abuse_threshold', 60);
        $recaptchaSiteKey = (string)$this->settings->getSetting('antispam_recaptcha_site_key', '');
        $recaptchaSecretKey = (string)$this->settings->getSetting('antispam_recaptcha_secret_key', '');

        $captchaOptions = [
            'none' => $this->translator->trans('admin.modules.antispam.captcha_none'),
            'gd2' => $this->translator->trans('admin.modules.antispam.captcha_gd2'),
            'recaptcha_v2' => 'Google reCAPTCHA v2',
            'recaptcha_v3' => 'Google reCAPTCHA v3',
        ];

        $form = FormBuilder::create(route('admin.antispam.update'), 'POST')
            ->setSubmitLabel($this->translator->trans('admin.common.save'))
            ->toggle('antispam_rate_limit_enabled', [
                'label' => $this->translator->trans('admin.modules.antispam.enable_rate_limit'),
                'checked' => $rateLimitEnabled,
                'help' => $this->translator->trans('admin.modules.antispam.rate_limit_help'),
            ])
            ->number('antispam_rate_limit_max', [
                'label' => $this->translator->trans('admin.modules.antispam.max_per_minute'),
                'value' => (string)$maxPerMinute,
            ])
            ->toggle('antispam_abuse_detection_enabled', [
                'label' => $this->translator->trans('admin.modules.antispam.enable_abuse_detection'),
                'checked' => $abuseDetectionEnabled,
                'help' => $this->translator->trans('admin.modules.antispam.abuse_detection_help'),
            ])
            ->number('antispam_abuse_threshold', [
                'label' => $this->translator->trans('admin.modules.antispam.abuse_threshold'),
                'value' => (string)$abuseThreshold,
            ])
            ->select('antispam_captcha_driver', $captchaOptions, [
                'label' => $this->translator->trans('admin.modules.antispam.captcha_driver'),
                'value' => $captchaProvider,
            ])
            ->text('antispam_recaptcha_site_key', [
                'label' => $this->translator->trans('admin.modules.antispam.recaptcha_site_key'),
                'value' => $recaptchaSiteKey,
            ])
            ->text('antispam_recaptcha_secret_key', [
                'label' => $this->translator->trans('admin.modules.antispam.recaptcha_secret_key'),
                'value' => $recaptchaSecretKey,
            ]);

        $html = $this->view->render('admin/antispam/index', [
            'pageTitle' => $this->translator->trans('admin.modules.antispam.title'),
            'activeRoute' => 'antispam',
            'formHtml' => $form->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];

        $this->settings->setSetting('antispam_rate_limit_enabled', !empty($body['antispam_rate_limit_enabled']));
        $this->settings->setSetting('antispam_rate_limit_max', max(5, (int)($body['antispam_rate_limit_max'] ?? 30)));
        $this->settings->setSetting('antispam_abuse_detection_enabled', !empty($body['antispam_abuse_detection_enabled']));
        $this->settings->setSetting('antispam_abuse_threshold', max(10, min(100, (int)($body['antispam_abuse_threshold'] ?? 60))));
        $this->settings->setSetting('antispam_captcha_driver', (string)($body['antispam_captcha_driver'] ?? 'gd2'));
        $this->settings->setSetting('antispam_recaptcha_site_key', trim((string)($body['antispam_recaptcha_site_key'] ?? '')));
        $this->settings->setSetting('antispam_recaptcha_secret_key', trim((string)($body['antispam_recaptcha_secret_key'] ?? '')));

        return new Psr7Response(302, ['Location' => route('admin.antispam')]);
    }
}
