<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins\MediaLibraryPlugin;

use App\Core\Container;
use App\Database\Connection;
use App\Plugins\MediaLibraryPlugin\Application\Services\LibraryService;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaItem;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaFormat;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaLibraryStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaSeason;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaType;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaItemRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\MediaLibraryPluginServiceProvider;
use App\Plugins\MediaLibraryPlugin\Migrations\CreateMediaLibraryTablesMigration;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class LibraryServiceTest extends TestCase
{
    private LibraryService $libraryService;
    private MediaItemRepositoryInterface $itemRepo;
    private MediaItem $animeItem;
    private MediaItem $mangaItem;

    protected function setUp(): void
    {
        $container = Container::getInstance();
        $provider = new MediaLibraryPluginServiceProvider();
        $provider->register($container);

        $conn = app(Connection::class);
        $migration = new CreateMediaLibraryTablesMigration();
        $migration->up($conn->getPdo());

        $pdo = $conn->getPdo();
        $pdo->exec('DELETE FROM media_entries');
        $pdo->exec('DELETE FROM media_items');

        $this->libraryService = app(LibraryService::class);
        $this->itemRepo = app(MediaItemRepositoryInterface::class);

        $now = date('Y-m-d H:i:s');
        $anime = new MediaItem(
            null,
            'default',
            MediaType::ANIME,
            MediaFormat::TV,
            MediaStatus::FINISHED,
            MediaSeason::SPRING,
            2023,
            'Jujutsu Kaisen',
            'Jujutsu Kaisen',
            '呪術廻戦',
            'Cursed spirits roam.',
            'https://example.com/jjk.jpg',
            null,
            24,
            null,
            null,
            24,
            8.6,
            120000,
            false,
            40748,
            null,
            null,
            null,
            null,
            null,
            $now,
            $now
        );
        $animeId = $this->itemRepo->save($anime);
        $anime->setId($animeId);
        $this->animeItem = $anime;

        $manga = new MediaItem(
            null,
            'default',
            MediaType::MANGA,
            MediaFormat::MANGA,
            MediaStatus::RELEASING,
            null,
            null,
            'One Piece',
            'One Piece',
            'ワンピース',
            'Pirate adventures.',
            'https://example.com/op.jpg',
            null,
            null,
            1100.0,
            105,
            null,
            9.1,
            300000,
            false,
            13,
            null,
            null,
            null,
            null,
            null,
            $now,
            $now
        );
        $mangaId = $this->itemRepo->save($manga);
        $manga->setId($mangaId);
        $this->mangaItem = $manga;
    }

    public function testAddAndRetrieveLibraryEntry(): void
    {
        $entry = $this->libraryService->addToLibrary(1, (int)$this->animeItem->getId(), MediaLibraryStatus::WATCHING);

        $this->assertNotNull($entry->getId());
        $this->assertSame(1, $entry->getUserId());
        $this->assertSame((int)$this->animeItem->getId(), $entry->getMediaItemId());
        $this->assertSame(MediaLibraryStatus::WATCHING, $entry->getStatus());

        $userLibrary = $this->libraryService->getUserLibrary(1);
        $this->assertCount(1, $userLibrary);
        $this->assertSame((int)$this->animeItem->getId(), $userLibrary[0]->getMediaItemId());
    }

    public function testUpdateProgressAndScore(): void
    {
        $entry = $this->libraryService->addToLibrary(1, (int)$this->animeItem->getId(), MediaLibraryStatus::WATCHING);

        $updated = $this->libraryService->updateProgress(1, (int)$entry->getId(), [
            'episodes' => 12,
            'score' => 9.0,
            'notes' => 'Very good arc',
        ]);

        $this->assertSame(12, $updated->getProgressEpisodes());
        $this->assertSame(9.0, $updated->getScore());
        $this->assertSame('Very good arc', $updated->getNotes());
    }

    public function testNegativeProgressThrowsException(): void
    {
        $entry = $this->libraryService->addToLibrary(1, (int)$this->animeItem->getId(), MediaLibraryStatus::WATCHING);

        $this->expectException(InvalidArgumentException::class);
        $this->libraryService->updateProgress(1, (int)$entry->getId(), [
            'episodes' => -1,
        ]);
    }

    public function testExceedingTotalEpisodesThrowsException(): void
    {
        $entry = $this->libraryService->addToLibrary(1, (int)$this->animeItem->getId(), MediaLibraryStatus::WATCHING);

        $this->expectException(InvalidArgumentException::class);
        $this->libraryService->updateProgress(1, (int)$entry->getId(), [
            'episodes' => 25,
        ]);
    }

    public function testMangaDecimalChapterProgress(): void
    {
        $entry = $this->libraryService->addToLibrary(1, (int)$this->mangaItem->getId(), MediaLibraryStatus::READING);

        $updated = $this->libraryService->updateProgress(1, (int)$entry->getId(), [
            'chapters' => 1054.5,
            'volumes' => 104,
            'score' => 9.5,
        ]);

        $this->assertSame(1054.5, $updated->getProgressChapters());
        $this->assertSame(104, $updated->getProgressVolumes());
    }

    public function testAutoFillOnCompleted(): void
    {
        $entry = $this->libraryService->addToLibrary(1, (int)$this->animeItem->getId(), MediaLibraryStatus::WATCHING);

        $updated = $this->libraryService->updateProgress(1, (int)$entry->getId(), [
            'status' => MediaLibraryStatus::COMPLETED,
        ]);

        $this->assertSame(MediaLibraryStatus::COMPLETED, $updated->getStatus());
        $this->assertSame(24, $updated->getProgressEpisodes());
        $this->assertNotNull($updated->getFinishDate());
    }

    public function testRemoveFromLibraryAndStats(): void
    {
        $entry1 = $this->libraryService->addToLibrary(1, (int)$this->animeItem->getId(), MediaLibraryStatus::COMPLETED);
        $this->libraryService->updateProgress(1, (int)$entry1->getId(), ['score' => 8.0]);

        $entry2 = $this->libraryService->addToLibrary(1, (int)$this->mangaItem->getId(), MediaLibraryStatus::READING);
        $this->libraryService->updateProgress(1, (int)$entry2->getId(), ['score' => 10.0]);

        $stats = $this->libraryService->getUserStatistics(1);
        $this->assertSame(1, $stats['anime']['total_entries']);
        $this->assertSame(1, $stats['manga']['total_entries']);
        $this->assertSame(8.0, (float)$stats['anime']['mean_score']);
        $this->assertSame(10.0, (float)$stats['manga']['mean_score']);

        $this->libraryService->removeFromLibrary(1, (int)$entry1->getId());
        $libraryAfter = $this->libraryService->getUserLibrary(1);
        $this->assertCount(1, $libraryAfter);
        $this->assertSame((int)$this->mangaItem->getId(), $libraryAfter[0]->getMediaItemId());
    }
}
