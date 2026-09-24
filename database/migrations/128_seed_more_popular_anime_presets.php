<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare('INSERT INTO media_presets (type, slug, title, category, image_path, is_active, created_at, updated_at) VALUES (:type, :slug, :title, :category, :image_path, 1, :created_at, :updated_at)');

        $avatars = [
            ['aizen', 'Sosuke Aizen', 'male'],
            ['rukia', 'Rukia Kuchiki', 'female'],
            ['minato', 'Minato Namikaze', 'male'],
            ['jiraiya', 'Jiraiya', 'male'],
            ['shanks', 'Shanks', 'male'],
            ['ace', 'Portgas D. Ace', 'male'],
            ['hancock', 'Boa Hancock', 'female'],
            ['megumi', 'Megumi Fushiguro', 'male'],
            ['yuta', 'Yuta Okkotsu', 'male'],
            ['zenitsu', 'Zenitsu Agatsuma', 'male'],
            ['inosuke', 'Inosuke Hashibira', 'male'],
            ['akaza', 'Akaza', 'male'],
            ['lelouch', 'Lelouch Lamperouge', 'male'],
            ['cc', 'C.C.', 'female'],
            ['saber', 'Saber', 'female'],
            ['gilgamesh', 'Gilgamesh', 'male'],
            ['kurisu', 'Kurisu Makise', 'female'],
            ['okabe', 'Rintaro Okabe', 'male'],
            ['bocchi', 'Hitori Gotoh', 'female'],
            ['momo', 'Momo Ayase', 'female'],
        ];

        foreach ($avatars as $item) {
            [$slug, $name, $gender] = $item;
            $checkStmt = $pdo->prepare('SELECT COUNT(*) FROM media_presets WHERE slug = :slug');
            $checkStmt->execute(['slug' => $slug]);
            if ((int)$checkStmt->fetchColumn() === 0) {
                $stmt->execute([
                    'type' => 'avatar',
                    'slug' => $slug,
                    'title' => $name,
                    'category' => $gender,
                    'image_path' => '/assets/media/avatars/' . $slug . '.webp',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $banners = [
            ['sung_jinwoo', 'Solo Leveling: Sung Jin-woo', 'manhwa'],
            ['gear_5_luffy', 'One Piece: Gear 5 Luffy', 'anime'],
            ['gojo_purple', 'Jujutsu Kaisen: Satoru Gojo', 'anime'],
            ['sukuna_shrine', 'Jujutsu Kaisen: Ryomen Sukuna', 'anime'],
            ['ichigo_bankai', 'Bleach: Ichigo Bankai', 'anime'],
            ['aizen_hueco', 'Bleach: Sosuke Aizen', 'anime'],
            ['naruto_baryon', 'Naruto: Baryon Mode', 'anime'],
            ['eren_founder', 'Attack on Titan: Founding Titan', 'anime'],
            ['frieren_magic', 'Frieren: Beyond Journey\'s End', 'anime'],
            ['golden_wind', 'JoJo\'s Bizarre Adventure: Golden Wind', 'anime'],
            ['heavens_feel', 'Fate/stay night: Heaven\'s Feel', 'anime'],
            ['infinity_castle', 'Demon Slayer: Infinity Castle', 'anime'],
        ];

        foreach ($banners as $item) {
            [$slug, $title, $category] = $item;
            $checkStmt = $pdo->prepare('SELECT COUNT(*) FROM media_presets WHERE slug = :slug');
            $checkStmt->execute(['slug' => $slug]);
            if ((int)$checkStmt->fetchColumn() === 0) {
                $stmt->execute([
                    'type' => 'banner',
                    'slug' => $slug,
                    'title' => $title,
                    'category' => $category,
                    'image_path' => '/assets/media/banners/' . $slug . '.webp',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(object $pdo): void
    {
        $slugs = [
            'aizen', 'rukia', 'minato', 'jiraiya', 'shanks', 'ace', 'hancock',
            'megumi', 'yuta', 'zenitsu', 'inosuke', 'akaza', 'lelouch', 'cc',
            'saber', 'gilgamesh', 'kurisu', 'okabe', 'bocchi', 'momo',
            'sung_jinwoo', 'gear_5_luffy', 'gojo_purple', 'sukuna_shrine',
            'ichigo_bankai', 'aizen_hueco', 'naruto_baryon', 'eren_founder',
            'frieren_magic', 'golden_wind', 'heavens_feel', 'infinity_castle',
        ];
        $placeholders = implode(',', array_fill(0, count($slugs), '?'));
        $stmt = $pdo->prepare("DELETE FROM media_presets WHERE slug IN ($placeholders)");
        $stmt->execute($slugs);
    }
};
