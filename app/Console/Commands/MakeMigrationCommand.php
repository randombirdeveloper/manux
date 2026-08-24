<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;

class MakeMigrationCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'make:migration';
    }

    public function getDescription(): string
    {
        return 'Generate a new migration file stub';
    }

    public function execute(array $args): int
    {
        $name = $args[0] ?? 'new_migration';
        $filename = date('Y_m_d_His') . "_{$name}.php";
        $targetPath = __DIR__ . "/../../../database/migrations/{$filename}";

        $stub = "<?php\n\ndeclare(strict_types=1);\n\nuse App\\Database\\Migration;\n\nreturn new class extends Migration {\n    public function up(object \$pdo): void\n    {\n        // Migration logic\n    }\n\n    public function down(object \$pdo): void\n    {\n        // Rollback logic\n    }\n};\n";

        file_put_contents($targetPath, $stub);
        echo "[ SUCCESS ] Migration created: {$filename}\n";
        return 0;
    }
}

