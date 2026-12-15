<?php

declare(strict_types=1);

namespace Heidkaemper\BladeComponents\Tests\Fixtures;

use Illuminate\View\Component;

class Badge extends Component
{
    public function __construct(public string $label = '') {}

    public function shouldRender(): bool
    {
        return $this->label !== '';
    }

    public function render(): string
    {
        return '<span {{ $attributes->class(\'badge\') }}>{{ $label }}{{ $slot }}</span>';
    }
}
