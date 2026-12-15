# Blade Components for Craft CMS

Use [Laravel Blade components](https://laravel.com/php/docs/blade#components) in Craft CMS v6+ templates with the `<x-component />` syntax.

The tags are translated to Twig at compile time. Components themselves are rendered by Blade, so `@props`, `@aware`, `$attributes`, slots and component classes work as usual.

## Installation

Install the plugin from the Plugin Store or using Composer:

```bash
# install
composer require heidkaemper/craft-blade-components

# activate
php artisan craft:plugin:install blade-components
```

## Usage

Components are resolved like in Blade: `resources/views/components`, registered classes, namespaces and anonymous component paths.

### Attributes

```twig
{# Literal #}
<x-alert type="error" class="mt-4" />

{# Twig expression #}
<x-alert :type="entry.alertType" :dismissible="true" />

{# Shorthand, same as :message="message" #}
<x-alert :$message />

{# Twig inside a value #}
<x-alert title="Hello {{ currentUser.name }}" />

{# Passed through as :class, e.g. for Alpine.js #}
<x-button ::class="{ danger: isDeleting }">Submit</x-button>
```

Values are escaped like in Blade. Use `|raw` to opt out:

```twig
<x-alert :title="entry.title|raw" />
```

### Slots

```twig
<x-alert>
    <x-slot:title class="font-bold">Server Error</x-slot:title>

    {{ entry.message }}
</x-alert>
```

`<x-slot name="title">` and the short closing tag `</x-slot>` work as well.

### Component data

The contents of a class component can access its instance as `component`:

```twig
<x-alert>
    <x-slot:title>{{ component.formatAlert('Server Error') }}</x-slot:title>
</x-alert>
```

### Names

```twig
<x-inputs.button />
<x-dashboard::panel.title />
<x-dynamic-component :component="entry.componentName" />
```

### Twig tags

The same can be written with Twig tags, e.g. to pass a hash of attributes:

```twig
{% x:alert with alertAttributes|merge({ type: 'error' }) %}
    {% slot:title with { class: 'font-bold' } %}Server Error{% endslot %}

    {{ entry.message }}
{% endx %}
```

## Limitations

- Site templates only, not control panel templates.
- No Twig code between attributes, e.g. `<x-alert {{ attributes }} />`. Use the `{% x %}` tag instead.
- No Blade directives inside a tag, e.g. `@class(…)` or `@style(…)`.
