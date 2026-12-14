<?php

declare(strict_types=1);

namespace Heidkaemper\BladeComponents;

use CraftCms\Cms\Plugin\Plugin as BasePlugin;
use CraftCms\Cms\Twig\Events\TwigCreated;
use Heidkaemper\BladeComponents\Listeners\RegisterComponentTags;

class Plugin extends BasePlugin
{
    protected array $events = [
        TwigCreated::class => RegisterComponentTags::class,
    ];
}
