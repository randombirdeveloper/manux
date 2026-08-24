<!-- Top Navigation Header -->
<header class="h-16 bg-dark-surface border-b border-dark-border px-6 flex items-center justify-between sticky top-0 z-40">
    <div class="flex items-center gap-4">
        <div class="relative hidden md:block w-72">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-dark-muted text-sm"></i>
            <input type="text" placeholder="Search Here.." class="w-full bg-dark-bg border border-dark-border rounded-full py-1.5 pl-10 pr-4 text-sm text-white placeholder:text-dark-muted focus:border-brand-600 outline-none transition-all">
        </div>
    </div>

    <div class="flex items-center gap-4">
        <button type="button" class="relative text-dark-muted hover:text-white p-2 rounded-lg hover:bg-dark-elevated transition-all" title="Messages">
            <i class="fa-solid fa-envelope text-lg"></i>
            <span class="w-4 h-4 bg-brand-600 text-white text-[10px] font-bold rounded-full flex items-center justify-center absolute -top-1 -right-1">3</span>
        </button>

        <button type="button" class="relative text-dark-muted hover:text-white p-2 rounded-lg hover:bg-dark-elevated transition-all" title="Notifications">
            <i class="fa-solid fa-bell text-lg"></i>
            <span class="w-4 h-4 bg-brand-600 text-white text-[10px] font-bold rounded-full flex items-center justify-center absolute -top-1 -right-1">5</span>
        </button>

        <a href="<?= route('forum.index') ?>" target="_blank" class="text-dark-muted hover:text-white p-2 rounded-lg hover:bg-dark-elevated transition-all" title="View Public Forum Site">
            <i class="fa-solid fa-arrow-up-right-from-square text-lg"></i>
        </a>

        <div class="flex items-center gap-3 pl-4 border-l border-dark-border">
            <div class="w-9 h-9 rounded-full bg-brand-600 flex items-center justify-center text-xs font-bold text-white shadow-md">
                SA
            </div>
            <div class="flex items-center gap-2">
                <span class="text-sm font-semibold text-white">Admin User</span>
                <a href="<?= route('admin.logout') ?>" class="text-xs text-rose-400 hover:text-rose-300 font-semibold ml-2 flex items-center gap-1" title="Sign Out">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>Exit</span>
                </a>
            </div>
        </div>
    </div>
</header>
