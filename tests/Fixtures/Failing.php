<?php

declare(strict_types=1);

namespace Heidkaemper\BladeComponents\Tests\Fixtures;

use RuntimeException;

class Failing
{
    public function call(): never
    {
        throw new RuntimeException('Failed.');
    }

    public function __toString(): string
    {
        throw new RuntimeException('Failed.');
    }
}
