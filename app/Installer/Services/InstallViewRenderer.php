<?php

declare(strict_types=1);

namespace App\Installer\Services;

use App\Core\FileLoader;

final class InstallViewRenderer
{
    private InstallStepFormRenderer $formRenderer;

    public function __construct(?InstallStepFormRenderer $formRenderer = null)
    {
        $this->formRenderer = $formRenderer ?? new InstallStepFormRenderer();
    }

    public function render(int $step, array $requirements, string $locale, ?string $errorMessage, string $baseDir): string
    {
        $title = sanitize(__('installer.title'));
        $subtitle = sanitize(__('installer.subtitle'));
        $safeBaseDir = sanitize($baseDir);

        $stepBody = match ($step) {
            1 => $this->formRenderer->renderStep1($requirements),
            2 => $this->formRenderer->renderStep2(),
            3 => $this->formRenderer->renderStep3(),
            4 => $this->formRenderer->renderStep4(),
            5 => $this->formRenderer->renderStep5($safeBaseDir),
            default => '',
        };

        return FileLoader::capture('theme.default.installer.layout', [
            'locale' => $locale,
            'title' => $title,
            'subtitle' => $subtitle,
            'stepTabs' => $this->buildStepTabs($step),
            'errorMessage' => $errorMessage,
            'stepBody' => $stepBody,
        ]);
    }

    private function buildStepTabs(int $currentStep): array
    {
        $steps = [
            1 => __('installer.step_requirements'),
            2 => __('installer.step_database'),
            3 => __('installer.step_site_admin'),
            4 => __('installer.step_install'),
            5 => __('installer.step_complete'),
        ];

        $tabs = [];
        foreach ($steps as $num => $name) {
            $activeClass = $num === $currentStep
                ? 'bg-indigo-600 text-white font-semibold shadow-md shadow-indigo-600/20'
                : ($num < $currentStep ? 'bg-slate-800 text-emerald-400 border border-emerald-500/30' : 'bg-slate-800/60 text-slate-400');
            $tabs[] = [
                'num' => $num,
                'name' => sanitize((string)$name),
                'activeClass' => $activeClass,
                'completed' => $num < $currentStep,
            ];
        }

        return $tabs;
    }
}
