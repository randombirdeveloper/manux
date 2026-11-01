<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Cqrs\Commands\Settings\UpdateSettingsCommand;
use App\Cqrs\Commands\Settings\UpdateSettingsHandler;
use App\Domain\Entities\SystemSetting;
use App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface;
use App\Exceptions\ValidationException;
use PHPUnit\Framework\TestCase;

class CqrsSettingsCommandHandlerTest extends TestCase
{
    private SettingsRepositoryInterface $settingsRepo;

    protected function setUp(): void
    {
        $this->settingsRepo = new class () implements SettingsRepositoryInterface {
            public array $data = [];

            public function find(int $id): ?object
            {
                return null;
            }

            public function findAll(): array
            {
                $res = [];
                foreach ($this->data as $k => $v) {
                    $s = new SystemSetting();
                    $s->key_name = $k;
                    $s->value_text = $v;
                    $res[] = $s;
                }
                return $res;
            }

            public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
            {
                return $this->findAll();
            }

            public function findOneBy(array $criteria): ?SystemSetting
            {
                $key = $criteria['key_name'] ?? null;
                return $key !== null ? $this->findByKey($key) : null;
            }

            public function save(object $entity): void
            {
                assert($entity instanceof SystemSetting);
                $this->data[$entity->key_name] = $entity->value_text;
            }

            public function delete(object $entity): void
            {
                assert($entity instanceof SystemSetting);
                unset($this->data[$entity->key_name]);
            }

            public function findByKey(string $keyName): ?SystemSetting
            {
                if (!isset($this->data[$keyName])) {
                    return null;
                }
                $s = new SystemSetting();
                $s->key_name = $keyName;
                $s->value_text = $this->data[$keyName];
                return $s;
            }

            public function upsert(string $keyName, string $value): void
            {
                $this->data[$keyName] = $value;
            }

            public function allAsMap(): array
            {
                return $this->data;
            }
        };
    }

    public function testUpdateSettingsSuccessfully(): void
    {
        $handler = new UpdateSettingsHandler($this->settingsRepo);
        $result = $handler->handle(new UpdateSettingsCommand('site_name', 'My Modern Forum'));

        $this->assertTrue($result);
        $setting = $this->settingsRepo->findByKey('site_name');
        $this->assertNotNull($setting);
        $this->assertSame('My Modern Forum', $setting->value_text);
    }

    public function testUpdateSettingsEmptyKeyThrowsValidation(): void
    {
        $handler = new UpdateSettingsHandler($this->settingsRepo);

        $this->expectException(ValidationException::class);
        $handler->handle(new UpdateSettingsCommand('', 'Value'));
    }
}
