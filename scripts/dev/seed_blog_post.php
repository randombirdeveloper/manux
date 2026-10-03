<?php

declare(strict_types=1);

if (!getenv('DB_HOST')) {
    putenv('DB_HOST=127.0.0.1');
}

require_once __DIR__ . '/../bootstrap/app.php';

use App\Plugins\BlogPlugin\Application\Services\BlogCategoryService;
use App\Plugins\BlogPlugin\Application\Services\BlogTagService;
use App\Plugins\BlogPlugin\Application\Services\BlogPostService;
use App\Plugins\BlogPlugin\Application\Services\BlogPostPublisher;
use App\Plugins\BlogPlugin\Domain\Enums\BlogTagStyle;

$tenantId = 'default';
$authorId = 1;

$catService = app(BlogCategoryService::class);
$tagService = app(BlogTagService::class);
$postService = app(BlogPostService::class);
$publisher = app(BlogPostPublisher::class);

echo "1. Checking / Creating Category...\n";
$catSlug = 'teknoloji-ve-dijital-kultur';
$category = $catService->getBySlug($catSlug, $tenantId);

if (!$category) {
    $category = $catService->createCategory([
        'name' => 'Teknoloji & Dijital Kültür',
        'slug' => $catSlug,
        'description' => 'Yazılım, açık kaynak, yapay zekâ ve modern dijital topluluklar üzerine yazılar.',
        'color' => '#6366f1',
    ], $tenantId);
    echo "Created Category: " . $category->getName() . " (ID: " . $category->getId() . ")\n";
} else {
    echo "Category exists: " . $category->getName() . " (ID: " . $category->getId() . ")\n";
}

echo "2. Checking / Creating Tags...\n";
$tagDefs = [
    ['name' => 'Web Geliştirme', 'slug' => 'web-gelistirme', 'color' => '#3b82f6', 'style' => BlogTagStyle::BADGE],
    ['name' => 'Topluluk', 'slug' => 'topluluk', 'color' => '#10b981', 'style' => BlogTagStyle::BADGE],
    ['name' => 'Yapay Zeka', 'slug' => 'yapay-zeka', 'color' => '#8b5cf6', 'style' => BlogTagStyle::BADGE],
    ['name' => 'Açık Kaynak', 'slug' => 'acik-kaynak', 'color' => '#f59e0b', 'style' => BlogTagStyle::BADGE],
    ['name' => 'Forumlar', 'slug' => 'forumlar', 'color' => '#ec4899', 'style' => BlogTagStyle::BADGE],
];

$tagIds = [];
foreach ($tagDefs as $tagDef) {
    $existingTag = $tagService->getBySlug($tagDef['slug'], $tenantId);
    if (!$existingTag) {
        $tag = $tagService->createTag([
            'name' => $tagDef['name'],
            'slug' => $tagDef['slug'],
            'color' => $tagDef['color'],
            'style' => $tagDef['style']->value,
        ], $tenantId);
        $tagIds[] = $tag->getId();
        echo "Created Tag: " . $tag->getName() . " (ID: " . $tag->getId() . ")\n";
    } else {
        $tagIds[] = $existingTag->getId();
        echo "Tag exists: " . $existingTag->getName() . " (ID: " . $existingTag->getId() . ")\n";
    }
}

echo "3. Creating Blog Post...\n";
$title = 'Yapay Zekâ Çağında Bağımsız Topluluklar: Forumların ve Açık Ağın Geri Dönüşü';
$slug = 'yapay-zeka-caginda-bagimsiz-topluluklar';
$excerpt = 'Algoritmik sosyal medya ağlarının yarattığı bilgi kirliliğinde bağımsız forumlar ve topluluk odaklı platformlar neden yeniden yükselişe geçiyor?';

$content = <<<MARKDOWN
### Giriş: Algoritmik Akışların Ötesine Bakmak

Son on yılda dijital iletişimin merkezi; algoritmalar tarafından yönetilen, dikkat ekonomisi üzerine kurulu büyük sosyal medya platformlarına kaydı. Ancak son yıllarda belirgin bir kırılma yaşanıyor: Sürekli değişen algoritmalar, reklam odaklı akışlar ve yapay zekâ tarafından üretilen içerik bombardımanı, kullanıcıları derinlikli ve samimi etkileşimlerden uzaklaştırdı.

Tam bu noktada, internetin ilk altın çağını şekillendiren **bağımsız forumlar ve niş topluluk platformları** modern bir dönüşümle yeniden sahneye çıkıyor.

---

### 1. Neden Yeniden Forumlar ve Bağımsız Platformlar?

1. **Bağlam ve Bilgi Kalıcılığı:**
   Klasik sosyal medya platformlarında bir tartışma birkaç saat içinde akışın derinliklerinde kaybolur. Oysa forumlarda ve tematik bloglarda açılan bir başlık, aylar hatta yıllar sonra bile değerini korur; arama motorları ve topluluk üyeleri için bir başvuru kaynağı haline gelir.

2. **Topluluk Sahipliği ve Veri Gizliliği:**
   Verilerinizi ve etkileşiminizi üçüncü taraf dev şirketlerin algoritma güncellemelerine teslim etmek yerine, kendi açık kaynaklı altyapınızda barındırmak hem dijital egemenlik hem de veri gizliliği açısından kritik bir avantajdır.

3. **Yapay Zekâ Gürültüsüne Karşı Gerçek İnsan Deneyimi:**
   Büyük dil modellerinin interneti sentetik metinlerle doldurduğu bir dönemde, insanların en çok aradığı şey **doğrulanmış insan tecrübesi ve uzmanlığıdır**. Forumlar, güvenilir kullanıcı rozetleri, itibar (reputation) mekanizmaları ve moderasyon yapılarıyla bu tecrübeyi koruyan en güçlü kalelerdir.

---

### 2. Yeni Nesil Forum Mimarisi Nasıl Olmalı?

2000'lerin hantal ve yavaş forum yazılımları geride kaldı. Günümüzün modern topluluk platformları;
* **Hafif ve Hızlı:** DDD (Domain-Driven Design), Hexagonal Mimari ve optimize edilmiş önbellekleme sistemleri,
* **Zengin İçerik Deneyimi:** Markdown, dinamik medya gömme ve modern zengin editörler,
* **Gerçek Zamanlı Etkileşim:** Webhook'lar, anlık bildirimler ve modern reaktif bileşenler,
* **Çok Dilli (i18n) Destek:** Küresel topluluklara hitap edebilen esnek altyapılar üzerine inşa ediliyor.

---

### Sonuç: Gelecek Niş ve Samimi Alanlarda

Geleceğin interneti; herkesin aynı sonsuz akışta kaybolduğu devasa monolitik ağlar yerine, ortak ilgi alanları etrafında toplanmış, saygılı ve bilgi odaklı **mikro toplulukların federasyonundan** oluşacak.

Kendi topluluğunuzu kurmak, bilginizi bağımsız bir blogda paylaşmak ve insanları ortak bir paydada buluşturmak için en doğru zamandayız.
MARKDOWN;

$postData = [
    'title' => $title,
    'slug' => $slug,
    'excerpt' => $excerpt,
    'content' => $content,
    'category_ids' => [$category->getId()],
    'tag_ids' => $tagIds,
    'is_ai_generated' => true,
    'comment_status' => 'open',
];

$post = $postService->createPost($postData, $authorId, $tenantId);
echo "Post created with ID: " . $post->getId() . ", Slug: " . $post->getSlug() . "\n";

echo "4. Publishing Blog Post...\n";
$publishedPost = $publisher->publishRevision(
    $post->getId(),
    $post->getCurrentRevisionId(),
    $authorId,
    $tenantId,
    true
);

echo "Post Published Successfully!\n";
echo "Post ID: " . $publishedPost->getId() . "\n";
echo "Status: " . $publishedPost->getStatus()->value . "\n";
echo "Slug: " . $publishedPost->getSlug() . "\n";
echo "Reading Time: " . $publishedPost->getReadingTime() . " mins\n";
