<?php

declare(strict_types=1);
?>
<div id='dm-chat-popover' class='fixed bottom-4 right-4 z-50 flex flex-col items-end'>
    <div id='dm-chat-window' class='hidden w-80 sm:w-96 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden mb-3 transition-all duration-300'>
        <div class='bg-brand-600 px-4 py-3 text-white flex items-center justify-between'>
            <div class='flex items-center gap-2 font-bold text-sm'>
                <i class='fa-solid fa-comments'></i>
                <span><?= htmlspecialchars($chatTitle, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <button type='button' id='dm-chat-close' class='text-white/80 hover:text-white text-xs p-1'>
                <i class='fa-solid fa-xmark'></i>
            </button>
        </div>
        <div id='dm-popover-messages-container' class='h-72 p-4 overflow-y-auto space-y-2.5 text-xs bg-slate-50 dark:bg-slate-950/50'>
        </div>
        <div id='dm-popover-typing-indicator' class='hidden px-4 py-1.5 text-[11px] text-slate-500 dark:text-slate-400 italic bg-slate-100 dark:bg-slate-900/80 border-t border-slate-200 dark:border-slate-800 flex items-center gap-2'>
            <span class='inline-block w-1.5 h-1.5 rounded-full bg-brand-500 animate-pulse'></span>
            <span id='dm-popover-typing-text'><?= htmlspecialchars(__('messages.dm_typing', ['username' => '...']), ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <form id='dm-popover-send-form' class='p-3 border-t border-slate-200 dark:border-slate-800 flex items-center gap-2 bg-white dark:bg-slate-900'>
            <input type='hidden' id='dm-popover-active-cid' value='0'>
            <input type='text' id='dm-popover-input-text' placeholder='<?= htmlspecialchars($typePlaceholder, ENT_QUOTES, 'UTF-8') ?>' class='form-control flex-1 text-xs rounded-xl px-3 py-2 border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-100 outline-none'>
            <button type='submit' class='btn btn-xs btn-primary rounded-xl px-3 py-2 font-bold'>
                <i class='fa-solid fa-paper-plane'></i>
            </button>
        </form>
    </div>
    <button type='button' id='dm-toggle-btn' class='w-12 h-12 rounded-full bg-brand-600 text-white shadow-xl hover:bg-brand-700 hover:scale-105 active:scale-95 transition-all flex items-center justify-center text-lg relative cursor-pointer'>
        <i class='fa-solid fa-message'></i>
        <span id='dm-unread-badge' class='hidden absolute -top-1 -right-1 bg-red-500 text-white text-[10px] font-black w-5 h-5 rounded-full items-center justify-center border-2 border-white dark:border-slate-900'>0</span>
    </button>
</div>
