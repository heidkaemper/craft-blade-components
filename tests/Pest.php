<?php

declare(strict_types=1);

use CraftCms\Cms\Twig\Twig;
use CraftCms\Cms\View\TemplateMode;
use Heidkaemper\BladeComponents\Tests\TestCase;

uses(TestCase::class)->in(__DIR__);

function renderTwig(string $template, array $variables = [], TemplateMode $mode = TemplateMode::Site): string
{
    return trim(app(Twig::class)->get($mode)->createTemplate($template)->render($variables));
}
