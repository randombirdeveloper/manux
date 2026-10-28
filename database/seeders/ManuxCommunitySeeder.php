<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Database\EntityManager;
use App\Database\Seeder;
use App\Domain\Entities\User;
use PDO;
use RuntimeException;

final class ManuxCommunitySeeder extends Seeder
{
    private const TENANT = 'default';

    public function run(EntityManager $em): void
    {
        $admin = $this->findAdmin($em);
        $pdo = $em->getConnection()->getPdo();
        if (!$pdo instanceof PDO) {
            throw new RuntimeException('seed.errors.pdo_required');
        }

        $existing = $pdo->prepare('SELECT id FROM categories WHERE slug = :slug LIMIT 1');
        $existing->execute(['slug' => 'manux-merkezi']);
        if ($existing->fetchColumn() !== false) {
            $this->seedSettings($pdo);
            return;
        }

        $categoryIds = $this->seedCategories($pdo);
        $threadIds = $this->seedThreads($pdo, (int)$admin->id, $categoryIds);
        if ($this->tableExists($pdo, 'media_items')) {
            $this->seedMedia($pdo, (int)$admin->id);
        }
        if ($this->tableExists($pdo, 'blog_posts')) {
            $this->seedBlog($pdo, (int)$admin->id);
        }
        if ($this->tableExists($pdo, 'site_seo_settings')) {
            $this->seedSeo($pdo, $categoryIds, $threadIds);
        }
        $this->seedSettings($pdo);
    }

    public function resetCommunity(EntityManager $em, int $adminId): void
    {
        $pdo = $em->getConnection()->getPdo();
        if (!$pdo instanceof PDO) {
            throw new RuntimeException('seed.errors.pdo_required');
        }

        $tables = [
            'activity_items', 'ai_summaries', 'announcements', 'attachments', 'audit_logs',
            'blog_revision_categories', 'blog_revision_media', 'blog_revision_tags', 'blog_comments',
            'blog_post_daily_stats', 'blog_slug_history', 'blog_media', 'blog_post_revisions',
            'blog_posts', 'blog_categories', 'blog_tags', 'bookmark_collection_items',
            'bookmark_notes', 'bookmarks', 'bookmark_collections', 'category_moderators',
            'category_role_access', 'category_seo_metadata', 'category_slug_aliases',
            'conversation_messages', 'conversations', 'dm_messages', 'dm_participants',
            'dm_conversations', 'feed_affinities', 'feed_events', 'feed_preference_targets',
            'feed_preferences', 'feed_session_items', 'feed_sessions', 'media_list_likes',
            'media_list_discovery_index', 'media_custom_list_items', 'media_custom_lists',
            'media_entries', 'media_tier_lists', 'media_tier_templates', 'media_provider_cache',
            'media_sync_logs', 'media_items', 'mini_reviews', 'notification_deliveries',
            'notification_preferences', 'notifications', 'poll_bracket_matches', 'poll_options',
            'poll_predictions', 'poll_ranked_votes', 'polls', 'post_reactions', 'post_revisions',
            'read_positions', 'reports', 'saved_search_matches', 'saved_searches',
            'search_query_logs', 'thread_adult_contents', 'thread_drafts', 'thread_prefix_categories',
            'thread_prefix_roles', 'thread_ratings', 'thread_redirects', 'thread_seo_metadata',
            'thread_subscriptions', 'thread_tags', 'votes', 'posts', 'threads', 'tags', 'categories',
            'user_anime_watchlist', 'user_badges', 'user_bans', 'user_blocks', 'user_follows',
            'user_friendships', 'user_onboarding_progress', 'user_preferences',
            'user_privacy_settings', 'user_quest_progress', 'user_security_sessions', 'user_streaks',
            'user_theme_preferences', 'user_two_factor_auth', 'user_warnings', 'profile_visitors',
            'remember_login_tokens', 'personal_access_tokens', 'oauth_identities',
            'email_verification_tokens', 'password_resets', 'pending_email_changes',
            'two_factor_recovery_codes', 'user_passkey_credentials', 'passkey_challenge_tokens',
            'watch_party_chat', 'watch_party_participants', 'watch_parties', 'versus_votes',
            'versus_matches', 'club_members', 'club_proposals', 'club_schedules', 'clubs',
            'site_seo_settings',
        ];

        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        try {
            foreach ($tables as $table) {
                $pdo->exec('TRUNCATE TABLE `' . $table . '`');
            }
            $stmt = $pdo->prepare('DELETE FROM users WHERE id <> :admin_id');
            $stmt->execute(['admin_id' => $adminId]);
            $pdo->exec('ALTER TABLE users AUTO_INCREMENT = ' . ($adminId + 1));
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        }
        $em->clear();
    }

    private function findAdmin(EntityManager $em): User
    {
        $admin = $em->findOneBy(User::class, ['username' => (string)($_ENV['ADMIN_INITIAL_USERNAME'] ?? 'admin')]);
        if (!$admin instanceof User || $admin->id === null) {
            throw new RuntimeException('seed.errors.admin_role_missing');
        }
        return $admin;
    }

    private function seedCategories(PDO $pdo): array
    {
        $items = [
            'hub' => ['manux-merkezi', null, 'fa-compass', '#8b5cf6', 10, 1, '/assets/images/community/categories/fullmetal-alchemist-brotherhood.webp', '/assets/images/community/categories/fullmetal-alchemist-brotherhood-banner.webp'],
            'anime' => ['anime-dunyasi', null, 'fa-tv', '#ef4444', 20, 1, '/assets/images/community/categories/one-punch-man.webp', '/assets/images/community/categories/one-punch-man-banner.webp'],
            'manga' => ['manga-manhwa', null, 'fa-book-open', '#06b6d4', 30, 1, '/assets/media/banners/solo_leveling.webp', '/assets/media/banners/solo_leveling.webp'],
            'lists' => ['listeler-topluluk', null, 'fa-ranking-star', '#f59e0b', 40, 1, '/assets/images/community/categories/jujutsu-kaisen.webp', '/assets/images/community/categories/jujutsu-kaisen-banner.webp'],
            'community' => ['topluluk-yasam', null, 'fa-comments', '#10b981', 50, 1, '/assets/images/community/categories/spirited-away.webp', '/assets/images/community/categories/spirited-away-banner.webp'],
            'introductions' => ['tanisma-yeni-uyeler', 'hub', 'fa-user-group', '#a855f7', 11, 1, '/assets/images/community/categories/fullmetal-alchemist-brotherhood.webp', '/assets/images/community/categories/fullmetal-alchemist-brotherhood-banner.webp'],
            'feedback' => ['forum-onerileri-geri-bildirim', 'hub', 'fa-lightbulb', '#8b5cf6', 12, 1, '/assets/images/community/categories/one-punch-man.webp', '/assets/images/community/categories/one-punch-man-banner.webp'],
            'naruto' => ['naruto-evreni', 'anime', 'fa-fire-flame-curved', '#f97316', 21, 1, '/assets/images/community/categories/naruto.webp', '/assets/images/community/categories/naruto-banner.webp'],
            'bleach' => ['bleach-evreni', 'anime', 'fa-bolt', '#38bdf8', 22, 1, '/assets/images/community/categories/bleach.webp', '/assets/images/community/categories/bleach-banner.webp'],
            'shounen' => ['shounen-aksiyon', 'anime', 'fa-hand-fist', '#dc2626', 23, 1, '/assets/images/community/categories/demon-slayer.webp', '/assets/images/community/categories/demon-slayer-banner.webp'],
            'seinen' => ['seinen-psikolojik', 'anime', 'fa-brain', '#7c3aed', 24, 0, '/assets/images/community/categories/death-note.webp', '/assets/images/community/categories/death-note-banner.webp'],
            'anime_recommendations' => ['anime-onerileri', 'anime', 'fa-wand-magic-sparkles', '#f43f5e', 25, 1, '/assets/images/community/categories/hunter-x-hunter.webp', '/assets/images/community/categories/hunter-x-hunter-banner.webp'],
            'manga_classics' => ['manga-rehberi-klasikler', 'manga', 'fa-book', '#0ea5e9', 31, 0, '/assets/media/banners/beginning_after_the_end.webp', '/assets/media/banners/beginning_after_the_end.webp'],
            'manhwa' => ['manhwa-webtoon', 'manga', 'fa-scroll', '#14b8a6', 32, 1, '/assets/media/banners/tower_of_god.webp', '/assets/media/banners/tower_of_god.webp'],
            'manga_recommendations' => ['manga-webtoon-onerileri', 'manga', 'fa-bookmark', '#0284c7', 33, 1, '/assets/media/banners/solo_leveling.webp', '/assets/media/banners/solo_leveling.webp'],
            'tierlists' => ['tier-listeler', 'lists', 'fa-layer-group', '#eab308', 41, 1, '/assets/images/community/categories/code-geass.webp', '/assets/images/community/categories/code-geass-banner.webp'],
            'journals' => ['izleme-okuma-gunlukleri', 'lists', 'fa-list-check', '#ec4899', 42, 0, '/assets/images/community/categories/spirited-away.webp', '/assets/images/community/categories/spirited-away-banner.webp'],
            'off_topic' => ['konu-disi-kafe', 'community', 'fa-mug-hot', '#10b981', 51, 1, '/assets/images/community/categories/spirited-away.webp', '/assets/images/community/categories/spirited-away-banner.webp'],
            'tech_gaming' => ['teknoloji-oyun', 'community', 'fa-gamepad', '#6366f1', 52, 1, '/assets/images/community/categories/code-geass.webp', '/assets/images/community/categories/code-geass-banner.webp'],
            'creative_art' => ['cizim-yaratici-tasarim', 'community', 'fa-palette', '#d946ef', 53, 0, '/assets/images/community/categories/death-note.webp', '/assets/images/community/categories/death-note-banner.webp'],
        ];

        $sql = 'INSERT INTO categories (name, slug, description, parent_id, icon, icon_type, layout_type, order_position, is_active, access_type, image, banner_image, is_qa_mode, is_popular, auto_close_after_days, created_at, updated_at) VALUES (:name, :slug, :description, :parent_id, :icon, :icon_type, :layout_type, :order_position, 1, :access_type, :image, :banner_image, 0, :is_popular, 0, :created_at, :updated_at)';
        $stmt = $pdo->prepare($sql);
        $ids = [];
        $now = date('Y-m-d H:i:s');
        foreach ($items as $key => [$slug, $parentKey, $icon, $color, $order, $popular, $image, $banner]) {
            $nameKey = 'manux_seed.categories.' . $key . '.name';
            $descriptionKey = 'manux_seed.categories.' . $key . '.description';
            $stmt->execute([
                'name' => $this->localized($nameKey),
                'slug' => $slug,
                'description' => $this->localized($descriptionKey),
                'parent_id' => $parentKey === null ? null : $ids[$parentKey],
                'icon' => $icon,
                'icon_type' => 'fontawesome',
                'layout_type' => $parentKey === null ? 'large' : 'compact',
                'order_position' => $order,
                'access_type' => 'whitelist',
                'image' => $image,
                'banner_image' => $banner,
                'is_popular' => $popular,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $idStmt = $pdo->prepare('SELECT id FROM categories WHERE slug = :slug LIMIT 1');
            $idStmt->execute(['slug' => $slug]);
            $ids[$key] = (int)$idStmt->fetchColumn();
        }
        return $ids;
    }

    private function seedThreads(PDO $pdo, int $adminId, array $categories): array
    {
        $items = [
            'rules' => ['manux-forum-kurallari', 'hub', true, true, 680, '/assets/images/community/categories/fullmetal-alchemist-brotherhood-banner.webp'],
            'welcome' => ['manuxa-hos-geldin-anime-manga-rehberi', 'hub', true, false, 420, '/assets/images/community/categories/one-punch-man-banner.webp'],
            'intro' => ['yeni-uyeler-tanisma-alani', 'introductions', true, false, 310, '/assets/images/community/categories/fullmetal-alchemist-brotherhood-banner.webp'],
            'feedback' => ['forum-hakkinda-oneriler-istekler', 'feedback', true, false, 280, '/assets/images/community/categories/one-punch-man-banner.webp'],
            'naruto' => ['naruto-evrenine-baslangic-izleme-sirasi', 'naruto', true, false, 510, '/assets/images/community/categories/naruto-banner.webp'],
            'bleach' => ['bleach-rehberi-soul-society-tybw', 'bleach', true, false, 470, '/assets/images/community/categories/bleach-banner.webp'],
            'shounen' => ['modern-shounen-karsilastirmasi', 'shounen', false, false, 365, '/assets/images/community/categories/jujutsu-kaisen-banner.webp'],
            'seinen' => ['psikolojik-anime-kulubu-evangelion-psycho-pass', 'seinen', false, false, 290, '/assets/images/community/categories/death-note-banner.webp'],
            'anime_rec' => ['mutlaka-izlenmesi-gereken-baslangic-animeleri', 'anime_recommendations', true, false, 395, '/assets/images/community/categories/hunter-x-hunter-banner.webp'],
            'manga' => ['manga-okumaya-baslayanlar-icin-yol-haritasi', 'manga_classics', true, false, 330, '/assets/media/banners/beginning_after_the_end.webp'],
            'manga_rec' => ['surukleyici-manga-ve-webtoon-onerileri', 'manga_recommendations', true, false, 410, '/assets/media/banners/solo_leveling.webp'],
            'manhwa' => ['manhwa-baslangic-listesi', 'manhwa', true, false, 540, '/assets/media/banners/solo_leveling.webp'],
            'tiers' => ['populer-anime-ve-manhwa-tier-listeleri', 'tierlists', true, false, 610, '/assets/images/community/categories/jujutsu-kaisen-banner.webp'],
            'offtopic' => ['serbest-sohbet-ve-gunluk-kahve-kosesi', 'off_topic', true, false, 450, '/assets/images/community/categories/spirited-away-banner.webp'],
            'tech' => ['anime-ve-manga-takibi-icin-cihaz-ve-uygulamalar', 'tech_gaming', false, false, 320, '/assets/images/community/categories/code-geass-banner.webp'],
        ];
        $threadStmt = $pdo->prepare('INSERT INTO threads (category_id, user_id, title, slug, is_locked, is_pinned, views, content, publication_status, published_at, created_at, updated_at) VALUES (:category_id, :user_id, :title, :slug, :is_locked, :is_pinned, :views, :content, :publication_status, :published_at, :created_at, :updated_at)');
        $postStmt = $pdo->prepare('INSERT INTO posts (thread_id, user_id, content, content_format, created_at, updated_at) VALUES (:thread_id, :user_id, :content, :content_format, :created_at, :updated_at)');
        $seoStmt = $this->tableExists($pdo, 'thread_seo_metadata')
            ? $pdo->prepare('INSERT INTO thread_seo_metadata (thread_id, meta_title, meta_description, meta_keywords, og_image, created_at, updated_at) VALUES (:thread_id, :title, :description, :keywords, :og_image, :created_at, :updated_at)')
            : null;
        $ids = [];
        $now = date('Y-m-d H:i:s');
        foreach ($items as $key => [$slug, $categoryKey, $pinned, $locked, $views, $ogImage]) {
            $titleKey = 'manux_seed.threads.' . $key . '.title';
            $contentKey = 'manux_seed.threads.' . $key . '.content';
            $title = $this->localized($titleKey);
            $content = $this->localized($contentKey);
            $threadStmt->execute(['category_id' => $categories[$categoryKey], 'user_id' => $adminId, 'title' => $title, 'slug' => $slug, 'is_locked' => (int)$locked, 'is_pinned' => (int)$pinned, 'views' => $views, 'content' => $content, 'publication_status' => 'published', 'published_at' => $now, 'created_at' => $now, 'updated_at' => $now]);
            $idStmt = $pdo->prepare('SELECT id FROM threads WHERE slug = :slug LIMIT 1');
            $idStmt->execute(['slug' => $slug]);
            $threadId = (int)$idStmt->fetchColumn();
            $ids[$key] = $threadId;
            $postCheck = $pdo->prepare('SELECT COUNT(*) FROM posts WHERE thread_id = :thread_id');
            $postCheck->execute(['thread_id' => $threadId]);
            if ((int)$postCheck->fetchColumn() === 0) {
                $postStmt->execute(['thread_id' => $threadId, 'user_id' => $adminId, 'content' => $content, 'content_format' => 'html', 'created_at' => $now, 'updated_at' => $now]);
            }
            $titleValues = $this->translatedValues($titleKey);
            foreach ($titleValues as &$tVal) {
                $tVal .= ' | Manux';
            }
            unset($tVal);
            $metaTitle = $this->encodeTranslations($titleValues);
            $descValues = $this->translatedValues($contentKey);
            foreach ($descValues as &$dVal) {
                $dVal = mb_substr(strip_tags($dVal), 0, 155);
            }
            unset($dVal);
            $metaDesc = $this->encodeTranslations($descValues);
            $seoStmt?->execute(['thread_id' => $threadId, 'title' => $metaTitle, 'description' => $metaDesc, 'keywords' => $this->localized('manux_seed.seo.keywords'), 'og_image' => $ogImage, 'created_at' => $now, 'updated_at' => $now]);
        }
        return $ids;
    }

    private function seedMedia(PDO $pdo, int $adminId): array
    {
        $items = [
            ['anime','10740','One Punch Man',83.43,4,'tv',12,'/assets/media/posters/anime_10740.jpg','/assets/images/community/categories/one-punch-man-banner.webp',2015,'JP',8.49,8.7,30276,21087,'tt4508902'],
            ['anime','1376','Death Note',83.05,6,'tv',37,'/assets/media/posters/anime_1376.jpg','/assets/images/community/categories/death-note-banner.webp',2006,'JP',8.62,8.9,1535,1535,'tt0877057'],
            ['anime','3936','Fullmetal Alchemist: Brotherhood',83.05,7,'tv',64,'/assets/media/posters/anime_3936.jpg','/assets/images/community/categories/fullmetal-alchemist-brotherhood-banner.webp',2009,'JP',9.09,9.1,5114,5114,'tt1355642'],
            ['anime','6448','Hunter x Hunter (2011)',84.17,9,'tv',148,'/assets/media/posters/anime_6448.jpg','/assets/images/community/categories/hunter-x-hunter-banner.webp',2011,'JP',9.03,9.0,11061,11061,'tt2098220'],
            ['anime','41370','Kimetsu no Yaiba',86.24,10,'tv',26,'/assets/media/posters/anime_41370.jpg','/assets/images/community/categories/demon-slayer-banner.webp',2019,'JP',8.43,8.6,38000,101922,'tt9335498'],
            ['anime','42765','Jujutsu Kaisen',85.90,25,'tv',24,'/assets/media/posters/anime_42765.jpg','/assets/images/community/categories/jujutsu-kaisen-banner.webp',2020,'JP',8.56,8.5,40748,113415,'tt12343534'],
            ['anime','1555','Naruto: Shippuuden',84.06,28,'tv',500,'/assets/media/posters/anime_1555.jpg','/assets/images/community/categories/naruto-banner.webp',2007,'JP',8.28,8.7,1735,1735,'tt0988824'],
            ['anime','3532','Toradora!',81.91,30,'tv',25,'/assets/media/posters/anime_3532.jpg',null,2008,'JP',8.05,7.9,4224,4224,'tt1279024'],
            ['anime','1415','Code Geass: Lelouch of the Rebellion',82.35,33,'tv',25,'/assets/media/posters/anime_1415.jpg','/assets/images/community/categories/code-geass-banner.webp',2006,'JP',8.70,8.7,1575,1575,'tt0994314'],
            ['anime','11','Naruto',80.21,41,'tv',220,'/assets/media/posters/anime_11.jpg','/assets/images/community/categories/naruto-banner.webp',2002,'JP',8.00,8.4,20,20,'tt0409591'],
            ['anime','11209','Re:Zero kara Hajimeru Isekai Seikatsu',82.08,46,'tv',25,'/assets/media/posters/anime_11209.jpg','/assets/media/banners/re_zero.webp',2016,'JP',8.24,8.1,31240,21355,'tt5607616'],
            ['anime','244','BLEACH',77.38,89,'tv',366,'/assets/media/posters/anime_244.jpg','/assets/images/community/categories/bleach-banner.webp',2004,'JP',7.96,8.2,269,269,'tt0434665'],
            ['manga','54114','Solo Leveling',84.50,18,'manhwa',201,'/assets/media/posters/manga_54114.jpg','/assets/media/banners/solo_leveling.webp',2018,'KR',8.66,8.4,121496,105398,'tt21209876'],
            ['manga','25436','Tower of God',82.04,66,'manhwa',null,'/assets/media/posters/manga_25436.jpg','/assets/media/banners/tower_of_god.webp',2010,'KR',8.39,7.6,122663,85143,'tt11912196'],
            ['manga','54597','The Beginning After the End',82.98,69,'webtoon',null,'/assets/media/posters/manga_54597.jpg','/assets/media/banners/beginning_after_the_end.webp',2018,'US',8.45,null,null,null,null],
            ['manga','56452',"Omniscient Reader's Point of View",83.81,84,'manhwa',null,'/assets/media/posters/manga_56452.jpg','/assets/media/banners/omniscient_reader.webp',2020,'KR',8.92,null,132214,119257,null],
            ['manga','23815','Noblesse',80.77,114,'manhwa',544,'/assets/media/posters/manga_23815.jpg','/assets/media/banners/noblesse.webp',2007,'KR',7.77,6.9,29983,59983,'tt12986436'],
            ['manga','54173',"A Returner's Magic Should Be Special",77.94,188,'manhwa',268,'/assets/media/posters/manga_54173.jpg',null,2018,'KR',7.82,6.9,132247,105393,'tt27330639'],
            ['manga','37605','Yaoshenji',81.90,196,'manhua',null,'/assets/media/posters/manga_37605.jpg',null,2015,'CN',8.12,null,null,null,null],
            ['manga','58485','SSS-Class Revival Hunter',82.29,211,'manhwa',null,'/assets/media/posters/manga_58485.jpg',null,2020,'KR',8.58,null,146909,128067,null],
            ['manga','60854','The Greatest Estate Developer',85.74,274,'manhwa',222,'/assets/media/posters/manga_60854.jpg',null,2021,'KR',8.96,null,147272,140407,null],
            ['manga','58010','Iphagyongbyeong',81.04,275,'manhwa',null,'/assets/media/posters/manga_58010.jpg',null,2020,'KR',8.21,null,146966,126297,null],
            ['manga','57618','Nano Mashin',81.58,281,'manhwa',null,'/assets/media/posters/manga_57618.jpg','/assets/media/banners/nano_machine.webp',2020,'KR',8.25,null,147863,120980,null],
            ['manga','56632','The Legend of the Northern Blade',83.57,314,'manhwa',202,'/assets/media/posters/manga_56632.jpg',null,2019,'KR',8.61,null,134744,119521,null],
            ['manga','56166','Overgeared',80.17,315,'manhwa',null,'/assets/media/posters/manga_56166.jpg',null,2020,'KR',7.98,null,147727,117460,null],
            ['manga','54688','Eleceed',82.28,318,'manhwa',null,'/assets/media/posters/manga_54688.jpg','/assets/media/banners/eleceed.webp',2018,'KR',8.69,null,147171,106929,null],
        ];
        $stmt = $pdo->prepare('INSERT INTO media_items (tenant_id,type,format,status,season_year,title_romaji,title_english,cover_image,banner_image,episodes,chapters,average_score,popularity,is_adult,mal_id,kitsu_id,anilist_id,extra_meta,created_at,updated_at) VALUES (:tenant_id,:type,:format,:status,:season_year,:title,:title_english,:cover,:banner,:episodes,:chapters,:average_score,:popularity,0,:mal_id,:kitsu_id,:anilist_id,:extra_meta,:created_at,:updated_at)');
        $ids = ['anime' => [], 'manga' => []];
        $now = date('Y-m-d H:i:s');
        foreach ($items as [$type,$kitsuId,$title,$score,$rank,$format,$progress,$cover,$banner,$year,$country,$malScore,$imdbScore,$malId,$anilistId,$imdbId]) {
            $extraMeta = [
                'source' => 'kitsu',
                'popularity_rank' => $rank,
                'country_of_origin' => $country,
                'release_year' => $year,
                'mal_score' => $malScore,
                'imdb_score' => $imdbScore,
                'imdb_id' => $imdbId,
                'kitsu_score' => $score,
                'mal_url' => $malId !== null ? 'https://myanimelist.net/' . $type . '/' . $malId : null,
                'imdb_url' => $imdbId !== null ? 'https://www.imdb.com/title/' . $imdbId . '/' : null,
                'kitsu_url' => 'https://kitsu.app/' . $type . '/' . $kitsuId,
                'anilist_url' => $anilistId !== null ? 'https://anilist.co/' . $type . '/' . $anilistId : null,
            ];
            $stmt->execute(['tenant_id' => self::TENANT,'type' => $type,'format' => $format,'status' => 'finished','season_year' => $year,'title' => $title,'title_english' => $title,'cover' => $cover,'banner' => $banner,'episodes' => $type === 'anime' ? $progress : null,'chapters' => $type === 'manga' ? $progress : null,'average_score' => $score,'popularity' => $rank,'mal_id' => $malId,'kitsu_id' => $kitsuId,'anilist_id' => $anilistId,'extra_meta' => json_encode($extraMeta, JSON_UNESCAPED_SLASHES),'created_at' => $now,'updated_at' => $now]);
            $idStmt = $pdo->prepare('SELECT id FROM media_items WHERE kitsu_id=:kitsu_id AND type=:type LIMIT 1');
            $idStmt->execute(['kitsu_id' => $kitsuId,'type' => $type]);
            $ids[$type][$kitsuId] = (int)$idStmt->fetchColumn();
        }
        $this->seedMediaLists($pdo, $adminId, $ids, $now);
        return $ids;
    }

    private function seedMediaLists(PDO $pdo, int $adminId, array $ids, string $now): void
    {
        $definitions = [
            ['anime','populer-anime-seckisi','manux_seed.lists.anime_title','manux_seed.lists.anime_description'],
            ['manga','populer-manga-manhwa-seckisi','manux_seed.lists.manga_title','manux_seed.lists.manga_description'],
        ];
        $listStmt = $pdo->prepare('INSERT INTO media_custom_lists (tenant_id,user_id,title,slug,description,visibility,is_ranked,entries_count,cover_image_path,cover_entry_id,created_at,updated_at) VALUES (:tenant_id,:user_id,:title,:slug,:description,:visibility,1,:entries_count,:cover_image_path,:cover_entry_id,:created_at,:updated_at)');
        $itemStmt = $pdo->prepare('INSERT INTO media_custom_list_items (list_id,media_item_id,position,notes,created_at) VALUES (:list_id,:media_item_id,:position,:notes,:created_at)');
        $projectionStmt = $pdo->prepare('INSERT INTO media_list_discovery_index (tenant_id,list_kind,list_id,owner_user_id,title,slug,description,visibility,cover_image_path,cover_entry_id,entries_count,anime_count,manga_count,like_count,created_at,updated_at) VALUES (:tenant_id,:list_kind,:list_id,:owner_user_id,:title,:slug,:description,:visibility,:cover_image_path,:cover_entry_id,:entries_count,:anime_count,:manga_count,0,:created_at,:updated_at)');
        foreach ($definitions as [$type,$slug,$titleKey,$descriptionKey]) {
            $entryIds = array_values($ids[$type]);
            $coverRow = $pdo->query('SELECT cover_image FROM media_items WHERE id=' . (int)$entryIds[0])->fetch(PDO::FETCH_ASSOC);
            $title = $this->localized($titleKey);
            $description = $this->localized($descriptionKey);
            $listStmt->execute(['tenant_id' => self::TENANT,'user_id' => $adminId,'title' => $title,'slug' => $slug,'description' => $description,'visibility' => 'public','entries_count' => count($entryIds),'cover_image_path' => null,'cover_entry_id' => $entryIds[0],'created_at' => $now,'updated_at' => $now]);
            $listId = (int)$pdo->lastInsertId();
            foreach ($entryIds as $position => $mediaId) {
                $itemStmt->execute(['list_id' => $listId,'media_item_id' => $mediaId,'position' => $position + 1,'notes' => null,'created_at' => $now]);
            }
            $projectionStmt->execute(['tenant_id' => self::TENANT,'list_kind' => 'collection','list_id' => $listId,'owner_user_id' => $adminId,'title' => $title,'slug' => $slug,'description' => $description,'visibility' => 'public','cover_image_path' => $coverRow['cover_image'] ?? null,'cover_entry_id' => $entryIds[0],'entries_count' => count($entryIds),'anime_count' => $type === 'anime' ? count($entryIds) : 0,'manga_count' => $type === 'manga' ? count($entryIds) : 0,'created_at' => $now,'updated_at' => $now]);
        }

        $tierDefinitions = [
            ['anime','populer-anime-tier-listesi','manux_seed.lists.anime_tier_title','manux_seed.lists.anime_tier_description', [['41370','42765','6448'],['10740','3936','1555'],['1376','1415','11209'],['3532','11','244']]],
            ['manga','populer-manhwa-manga-tier-listesi','manux_seed.lists.manga_tier_title','manux_seed.lists.manga_tier_description', [['60854','54114','56452'],['56632','54597','58485'],['54688','25436','57618'],['23815','58010','56166','54173']]],
        ];
        $tierRows = [['id' => 's','label' => 'S','color' => '#ff7f7f'],['id' => 'a','label' => 'A','color' => '#ffbf7f'],['id' => 'b','label' => 'B','color' => '#ffff7f'],['id' => 'c','label' => 'C','color' => '#7fff7f']];
        $templateStmt = $pdo->prepare('INSERT INTO media_tier_templates (tenant_id,created_by,title,slug,description,category,default_tiers_json,entry_pool_json,status,approved_by,approved_at,usage_count,created_at,updated_at) VALUES (:tenant_id,:created_by,:title,:slug,:description,:category,:tiers,:pool,:status,:approved_by,:approved_at,1,:created_at,:updated_at)');
        $tierStmt = $pdo->prepare('INSERT INTO media_tier_lists (tenant_id,user_id,template_id,title,slug,description,visibility,cover_image_path,cover_entry_id,tiers_json,created_at,updated_at) VALUES (:tenant_id,:user_id,:template_id,:title,:slug,:description,:visibility,:cover_image_path,:cover_entry_id,:tiers_json,:created_at,:updated_at)');
        foreach ($tierDefinitions as [$type,$slug,$titleKey,$descriptionKey,$groups]) {
            $rows = [];
            $pool = [];
            foreach ($tierRows as $index => $row) {
                $items = array_values(array_filter(array_map(fn (string $kitsuId): ?int => $ids[$type][$kitsuId] ?? null, $groups[$index])));
                $pool = array_merge($pool, $items);
                $rows[] = $row + ['items' => $items];
            }
            $title = $this->localized($titleKey);
            $description = $this->localized($descriptionKey);
            $templateStmt->execute(['tenant_id' => self::TENANT,'created_by' => $adminId,'title' => $title,'slug' => $slug . '-sablon','description' => $description,'category' => $type,'tiers' => json_encode($tierRows, JSON_UNESCAPED_UNICODE),'pool' => json_encode($pool),'status' => 'approved','approved_by' => $adminId,'approved_at' => $now,'created_at' => $now,'updated_at' => $now]);
            $templateId = (int)$pdo->lastInsertId();
            $coverRow = $pdo->query('SELECT cover_image FROM media_items WHERE id=' . (int)$pool[0])->fetch(PDO::FETCH_ASSOC);
            $tierStmt->execute(['tenant_id' => self::TENANT,'user_id' => $adminId,'template_id' => $templateId,'title' => $title,'slug' => $slug,'description' => $description,'visibility' => 'public','cover_image_path' => null,'cover_entry_id' => $pool[0],'tiers_json' => json_encode(['rows' => $rows,'pool' => []], JSON_UNESCAPED_UNICODE),'created_at' => $now,'updated_at' => $now]);
            $tierId = (int)$pdo->lastInsertId();
            $projectionStmt->execute(['tenant_id' => self::TENANT,'list_kind' => 'tier','list_id' => $tierId,'owner_user_id' => $adminId,'title' => $title,'slug' => $slug,'description' => $description,'visibility' => 'public','cover_image_path' => $coverRow['cover_image'] ?? null,'cover_entry_id' => $pool[0],'entries_count' => count($pool),'anime_count' => $type === 'anime' ? count($pool) : 0,'manga_count' => $type === 'manga' ? count($pool) : 0,'created_at' => $now,'updated_at' => $now]);
        }
    }

    private function seedBlog(PDO $pdo, int $adminId): void
    {
        $now = date('Y-m-d H:i:s');
        $categoryData = [
            'anime' => ['anime-incelemeleri','#ef4444',1],
            'manga' => ['manga-dosyalari','#0ea5e9',2],
            'manhwa' => ['manhwa-webtoon','#14b8a6',3],
        ];
        $categoryStmt = $pdo->prepare('INSERT INTO blog_categories (tenant_id,parent_id,name,slug,description,color,display_order,created_at,updated_at) VALUES (:tenant_id,NULL,:name,:slug,:description,:color,:display_order,:created_at,:updated_at)');
        $categoryIds = [];
        foreach ($categoryData as $key => [$slug,$color,$order]) {
            $nameKey = 'manux_seed.blog_categories.'.$key.'.name';
            $descriptionKey = 'manux_seed.blog_categories.'.$key.'.description';
            $categoryStmt->execute(['tenant_id' => self::TENANT,'name' => $this->localized($nameKey),'slug' => $slug,'description' => $this->localized($descriptionKey),'color' => $color,'display_order' => $order,'created_at' => $now,'updated_at' => $now]);
            $categoryIds[$key] = (int)$pdo->lastInsertId();
        }
        $covers = [
            'evangelion' => '/assets/images/community/categories/neon-genesis-evangelion.webp',
            'psychopass' => '/assets/images/community/categories/steins-gate.webp',
            'historical' => '/assets/media/banners/beginning_after_the_end.webp',
            'orv' => '/assets/media/banners/omniscient_reader.webp',
            'eleceed' => '/assets/media/banners/eleceed.webp',
            'northern_blade' => '/assets/media/banners/mount_hua_sect.webp',
        ];
        $posts = [
            'evangelion' => ['evangelionu-bugun-yeniden-izlemek','anime',380],
            'psychopass' => ['psycho-pass-guvenli-toplumun-bedeli','anime',310],
            'historical' => ['tarihi-romantizm-mangalari-neden-etkileyici','manga',245],
            'orv' => ['solo-leveling-mi-omniscient-reader-mi','manhwa',520],
            'eleceed' => ['eleceed-hiz-mizah-bulunmus-aile','manhwa',410],
            'northern_blade' => ['legend-of-the-northern-bladede-sessiz-guc','manhwa',465],
        ];
        $postStmt = $pdo->prepare('INSERT INTO blog_posts (tenant_id,author_id,slug,status,reading_time,comment_status,view_count,created_at,updated_at,published_at) VALUES (:tenant_id,:author_id,:slug,:status,:reading_time,:comment_status,:view_count,:created_at,:updated_at,:published_at)');
        $revisionStmt = $pdo->prepare('INSERT INTO blog_post_revisions (post_id,revision_number,author_id,reviewer_id,title,excerpt,content,cover_image_path,status,version,is_ai_generated,created_at,updated_at,reviewed_at) VALUES (:post_id,1,:author_id,:reviewer_id,:title,:excerpt,:content,:cover_image_path,:status,1,0,:created_at,:updated_at,:reviewed_at)');
        $pivotStmt = $pdo->prepare('INSERT INTO blog_revision_categories (revision_id,category_id) VALUES (:revision_id,:category_id)');
        $updateStmt = $pdo->prepare('UPDATE blog_posts SET current_revision_id=:current_revision_id,published_revision_id=:published_revision_id,live_revision_id=:live_revision_id WHERE id=:post_id');
        foreach ($posts as $key => [$slug,$category,$views]) {
            $titleKey = 'manux_seed.blogs.'.$key.'.title';
            $excerptKey = 'manux_seed.blogs.'.$key.'.excerpt';
            $contentKey = 'manux_seed.blogs.'.$key.'.content';
            $contentValues = $this->translatedValues($contentKey);
            if ($key === 'evangelion') {
                foreach ($contentValues as &$contentValue) {
                    $contentValue .= '<p><a href="https://animegunlugum.blogspot.com/" rel="noopener noreferrer">animegunlugum.blogspot.com</a></p>';
                }
                unset($contentValue);
            }
            if ($key === 'northern_blade') {
                foreach ($contentValues as &$contentValue) {
                    $contentValue .= '<p><a href="https://harshitsagar.blog/category/manhwa/" rel="noopener noreferrer">harshitsagar.blog/category/manhwa</a></p>';
                }
                unset($contentValue);
            }
            $content = $this->encodeTranslations($contentValues);
            $readingTime = max(2, (int)ceil(str_word_count(strip_tags($contentValues['tr'])) / 180));
            $postStmt->execute(['tenant_id' => self::TENANT,'author_id' => $adminId,'slug' => $slug,'status' => 'published','reading_time' => $readingTime,'comment_status' => 'open','view_count' => $views,'created_at' => $now,'updated_at' => $now,'published_at' => $now]);
            $postId = (int)$pdo->lastInsertId();
            $revisionStmt->execute(['post_id' => $postId,'author_id' => $adminId,'reviewer_id' => $adminId,'title' => $this->localized($titleKey),'excerpt' => $this->localized($excerptKey),'content' => $content,'cover_image_path' => $covers[$key],'status' => 'approved','created_at' => $now,'updated_at' => $now,'reviewed_at' => $now]);
            $revisionId = (int)$pdo->lastInsertId();
            $pivotStmt->execute(['revision_id' => $revisionId,'category_id' => $categoryIds[$category]]);
            $updateStmt->execute(['current_revision_id' => $revisionId,'published_revision_id' => $revisionId,'live_revision_id' => $revisionId,'post_id' => $postId]);
        }
    }

    private function seedSeo(PDO $pdo, array $categoryIds, array $threadIds): void
    {
        $now = date('Y-m-d H:i:s');
        $descriptionKey = 'manux_seed.seo.' . 'description';
        $keywordsKey = 'manux_seed.seo.' . 'keywords';
        $description = $this->localized($descriptionKey);
        $keywords = $this->localized($keywordsKey);
        $structuredDescription = (string)__($descriptionKey, [], 'tr');
        $pages = [
            ['home','manux_seed.seo.home_title','/assets/images/community/categories/one-punch-man-banner.webp'],
            ['forum','manux_seed.seo.forum_title','/assets/images/community/categories/fullmetal-alchemist-brotherhood-banner.webp'],
            ['blog','manux_seed.seo.blog_title','/assets/images/community/categories/death-note-banner.webp'],
            ['media.library','manux_seed.seo.library_title','/assets/media/banners/solo_leveling.webp'],
            ['media.tierlists','manux_seed.seo.tierlists_title','/assets/images/community/categories/jujutsu-kaisen-banner.webp'],
        ];
        $stmt = $pdo->prepare('INSERT INTO site_seo_settings (page_identifier,meta_title,meta_description,meta_keywords,og_title,og_description,og_image,og_type,twitter_card,robots,structured_data,created_at,updated_at) VALUES (:page_identifier,:meta_title,:meta_description,:meta_keywords,:og_title,:og_description,:og_image,:og_type,:twitter_card,:robots,:structured_data,:created_at,:updated_at)');
        foreach ($pages as [$identifier,$titleKey,$image]) {
            $title = $this->localized($titleKey);
            $stmt->execute(['page_identifier' => $identifier,'meta_title' => $title,'meta_description' => $description,'meta_keywords' => $keywords,'og_title' => $title,'og_description' => $description,'og_image' => $image,'og_type' => 'website','twitter_card' => 'summary_large_image','robots' => 'index, follow','structured_data' => json_encode(['@context' => 'https://schema.org','@type' => 'WebSite','name' => 'Manux','description' => $structuredDescription], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),'created_at' => $now,'updated_at' => $now]);
        }
        if ($this->tableExists($pdo, 'category_seo_metadata')) {
            $categoryStmt = $pdo->prepare('INSERT INTO category_seo_metadata (category_id,meta_title,meta_description,meta_keywords,og_image,robots_control,created_at,updated_at) VALUES (:category_id,:meta_title,:meta_description,:keywords,:og_image,:robots_control,:created_at,:updated_at)');
            foreach ($categoryIds as $categoryId) {
                $category = $pdo->query('SELECT name,description,banner_image FROM categories WHERE id=' . (int)$categoryId)->fetch(PDO::FETCH_ASSOC);
                $nameValues = json_decode((string)($category['name'] ?? ''), true);
                if (is_array($nameValues)) {
                    foreach ($nameValues as &$nameValue) {
                        $nameValue .= ' | Manux';
                    }
                    unset($nameValue);
                }
                $categoryTitle = is_array($nameValues) ? $this->encodeTranslations($nameValues) : (string)($category['name'] ?? '') . ' | Manux';
                $categoryStmt->execute(['category_id' => $categoryId,'meta_title' => $categoryTitle,'meta_description' => $category['description'] ?? $description,'keywords' => $keywords,'og_image' => $category['banner_image'] ?? null,'robots_control' => 'index, follow','created_at' => $now,'updated_at' => $now]);
            }
        }
    }

    private function seedSettings(PDO $pdo): void
    {
        $descriptionKey = 'manux_seed.seo.' . 'description';
        $keywordsKey = 'manux_seed.seo.' . 'keywords';
        $links = [
            ['id' => 'manux_kitsu','platform' => 'website','url' => 'https://kitsu.app/','sort_order' => 1,'is_active' => true],
            ['id' => 'manux_anime_blog','platform' => 'website','url' => 'https://animegunlugum.blogspot.com/','sort_order' => 2,'is_active' => true],
            ['id' => 'manux_manhwa_blog','platform' => 'website','url' => 'https://harshitsagar.blog/category/manhwa/','sort_order' => 3,'is_active' => true],
        ];
        $settings = [
            'site_name' => 'Manux',
            'site_description' => (string)__($descriptionKey),
            'site_keywords' => (string)__($keywordsKey),
            'default_locale' => 'tr',
            'social_links_data' => (string)json_encode($links, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];
        $findStmt = $pdo->prepare('SELECT key_name FROM system_settings WHERE key_name=:key_name LIMIT 1');
        $insertStmt = $pdo->prepare('INSERT INTO system_settings (key_name,value_text,updated_at) VALUES (:key_name,:value_text,:updated_at)');
        $updateStmt = $pdo->prepare('UPDATE system_settings SET value_text=:value_text,updated_at=:updated_at WHERE key_name=:key_name');
        foreach ($settings as $key => $value) {
            $data = ['key_name' => $key,'value_text' => $value,'updated_at' => date('Y-m-d H:i:s')];
            $findStmt->execute(['key_name' => $key]);
            ($findStmt->fetchColumn() === false ? $insertStmt : $updateStmt)->execute($data);
        }
    }

    private function tableExists(PDO $pdo, string $table): bool
    {
        try {
            $pdo->query('SELECT 1 FROM `' . $table . '` WHERE 1=0');
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function localized(string $key): string
    {
        return $this->encodeTranslations($this->translatedValues($key));
    }

    private function translatedValues(string $key): array
    {
        $values = [];
        foreach (['tr', 'en', 'de'] as $locale) {
            $values[$locale] = (string)__($key, [], $locale);
        }
        return $values;
    }

    private function encodeTranslations(array $values): string
    {
        return (string)json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
