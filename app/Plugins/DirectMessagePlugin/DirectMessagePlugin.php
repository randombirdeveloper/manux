<?php

declare(strict_types=1);

namespace App\Plugins\DirectMessagePlugin;

use App\Core\Container;
use App\Http\Controllers\Api\V1\DmChatApiController;
use App\Http\Router;
use App\Plugins\PluginInterface;
use App\View\Theme\ThemeHookEngine;

class DirectMessagePlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.direct_message.name');
    }

    public function getSlug(): string
    {
        return 'direct_message';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.direct_message.author');
    }

    public function getDescription(): string
    {
        return __('plugins.direct_message.description');
    }

    public function register(Container $container): void
    {
        $container->singleton(DmChatApiController::class, function () {
            return new DmChatApiController();
        });
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        ThemeHookEngine::getInstance()->addHook('dm_popover', function (): string {
            if (!self::$attached) {
                return '';
            }

            $chatTitle = __('plugins.direct_message.chat_title');
            $newMsgLabel = __('plugins.direct_message.new_message');
            $typePlaceholder = __('plugins.direct_message.type_message');
            $sendLabel = __('plugins.direct_message.send');

            return "<div id='dm-chat-popover' class='fixed bottom-4 right-4 z-50 flex flex-col items-end'>
                <div id='dm-chat-window' class='hidden w-80 sm:w-96 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden mb-3 transition-all duration-300'>
                    <div class='bg-brand-600 px-4 py-3 text-white flex items-center justify-between'>
                        <div class='flex items-center gap-2 font-bold text-sm'>
                            <i class='fa-solid fa-comments'></i>
                            <span>{$chatTitle}</span>
                        </div>
                        <button type='button' id='dm-chat-close' class='text-white/80 hover:text-white text-xs p-1'>
                            <i class='fa-solid fa-xmark'></i>
                        </button>
                    </div>
                    <div id='dm-messages-container' class='h-72 p-4 overflow-y-auto space-y-2.5 text-xs bg-slate-50 dark:bg-slate-950/50'>
                    </div>
                    <form id='dm-send-form' class='p-3 border-t border-slate-200 dark:border-slate-800 flex items-center gap-2 bg-white dark:bg-slate-900'>
                        <input type='hidden' id='dm-active-cid' value='0'>
                        <input type='text' id='dm-input-text' placeholder='{$typePlaceholder}' class='form-control flex-1 text-xs rounded-xl px-3 py-2 border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-100 outline-none'>
                        <button type='submit' class='btn btn-xs btn-primary rounded-xl px-3 py-2 font-bold'>
                            <i class='fa-solid fa-paper-plane'></i>
                        </button>
                    </form>
                </div>
                <button type='button' id='dm-toggle-btn' class='w-12 h-12 rounded-full bg-brand-600 text-white shadow-xl hover:bg-brand-700 hover:scale-105 active:scale-95 transition-all flex items-center justify-center text-lg relative cursor-pointer'>
                    <i class='fa-solid fa-message'></i>
                    <span id='dm-unread-badge' class='hidden absolute -top-1 -right-1 bg-red-500 text-white text-[10px] font-black w-5 h-5 rounded-full items-center justify-center border-2 border-white dark:border-slate-900'>0</span>
                </button>
            </div>";
        });

        if ($container->has(Router::class)) {
            $router = $container->get(Router::class);
            $this->registerRoutes($router);
        }
    }

    public function registerRoutes(Router $router): void
    {
        if (!self::$attached) {
            return;
        }

        $router->get('/api/v1/dm/conversations', [DmChatApiController::class, 'conversations']);
        $router->get('/api/v1/dm/messages/{id}', [DmChatApiController::class, 'messages']);
        $router->post('/api/v1/dm/send', [DmChatApiController::class, 'send']);
        $router->post('/api/v1/dm/read/{id}', [DmChatApiController::class, 'read']);
    }

    public function detach(): void
    {
        self::$attached = false;
    }

    public static function isAttached(): bool
    {
        return self::$attached;
    }

    public function getMigrations(): array
    {
        return [];
    }
}
