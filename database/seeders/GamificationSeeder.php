<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Database\EntityManager;
use App\Database\Seeder;
use App\Domain\Entities\Badge;
use App\Domain\Entities\DailyQuest;
use App\Domain\Entities\ReputationShopItem;
use App\Domain\Entities\Tag;

class GamificationSeeder extends Seeder
{
    public function run(EntityManager $em): void
    {
        $this->seedDefaultTagsAndBadges($em);
        $this->seedReputationStore($em);
    }

    public function seedDefaultTagsAndBadges(EntityManager $em): void
    {
        $existingTag = $em->findOneBy(Tag::class, ['slug' => 'general']);
        if ($existingTag === null) {
            $tag = new Tag();
            $tag->name = 'Genel';
            $tag->slug = 'general';
            $tag->color = '#3b82f6';
            $em->persist($tag);
        } else {
            $existingTag->name = 'Genel';
            $em->persist($existingTag);
        }

        $existingBadge = $em->findOneBy(Badge::class, ['name' => 'seed.badges.pioneer.name']);
        if ($existingBadge === null) {
            $badge = new Badge();
            $badge->name = 'seed.badges.pioneer.name';
            $badge->description = 'seed.badges.pioneer.description';
            $badge->min_reputation = 100;
            $em->persist($badge);
        } else {
            $existingBadge->description = 'seed.badges.pioneer.description';
            $em->persist($existingBadge);
        }

        $em->flush();
    }

    public function seedReputationStore(EntityManager $em): void
    {
        $quests = [
            ['seed.quests.reply.name', 'seed.quests.reply.description', '{"event":"post_created","target":3}', 10],
            ['seed.quests.thread.name', 'seed.quests.thread.description', '{"event":"thread_created","target":1}', 8],
            ['seed.quests.vote.name', 'seed.quests.vote.description', '{"event":"vote_cast","target":5}', 6],
        ];
        foreach ($quests as [$name, $description, $criteria, $reward]) {
            if ($em->exists(DailyQuest::class, ['name' => $name])) {
                continue;
            }
            $quest = new DailyQuest();
            $quest->name = $name;
            $quest->description = $description;
            $quest->criteria_json = $criteria;
            $quest->reward_points = $reward;
            $quest->is_active = true;
            $quest->created_at = date('Y-m-d H:i:s');
            $em->persist($quest);
        }
        $items = [
            ['seed.shop.profile_frame', 'profile_frame', 100, '{"frame_id":1}'],
            ['seed.shop.special_badge', 'badge', 250, '{"badge_id":1}'],
            ['seed.shop.colored_username', 'username_style', 400, '{"class":"text-brand-400"}'],
            ['seed.shop.hide_ads', 'hide_ads', 600, '{"days":30}'],
        ];
        foreach ($items as [$name, $type, $cost, $config]) {
            if ($em->exists(ReputationShopItem::class, ['name' => $name])) {
                continue;
            }
            $item = new ReputationShopItem();
            $item->name = $name;
            $item->type = $type;
            $item->cost = $cost;
            $item->config_json = $config;
            $item->is_active = true;
            $item->created_at = date('Y-m-d H:i:s');
            $em->persist($item);
        }
        $em->flush();
    }
}
