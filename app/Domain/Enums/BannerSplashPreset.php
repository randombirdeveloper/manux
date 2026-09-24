<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum BannerSplashPreset: string
{
    case NARUTO = 'naruto';
    case ONE_PIECE = 'one_piece';
    case ATTACK_ON_TITAN = 'attack_on_titan';
    case BLEACH = 'bleach';
    case DRAGON_BALL = 'dragon_ball';
    case DEMON_SLAYER = 'demon_slayer';
    case JUJUTSU_KAISEN = 'jujutsu_kaisen';
    case HUNTER_X_HUNTER = 'hunter_x_hunter';
    case FULLMETAL_ALCHEMIST = 'fullmetal_alchemist';
    case DEATH_NOTE = 'death_note';
    case CHAINSAW_MAN = 'chainsaw_man';
    case SPY_X_FAMILY = 'spy_x_family';
    case TOKYO_GHOUL = 'tokyo_ghoul';
    case SWORD_ART_ONLINE = 'sword_art_online';
    case BLACK_CLOVER = 'black_clover';
    case ONE_PUNCH_MAN = 'one_punch_man';
    case VINLAND_SAGA = 'vinland_saga';
    case MOB_PSYCHO_100 = 'mob_psycho_100';
    case FAIRY_TAIL = 'fairy_tail';
    case BLUE_LOCK = 'blue_lock';
    case TOKYO_REVENGERS = 'tokyo_revengers';
    case DR_STONE = 'dr_stone';
    case FIRE_FORCE = 'fire_force';
    case HAIKYUU = 'haikyuu';
    case CODE_GEASS = 'code_geass';
    case EVANGELION = 'evangelion';
    case COWBOY_BEBOP = 'cowboy_bebop';
    case STEINS_GATE = 'steins_gate';
    case RE_ZERO = 're_zero';
    case OVERLORD = 'overlord';
    case MUSHOKU_TENSEI = 'mushoku_tensei';
    case BERSERK = 'berserk';
    case VAGABOND = 'vagabond';
    case KINGDOM = 'kingdom';
    case FRIEREN = 'frieren';
    case DANDADAN = 'dandadan';
    case KAIJU_NO_8 = 'kaiju_no_8';
    case OSHI_NO_KO = 'oshi_no_ko';
    case BOCCHI_THE_ROCK = 'bocchi_the_rock';
    case CYBERPUNK_EDGERUNNERS = 'cyberpunk_edgerunners';
    case HELLS_PARADISE = 'hells_paradise';
    case UNDEAD_UNLUCK = 'undead_unluck';
    case MASHLE = 'mashle';
    case MY_HERO_ACADEMIA = 'my_hero_academia';
    case JOJOS_BIZARRE_ADVENTURE = 'jojos_bizarre_adventure';
    case FATE_STAY_NIGHT = 'fate_stay_night';
    case CLASSROOM_OF_THE_ELITE = 'classroom_of_the_elite';
    case NORAGAMI = 'noragami';
    case ASSASSINATION_CLASSROOM = 'assassination_classroom';
    case SOLO_LEVELING = 'solo_leveling';
    case TOWER_OF_GOD = 'tower_of_god';
    case BEGINNING_AFTER_THE_END = 'beginning_after_the_end';
    case OMNISCIENT_READER = 'omniscient_reader';
    case NOBLESSE = 'noblesse';
    case GOD_OF_HIGH_SCHOOL = 'god_of_high_school';
    case ELECEED = 'eleceed';
    case LOOKISM = 'lookism';
    case WIND_BREAKER = 'wind_breaker';
    case NANO_MACHINE = 'nano_machine';
    case MOUNT_HUA_SECT = 'mount_hua_sect';
    case LINK_CLICK = 'link_click';
    case THE_KINGS_AVATAR = 'the_kings_avatar';
    case SCISSOR_SEVEN = 'scissor_seven';
    case HEAVEN_OFFICIALS_BLESSING = 'heaven_officials_blessing';
    case YOUR_NAME = 'your_name';

    public function title(): string
    {
        return ucwords(str_replace('_', ' ', $this->value));
    }

    public function filename(): string
    {
        return $this->value . '.webp';
    }

    public function url(): string
    {
        return '/assets/media/banners/' . $this->filename();
    }

    public function category(): string
    {
        return match ($this) {
            self::SOLO_LEVELING,
            self::TOWER_OF_GOD,
            self::BEGINNING_AFTER_THE_END,
            self::OMNISCIENT_READER,
            self::NOBLESSE,
            self::GOD_OF_HIGH_SCHOOL,
            self::ELECEED,
            self::LOOKISM,
            self::WIND_BREAKER,
            self::NANO_MACHINE,
            self::MOUNT_HUA_SECT => 'manhwa',
            self::LINK_CLICK,
            self::THE_KINGS_AVATAR,
            self::SCISSOR_SEVEN,
            self::HEAVEN_OFFICIALS_BLESSING => 'donghua',
            self::BERSERK,
            self::VAGABOND,
            self::KINGDOM => 'manga',
            default => 'anime',
        };
    }

    public static function allPresets(): array
    {
        try {
            $service = new \App\Application\Services\MediaPresetService();
            $dbPresets = $service->getAllBanners();
            if (!empty($dbPresets)) {
                return $dbPresets;
            }
        } catch (\Throwable $e) {
            error_log($e->getMessage());
        }

        $list = [];
        foreach (self::cases() as $case) {
            $list[$case->value] = [
                'slug' => $case->value,
                'title' => $case->title(),
                'name' => $case->title(),
                'category' => $case->category(),
                'source' => $case->category(),
                'filename' => $case->filename(),
                'url' => $case->url(),
            ];
        }
        return $list;
    }

    public static function has(string $slug): bool
    {
        if (self::tryFrom($slug) !== null) {
            return true;
        }

        try {
            $service = new \App\Application\Services\MediaPresetService();
            return $service->hasBanner($slug);
        } catch (\Throwable $e) {
            error_log($e->getMessage());
            return false;
        }
    }
}
