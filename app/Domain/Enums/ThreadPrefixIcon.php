<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum ThreadPrefixIcon: string
{
    case NONE = '';
    case TAG = 'fa-tag';
    case STAR = 'fa-star';
    case FIRE = 'fa-fire';
    case BOLT = 'fa-bolt';
    case CHECK = 'fa-check';
    case EXCLAMATION = 'fa-circle-exclamation';
    case QUESTION = 'fa-circle-question';
    case INFO = 'fa-circle-info';
    case BUG = 'fa-bug';
    case SHIELD = 'fa-shield-halved';
    case LOCK = 'fa-lock';
    case PIN = 'fa-thumbtack';
    case HEART = 'fa-heart';
    case THUMBS_UP = 'fa-thumbs-up';
    case BELL = 'fa-bell';
    case BOOKMARK = 'fa-bookmark';
    case CROWN = 'fa-crown';
    case GEM = 'fa-gem';
    case TROPHY = 'fa-trophy';
    case ROCKET = 'fa-rocket';
    case LIGHTBULB = 'fa-lightbulb';
    case EYE = 'fa-eye';
    case FLAG = 'fa-flag';
    case CODE = 'fa-code';
    case TERMINAL = 'fa-terminal';
    case GEAR = 'fa-gear';
    case WRENCH = 'fa-wrench';
    case HEADPHONES = 'fa-headphones';
    case CAMERA = 'fa-camera';
    case LINK = 'fa-link';
    case SPARKLES = 'fa-wand-magic-sparkles';

    public function label(): string
    {
        return match ($this) {
            self::NONE => 'admin.modules.prefixes.icons.none',
            self::TAG => 'admin.modules.prefixes.icons.tag',
            self::STAR => 'admin.modules.prefixes.icons.star',
            self::FIRE => 'admin.modules.prefixes.icons.fire',
            self::BOLT => 'admin.modules.prefixes.icons.bolt',
            self::CHECK => 'admin.modules.prefixes.icons.check',
            self::EXCLAMATION => 'admin.modules.prefixes.icons.exclamation',
            self::QUESTION => 'admin.modules.prefixes.icons.question',
            self::INFO => 'admin.modules.prefixes.icons.info',
            self::BUG => 'admin.modules.prefixes.icons.bug',
            self::SHIELD => 'admin.modules.prefixes.icons.shield',
            self::LOCK => 'admin.modules.prefixes.icons.lock',
            self::PIN => 'admin.modules.prefixes.icons.pin',
            self::HEART => 'admin.modules.prefixes.icons.heart',
            self::THUMBS_UP => 'admin.modules.prefixes.icons.thumbs_up',
            self::BELL => 'admin.modules.prefixes.icons.bell',
            self::BOOKMARK => 'admin.modules.prefixes.icons.bookmark',
            self::CROWN => 'admin.modules.prefixes.icons.crown',
            self::GEM => 'admin.modules.prefixes.icons.gem',
            self::TROPHY => 'admin.modules.prefixes.icons.trophy',
            self::ROCKET => 'admin.modules.prefixes.icons.rocket',
            self::LIGHTBULB => 'admin.modules.prefixes.icons.lightbulb',
            self::EYE => 'admin.modules.prefixes.icons.eye',
            self::FLAG => 'admin.modules.prefixes.icons.flag',
            self::CODE => 'admin.modules.prefixes.icons.code',
            self::TERMINAL => 'admin.modules.prefixes.icons.terminal',
            self::GEAR => 'admin.modules.prefixes.icons.gear',
            self::WRENCH => 'admin.modules.prefixes.icons.wrench',
            self::HEADPHONES => 'admin.modules.prefixes.icons.headphones',
            self::CAMERA => 'admin.modules.prefixes.icons.camera',
            self::LINK => 'admin.modules.prefixes.icons.link',
            self::SPARKLES => 'admin.modules.prefixes.icons.sparkles',
        };
    }

    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $translatedLabel = function_exists('__') ? __($case->label()) : $case->name;
            $options[$case->value] = $case === self::NONE
                ? $translatedLabel
                : sprintf('%s (%s)', $translatedLabel, $case->value);
        }

        return $options;
    }
}
