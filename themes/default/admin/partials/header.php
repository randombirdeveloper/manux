<!-- Top Navigation Header -->
<header class="h-16 bg-dark-surface border-b border-dark-border px-4 md:px-6 flex items-center justify-between sticky top-0 z-40">
    <div class="flex items-center gap-3 flex-1">
        <!-- Persistent Sidebar Toggle Button (Completely Square / rounded-none) -->
        <button type="button" id="sidebar-toggle-header" title="Toggle Sidebar Navigation" class="w-10 h-10 rounded-none aspect-square text-dark-muted hover:text-white border border-dark-border bg-dark-bg hover:bg-dark-hover transition-all flex items-center justify-center flex-shrink-0 p-0">
            <i class="fa-solid fa-bars text-base"></i>
        </button>

        <!-- Full-Width 100% Search Input via FormBuilder -->
        <div class="w-full">
            <?php
            use App\Form\FormBuilder;
            echo FormBuilder::create('#', 'GET')
                ->setWrapForm(false)
                ->text('q', [
                    'label' => '',
                    'placeholder' => __('admin.header.search_placeholder'),
                    'icon' => 'fa-magnifying-glass',
                    'class' => 'rounded-lg py-2.5 w-full',
                ])
                ->renderFieldsOnly();
            ?>
        </div>
    </div>

    <div class="flex items-center gap-3 md:gap-4 ml-4">
        <!-- Private Messages Link -->
        <a href="<?= route('admin.private_messages') ?>" class="relative text-dark-muted hover:text-white p-2 rounded-lg hover:bg-dark-hover transition-all" title="<?= __('admin.header.messages') ?>">
            <i class="fa-solid fa-envelope text-lg"></i>
            <span class="w-4 h-4 bg-brand-600 text-white text-[10px] font-bold rounded-full flex items-center justify-center absolute -top-1 -right-1">3</span>
        </a>

        <!-- Notifications Link -->
        <button type="button" class="relative text-dark-muted hover:text-white p-2 rounded-lg hover:bg-dark-hover transition-all" title="<?= __('admin.header.notifications') ?>">
            <i class="fa-solid fa-bell text-lg"></i>
            <span class="w-4 h-4 bg-brand-600 text-white text-[10px] font-bold rounded-full flex items-center justify-center absolute -top-1 -right-1">5</span>
        </button>

        <!-- View Public Forum Site Link -->
        <a href="<?= route('forum.index') ?>" target="_blank" class="text-dark-muted hover:text-white p-2 rounded-lg hover:bg-dark-hover transition-all" title="<?= __('admin.header.view_site') ?>">
            <i class="fa-solid fa-arrow-up-right-from-square text-lg"></i>
        </a>

        <!-- User Profile & Logout -->
        <div class="flex items-center gap-3 pl-3 md:pl-4 border-l border-dark-border">
            <div class="w-9 h-9 rounded-full bg-brand-600 flex items-center justify-center text-xs font-bold text-white shadow-md flex-shrink-0">
                SA
            </div>
            <div class="hidden sm:flex items-center gap-2">
                <span class="text-sm font-semibold text-white">Admin User</span>
                <a href="<?= route('admin.logout') ?>" class="text-xs text-rose-400 hover:text-rose-300 font-semibold ml-2 flex items-center gap-1" title="<?= __('admin.header.sign_out') ?>">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span><?= __('admin.header.sign_out') ?></span>
                </a>
            </div>
        </div>
    </div>
</header>
