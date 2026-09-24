<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\Experience\Domain\Model\LayoutDocumentV3;
use PHPUnit\Framework\TestCase;

final class LayoutDocumentV3AtomicMoveTest extends TestCase
{
    public function testMoveNodeToInvalidParentDoesNotDeleteNode(): void
    {
        $nodes = [
            [
                'id' => 'card_1',
                'name' => 'CardComponent',
                'type' => 'component',
                'children' => [],
            ],
            [
                'id' => 'card_2',
                'name' => 'CardComponent',
                'type' => 'component',
                'children' => [],
            ],
        ];

        $doc = new LayoutDocumentV3(LayoutDocumentV3::SCOPE_SHELL, 'global', 'default', $nodes);

        $result = $doc->moveNode('card_1', 'non_existent_parent_999', 0);

        self::assertFalse($result);
        self::assertNotNull($doc->findNode('card_1'));
        self::assertCount(2, $doc->nodes);
        self::assertSame('card_1', $doc->nodes[0]['id']);
    }

    public function testMoveNodeToSelfReturnsFalseAndPreservesTree(): void
    {
        $nodes = [
            [
                'id' => 'card_1',
                'name' => 'CardComponent',
                'type' => 'component',
                'children' => [],
            ],
        ];

        $doc = new LayoutDocumentV3(LayoutDocumentV3::SCOPE_SHELL, 'global', 'default', $nodes);

        $result = $doc->moveNode('card_1', 'card_1', 0);

        self::assertFalse($result);
        self::assertNotNull($doc->findNode('card_1'));
        self::assertCount(1, $doc->nodes);
    }

    public function testMoveNodeToValidParentSucceeds(): void
    {
        $nodes = [
            [
                'id' => 'container_1',
                'name' => 'ContainerComponent',
                'type' => 'container',
                'children' => [],
            ],
            [
                'id' => 'card_1',
                'name' => 'CardComponent',
                'type' => 'component',
                'children' => [],
            ],
        ];

        $doc = new LayoutDocumentV3(LayoutDocumentV3::SCOPE_SHELL, 'global', 'default', $nodes);

        $result = $doc->moveNode('card_1', 'container_1', 0);

        self::assertTrue($result);
        self::assertCount(1, $doc->nodes);
        $parent = $doc->findNode('container_1');
        self::assertNotNull($parent);
        self::assertCount(1, $parent['children']);
        self::assertSame('card_1', $parent['children'][0]['id']);
    }
}
