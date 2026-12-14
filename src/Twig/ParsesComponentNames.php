<?php

declare(strict_types=1);

namespace Heidkaemper\BladeComponents\Twig;

use Twig\Error\SyntaxError;
use Twig\Token;
use Twig\TokenStream;

trait ParsesComponentNames
{
    protected function parseName(TokenStream $stream): string
    {
        $stream->expect(Token::PUNCTUATION_TYPE, ':');

        if ($stream->test(Token::STRING_TYPE)) {
            return (string) $stream->next()->getValue();
        }

        $name = $this->parseNamePart($stream);

        while (true) {
            if ($stream->nextIf(Token::PUNCTUATION_TYPE, '.') || $stream->nextIf(Token::OPERATOR_TYPE, '.')) {
                $name .= ".{$this->parseNamePart($stream)}";

                continue;
            }

            if ($stream->nextIf(Token::OPERATOR_TYPE, '-')) {
                $name .= "-{$this->parseNamePart($stream)}";

                continue;
            }

            if (! $stream->test(Token::PUNCTUATION_TYPE, ':')) {
                return $name;
            }

            if (! $stream->look()->test(Token::PUNCTUATION_TYPE, ':')) {
                return $name;
            }

            $stream->next();
            $stream->next();
            $name .= "::{$this->parseNamePart($stream)}";
        }
    }

    protected function parseNamePart(TokenStream $stream): string
    {
        $token = $stream->next();
        $value = (string) $token->getValue();

        if ($token->test(Token::NAME_TYPE) || $token->test(Token::NUMBER_TYPE) || ($token->test(Token::OPERATOR_TYPE) && preg_match('/^[a-z][a-z-]*$/i', $value))) {
            return $value;
        }

        throw new SyntaxError(sprintf('Unexpected "%s" in a component name.', $value), $token->getLine(), $stream->getSourceContext());
    }
}
