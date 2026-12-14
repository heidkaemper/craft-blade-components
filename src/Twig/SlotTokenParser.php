<?php

declare(strict_types=1);

namespace Heidkaemper\BladeComponents\Twig;

use Twig\Node\Node;
use Twig\Token;
use Twig\TokenParser\AbstractTokenParser;

class SlotTokenParser extends AbstractTokenParser
{
    use ParsesComponentNames;

    public function parse(Token $token): Node
    {
        $stream = $this->parser->getStream();

        $name       = $this->parseName($stream);
        $attributes = $stream->nextIf(Token::NAME_TYPE, 'with') ? $this->parser->parseExpression() : null;
        $stream->expect(Token::BLOCK_END_TYPE);

        $body = $this->parser->subparse(fn (Token $token) => $token->test('endslot'), true);
        $stream->expect(Token::BLOCK_END_TYPE);

        return new SlotNode($name, $attributes, $body, $token->getLine());
    }

    public function getTag(): string
    {
        return 'slot';
    }
}
