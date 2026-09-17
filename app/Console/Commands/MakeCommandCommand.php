<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\I18n\Translator;

final class MakeCommandCommand implements CommandInterface
{
    public function __construct(
        private readonly ?Translator $translator = null
    ) {
    }

    public function getName(): string
    {
        return 'make:command';
    }

    public function getDescription(): string
    {
        return $this->trans('cli.make_command_desc');
    }

    public function execute(array $args): int
    {
        $rawName = $args[0] ?? null;
        if (!$rawName) {
            $msg = $this->trans('cli.command_name_required');
            echo $this->trans('cli.error_line', ['message' => $msg]) . PHP_EOL;
            return 1;
        }

        $commandName = ucfirst($rawName);
        if (!str_ends_with($commandName, 'Command')) {
            $commandName .= 'Command';
        }
        $handlerName = substr($commandName, 0, -7) . 'Handler';

        $dir = \App\Core\Path::app('Application/Commands');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $commandFile = "{$dir}/{$commandName}.php";
        $handlerFile = "{$dir}/{$handlerName}.php";

        $commandStub = "<?php\n\ndeclare(strict_types=1);\n\nnamespace App\\Application\\Commands;\n\nfinal class {$commandName}\n{\n    public function __construct(\n        public readonly array \$payload = []\n    ) {\n    }\n}\n";
        $handlerStub = "<?php\n\ndeclare(strict_types=1);\n\nnamespace App\\Application\\Commands;\n\nfinal class {$handlerName}\n{\n    public function handle({$commandName} \$command): mixed\n    {\n        return \$command->payload;\n    }\n}\n";

        file_put_contents($commandFile, $commandStub);
        file_put_contents($handlerFile, $handlerStub);

        $prefix = $this->trans('cli.prefix_success');
        $msg = $this->trans('cli.command_created', ['path' => $commandFile]);
        echo $this->trans('cli.output_line', ['prefix' => $prefix, 'message' => $msg]) . PHP_EOL;

        return 0;
    }

    private function trans(string $key, array $params = []): string
    {
        return $this->translator?->trans($key, $params) ?? __($key, $params);
    }
}
