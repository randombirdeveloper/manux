<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Core\Container;
use App\Events\Hook;
use App\Plugins\ContentShieldPlugin\ContentShieldPlugin;
use App\Plugins\ContentShieldPlugin\Domain\ScanResult;
use App\Plugins\ContentShieldPlugin\Domain\ShieldCategory;
use App\Plugins\ContentShieldPlugin\Domain\ShieldIncident;
use App\Plugins\ContentShieldPlugin\Domain\ShieldRepositoryInterface;
use App\Plugins\ContentShieldPlugin\Domain\ShieldRule;
use App\Plugins\ContentShieldPlugin\Domain\ShieldWhitelistEntry;
use App\Plugins\ContentShieldPlugin\Services\CardRenderer;
use App\Plugins\ContentShieldPlugin\Services\ContentNormalizer;
use App\Plugins\ContentShieldPlugin\Services\ProfanityDetector;
use App\Plugins\ContentShieldPlugin\Services\WhitelistManager;
use PHPUnit\Framework\TestCase;

final class ContentShieldPluginTest extends TestCase
{
    private ContentNormalizer $normalizer;
    private WhitelistManager $whitelist;
    private ProfanityDetector $detector;
    private CardRenderer $cardRenderer;
    private ShieldRepositoryInterface $fakeRepo;

    protected function setUp(): void
    {
        parent::setUp();
        Hook::clearHooks();

        $this->fakeRepo = new class () implements ShieldRepositoryInterface {
            private array $rules = [];
            private array $categories = [];
            private array $whitelist = [];
            private array $incidents = [];

            public function __construct()
            {
                $this->categories[] = new ShieldCategory(
                    id: 1,
                    tenantId: 'default',
                    name: 'Ağır Küfür',
                    slug: 'heavy-profanity',
                    defaultAction: 'blur_mask',
                    severity: 8,
                    badgeColor: 'rose'
                );
                $this->categories[] = new ShieldCategory(
                    id: 2,
                    tenantId: 'default',
                    name: 'Hakaret',
                    slug: 'insult',
                    defaultAction: 'warning_card',
                    severity: 5,
                    badgeColor: 'amber'
                );

                $this->rules[] = new ShieldRule(id: 1, tenantId: 'default', categoryId: 1, pattern: 'siktir', matchType: 'normalized');
                $this->rules[] = new ShieldRule(id: 2, tenantId: 'default', categoryId: 2, pattern: 'pezevenk', matchType: 'normalized');
                $this->rules[] = new ShieldRule(id: 3, tenantId: 'default', categoryId: 1, pattern: 'orospu', matchType: 'normalized');
            }

            public function findActiveRules(string $tenantId = 'default'): array
            {
                return $this->rules;
            }
            public function findAllRules(string $tenantId = 'default', int $limit = 200, int $offset = 0): array
            {
                return $this->rules;
            }
            public function findRuleById(int $id, string $tenantId = 'default'): ?ShieldRule
            {
                return $this->rules[0] ?? null;
            }
            public function saveRule(ShieldRule $rule): ShieldRule
            {
                $this->rules[] = $rule;
                return $rule;
            }
            public function deleteRule(int $id, string $tenantId = 'default'): bool
            {
                return true;
            }
            public function countRules(string $tenantId = 'default'): int
            {
                return count($this->rules);
            }
            public function findCategories(string $tenantId = 'default'): array
            {
                return $this->categories;
            }
            public function findCategoryById(int $id, string $tenantId = 'default'): ?ShieldCategory
            {
                return $this->categories[0] ?? null;
            }
            public function saveCategory(ShieldCategory $category): ShieldCategory
            {
                return $category;
            }
            public function deleteCategory(int $id, string $tenantId = 'default'): bool
            {
                return true;
            }
            public function findWhitelist(string $tenantId = 'default'): array
            {
                return $this->whitelist;
            }
            public function saveWhitelistEntry(ShieldWhitelistEntry $entry): ShieldWhitelistEntry
            {
                $this->whitelist[] = $entry;
                return $entry;
            }
            public function deleteWhitelistEntry(int $id, string $tenantId = 'default'): bool
            {
                return true;
            }
            public function isWordWhitelisted(string $word, string $tenantId = 'default'): bool
            {
                return in_array($word, ['siklet', 'analiz', 'itfaiye'], true);
            }
            public function saveIncident(ShieldIncident $incident): ShieldIncident
            {
                $this->incidents[] = $incident;
                return $incident;
            }
            public function findIncidents(string $tenantId = 'default', int $limit = 50, int $offset = 0): array
            {
                return $this->incidents;
            }
            public function countIncidents(string $tenantId = 'default'): int
            {
                return count($this->incidents);
            }
            public function updateIncidentStatus(int $id, string $status, string $tenantId = 'default'): bool
            {
                return true;
            }
            public function getIncidentStats(string $tenantId = 'default'): array
            {
                return ['total' => 0, 'pending' => 0, 'confirmed' => 0, 'dismissed' => 0];
            }
        };

        $this->normalizer = new ContentNormalizer();
        $this->whitelist = new WhitelistManager($this->fakeRepo);
        $this->detector = new ProfanityDetector($this->fakeRepo, $this->normalizer, $this->whitelist);
        $this->cardRenderer = new CardRenderer();

        $plugin = new ContentShieldPlugin();
        $container = new Container();
        $container->instance(ShieldRepositoryInterface::class, $this->fakeRepo);
        $container->instance(ContentNormalizer::class, $this->normalizer);
        $container->instance(WhitelistManager::class, $this->whitelist);
        $container->instance(ProfanityDetector::class, $this->detector);
        $container->instance(CardRenderer::class, $this->cardRenderer);
        $plugin->register($container);
        $plugin->boot($container);
    }

    protected function tearDown(): void
    {
        $plugin = new ContentShieldPlugin();
        $plugin->detach();
        Hook::clearHooks();
        parent::tearDown();
    }

    public function testNormalizerLeetSpeak(): void
    {
        $input = 'p3zev3nk naber';
        $normalized = $this->normalizer->normalize($input);
        self::assertStringContainsString('pezevenk', $normalized);
    }

    public function testNormalizerSeparators(): void
    {
        $input = 'buraya gel s.i.k.t.i.r git';
        $normalized = $this->normalizer->normalize($input);
        self::assertStringContainsString('siktir', $normalized);
    }

    public function testNormalizerDeduplication(): void
    {
        $input = 'siiiiikktiiirrrrr';
        $normalized = $this->normalizer->normalize($input);
        self::assertSame('siktir', $normalized);
    }

    public function testNormalizerTurkishCharacters(): void
    {
        $input = 'ŞEREFSİZ ÇOCUK';
        $normalized = $this->normalizer->normalize($input);
        self::assertSame('serefsiz cocuk', $normalized);
    }

    public function testNormalizerHomoglyphs(): void
    {
        $cyrillicP = "\xd1\x80";
        $input = $cyrillicP . 'ezevenk';
        $normalized = $this->normalizer->normalize($input);
        self::assertSame('pezevenk', $normalized);
    }

    public function testWhitelistProtectsScunthorpeWords(): void
    {
        $cleanInput1 = 'Bu sporcunun sikleti çok ağır.';
        $result1 = $this->detector->scan($cleanInput1, 'default');
        self::assertFalse($result1->detected);

        $cleanInput2 = 'Veri analizi sonuçları geldi.';
        $result2 = $this->detector->scan($cleanInput2, 'default');
        self::assertFalse($result2->detected);

        $cleanInput3 = 'Yangına itfaiye müdahale etti.';
        $result3 = $this->detector->scan($cleanInput3, 'default');
        self::assertFalse($result3->detected);
    }

    public function testDetectorCatchesProfanity(): void
    {
        $badInput = 'sen ne bicim bir p3zev3nksin';
        $result = $this->detector->scan($badInput, 'default');

        self::assertTrue($result->detected);
        self::assertGreaterThanOrEqual(40, $result->score);
        self::assertNotEmpty($result->matchedWords);
    }

    public function testCardRendererOutputsWarningCard(): void
    {
        $scanResult = new ScanResult(
            detected: true,
            score: 75,
            suggestedAction: 'blur_mask',
            matchedWords: ['pezevenk'],
            normalizedText: 'pezevenk',
            categories: [
                new ShieldCategory(name: 'Hakaret', badgeColor: 'amber')
            ]
        );

        $rendered = $this->cardRenderer->render('Asıl mesaj metni', $scanResult, 'test-1');

        self::assertStringContainsString('content-shield-card', $rendered);
        self::assertStringContainsString('content-shield-card--amber', $rendered);
        self::assertStringContainsString('content-shield-masked--hidden', $rendered);
        self::assertStringContainsString('btn-toggle-shield-content', $rendered);
    }

    public function testGracefulFallbackWhenDetached(): void
    {
        $plugin = new ContentShieldPlugin();
        $plugin->detach();

        self::assertFalse(ContentShieldPlugin::isAttached());

        $content = 'Bu bir p3zev3nk metnidir';
        $filtered = Hook::applyFilters('post.content.filter', $content, ['post_id' => 999]);

        self::assertSame($content, $filtered);
    }
}
