<?php

declare(strict_types=1);

namespace Heidkaemper\BladeComponents\Twig;

use Heidkaemper\BladeComponents\BladeHost;
use Twig\Attribute\YieldReady;
use Twig\Compiler;
use Twig\Node\CaptureNode;
use Twig\Node\Expression\AbstractExpression;
use Twig\Node\Node;

#[YieldReady]
class SlotNode extends Node
{
    use CompilesComponentArguments;

    public function __construct(string $name, ?AbstractExpression $attributes, Node $body, int $lineno)
    {
        $nodes = ['body' => new CaptureNode($body, $lineno)];

        if ($attributes !== null) {
            $nodes['attributes'] = $attributes;
        }

        parent::__construct($nodes, ['name' => $name], $lineno);
    }

    public function compile(Compiler $compiler): void
    {
        $compiler
            ->addDebugInfo($this)
            ->write('$__xContents = ')->subcompile($this->getNode('body'))->raw("\n")
            ->write(sprintf('$this->env->getRuntime(\\%s::class)->slot(', BladeHost::class));

        $this->compileArguments($compiler);
        $compiler->raw(", \$__xContents);\n");
    }
}
