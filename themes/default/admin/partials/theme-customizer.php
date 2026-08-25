<!-- Floating Theme Customizer Button (Bottom-Right, Flat without Shadow) -->
<button type="button" id="theme-customizer-toggle" data-theme-customizer-toggle title="Theme Customizer" class="fixed bottom-6 right-6 z-50 w-12 h-12 rounded-2xl bg-brand-600 hover:bg-brand-700 text-white flex items-center justify-center text-xl transition-all hover:scale-110 active:scale-95 border border-brand-600/50">
    <i class="fa-solid fa-palette"></i>
</button>

<!-- Floating Theme Customizer Panel (Flat without Shadow) -->
<div id="theme-customizer-panel" data-theme-customizer-panel class="hidden fixed bottom-22 right-6 z-50 w-80 bg-dark-surface border border-dark-border rounded-2xl p-5 space-y-5 animate-in fade-in slide-in-from-bottom-4 duration-200">
    <div class="flex items-center justify-between border-b border-dark-border pb-3">
        <h3 class="text-sm font-bold text-white uppercase tracking-wider flex items-center gap-2 m-0">
            <i class="fa-solid fa-sliders text-brand-600"></i>
            <span>Theme Customizer</span>
        </h3>
        <button type="button" data-theme-customizer-close class="text-dark-muted hover:text-white text-sm p-1 transition-colors">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <!-- Appearance Mode (Dark / Light) -->
    <div class="space-y-2">
        <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted">Appearance Mode</label>
        <div class="grid grid-cols-2 gap-2">
            <button type="button" data-theme-mode="dark" class="px-3 py-2 rounded-xl border border-dark-border bg-dark-bg text-white text-xs font-semibold flex items-center justify-center gap-2 transition-all hover:border-brand-600/50">
                <i class="fa-solid fa-moon text-brand-500"></i>
                <span>Dark Mode</span>
            </button>
            <button type="button" data-theme-mode="light" class="px-3 py-2 rounded-xl border border-dark-border bg-dark-bg text-white text-xs font-semibold flex items-center justify-center gap-2 transition-all hover:border-brand-600/50">
                <i class="fa-solid fa-sun text-amber-500"></i>
                <span>Light Mode</span>
            </button>
        </div>
    </div>

    <!-- Color Palette Presets -->
    <div class="space-y-2">
        <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted">Accent Color Palette</label>
        <div class="grid grid-cols-4 gap-2.5">
            <button type="button" data-theme-accent="crimson" title="Crimson Red" class="h-10 rounded-xl bg-rose-600 border-2 border-transparent hover:scale-105 transition-all flex items-center justify-center text-white text-xs font-bold">
                <i class="fa-solid fa-check opacity-0 check-icon"></i>
            </button>
            <button type="button" data-theme-accent="emerald" title="Emerald Green" class="h-10 rounded-xl bg-emerald-600 border-2 border-transparent hover:scale-105 transition-all flex items-center justify-center text-white text-xs font-bold">
                <i class="fa-solid fa-check opacity-0 check-icon"></i>
            </button>
            <button type="button" data-theme-accent="indigo" title="Indigo Blue" class="h-10 rounded-xl bg-indigo-600 border-2 border-transparent hover:scale-105 transition-all flex items-center justify-center text-white text-xs font-bold">
                <i class="fa-solid fa-check opacity-0 check-icon"></i>
            </button>
            <button type="button" data-theme-accent="amber" title="Amber Gold" class="h-10 rounded-xl bg-amber-500 border-2 border-transparent hover:scale-105 transition-all flex items-center justify-center text-white text-xs font-bold">
                <i class="fa-solid fa-check opacity-0 check-icon"></i>
            </button>
        </div>
    </div>

    <!-- Layout Spacing Reset -->
    <div class="pt-2 border-t border-dark-border flex justify-end">
        <button type="button" data-theme-reset class="text-xs text-dark-muted hover:text-white font-medium transition-colors flex items-center gap-1.5">
            <i class="fa-solid fa-rotate-left text-[10px]"></i>
            <span>Reset to Default</span>
        </button>
    </div>
</div>
