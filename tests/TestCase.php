<?php

declare(strict_types=1);

namespace Heidkaemper\BladeComponents\Tests;

use CraftCms\Cms\Plugin\Testing\PluginTestCase;
use Heidkaemper\BladeComponents\Tests\Fixtures\Badge;
use Illuminate\Support\Facades\Blade;
use Override;

abstract class TestCase extends PluginTestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Blade::anonymousComponentPath(__DIR__ . '/Fixtures/components');
        Blade::anonymousComponentPath(__DIR__ . '/Fixtures/dashboard', 'dashboard');
        Blade::component('badge', Badge::class);
    }
}
