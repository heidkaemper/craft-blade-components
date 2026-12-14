<?php

declare(strict_types=1);

namespace Heidkaemper\BladeComponents\Twig;

use Twig\Lexer;
use Twig\Source;
use Twig\TokenStream;

class ComponentLexer extends Lexer
{
    public function tokenize(Source $source): TokenStream
    {
        if (str_contains($source->getCode(), '<x-')) {
            $code   = new ComponentTagPrecompiler($source)->compile();
            $source = new Source($code, $source->getName(), $source->getPath());
        }

        return parent::tokenize($source);
    }
}
