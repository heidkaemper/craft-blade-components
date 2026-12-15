<?php

declare(strict_types=1);

namespace Heidkaemper\BladeComponents\Twig;

use Illuminate\Support\Str;
use Twig\Error\SyntaxError;
use Twig\Source;

/** Keeps every line break of the input, so Twig reports errors on the original line. */
class ComponentTagPrecompiler
{
    protected const string NAME = '[\w\-.:]+';

    protected string $code;

    protected int $length;

    /** @var list<array{name: string, slot: ?string}> */
    protected array $stack = [];

    protected int $variables = 0;

    public function __construct(protected Source $source)
    {
        $this->code   = $source->getCode();
        $this->length = strlen($this->code);
    }

    public function compile(): string
    {
        $output   = '';
        $position = 0;

        while (preg_match('/\{[#%{]|<\/?x-/', $this->code, $match, PREG_OFFSET_CAPTURE, $position)) {
            /** @var array{array{string, int}} $match */
            [$token, $start] = $match[0];
            $output .= substr($this->code, $position, $start - $position);

            [$replacement, $position] = match ($token) {
                '<x-'   => $this->openingTag($start),
                '</x-'  => $this->closingTag($start),
                default => $this->passThrough($start, $this->skipTwigCode($start)),
            };

            $output .= $replacement;
        }

        if ($this->stack !== []) {
            $open = array_pop($this->stack);

            throw $this->error(sprintf('Unclosed component tag "<x-%s>".', $open['name']), $this->length);
        }

        return $output . substr($this->code, $position);
    }

    /** @return array{string, int} */
    protected function openingTag(int $start): array
    {
        if (! preg_match('/\G<x-(' . self::NAME . ')/', $this->code, $match, 0, $start)) {
            throw $this->error('Invalid component tag.', $start);
        }

        $name        = $match[1];
        $position    = $start + strlen($match[0]);
        $attributes  = [];
        $selfClosing = false;

        while (true) {
            preg_match('/\G\s*/', $this->code, $whitespace, 0, $position);
            $position += strlen($whitespace[0]);

            if (str_starts_with(substr($this->code, $position, 2), '/>')) {
                [$selfClosing, $position] = [true, $position + 2];

                break;
            }

            if (($this->code[$position] ?? null) === '>') {
                $position++;

                break;
            }

            if (! preg_match('/\G[^\s=\/>"\']+/', $this->code, $attribute, 0, $position)) {
                throw $this->error(sprintf('Unterminated component tag "<x-%s>".', $name), $start);
            }

            $position += strlen($attribute[0]);
            $value = null;

            if (preg_match('/\G\s*=\s*/', $this->code, $equals, 0, $position)) {
                $position += strlen($equals[0]);
                $quote = $this->code[$position] ?? '';

                if ($quote !== '"' && $quote !== "'") {
                    throw $this->error(sprintf('The value of "%s" must be quoted.', $attribute[0]), $position);
                }

                $end      = $this->findAttributeValueEnd($position + 1, $quote);
                $value    = substr($this->code, $position + 1, $end - $position - 1);
                $position = $end + 1;
            }

            $attributes[] = [$whitespace[0], $attribute[0], $value];
        }

        $original = substr($this->code, $start, $position - $start);

        if ($name === 'slot' || str_starts_with($name, 'slot:')) {
            return [$this->slotTag($name, $attributes, $original, $selfClosing, $start), $position];
        }

        $tag = $this->tag('x', $name, $attributes, $original, $start);

        if ($selfClosing) {
            return ["{$tag}{% endx %}", $position];
        }

        $this->stack[] = ['name' => $name, 'slot' => null];

        return [$tag, $position];
    }

    /** @param  list<array{string, string, ?string}>  $attributes */
    protected function slotTag(string $name, array $attributes, string $original, bool $selfClosing, int $start): string
    {
        $slot = $name === 'slot' ? null : substr($name, 5);

        if ($slot !== null && str_contains($slot, '-')) {
            $slot = Str::camel($slot);
        }

        foreach ($attributes as $index => [, $attribute, $value]) {
            if ($slot === null && $attribute === 'name' && $value !== null && ! preg_match('/\{[{%#]/', $value)) {
                $slot = $value;
                unset($attributes[$index]);
            }
        }

        if ($slot === null || ! preg_match('/^[\w-]+$/', $slot)) {
            throw $this->error('A slot needs a name, as in "<x-slot:title>" or "<x-slot name="title">".', $start);
        }

        $parent = end($this->stack);

        if ($parent === false || $parent['slot'] !== null) {
            throw $this->error(sprintf('The slot "%s" must be placed directly inside a component.', $slot), $start);
        }

        $tag = $this->tag('slot', $slot, array_values($attributes), $original, $start);

        if ($selfClosing) {
            return "{$tag}{% endslot %}";
        }

        $this->stack[] = ['name' => $name, 'slot' => $slot];

        return $tag;
    }

    /** @return array{string, int} */
    protected function closingTag(int $start): array
    {
        if (! preg_match('/\G<\/x-(' . self::NAME . ')(\s*)>/', $this->code, $match, 0, $start)) {
            throw $this->error('Invalid closing component tag.', $start);
        }

        $name = $match[1];
        $open = array_pop($this->stack);

        $matches = match (true) {
            $open === null         => false,
            $open['slot'] !== null => in_array($name, ['slot', $open['name'], "slot:{$open['slot']}"], true),
            default                => $name === $open['name'],
        };

        if (! $matches) {
            $message = $open === null
                ? sprintf('Unexpected closing tag "</x-%s>".', $name)
                : sprintf('Expected "</x-%s>", found "</x-%s>".', $open['name'], $name);

            throw $this->error($message, $start);
        }

        $tag = $open['slot'] !== null ? '{% endslot %}' : '{% endx %}';

        return [$tag . str_repeat("\n", substr_count($match[2], "\n")), $start + strlen($match[0])];
    }

    /** @param  list<array{string, string, ?string}>  $attributes */
    protected function tag(string $tag, string $name, array $attributes, string $original, int $start): string
    {
        $sets     = '';
        $entries  = [];
        $newlines = '';

        foreach ($attributes as [$whitespace, $attribute, $value]) {
            $newlines .= str_repeat("\n", substr_count($whitespace, "\n"));
            [$key, $kind, $code] = $this->attribute($attribute, $value, $start);

            if ($kind === 'literal') {
                $entries[] = sprintf('%s: %s', $this->string($key), $code);

                continue;
            }

            $variable = '_x_attribute_' . ++$this->variables;

            $sets .= $kind === 'expression'
                ? sprintf('{%%%s set %s = (%s) %%}', $newlines, $variable, $code)
                : sprintf('{%%%s set %s %%}%s{%% endset %%}', $newlines, $variable, $code);

            $newlines  = '';
            $entries[] = sprintf('%s: %s', $this->string($key), $variable);
        }

        $with    = $entries === [] ? '' : sprintf(' with { %s }', implode(', ', $entries));
        $output  = $sets . sprintf('{%% %s:%s%s', $tag, $this->string($name), $with);
        $missing = substr_count($original, "\n") - substr_count($output, "\n");

        return $output . str_repeat("\n", max(0, $missing)) . ' %}';
    }

    /** @return array{string, 'literal'|'expression'|'text', string} */
    protected function attribute(string $name, ?string $value, int $start): array
    {
        if (str_starts_with($name, '{')) {
            throw $this->error('Twig code between attributes is not supported. Use :attr="…" or attr="{{ … }}".', $start);
        }

        if (str_starts_with($name, ':$')) {
            $variable = substr($name, 2);

            if ($value !== null || ! preg_match('/^[a-zA-Z_]\w*$/', $variable)) {
                throw $this->error(sprintf('The shorthand "%s" takes a variable name and no value.', $name), $start);
            }

            return [$variable, 'expression', $variable];
        }

        if (str_starts_with($name, ':') && ! str_starts_with($name, '::')) {
            $key = substr($name, 1);

            if ($value === null) {
                throw $this->error(sprintf('The attribute "%s" needs a value, as in %s="…" or :$%s.', $name, $name, $key), $start);
            }

            // `|raw` only takes effect on output, so the value is captured like attr="{{ … }}".
            return preg_match('/\|\s*raw\s*$/', $value)
                ? [$key, 'text', "{{ {$value} }}"]
                : [$key, 'expression', $value];
        }

        $key = str_starts_with($name, '::') ? substr($name, 1) : $name;

        return match (true) {
            $value === null                        => [$key, 'literal', 'true'],
            (bool) preg_match('/\{[{%#]/', $value) => [$key, 'text', $value],
            default                                => [$key, 'literal', $this->string($value)],
        };
    }

    protected function string(string $value): string
    {
        return "'" . addcslashes($value, "'\\") . "'";
    }

    /** @return array{string, int} */
    protected function passThrough(int $start, int $end): array
    {
        return [substr($this->code, $start, $end - $start), $end];
    }

    protected function skipTwigCode(int $start): int
    {
        return match (substr($this->code, $start, 2)) {
            '{#'    => $this->find('#}', $start + 2),
            '{%'    => $this->skipBlock($start),
            default => $this->skipTwig($start + 2, '}}'),
        };
    }

    protected function skipBlock(int $start): int
    {
        if (preg_match('/\G\{%-?\s*(verbatim|raw)\s*-?%\}/', $this->code, $match, 0, $start)
            && preg_match("/\{%-?\s*end{$match[1]}\s*-?%\}/", $this->code, $end, PREG_OFFSET_CAPTURE, $start)) {
            return $end[0][1] + strlen($end[0][0]);
        }

        return $this->skipTwig($start + 2, '%}');
    }

    protected function skipTwig(int $position, string $close): int
    {
        while ($position < $this->length) {
            if (substr_compare($this->code, $close, $position, 2) === 0) {
                return $position + 2;
            }

            $position = in_array($this->code[$position], ['"', "'"], true)
                ? $this->skipString($position)
                : $position + 1;
        }

        return $this->length;
    }

    protected function skipString(int $start): int
    {
        $quote    = $this->code[$start];
        $position = $start + 1;

        while ($position < $this->length) {
            if ($this->code[$position] === $quote) {
                return $position + 1;
            }

            $position += $this->code[$position] === '\\' ? 2 : 1;
        }

        throw $this->error('Unclosed string.', $start);
    }

    protected function findAttributeValueEnd(int $start, string $quote): int
    {
        $position = $start;

        while ($position < $this->length) {
            if ($this->code[$position] === $quote) {
                return $position;
            }

            $position = in_array(substr($this->code, $position, 2), ['{{', '{%', '{#'], true)
                ? $this->skipTwigCode($position)
                : $position + 1;
        }

        throw $this->error('Unterminated attribute value.', $start);
    }

    protected function find(string $needle, int $position): int
    {
        $found = strpos($this->code, $needle, $position);

        return $found === false ? $this->length : $found + strlen($needle);
    }

    protected function error(string $message, int $offset): SyntaxError
    {
        $line = substr_count($this->code, "\n", 0, min($offset, $this->length)) + 1;

        return new SyntaxError($message, $line, $this->source);
    }
}
