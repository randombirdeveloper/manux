<div class="flex flex-col gap-6">
    <!-- Page Header Title -->
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold m-0 text-white flex items-center gap-3">
                <i class="fa-solid fa-gauge-high text-primary"></i>
                <span>Admin Control Panel</span>
            </h1>
            <p class="text-sm text-muted m-0">Platform overview, system metrics, and real-time activity analytics.</p>
        </div>
        <div class="flex gap-2">
            <button class="btn btn-primary btn-sm flex items-center gap-2">
                <i class="fa-solid fa-plus"></i>
                <span>Quick Action</span>
            </button>
        </div>
    </div>

    <!-- 4 Primary Stat Cards (Matching DarkPan Reference Layout) -->
    <div class="grid grid--cols-4 gap--md">
        <!-- Stat Card 1 -->
        <div class="card card--glass p-5 flex items-center justify-between border-surface hover:border-primary transition-all">
            <div>
                <p class="text-xs font-semibold text-muted uppercase tracking-wider mb-1">Total Users</p>
                <h2 class="text-3xl font-bold text-primary m-0"><?= number_format($stats['users_count'] ?? 120) ?></h2>
                <span class="text-xs text-success flex items-center gap-1 mt-1">
                    <i class="fa-solid fa-arrow-trend-up"></i> +12% this week
                </span>
            </div>
            <div class="w-12 h-12 rounded-circle bg-primary-alpha text-primary text-xl flex items-center justify-center">
                <i class="fa-solid fa-users"></i>
            </div>
        </div>

        <!-- Stat Card 2 -->
        <div class="card card--glass p-5 flex items-center justify-between border-surface hover:border-primary transition-all">
            <div>
                <p class="text-xs font-semibold text-muted uppercase tracking-wider mb-1">Total Threads</p>
                <h2 class="text-3xl font-bold text-primary m-0"><?= number_format($stats['threads_count'] ?? 450) ?></h2>
                <span class="text-xs text-success flex items-center gap-1 mt-1">
                    <i class="fa-solid fa-arrow-trend-up"></i> +8% this week
                </span>
            </div>
            <div class="w-12 h-12 rounded-circle bg-primary-alpha text-primary text-xl flex items-center justify-center">
                <i class="fa-solid fa-comments"></i>
            </div>
        </div>

        <!-- Stat Card 3 -->
        <div class="card card--glass p-5 flex items-center justify-between border-surface hover:border-primary transition-all">
            <div>
                <p class="text-xs font-semibold text-muted uppercase tracking-wider mb-1">Total Posts</p>
                <h2 class="text-3xl font-bold text-primary m-0"><?= number_format($stats['posts_count'] ?? 1890) ?></h2>
                <span class="text-xs text-success flex items-center gap-1 mt-1">
                    <i class="fa-solid fa-arrow-trend-up"></i> +24% this month
                </span>
            </div>
            <div class="w-12 h-12 rounded-circle bg-primary-alpha text-primary text-xl flex items-center justify-center">
                <i class="fa-solid fa-chart-simple"></i>
            </div>
        </div>

        <!-- Stat Card 4 -->
        <div class="card card--glass p-5 flex items-center justify-between border-surface hover:border-primary transition-all">
            <div>
                <p class="text-xs font-semibold text-muted uppercase tracking-wider mb-1">Pending Reports</p>
                <h2 class="text-3xl font-bold text-primary m-0"><?= number_format($stats['reports_count'] ?? 3) ?></h2>
                <span class="text-xs text-warning flex items-center gap-1 mt-1">
                    <i class="fa-solid fa-clock"></i> Requires moderation
                </span>
            </div>
            <div class="w-12 h-12 rounded-circle bg-primary-alpha text-primary text-xl flex items-center justify-center">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
        </div>
    </div>

    <!-- Analytics Charts Cards (Matching DarkPan Sales & Revenue Visuals) -->
    <div class="grid grid--cols-2 gap--md">
        <!-- Chart Card 1 -->
        <div class="card card--glass p-5 border-surface">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-base font-bold m-0 text-white flex items-center gap-2">
                    <i class="fa-solid fa-chart-column text-primary"></i>
                    <span>Weekly Member Traffic & Registrations</span>
                </h3>
                <a href="#" class="text-xs text-primary hover:underline">Show All</a>
            </div>
            <div class="w-full h-48 flex items-end justify-between gap-3 pt-6 border-bottom border-surface px-2">
                <!-- Bar chart items -->
                <div class="flex-1 bg-surface-hover rounded-t flex flex-col justify-end items-center transition-all hover:bg-primary" style="height: 40%;"><span class="text-xs text-muted mb-1">Mon</span></div>
                <div class="flex-1 bg-surface-hover rounded-t flex flex-col justify-end items-center transition-all hover:bg-primary" style="height: 65%;"><span class="text-xs text-muted mb-1">Tue</span></div>
                <div class="flex-1 bg-surface-hover rounded-t flex flex-col justify-end items-center transition-all hover:bg-primary" style="height: 50%;"><span class="text-xs text-muted mb-1">Wed</span></div>
                <div class="flex-1 bg-surface-hover rounded-t flex flex-col justify-end items-center transition-all hover:bg-primary" style="height: 85%;"><span class="text-xs text-muted mb-1">Thu</span></div>
                <div class="flex-1 bg-primary rounded-t flex flex-col justify-end items-center" style="height: 100%;"><span class="text-xs text-white mb-1 font-bold">Fri</span></div>
                <div class="flex-1 bg-surface-hover rounded-t flex flex-col justify-end items-center transition-all hover:bg-primary" style="height: 70%;"><span class="text-xs text-muted mb-1">Sat</span></div>
                <div class="flex-1 bg-surface-hover rounded-t flex flex-col justify-end items-center transition-all hover:bg-primary" style="height: 60%;"><span class="text-xs text-muted mb-1">Sun</span></div>
            </div>
        </div>

        <!-- Chart Card 2 -->
        <div class="card card--glass p-5 border-surface">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-base font-bold m-0 text-white flex items-center gap-2">
                    <i class="fa-solid fa-chart-area text-primary"></i>
                    <span>Discussion & Post Activity Trends</span>
                </h3>
                <a href="#" class="text-xs text-primary hover:underline">Show All</a>
            </div>
            <div class="w-full h-48 rounded bg-primary-alpha flex items-center justify-center p-4 relative overflow-hidden">
                <!-- Glowing Area Chart Mockup -->
                <svg viewBox="0 0 500 150" class="w-full h-full text-primary" style="filter: drop-shadow(0 4px 10px rgba(235, 21, 54, 0.5));">
                    <path fill="rgba(235, 21, 54, 0.25)" stroke="#eb1536" stroke-width="3" d="M0,120 Q100,20 200,90 T400,30 T500,70 L500,150 L0,150 Z"></path>
                </svg>
            </div>
        </div>
    </div>

    <!-- Recent System Activity Table (Matching DarkPan Recent Sales Table) -->
    <div class="card card--glass p-0 overflow-hidden border-surface">
        <div class="p-5 flex justify-between items-center border-bottom border-surface">
            <h3 class="text-base font-bold m-0 text-white flex items-center gap-2">
                <i class="fa-solid fa-list-check text-primary"></i>
                <span>Recent Activity & Audit Trail</span>
            </h3>
            <a href="<?= url('/admin/system') ?>" class="text-xs text-primary hover:underline">View Full Log</a>
        </div>
        <table class="table w-full text-sm">
            <thead>
                <tr class="bg-surface text-muted text-xs uppercase tracking-wider">
                    <th class="p-3 text-left">Date</th>
                    <th class="p-3 text-left">Event / Activity</th>
                    <th class="p-3 text-left">User</th>
                    <th class="p-3 text-left">Status</th>
                    <th class="p-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody>
                <tr class="border-bottom border-surface hover:bg-surface-hover">
                    <td class="p-3 font-mono text-xs text-muted">2026-08-24 21:00</td>
                    <td class="p-3 text-white font-medium">New Thread Created: "DDD Architecture in PHP 8.3"</td>
                    <td class="p-3">Jhon Doe</td>
                    <td class="p-3"><span class="badge badge--success text-xs">Published</span></td>
                    <td class="p-3 text-right"><a href="#" class="btn btn-primary btn-xs">Detail</a></td>
                </tr>
                <tr class="border-bottom border-surface hover:bg-surface-hover">
                    <td class="p-3 font-mono text-xs text-muted">2026-08-24 20:45</td>
                    <td class="p-3 text-white font-medium">Category Created: "PHP Architecture"</td>
                    <td class="p-3">Admin User</td>
                    <td class="p-3"><span class="badge badge--success text-xs">Completed</span></td>
                    <td class="p-3 text-right"><a href="#" class="btn btn-primary btn-xs">Detail</a></td>
                </tr>
                <tr class="border-bottom border-surface hover:bg-surface-hover">
                    <td class="p-3 font-mono text-xs text-muted">2026-08-24 19:30</td>
                    <td class="p-3 text-white font-medium">System Backup Generated</td>
                    <td class="p-3">System Job</td>
                    <td class="p-3"><span class="badge badge--info text-xs">Archived</span></td>
                    <td class="p-3 text-right"><a href="#" class="btn btn-primary btn-xs">Detail</a></td>
                </tr>
                <tr class="border-bottom border-surface hover:bg-surface-hover">
                    <td class="p-3 font-mono text-xs text-muted">2026-08-24 18:15</td>
                    <td class="p-3 text-white font-medium">Content Report Submitted #1042</td>
                    <td class="p-3">Moderator</td>
                    <td class="p-3"><span class="badge badge--warning text-xs">Pending</span></td>
                    <td class="p-3 text-right"><a href="#" class="btn btn-primary btn-xs">Detail</a></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
