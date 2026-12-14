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
class ComponentNode extends Node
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
        $host = sprintf('$this->env->getRuntime(\\%s::class)', BladeHost::class);

        $compiler->addDebugInfo($this)->write("if ({$host}->open(");
        $this->compileArguments($compiler);

        $compiler
            ->raw(")) {\n")
            ->indent()
            ->write("try {\n")
            ->indent()
            ->write('$__xContents = ')->subcompile($this->getNode('body'))->raw("\n")
            ->outdent()
            ->write("} catch (\\Throwable \$__xError) {\n")
            ->indent()
            ->write("{$host}->discard();\n")
            ->write("throw \$__xError;\n")
            ->outdent()
            ->write("}\n")
            ->write("yield {$host}->close(\$__xContents);\n")
            ->outdent()
            ->write("}\n");
    }
}
