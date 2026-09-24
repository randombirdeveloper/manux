<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum AvatarPreset: string
{
    case NARUTO = 'naruto';
    case ICHIGO = 'ichigo';
    case NATSU = 'natsu';
    case ASTA = 'asta';
    case YUNO = 'yuno';
    case LUFFY = 'luffy';
    case GOKU = 'goku';
    case LEVI = 'levi';
    case GOJO = 'gojo';
    case ITADORI = 'itadori';
    case TANJIRO = 'tanjiro';
    case MIDORIYA = 'midoriya';
    case KILLUA = 'killua';
    case GON = 'gon';
    case EDWARD = 'edward';
    case LIGHT = 'light';
    case DENJI = 'denji';
    case JINWOO = 'jinwoo';
    case BAAM = 'baam';
    case ZORO = 'zoro';
    case SASUKE = 'sasuke';
    case KAKASHI = 'kakashi';
    case EREN = 'eren';
    case LOID = 'loid';
    case ARTHUR_LEYWIN = 'arthur_leywin';

    case MIKASA = 'mikasa';
    case NEZUKO = 'nezuko';
    case HINATA = 'hinata';
    case SAKURA = 'sakura';
    case NAMI = 'nami';
    case ROBIN = 'robin';
    case YOR = 'yor';
    case ANYA = 'anya';
    case NOBARA = 'nobara';
    case MAKI = 'maki';
    case POWER = 'power';
    case MAKIMA = 'makima';
    case ERZA = 'erza';
    case ASUNA = 'asuna';
    case ZERO_TWO = 'zero_two';
    case REM = 'rem';
    case EMILIA = 'emilia';
    case FRIEREN = 'frieren';
    case FERN = 'fern';
    case URAKARA = 'urakara';
    case AI_HOSHINO = 'ai_hoshino';
    case CHA_HAEIN = 'cha_haein';

    case RIMURU = 'rimuru';
    case KURAPIKA = 'kurapika';
    case HANGE = 'hange';
    case ENVY = 'envy';
    case CHOPPER = 'chopper';
    case HAPPY = 'happy';
    case POCHITA = 'pochita';
    case KOROSENSEI = 'korosensei';
    case RYUK = 'ryuk';
    case L = 'l';
    case AINZ = 'ainz';
    case SUKUNA = 'sukuna';
    case MERUEM = 'meruem';
    case BOND = 'bond';
    case KING = 'king';
    case HAKU = 'haku';
    case CRONA = 'crona';
    case KANEKI = 'kaneki';

    public function characterName(): string
    {
        return match ($this) {
            self::NARUTO => 'Naruto Uzumaki',
            self::ICHIGO => 'Ichigo Kurosaki',
            self::NATSU => 'Natsu Dragneel',
            self::ASTA => 'Asta',
            self::YUNO => 'Yuno',
            self::LUFFY => 'Monkey D. Luffy',
            self::GOKU => 'Son Goku',
            self::LEVI => 'Levi Ackerman',
            self::GOJO => 'Satoru Gojo',
            self::ITADORI => 'Yuji Itadori',
            self::TANJIRO => 'Tanjiro Kamado',
            self::MIDORIYA => 'Izuku Midoriya',
            self::KILLUA => 'Killua Zoldyck',
            self::GON => 'Gon Freecss',
            self::EDWARD => 'Edward Elric',
            self::LIGHT => 'Light Yagami',
            self::DENJI => 'Denji',
            self::JINWOO => 'Sung Jin-woo',
            self::BAAM => 'Twenty-Fifth Baam',
            self::ZORO => 'Roronoa Zoro',
            self::SASUKE => 'Sasuke Uchiha',
            self::KAKASHI => 'Kakashi Hatake',
            self::EREN => 'Eren Yeager',
            self::LOID => 'Loid Forger',
            self::ARTHUR_LEYWIN => 'Arthur Leywin',
            self::MIKASA => 'Mikasa Ackerman',
            self::NEZUKO => 'Nezuko Kamado',
            self::HINATA => 'Hinata Hyuga',
            self::SAKURA => 'Sakura Haruno',
            self::NAMI => 'Nami',
            self::ROBIN => 'Nico Robin',
            self::YOR => 'Yor Forger',
            self::ANYA => 'Anya Forger',
            self::NOBARA => 'Nobara Kugisaki',
            self::MAKI => 'Maki Zenin',
            self::POWER => 'Power',
            self::MAKIMA => 'Makima',
            self::ERZA => 'Erza Scarlet',
            self::ASUNA => 'Asuna Yuuki',
            self::ZERO_TWO => 'Zero Two',
            self::REM => 'Rem',
            self::EMILIA => 'Emilia',
            self::FRIEREN => 'Frieren',
            self::FERN => 'Fern',
            self::URAKARA => 'Ochaco Uraraka',
            self::AI_HOSHINO => 'Ai Hoshino',
            self::CHA_HAEIN => 'Cha Hae-In',
            self::RIMURU => 'Rimuru Tempest',
            self::KURAPIKA => 'Kurapika',
            self::HANGE => 'Hange Zoe',
            self::ENVY => 'Envy',
            self::CHOPPER => 'Tony Tony Chopper',
            self::HAPPY => 'Happy',
            self::POCHITA => 'Pochita',
            self::KOROSENSEI => 'Korosensei',
            self::RYUK => 'Ryuk',
            self::L => 'L Lawliet',
            self::AINZ => 'Ainz Ooal Gown',
            self::SUKUNA => 'Ryomen Sukuna',
            self::MERUEM => 'Meruem',
            self::BOND => 'Bond Forger',
            self::KING => 'King',
            self::HAKU => 'Haku',
            self::CRONA => 'Crona',
            self::KANEKI => 'Ken Kaneki',
        };
    }

    public function gender(): string
    {
        return match ($this) {
            self::NARUTO,
            self::ICHIGO,
            self::NATSU,
            self::ASTA,
            self::YUNO,
            self::LUFFY,
            self::GOKU,
            self::LEVI,
            self::GOJO,
            self::ITADORI,
            self::TANJIRO,
            self::MIDORIYA,
            self::KILLUA,
            self::GON,
            self::EDWARD,
            self::LIGHT,
            self::DENJI,
            self::JINWOO,
            self::BAAM,
            self::ZORO,
            self::SASUKE,
            self::KAKASHI,
            self::EREN,
            self::LOID,
            self::ARTHUR_LEYWIN => 'male',

            self::MIKASA,
            self::NEZUKO,
            self::HINATA,
            self::SAKURA,
            self::NAMI,
            self::ROBIN,
            self::YOR,
            self::ANYA,
            self::NOBARA,
            self::MAKI,
            self::POWER,
            self::MAKIMA,
            self::ERZA,
            self::ASUNA,
            self::ZERO_TWO,
            self::REM,
            self::EMILIA,
            self::FRIEREN,
            self::FERN,
            self::URAKARA,
            self::AI_HOSHINO,
            self::CHA_HAEIN => 'female',

            default => 'other',
        };
    }

    public function filename(): string
    {
        return $this->value . '.webp';
    }

    public function url(): string
    {
        return '/assets/media/avatars/' . $this->filename();
    }

    public static function allPresets(): array
    {
        try {
            $service = new \App\Application\Services\MediaPresetService();
            $dbPresets = $service->getAllAvatars();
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
                'name' => $case->characterName(),
                'title' => $case->characterName(),
                'gender' => $case->gender(),
                'category' => $case->gender(),
                'filename' => $case->filename(),
                'url' => $case->url(),
            ];
        }
        return $list;
    }

    public static function byGender(string $gender): array
    {
        try {
            $service = new \App\Application\Services\MediaPresetService();
            $dbPresets = $service->getAllAvatars($gender);
            if (!empty($dbPresets)) {
                return $dbPresets;
            }
        } catch (\Throwable $e) {
            error_log($e->getMessage());
        }

        $filtered = [];
        foreach (self::cases() as $case) {
            if ($case->gender() === $gender) {
                $filtered[$case->value] = [
                    'slug' => $case->value,
                    'name' => $case->characterName(),
                    'title' => $case->characterName(),
                    'gender' => $case->gender(),
                    'category' => $case->gender(),
                    'filename' => $case->filename(),
                    'url' => $case->url(),
                ];
            }
        }
        return $filtered;
    }

    public static function has(string $slug): bool
    {
        if (self::tryFrom($slug) !== null) {
            return true;
        }

        try {
            $service = new \App\Application\Services\MediaPresetService();
            return $service->hasAvatar($slug);
        } catch (\Throwable $e) {
            error_log($e->getMessage());
            return false;
        }
    }
}
