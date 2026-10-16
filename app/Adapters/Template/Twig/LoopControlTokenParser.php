<?php

declare(strict_types=1);

namespace App\Adapters\Template\Twig;

use Twig\Compiler;
use Twig\Node\Node;
use Twig\Token;
use Twig\TokenParser\AbstractTokenParser;

final class LoopControlTokenParser extends AbstractTokenParser
{
    public function __construct(private readonly string $tagName)
    {
    }

    public function parse(Token $token): Node
    {
        $this->parser->getStream()->expect(Token::BLOCK_END_TYPE);
        $keyword = $this->tagName === 'break' ? 'break' : 'continue';

        return new class ($keyword, $token->getLine(), $this->getTag()) extends Node {
            public function __construct(private readonly string $kw, int $lineno, string $tag)
            {
                parent::__construct([], [], $lineno, $tag);
            }

            public function compile(Compiler $compiler): void
            {
                $compiler->addDebugInfo($this)->write($this->kw . ";\n");
            }
        };
    }

    public function getTag(): string
    {
        return $this->tagName;
    }
}
