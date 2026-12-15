<?php

declare(strict_types=1);

namespace Heidkaemper\BladeComponents;

use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\View\AnonymousComponent;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Compilers\ComponentTagCompiler;
use Illuminate\View\Component;
use Illuminate\View\DynamicComponent;
use Illuminate\View\Factory;
use InvalidArgumentException;
use LogicException;
use Throwable;
use Twig\Markup;

/** Mirrors compiled Blade: a component starts before its contents render, so `@aware` and slots work. */
class BladeHost
{
    /** @var list<int> */
    protected array $outputBufferLevels = [];

    /** @var array<string, string> */
    protected array $componentClasses = [];

    public function __construct(
        protected Factory $factory,
        protected BladeCompiler $blade,
    ) {}

    /** @param  list<string>  $literalKeys */
    public function open(string $name, mixed $attributes, array $literalKeys = []): ?Component
    {
        $attributes = $this->normalizeAttributes($name, $attributes);

        $compiler = new ComponentTagCompiler(
            $this->blade->getClassComponentAliases(),
            $this->blade->getClassComponentNamespaces(),
            $this->blade,
        );

        $class = $this->componentClasses[$name] ??= $compiler->componentClass($name);

        [$data, $attributes] = $compiler->partitionDataAndAttributes($class, $attributes);

        $data = $data->mapWithKeys(fn (mixed $value, string $key) => [Str::camel($key) => $value])->all();

        if (! class_exists($class)) {
            $view  = Str::startsWith($name, 'mail::') ? $this->factory->make($name) : $class;
            $data  = ['view' => $view, 'data' => $data];
            $class = AnonymousComponent::class;
        }

        /** @var Component $component */
        $component = $class::resolve($data);
        $component->withName($name);

        if (! $component->shouldRender()) {
            return null;
        }

        $this->applyAttributes($component, $attributes, $literalKeys);

        $this->outputBufferLevels[] = ob_get_level();

        // Keeps Laravel from flushing the component stack while nested views render.
        $this->factory->incrementRender();
        $this->factory->startComponent($component->resolveView(), $component->data());

        return $component;
    }

    /** @param  list<string>  $literalKeys */
    public function slot(string $name, mixed $attributes, array $literalKeys, mixed $contents): void
    {
        if ($this->outputBufferLevels === []) {
            throw new LogicException("The slot \"{$name}\" is not inside a component.");
        }

        $attributes = $this->escapeBoundValues($this->normalizeAttributes("slot:{$name}", $attributes), $literalKeys);

        $this->factory->slot($name, null, $attributes);
        echo $contents;
        $this->factory->endSlot();
    }

    public function close(mixed $contents): string
    {
        $level = array_pop($this->outputBufferLevels) ?? throw new LogicException('No component is open.');

        echo $contents;

        try {
            $html = $this->factory->renderComponent();
        } catch (Throwable $e) {
            $this->resetAfterError($level);

            throw $e;
        }

        $this->factory->decrementRender();
        $this->factory->flushStateIfDoneRendering();

        return $html;
    }

    public function discard(): void
    {
        $level = array_pop($this->outputBufferLevels);

        if ($level !== null) {
            $this->resetAfterError($level);
        }
    }

    /**
     * @param  Collection<string, mixed>  $attributes
     * @param  list<string>  $literalKeys
     */
    protected function applyAttributes(Component $component, Collection $attributes, array $literalKeys): void
    {
        if ($component instanceof DynamicComponent) {
            $component->withBoundAttributes($attributes->keys()->diff($literalKeys)->values()->all());
            $component->withAttributes($attributes->all());

            return;
        }

        $component->withAttributes($this->escapeBoundValues($attributes->all(), $literalKeys));
    }

    protected function resetAfterError(int $outputBufferLevel): void
    {
        while (ob_get_level() > $outputBufferLevel) {
            ob_end_clean();
        }

        $this->factory->flushState();
    }

    /** @return array<string, mixed> */
    protected function normalizeAttributes(string $name, mixed $attributes): array
    {
        if (! is_iterable($attributes)) {
            throw new InvalidArgumentException(sprintf('The attributes of "%s" must be a hash, %s given.', $name, get_debug_type($attributes)));
        }

        return array_map(
            fn (mixed $value) => $value instanceof Markup ? new HtmlString((string) $value) : $value,
            iterator_to_array($attributes),
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<string>  $literalKeys
     * @return array<string, mixed>
     */
    protected function escapeBoundValues(array $attributes, array $literalKeys): array
    {
        foreach ($attributes as $key => $value) {
            if (! in_array($key, $literalKeys, true)) {
                $attributes[$key] = BladeCompiler::sanitizeComponentAttribute($value);
            }
        }

        return $attributes;
    }
}
