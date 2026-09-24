<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'media_presets', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 16);
            $table->string('slug', 64);
            $table->string('title', 128);
            $table->string('category', 32);
            $table->string('image_path', 255);
            $table->integer('is_active')->default(1);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['slug']);
            $table->index(['type', 'is_active']);
            $table->index(['category']);
        });

        $now = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare('INSERT INTO media_presets (type, slug, title, category, image_path, is_active, created_at, updated_at) VALUES (:type, :slug, :title, :category, :image_path, 1, :created_at, :updated_at)');

        $seeded = [];
        $seedPreset = function (string $type, string $slug, string $title, string $category, string $path) use ($stmt, &$seeded, $now): void {
            if (isset($seeded[$slug])) {
                return;
            }
            $seeded[$slug] = true;
            $stmt->execute([
                'type' => $type,
                'slug' => $slug,
                'title' => $title,
                'category' => $category,
                'image_path' => $path,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        };

        foreach (\App\Domain\Enums\AvatarPreset::cases() as $case) {
            $seedPreset('avatar', $case->value, $case->characterName(), $case->gender(), $case->url());
        }

        $extraAvatars = [
            ['stark', 'Stark', 'male'],
            ['himmel', 'Himmel', 'male'],
            ['nanami', 'Kento Nanami', 'male'],
            ['toji', 'Toji Fushiguro', 'male'],
            ['hisoka', 'Hisoka Morow', 'male'],
            ['saitama', 'Saitama', 'male'],
            ['genos', 'Genos', 'male'],
            ['sanji', 'Sanji', 'male'],
            ['law', 'Trafalgar Law', 'male'],
            ['itachi', 'Itachi Uchiha', 'male'],
            ['madara', 'Madara Uchiha', 'male'],
            ['rengoku', 'Kyojuro Rengoku', 'male'],
            ['giyuu', 'Giyuu Tomioka', 'male'],
            ['shinobu', 'Shinobu Kocho', 'female'],
            ['guts', 'Guts', 'male'],
            ['griffith', 'Griffith', 'other'],
            ['inugami', 'Toge Inumaki', 'male'],
            ['choso', 'Choso', 'male'],
            ['alucard', 'Alucard', 'male'],
            ['spike', 'Spike Spiegel', 'male'],
        ];

        foreach ($extraAvatars as $item) {
            [$slug, $name, $gender] = $item;
            $seedPreset('avatar', $slug, $name, $gender, '/assets/media/avatars/' . $slug . '.webp');
        }

        foreach (\App\Domain\Enums\BannerSplashPreset::cases() as $case) {
            $seedPreset('banner', $case->value, $case->title(), $case->category(), $case->url());
        }

        $extraBanners = [
            ['shibuya_incident', 'Jujutsu Kaisen: Shibuya', 'anime'],
            ['egghead_island', 'One Piece: Egghead Island', 'anime'],
            ['thousand_year_blood_war', 'Bleach: Thousand-Year Blood War', 'anime'],
            ['the_rumbling', 'Attack on Titan: The Rumbling', 'anime'],
            ['code_white', 'Spy x Family: Code White', 'anime'],
            ['shadow_monarch', 'Solo Leveling: Shadow Monarch', 'manhwa'],
            ['chimera_ant', 'Hunter x Hunter: Chimera Ant', 'anime'],
            ['farmland_arc', 'Vinland Saga: Farmland Arc', 'anime'],
            ['phantom_troupe', 'Hunter x Hunter: Phantom Troupe', 'anime'],
            ['mugen_train', 'Demon Slayer: Mugen Train', 'anime'],
        ];

        foreach ($extraBanners as $item) {
            [$slug, $title, $category] = $item;
            $seedPreset('banner', $slug, $title, $category, '/assets/media/banners/' . $slug . '.webp');
        }
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'media_presets');
    }
};
