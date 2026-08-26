<div class="card" style="max-width: 400px; margin: 4rem auto;">
    <h2><?= __('admin.login.title') ?></h2>
    <form action="<?= function_exists('route') ? route('login') : site_url('/login') ?>" method="POST">
        <div style="margin-bottom: 1rem;">
            <label style="display: block; margin-bottom: 0.5rem;"><?= __('admin.modules.members.email') ?></label>
            <input type="email" name="email" required style="width: 100%; padding: 0.5rem; border-radius: 0.25rem; border: 1px solid #334155; background: #0f172a; color: white;">
        </div>
        <div style="margin-bottom: 1rem;">
            <label style="display: block; margin-bottom: 0.5rem;"><?= __('admin.login.password') ?></label>
            <input type="password" name="password" required style="width: 100%; padding: 0.5rem; border-radius: 0.25rem; border: 1px solid #334155; background: #0f172a; color: white;">
        </div>
        <button type="submit" class="btn" style="width: 100%;"><?= __('admin.login.submit') ?></button>
    </form>
</div>
