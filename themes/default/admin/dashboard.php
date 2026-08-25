<div class="space-y-6">
    <!-- Dashboard Top Bar -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-gauge text-brand-600"></i>
                <span><?= __('admin.dashboard.title') ?></span>
            </h1>
            <p class="text-xs text-dark-muted m-0 mt-1"><?= __('admin.dashboard.subtitle') ?></p>
        </div>
        <div class="flex items-center gap-3">
            <button class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-4 py-2 rounded-full shadow-lg shadow-brand-600/30 flex items-center gap-2 transition-all">
                <i class="fa-solid fa-plus"></i>
                <span><?= __('admin.dashboard.create_new') ?></span>
            </button>
        </div>
    </div>

    <!-- 4 Primary Stat Cards Grid (Matching DarkPan & HelpDesk reference) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Users Stat Card -->
        <div class="bg-dark-surface border border-dark-border rounded-xl p-5 flex items-center justify-between hover:border-brand-600/60 transition-all shadow-md">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-dark-muted m-0"><?= __('admin.dashboard.total_users') ?></p>
                <h2 class="text-3xl font-bold text-white m-0 mt-1"><?= number_format($stats['users_count'] ?? 120) ?></h2>
                <p class="text-xs text-emerald-400 font-medium m-0 mt-2 flex items-center gap-1">
                    <i class="fa-solid fa-arrow-trend-up"></i> <?= __('admin.dashboard.this_week') ?>
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-brand-600/15 text-brand-600 text-xl flex items-center justify-center">
                <i class="fa-solid fa-users"></i>
            </div>
        </div>

        <!-- Threads Stat Card -->
        <div class="bg-dark-surface border border-dark-border rounded-xl p-5 flex items-center justify-between hover:border-brand-600/60 transition-all shadow-md">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-dark-muted m-0"><?= __('admin.nav.topics') ?></p>
                <h2 class="text-3xl font-bold text-white m-0 mt-1"><?= number_format($stats['threads_count'] ?? 450) ?></h2>
                <p class="text-xs text-emerald-400 font-medium m-0 mt-2 flex items-center gap-1">
                    <i class="fa-solid fa-arrow-trend-up"></i> <?= __('admin.dashboard.this_week') ?>
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-brand-600/15 text-brand-600 text-xl flex items-center justify-center">
                <i class="fa-solid fa-comments"></i>
            </div>
        </div>

        <!-- Posts Stat Card -->
        <div class="bg-dark-surface border border-dark-border rounded-xl p-5 flex items-center justify-between hover:border-brand-600/60 transition-all shadow-md">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-dark-muted m-0"><?= __('admin.dashboard.total_posts') ?></p>
                <h2 class="text-3xl font-bold text-white m-0 mt-1"><?= number_format($stats['posts_count'] ?? 1890) ?></h2>
                <p class="text-xs text-emerald-400 font-medium m-0 mt-2 flex items-center gap-1">
                    <i class="fa-solid fa-arrow-trend-up"></i> +24% this month
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-brand-600/15 text-brand-600 text-xl flex items-center justify-center">
                <i class="fa-solid fa-paper-plane"></i>
            </div>
        </div>

        <!-- Pending Reports Stat Card -->
        <div class="bg-dark-surface border border-dark-border rounded-xl p-5 flex items-center justify-between hover:border-brand-600/60 transition-all shadow-md">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-dark-muted m-0">Pending Reports</p>
                <h2 class="text-3xl font-bold text-brand-600 m-0 mt-1"><?= number_format($stats['reports_count'] ?? 3) ?></h2>
                <p class="text-xs text-amber-400 font-medium m-0 mt-2 flex items-center gap-1">
                    <i class="fa-solid fa-triangle-exclamation"></i> Requires review
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-brand-600/15 text-brand-600 text-xl flex items-center justify-center">
                <i class="fa-solid fa-flag"></i>
            </div>
        </div>
    </div>

    <!-- Analytics & CORONA Reference Grid (Current Balance Donut + Open Projects List) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left: Donut Circle Chart & Transfers Card (Matching CORONA screenshot) -->
        <div class="bg-dark-surface border border-dark-border rounded-xl p-6 flex flex-col justify-between shadow-md">
            <div>
                <h3 class="text-base font-bold text-white m-0">Current Balance & Health</h3>
                <p class="text-xs text-dark-muted m-0 mt-1">Resource allocation and active queue utilization</p>

                <!-- Glowing Donut Arc -->
                <div class="py-6 flex flex-col items-center justify-center relative">
                    <div class="w-40 h-40 rounded-full border-8 border-dark-border border-t-brand-600 border-r-brand-600 flex flex-col items-center justify-center shadow-lg shadow-brand-600/20">
                        <span class="text-2xl font-bold text-white">360$</span>
                        <span class="text-[10px] text-dark-muted">Total Expense</span>
                    </div>
                </div>
            </div>

            <!-- Transfer List -->
            <div class="space-y-3 pt-4 border-t border-dark-border">
                <div class="flex items-center justify-between p-3 bg-dark-bg/60 rounded-lg">
                    <div>
                        <p class="text-xs font-semibold text-white m-0">Transfer to Stripe</p>
                        <p class="text-[10px] text-dark-muted m-0">Dec 25, 2026</p>
                    </div>
                    <span class="text-sm font-bold text-white">650$</span>
                </div>
                <div class="flex items-center justify-between p-3 bg-dark-bg/60 rounded-lg">
                    <div>
                        <p class="text-xs font-semibold text-white m-0">Transfer to Paypal</p>
                        <p class="text-[10px] text-dark-muted m-0">Dec 31, 2026</p>
                    </div>
                    <span class="text-sm font-bold text-white">530$</span>
                </div>
            </div>
        </div>

        <!-- Right: Open Projects & Activity List (Matching CORONA screenshot) -->
        <div class="lg:col-span-2 bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h3 class="text-base font-bold text-white m-0">Open Projects & Tasks</h3>
                    <p class="text-xs text-dark-muted m-0 mt-1">Your real-time background status and task queues</p>
                </div>
                <a href="#" class="text-xs font-semibold text-brand-600 hover:text-brand-500 transition-colors">View History</a>
            </div>

            <div class="space-y-4">
                <!-- Task 1 -->
                <div class="flex items-center justify-between p-4 bg-dark-bg/50 rounded-xl border border-dark-border hover:border-brand-600/40 transition-all">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 rounded-lg bg-sky-500/15 text-sky-400 text-lg flex items-center justify-center flex-shrink-0">
                            <i class="fa-solid fa-file-code"></i>
                        </div>
                        <div>
                            <h4 class="text-sm font-semibold text-white m-0">New Document</h4>
                            <p class="text-xs text-dark-muted m-0 mt-0.5">Broadcast web app mockup</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <span class="text-xs text-dark-muted">15 minutes ago</span>
                        <p class="text-xs font-medium text-slate-300 m-0 mt-0.5">30 tasks, 5 issues</p>
                    </div>
                </div>

                <!-- Task 2 -->
                <div class="flex items-center justify-between p-4 bg-dark-bg/50 rounded-xl border border-dark-border hover:border-brand-600/40 transition-all">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 rounded-lg bg-emerald-500/15 text-emerald-400 text-lg flex items-center justify-center flex-shrink-0">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                        </div>
                        <div>
                            <h4 class="text-sm font-semibold text-white m-0">New Design</h4>
                            <p class="text-xs text-dark-muted m-0 mt-0.5">Upload new theme design</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <span class="text-xs text-dark-muted">1 hour ago</span>
                        <p class="text-xs font-medium text-slate-300 m-0 mt-0.5">23 tasks, 5 issues</p>
                    </div>
                </div>

                <!-- Task 3 -->
                <div class="flex items-center justify-between p-4 bg-dark-bg/50 rounded-xl border border-dark-border hover:border-brand-600/40 transition-all">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 rounded-lg bg-cyan-500/15 text-cyan-400 text-lg flex items-center justify-center flex-shrink-0">
                            <i class="fa-solid fa-clock"></i>
                        </div>
                        <div>
                            <h4 class="text-sm font-semibold text-white m-0">Project Meeting</h4>
                            <p class="text-xs text-dark-muted m-0 mt-0.5">New project architecture discussion</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <span class="text-xs text-dark-muted">35 minutes ago</span>
                        <p class="text-xs font-medium text-slate-300 m-0 mt-0.5">15 tasks, 2 issues</p>
                    </div>
                </div>

                <!-- Task 4 -->
                <div class="flex items-center justify-between p-4 bg-dark-bg/50 rounded-xl border border-dark-border hover:border-brand-600/40 transition-all">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 rounded-lg bg-amber-500/15 text-amber-400 text-lg flex items-center justify-center flex-shrink-0">
                            <i class="fa-solid fa-envelope-open-text"></i>
                        </div>
                        <div>
                            <h4 class="text-sm font-semibold text-white m-0">Broadcast Mail</h4>
                            <p class="text-xs text-dark-muted m-0 mt-0.5">Sent release details to team</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <span class="text-xs text-dark-muted">55 minutes ago</span>
                        <p class="text-xs font-medium text-slate-300 m-0 mt-0.5">35 tasks, 7 issues</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity Table (Matching DarkPan & CORONA reference table) -->
    <div class="bg-dark-surface border border-dark-border rounded-xl overflow-hidden shadow-md">
        <div class="px-6 py-4 border-b border-dark-border flex items-center justify-between">
            <h3 class="text-base font-bold text-white m-0 flex items-center gap-2">
                <i class="fa-solid fa-receipt text-brand-600"></i>
                <span>Recent System Activity & Invoices</span>
            </h3>
            <a href="#" class="text-xs font-semibold text-brand-600 hover:text-brand-500 transition-colors">Show All</a>
        </div>

        <!-- Desktop View Table (hidden on mobile, visible on md+) -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-dark-bg/80 text-dark-muted uppercase tracking-wider font-semibold border-b border-dark-border">
                    <tr>
                        <th class="px-6 py-3">Date</th>
                        <th class="px-6 py-3">Invoice</th>
                        <th class="px-6 py-3">User</th>
                        <th class="px-6 py-3">Amount</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dark-border">
                    <tr class="hover:bg-dark-hover/50 transition-colors">
                        <td class="px-6 py-4 text-dark-muted font-mono">01 Jan 2026</td>
                        <td class="px-6 py-4 font-semibold text-white">INV-0123</td>
                        <td class="px-6 py-4 text-slate-300">Jhon Doe</td>
                        <td class="px-6 py-4 font-bold text-white">$123</td>
                        <td class="px-6 py-4"><span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400">Paid</span></td>
                        <td class="px-6 py-4 text-right">
                            <a href="#" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-3.5 py-1.5 rounded-lg shadow-md shadow-brand-600/30 transition-all inline-block">Detail</a>
                        </td>
                    </tr>
                    <tr class="hover:bg-dark-hover/50 transition-colors">
                        <td class="px-6 py-4 text-dark-muted font-mono">01 Jan 2026</td>
                        <td class="px-6 py-4 font-semibold text-white">INV-0124</td>
                        <td class="px-6 py-4 text-slate-300">Stella Johnson</td>
                        <td class="px-6 py-4 font-bold text-white">$450</td>
                        <td class="px-6 py-4"><span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400">Paid</span></td>
                        <td class="px-6 py-4 text-right">
                            <a href="#" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-3.5 py-1.5 rounded-lg shadow-md shadow-brand-600/30 transition-all inline-block">Detail</a>
                        </td>
                    </tr>
                    <tr class="hover:bg-dark-hover/50 transition-colors">
                        <td class="px-6 py-4 text-dark-muted font-mono">01 Jan 2026</td>
                        <td class="px-6 py-4 font-semibold text-white">INV-0125</td>
                        <td class="px-6 py-4 text-slate-300">Admin User</td>
                        <td class="px-6 py-4 font-bold text-white">$890</td>
                        <td class="px-6 py-4"><span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-500/15 text-amber-400">Pending</span></td>
                        <td class="px-6 py-4 text-right">
                            <a href="#" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-3.5 py-1.5 rounded-lg shadow-md shadow-brand-600/30 transition-all inline-block">Detail</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Mobile Responsive Cards View (visible on mobile, hidden on md+) -->
        <div class="block md:hidden p-4 space-y-4 divide-y divide-dark-border">
            <!-- Mobile Card 1 -->
            <div class="space-y-2.5">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-dark-muted">Invoice</span>
                    <span class="font-bold text-white">INV-0123</span>
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-dark-muted">User</span>
                    <span class="text-slate-300">Jhon Doe</span>
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-dark-muted">Amount</span>
                    <span class="font-bold text-white">$123</span>
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-dark-muted">Status</span>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400">Paid</span>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-dark-border/40">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-dark-muted">Date: 01 Jan 2026</span>
                    <a href="#" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-3.5 py-1.5 rounded-lg shadow-md shadow-brand-600/30 transition-all">Detail</a>
                </div>
            </div>

            <!-- Mobile Card 2 -->
            <div class="space-y-2.5 pt-4">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-dark-muted">Invoice</span>
                    <span class="font-bold text-white">INV-0124</span>
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-dark-muted">User</span>
                    <span class="text-slate-300">Stella Johnson</span>
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-dark-muted">Amount</span>
                    <span class="font-bold text-white">$450</span>
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-dark-muted">Status</span>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400">Paid</span>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-dark-border/40">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-dark-muted">Date: 01 Jan 2026</span>
                    <a href="#" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-3.5 py-1.5 rounded-lg shadow-md shadow-brand-600/30 transition-all">Detail</a>
                </div>
            </div>
        </div>
    </div>
</div>
