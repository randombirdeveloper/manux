<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;

class MakeEntityCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'make:entity';
    }

    public function getDescription(): string
    {
        return __('cli.make_entity_desc');
    }

    public function execute(array $args): int
    {
        $className = ucfirst($args[0] ?? 'NewEntity');
        $tableName = strtolower($className) . 's';
        $targetPath = \App\Core\Path::app("Domain/Entities/{$className}.php");

        $stub = "<?php\n\ndeclare(strict_types=1);\n\nnamespace App\\Domain\\Entities;\n\nuse App\\Database\\Attributes\\Column;\nuse App\\Database\\Attributes\\Entity;\nuse App\\Database\\Attributes\\PrimaryKey;\n\n#[Entity(table: '{$tableName}')]\nclass {$className}\n{\n    #[PrimaryKey(strategy: 'auto')]\n    public ?int \$id = null;\n\n    #[Column(type: 'string')]\n    public string \$created_at = '';\n\n    public function __construct()\n    {\n        \$this->created_at = date('Y-m-d H:i:s');\n    }\n}\n";

        file_put_contents($targetPath, $stub);
        echo __('cli.output_line', ['prefix' => __('cli.prefix_success'), 'message' => __('cli.entity_created_success', ['file' => "{$className}.php"])]) . PHP_EOL;
        return 0;
    }
}
