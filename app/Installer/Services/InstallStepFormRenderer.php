<?php

declare(strict_types=1);

namespace App\Installer\Services;

final class InstallStepFormRenderer
{
    public function renderStep1(array $requirements): string
    {
        $phpIcon = $requirements['php']['ok'] ? '<i class="fa-solid fa-circle-check text-emerald-400"></i>' : '<i class="fa-solid fa-circle-xmark text-rose-400"></i>';
        $phpVer = sanitize($requirements['php']['current']);
        $reqVer = sanitize($requirements['php']['required']);

        $extRows = '';
        foreach ($requirements['extensions'] as $ext => $ok) {
            $icon = $ok ? '<i class="fa-solid fa-check text-emerald-400"></i>' : '<i class="fa-solid fa-xmark text-rose-400"></i>';
            $extRows .= "<div class='flex items-center justify-between p-2 rounded-lg bg-slate-900/50 text-xs'>
                <span class='font-mono'>" . sanitize($ext) . "</span>
                {$icon}
            </div>";
        }

        $dirRows = '';
        foreach ($requirements['directories'] as $dir => $ok) {
            $icon = $ok ? '<i class="fa-solid fa-check text-emerald-400"></i>' : '<i class="fa-solid fa-xmark text-rose-400"></i>';
            $dirRows .= "<div class='flex items-center justify-between p-2 rounded-lg bg-slate-900/50 text-xs'>
                <span class='font-mono'>" . sanitize($dir) . "/</span>
                {$icon}
            </div>";
        }

        $btnDisabled = $requirements['passed'] ? '' : 'disabled opacity-50 cursor-not-allowed';
        $nextLabel = sanitize(__('installer.btn_next'));

        return <<<HTML
        <h2 class="text-lg font-bold text-white mb-4"><i class="fa-solid fa-server mr-2 text-indigo-400"></i>PHP >= {$reqVer}</h2>

        <div class="mb-6 p-4 rounded-xl bg-slate-900/60 border border-slate-700/50 flex items-center justify-between">
            <div class="text-sm font-medium text-white">PHP Version (>= {$reqVer})</div>
            <div class="flex items-center gap-2 text-sm font-mono">
                <span>{$phpVer}</span>
                {$phpIcon}
            </div>
        </div>

        <div class="mb-6">
            <h3 class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Required Extensions</h3>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                {$extRows}
            </div>
        </div>

        <div class="mb-8">
            <h3 class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Writable Paths</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                {$dirRows}
            </div>
        </div>

        <form method="POST" action="/install/step/1">
            <button type="submit" {$btnDisabled} class="w-full py-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 font-semibold text-white transition-all shadow-lg shadow-indigo-600/30 flex items-center justify-center gap-2">
                <span>{$nextLabel}</span>
                <i class="fa-solid fa-arrow-right"></i>
            </button>
        </form>
HTML;
    }

    public function renderStep2(): string
    {
        $db = (array)($_SESSION['installer_db'] ?? []);
        $host = sanitize((string)($db['host'] ?? '127.0.0.1'));
        $port = (int)($db['port'] ?? 3306);
        $database = sanitize((string)($db['database'] ?? ''));
        $username = sanitize((string)($db['username'] ?? ''));
        $nextLabel = sanitize(__('installer.btn_next'));

        return <<<HTML
        <h2 class="text-lg font-bold text-white mb-4"><i class="fa-solid fa-database mr-2 text-indigo-400"></i>Database Connection</h2>

        <form method="POST" action="/install/step/2" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-medium text-slate-300 mb-1">Database Host</label>
                    <input type="text" name="host" value="{$host}" required class="w-full px-3 py-2 rounded-xl bg-slate-900/80 border border-slate-700 text-white text-sm focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Port</label>
                    <input type="number" name="port" value="{$port}" required class="w-full px-3 py-2 rounded-xl bg-slate-900/80 border border-slate-700 text-white text-sm focus:border-indigo-500 focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Database Name</label>
                <input type="text" name="database" value="{$database}" required placeholder="e.g. forum_db" class="w-full px-3 py-2 rounded-xl bg-slate-900/80 border border-slate-700 text-white text-sm focus:border-indigo-500 focus:outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Username</label>
                    <input type="text" name="username" value="{$username}" required class="w-full px-3 py-2 rounded-xl bg-slate-900/80 border border-slate-700 text-white text-sm focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Password</label>
                    <input type="password" name="password" class="w-full px-3 py-2 rounded-xl bg-slate-900/80 border border-slate-700 text-white text-sm focus:border-indigo-500 focus:outline-none">
                </div>
            </div>

            <div class="pt-4 flex items-center justify-between gap-4">
                <a href="/install/step/1" class="px-4 py-2.5 rounded-xl border border-slate-700 text-slate-300 text-sm hover:bg-slate-800 transition-all">Back</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 font-semibold text-white text-sm transition-all shadow-lg shadow-indigo-600/30 flex items-center gap-2">
                    <span>{$nextLabel}</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </button>
            </div>
        </form>
HTML;
    }

    public function renderStep3(): string
    {
        $site = (array)($_SESSION['installer_site'] ?? []);
        $siteName = sanitize((string)($site['site_name'] ?? 'Manux Forum'));
        $siteUrl = sanitize((string)($site['site_url'] ?? 'http://127.0.0.1:8000'));
        $adminUser = sanitize((string)($site['admin_username'] ?? 'admin'));
        $adminEmail = sanitize((string)($site['admin_email'] ?? 'admin@forum.local'));
        $nextLabel = sanitize(__('installer.btn_next'));

        return <<<HTML
        <h2 class="text-lg font-bold text-white mb-4"><i class="fa-solid fa-user-shield mr-2 text-indigo-400"></i>Site & Super Admin Account</h2>

        <form method="POST" action="/install/step/3" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Forum Name</label>
                    <input type="text" name="site_name" value="{$siteName}" required class="w-full px-3 py-2 rounded-xl bg-slate-900/80 border border-slate-700 text-white text-sm focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Site URL</label>
                    <input type="url" name="site_url" value="{$siteUrl}" required class="w-full px-3 py-2 rounded-xl bg-slate-900/80 border border-slate-700 text-white text-sm focus:border-indigo-500 focus:outline-none">
                </div>
            </div>

            <hr class="border-slate-700/50 my-4">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Super Admin Username</label>
                    <input type="text" name="admin_username" value="{$adminUser}" required minlength="3" class="w-full px-3 py-2 rounded-xl bg-slate-900/80 border border-slate-700 text-white text-sm focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Super Admin Email</label>
                    <input type="email" name="admin_email" value="{$adminEmail}" required class="w-full px-3 py-2 rounded-xl bg-slate-900/80 border border-slate-700 text-white text-sm focus:border-indigo-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Password (min 12 chars)</label>
                    <input type="password" name="admin_password" required minlength="12" class="w-full px-3 py-2 rounded-xl bg-slate-900/80 border border-slate-700 text-white text-sm focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Confirm Password</label>
                    <input type="password" name="admin_password_confirm" required minlength="12" class="w-full px-3 py-2 rounded-xl bg-slate-900/80 border border-slate-700 text-white text-sm focus:border-indigo-500 focus:outline-none">
                </div>
            </div>

            <div class="pt-4 flex items-center justify-between gap-4">
                <a href="/install/step/2" class="px-4 py-2.5 rounded-xl border border-slate-700 text-slate-300 text-sm hover:bg-slate-800 transition-all">Back</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 font-semibold text-white text-sm transition-all shadow-lg shadow-indigo-600/30 flex items-center gap-2">
                    <span>{$nextLabel}</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </button>
            </div>
        </form>
HTML;
    }

    public function renderStep4(): string
    {
        $db = (array)($_SESSION['installer_db'] ?? []);
        $site = (array)($_SESSION['installer_site'] ?? []);
        $dbName = sanitize((string)($db['database'] ?? ''));
        $dbHost = sanitize((string)($db['host'] ?? '127.0.0.1'));
        $siteName = sanitize((string)($site['site_name'] ?? 'Manux Forum'));
        $adminUser = sanitize((string)($site['admin_username'] ?? 'admin'));
        $adminEmail = sanitize((string)($site['admin_email'] ?? ''));
        $startLabel = sanitize(__('installer.btn_install_now'));

        return <<<HTML
        <h2 class="text-lg font-bold text-white mb-4"><i class="fa-solid fa-rocket mr-2 text-indigo-400"></i>Ready to Install</h2>

        <div class="space-y-3 mb-6">
            <div class="p-3 rounded-xl bg-slate-900/50 border border-slate-700/50 flex justify-between text-xs">
                <span class="text-slate-400">Database</span>
                <span class="font-mono text-white">{$dbName} ({$dbHost})</span>
            </div>
            <div class="p-3 rounded-xl bg-slate-900/50 border border-slate-700/50 flex justify-between text-xs">
                <span class="text-slate-400">Forum Name</span>
                <span class="text-white font-medium">{$siteName}</span>
            </div>
            <div class="p-3 rounded-xl bg-slate-900/50 border border-slate-700/50 flex justify-between text-xs">
                <span class="text-slate-400">Super Administrator</span>
                <span class="text-white font-mono">{$adminUser} &lt;{$adminEmail}&gt;</span>
            </div>
        </div>

        <form method="POST" action="/install/step/4">
            <div class="pt-4 flex items-center justify-between gap-4">
                <a href="/install/step/3" class="px-4 py-2.5 rounded-xl border border-slate-700 text-slate-300 text-sm hover:bg-slate-800 transition-all">Back</a>
                <button type="submit" class="px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 font-semibold text-white text-sm transition-all shadow-lg shadow-emerald-600/30 flex items-center gap-2">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>{$startLabel}</span>
                </button>
            </div>
        </form>
HTML;
    }

    public function renderStep5(string $baseDir): string
    {
        $successTitle = sanitize(__('installer.installed_success'));
        $successDesc = sanitize(__('installer.installed_success_desc'));
        $cronInstruction = sanitize(__('installer.cron_instruction'));
        $goAdmin = sanitize(__('installer.btn_go_to_admin'));
        $goHome = sanitize(__('installer.btn_go_to_home'));
        $migrateLabel = sanitize(__('installer.btn_migrate_community'));
        $migrationUrl = route('admin.migration.wizard');
        $adminUrl = route('admin.login.post');
        $homeUrl = route('home');
        $cronCmd = "* * * * * cd {$baseDir} && php bin/console hosting:cron >> /dev/null 2>&1";

        return <<<HTML
        <div class="text-center py-6">
            <div class="w-16 h-16 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-3xl mx-auto mb-4 shadow-lg shadow-emerald-500/20">
                <i class="fa-solid fa-check"></i>
            </div>
            <h2 class="text-xl font-bold text-white mb-2">{$successTitle}</h2>
            <p class="text-sm text-slate-400 mb-6">{$successDesc}</p>

            <div class="text-left p-4 rounded-xl bg-slate-900/80 border border-slate-700/60 mb-6">
                <div class="text-xs font-semibold text-indigo-400 uppercase tracking-wider mb-2">{$cronInstruction}</div>
                <pre class="text-xs font-mono text-slate-300 bg-slate-950 p-3 rounded-lg overflow-x-auto select-all">{$cronCmd}</pre>
            </div>

            <div class="flex items-center justify-center gap-3">
                <a href="{$homeUrl}" class="px-4 py-2.5 rounded-xl border border-slate-700 text-slate-300 text-xs hover:bg-slate-800 transition-all">
                    {$goHome}
                </a>
                <a href="{$migrationUrl}" class="px-4 py-2.5 rounded-xl border border-indigo-500/40 bg-indigo-500/10 text-indigo-300 text-xs hover:bg-indigo-500/20 transition-all">
                    <i class="fa-solid fa-cloud-arrow-up mr-1.5"></i>
                    <span>{$migrateLabel}</span>
                </a>
                <a href="{$adminUrl}" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-xs transition-all shadow-lg shadow-indigo-600/30">
                    {$goAdmin}
                </a>
            </div>
        </div>
HTML;
    }
}
