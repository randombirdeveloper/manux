<?php

declare(strict_types=1);

namespace App\Plugins;

enum PluginCapability: string
{
    case DATABASE = 'database';
    case NETWORK = 'network';
    case FILESYSTEM = 'filesystem';
    case QUEUE = 'queue';
    case ADMIN_ROUTES = 'admin_routes';
    case SYSTEM_SETTINGS = 'system_settings';
    case PAYMENT = 'payment';
    case AI = 'ai';

    public function label(): string
    {
        $key = 'plugins.capability_' . $this->value;
        $label = function_exists('__') ? __($key) : $key;
        return $label !== $key ? $label : ucfirst(str_replace('_', ' ', $this->value));
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::DATABASE => 'bg-blue-500/15 text-blue-400 border-blue-500/30',
            self::NETWORK => 'bg-purple-500/15 text-purple-400 border-purple-500/30',
            self::FILESYSTEM => 'bg-amber-500/15 text-amber-400 border-amber-500/30',
            self::QUEUE => 'bg-teal-500/15 text-teal-400 border-teal-500/30',
            self::ADMIN_ROUTES => 'bg-rose-500/15 text-rose-400 border-rose-500/30',
            self::SYSTEM_SETTINGS => 'bg-indigo-500/15 text-indigo-400 border-indigo-500/30',
            self::PAYMENT => 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30',
            self::AI => 'bg-cyan-500/15 text-cyan-400 border-cyan-500/30',
        };
    }
}
