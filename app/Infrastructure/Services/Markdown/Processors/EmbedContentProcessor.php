<?php

declare(strict_types=1);

namespace App\Infrastructure\Services\Markdown\Processors;

use App\Application\Contracts\EmbedProviderRegistryInterface;
use App\Application\DTOs\RichContentContext;

final class EmbedContentProcessor
{
    public function __construct(
        private readonly EmbedProviderRegistryInterface $embedRegistry
    ) {
    }

    public function process(string $content, ?RichContentContext $context = null): string
    {
        if ($context !== null && !$context->allowEmbeds) {
            return (string)preg_replace('/\[\[embed\s+[^\]]+\]\]/i', '', $content);
        }

        return (string)preg_replace_callback(
            '/\[\[embed\s+([^\]]+)\]\]/i',
            function (array $matches) use ($context): string {
                $rawAttr = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $descriptor = $this->embedRegistry->resolve('[[embed ' . $rawAttr . ']]');
                if ($descriptor === null) {
                    return '';
                }
                return $this->embedRegistry->renderEmbed($descriptor, $context);
            },
            $content
        );
    }
}
