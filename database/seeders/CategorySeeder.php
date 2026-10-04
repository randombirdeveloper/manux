<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Database\EntityManager;
use App\Database\Seeder;
use App\Domain\Entities\Category;

class CategorySeeder extends Seeder
{
    public function run(EntityManager $em): void
    {
        $this->seedDefaultCategories($em);
    }

    public function seedDefaultCategories(EntityManager $em): array
    {
        $categoriesData = [
            'general' => [
                'name' => 'Genel Tartışma',
                'slug' => 'general-discussion',
                'description' => 'Genel konular, sohbet ve topluluk duyuruları.',
            ],
            'announcements' => [
                'name' => 'Duyurular & Güncellemeler',
                'slug' => 'announcements',
                'description' => 'Sistem güncellemeleri, sürüm notları ve resmi duyurular.',
            ],
            'tech' => [
                'name' => 'Yazılım & Teknoloji',
                'slug' => 'software-tech',
                'description' => 'Yazılım geliştirme, veritabanı, sunucu ve teknoloji başlıkları.',
            ],
            'help' => [
                'name' => 'Yardım & Destek',
                'slug' => 'help-support',
                'description' => 'Kullanıcılardan gelen sorular, sorun giderme ve teknik destek.',
            ],
        ];

        $categoryEntities = [];
        foreach ($categoriesData as $key => $data) {
            $cat = $em->findOneBy(Category::class, ['slug' => $data['slug']]);
            if ($cat === null) {
                $cat = new Category();
                $cat->name = $data['name'];
                $cat->slug = $data['slug'];
                $cat->description = $data['description'];
                $em->persist($cat);
            } else {
                $cat->name = $data['name'];
                $cat->description = $data['description'];
                $em->persist($cat);
            }
            $categoryEntities[$key] = $cat;
        }
        $em->flush();
        return $categoryEntities;
    }
}
