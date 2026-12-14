<?php

declare(strict_types=1);

namespace Heidkaemper\BladeComponents;

use Heidkaemper\BladeComponents\Twig\ComponentExtension;
use Heidkaemper\BladeComponents\Twig\ComponentLexer;
use Illuminate\Container\Container;
use Twig\Environment;
use Twig\RuntimeLoader\FactoryRuntimeLoader;

class Configuration
{
    public function __construct(protected Environment $twig) {}

    public static function make(Environment $twig): self
    {
        return new self($twig);
    }

    public function setup(): void
    {
        $this->twig->addExtension(new ComponentExtension);

        $this->twig->addRuntimeLoader(new FactoryRuntimeLoader([
            BladeHost::class => fn () => Container::getInstance()->make(BladeHost::class),
        ]));

        $this->twig->setLexer(new ComponentLexer($this->twig));
    }
}
