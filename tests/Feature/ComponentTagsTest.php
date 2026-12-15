<?php

declare(strict_types=1);

use CraftCms\Cms\View\TemplateMode;
use Heidkaemper\BladeComponents\Tests\Fixtures\Failing;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Twig\Error\Error;
use Twig\Error\SyntaxError;

it('renders anonymous components with props, attributes, slots and aware data', function (): void {
    $html = renderTwig(<<<'TWIG'
        <x-alert type="error" class="mb-4" :id="id">
            <x-slot:title class="bold">Heads up</x-slot:title>
            {{- message -}}
        </x-alert>
        TWIG, ['id' => 'notice', 'message' => 'Saved']);

    expect($html)->toBe('<div class="alert alert-error mb-4" id="notice"><h2 class="bold">Heads up</h2>Saved<i class="icon-error"></i></div>');
});

it('renders class components and dynamic components', function (): void {
    $html = renderTwig(<<<'TWIG'
        <x-badge label="New" class="green" />
        <x-dynamic-component :component="name" label="Hot" />
        TWIG, ['name' => 'badge']);

    expect($html)->toBe('<span class="badge green">New</span><span class="badge">Hot</span>');
});

it('skips components that should not render without evaluating their contents', function (): void {
    $html = renderTwig('<x-badge>{{ failing.call }}</x-badge>Visible', ['failing' => new Failing]);

    expect($html)->toBe('Visible');
});

it('exposes the component to its contents and restores the previous value', function (): void {
    $html = renderTwig(<<<'TWIG'
        <x-badge label="Outer">
            {{- component.label -}}
            <x-badge label="Inner">{{ component.label|lower }}</x-badge>
            {{- component.label -}}
        </x-badge>
        {{- component -}}
        TWIG, ['component' => 'page']);

    expect($html)->toBe('<span class="badge">OuterOuter<span class="badge">Innerinner</span>Outer</span>page');
});

it('renders components inside loops and other components', function (): void {
    $html = renderTwig(<<<'TWIG'
        {%- for type in types -%}
            <x-alert :type="type"><x-badge :label="loop.index" /></x-alert>
        {%- endfor -%}
        TWIG, ['types' => ['info', 'error']]);

    expect($html)->toBe(
        '<div class="alert alert-info"><span class="badge">1</span><i class="icon-info"></i></div>'
        . '<div class="alert alert-error"><span class="badge">2</span><i class="icon-error"></i></div>'
    );
});

it('escapes attribute values like Blade', function (string $twig, string $blade, string $expected): void {
    $variables = ['name' => '<b>Tom & Jerry</b>'];
    $html      = renderTwig($twig, $variables);

    expect($html)->toBe($expected)
        ->and($html)->toBe(trim(Blade::render($blade, [...$variables, 'html' => new HtmlString('<b>Tom &amp; Jerry</b>')])));
})->with([
    'literal' => [
        '<x-badge label="x" title="Fish &amp; Chips" />',
        '<x-badge label="x" title="Fish &amp; Chips" />',
        '<span class="badge" title="Fish &amp; Chips">x</span>',
    ],
    'bound' => [
        '<x-badge label="x" :title="name" />',
        '<x-badge label="x" :title="$name" />',
        '<span class="badge" title="&lt;b&gt;Tom &amp; Jerry&lt;/b&gt;">x</span>',
    ],
    'shorthand' => [
        '<x-badge label="x" :$name />',
        '<x-badge label="x" :$name />',
        '<span class="badge" name="&lt;b&gt;Tom &amp; Jerry&lt;/b&gt;">x</span>',
    ],
    'interpolated' => [
        '<x-badge label="x" title="Hi {{ name }}" />',
        '<x-badge label="x" title="Hi {{ $name }}" />',
        '<span class="badge" title="Hi &lt;b&gt;Tom &amp; Jerry&lt;/b&gt;">x</span>',
    ],
    'prop' => [
        '<x-badge :label="name" />',
        '<x-badge :label="$name" />',
        '<span class="badge">&lt;b&gt;Tom &amp; Jerry&lt;/b&gt;</span>',
    ],
    'raw' => [
        '<x-badge label="x" :title="name|raw" />',
        '<x-badge label="x" :title="new Illuminate\\Support\\HtmlString($name)" />',
        '<span class="badge" title="<b>Tom & Jerry</b>">x</span>',
    ],
    'twig markup' => [
        '{% set html %}<b>{{ name|striptags }}</b>{% endset %}<x-badge label="x" :title="html" />',
        '<x-badge label="x" :title="$html" />',
        '<span class="badge" title="<b>Tom &amp; Jerry</b>">x</span>',
    ],
]);

it('parses Twig code inside attribute values', function (): void {
    $html = renderTwig(<<<'TWIG'
        <x-badge
            class="{% if active %}active{% else %}idle{% endif %}"
            :label="count > 1 ? 'Items: \'>\'' : 'Item'"
            title="{{ '}}' }} {# /> #}"
        />
        TWIG, ['active' => true, 'count' => 2]);

    expect($html)->toBe('<span class="badge active" title="}}">Items: &#039;&gt;&#039;</span>');
});

it('rejects bound attributes without a value', function (string $template, string $message): void {
    expect(fn () => renderTwig($template, ['label' => 'x']))->toThrow(SyntaxError::class, $message);
})->with([
    'missing value'          => ['<x-badge :label />', 'needs a value, as in :label="…" or :$label'],
    'shorthand with a value' => ['<x-badge :$label="x" />', 'takes a variable name and no value'],
]);

it('leaves component tags in verbatim blocks and control panel templates alone', function (): void {
    expect(renderTwig('{% verbatim %}<x-badge label="New" />{% endverbatim %}'))->toBe('<x-badge label="New" />')
        ->and(renderTwig('<x-badge label="New" />', mode: TemplateMode::Cp))->toBe('<x-badge label="New" />');
});

it('reports errors on their original template line', function (): void {
    $template = <<<'TWIG'
        <x-alert
            type="info"
            class="mb-4">
            {{ undefinedFunction() }}
        </x-alert>
        TWIG;

    expect(fn () => renderTwig($template))
        ->toThrow(fn (SyntaxError $error) => expect($error->getTemplateLine())->toBe(4));
});

it('leaves Laravel in a clean state when a component fails', function (string $template): void {
    $outputBufferLevel = ob_get_level();

    expect(fn () => renderTwig($template, ['failing' => new Failing]))->toThrow(Error::class);

    expect(ob_get_level())->toBe($outputBufferLevel)
        ->and(app('view')->doneRendering())->toBeTrue()
        ->and(renderTwig('<x-alert><x-badge label="Next" /></x-alert>'))
        ->toBe('<div class="alert alert-info"><span class="badge">Next</span><i class="icon-info"></i></div>');
})->with([
    'in its attributes' => '<x-badge label="x" :title="failing" />',
    'in its contents'   => '<x-alert><x-badge :label="failing.call" /></x-alert>',
    'in its view'       => '<x-alert><x-broken /></x-alert>',
]);
