<?php

declare(strict_types=1);

namespace Heidkaemper\BladeComponents\Listeners;

use CraftCms\Cms\Twig\Events\TwigCreated;
use CraftCms\Cms\View\TemplateMode;
use Heidkaemper\BladeComponents\Configuration;

class RegisterComponentTags
{
    public function handle(TwigCreated $event): void
    {
        if ($event->templateMode === TemplateMode::Site) {
            Configuration::make($event->twig)->setup();
        }
    }
}
