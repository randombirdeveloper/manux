<div class="card">
    <h1>Admin Control Panel</h1>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-top: 1.5rem;">
        <div style="background: #0f172a; padding: 1rem; border-radius: 0.5rem; text-align: center;">
            <h3 style="margin: 0; font-size: 2rem; color: #38bdf8;"><?= $stats['users_count'] ?? 0 ?></h3>
            <p style="margin: 0.5rem 0 0 0; color: #94a3b8;">Total Users</p>
        </div>
        <div style="background: #0f172a; padding: 1rem; border-radius: 0.5rem; text-align: center;">
            <h3 style="margin: 0; font-size: 2rem; color: #38bdf8;"><?= $stats['threads_count'] ?? 0 ?></h3>
            <p style="margin: 0.5rem 0 0 0; color: #94a3b8;">Total Threads</p>
        </div>
        <div style="background: #0f172a; padding: 1rem; border-radius: 0.5rem; text-align: center;">
            <h3 style="margin: 0; font-size: 2rem; color: #38bdf8;"><?= $stats['posts_count'] ?? 0 ?></h3>
            <p style="margin: 0.5rem 0 0 0; color: #94a3b8;">Total Posts</p>
        </div>
        <div style="background: #0f172a; padding: 1rem; border-radius: 0.5rem; text-align: center;">
            <h3 style="margin: 0; font-size: 2rem; color: #38bdf8;"><?= $stats['reports_count'] ?? 0 ?></h3>
            <p style="margin: 0.5rem 0 0 0; color: #94a3b8;">Pending Reports</p>
        </div>
    </div>
</div>
