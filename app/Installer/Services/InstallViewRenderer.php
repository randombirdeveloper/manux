<?php

declare(strict_types=1);

namespace App\Installer\Services;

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

        $errorAlert = '';
        if ($errorMessage !== null && $errorMessage !== '') {
            $errorAlert = "<div class='mb-6 p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-sm flex items-center gap-3'>
                <i class='fa-solid fa-triangle-exclamation text-lg'></i>
                <span>" . sanitize($errorMessage) . "</span>
            </div>";
        }

        $stepBody = match ($step) {
            1 => $this->formRenderer->renderStep1($requirements),
            2 => $this->formRenderer->renderStep2(),
            3 => $this->formRenderer->renderStep3(),
            4 => $this->formRenderer->renderStep4(),
            5 => $this->formRenderer->renderStep5($safeBaseDir),
            default => '',
        };

        $stepTabs = $this->renderStepTabs($step);

        return <<<HTML
<!DOCTYPE html>
<html lang="{$locale}" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$title}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { background: #0f172a; color: #f8fafc; font-family: ui-sans-serif, system-ui, sans-serif; }
        .glow-card { background: rgba(30, 41, 59, 0.7); backdrop-filter: blur(16px); border: 1px solid rgba(255, 255, 255, 0.08); box-shadow: 0 20px 40px -15px rgba(0,0,0,0.5); }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 py-12">
    <div class="w-full max-w-2xl">
        <div class="flex items-center justify-between mb-6">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-600 flex items-center justify-center text-white text-lg shadow-lg shadow-indigo-600/30">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <div>
                    <h1 class="text-xl font-bold text-white tracking-tight">{$title}</h1>
                    <p class="text-xs text-slate-400">{$subtitle}</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <a href="?lang=tr" class="px-2.5 py-1 text-xs rounded-lg border border-slate-700 hover:bg-slate-800 text-slate-300">TR</a>
                <a href="?lang=en" class="px-2.5 py-1 text-xs rounded-lg border border-slate-700 hover:bg-slate-800 text-slate-300">EN</a>
                <a href="?lang=de" class="px-2.5 py-1 text-xs rounded-lg border border-slate-700 hover:bg-slate-800 text-slate-300">DE</a>
            </div>
        </div>

        {$stepTabs}

        <div class="glow-card rounded-2xl p-6 sm:p-8">
            {$errorAlert}
            {$stepBody}
        </div>
    </div>
</body>
</html>
HTML;
    }

    private function renderStepTabs(int $currentStep): string
    {
        $steps = [
            1 => __('installer.step_requirements'),
            2 => __('installer.step_database'),
            3 => __('installer.step_site_admin'),
            4 => __('installer.step_install'),
            5 => __('installer.step_complete'),
        ];

        $items = '';
        foreach ($steps as $num => $name) {
            $activeClass = $num === $currentStep
                ? 'bg-indigo-600 text-white font-semibold shadow-md shadow-indigo-600/20'
                : ($num < $currentStep ? 'bg-slate-800 text-emerald-400 border border-emerald-500/30' : 'bg-slate-800/60 text-slate-400');
            $icon = $num < $currentStep ? '<i class="fa-solid fa-check text-xs"></i>' : (string)$num;
            $items .= "<div class='flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs {$activeClass}'>
                <span class='w-5 h-5 rounded-full flex items-center justify-center bg-black/20 text-[10px]'>{$icon}</span>
                <span class='hidden sm:inline'>" . sanitize($name) . "</span>
            </div>";
        }

        return "<div class='flex items-center justify-between gap-1 mb-6 overflow-x-auto pb-1'>{$items}</div>";
    }
}
