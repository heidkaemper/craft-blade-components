<?php

declare(strict_types=1);

namespace Heidkaemper\BladeComponents\Twig;

use Twig\Compiler;
use Twig\Node\Expression\ArrayExpression;
use Twig\Node\Expression\ConstantExpression;

trait CompilesComponentArguments
{
    protected function compileArguments(Compiler $compiler): void
    {
        $compiler->repr($this->getAttribute('name'))->raw(', ');

        $this->hasNode('attributes')
            ? $compiler->subcompile($this->getNode('attributes'))
            : $compiler->raw('[]');

        $compiler->raw(', ')->repr($this->literalKeys());
    }

    /** @return list<string> */
    protected function literalKeys(): array
    {
        $attributes = $this->hasNode('attributes') ? $this->getNode('attributes') : null;

        if (! $attributes instanceof ArrayExpression) {
            return [];
        }

        $keys = [];

        foreach ($attributes->getKeyValuePairs() as ['key' => $key, 'value' => $value]) {
            if ($key instanceof ConstantExpression && $value instanceof ConstantExpression) {
                $keys[] = (string) $key->getAttribute('value');
            }
        }

        return $keys;
    }
}
