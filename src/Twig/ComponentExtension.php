<?php

declare(strict_types=1);

namespace Heidkaemper\BladeComponents\Twig;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Twig\Extension\AbstractExtension;

class ComponentExtension extends AbstractExtension
{
    public function getTokenParsers(): array
    {
        return [new ComponentTokenParser, new SlotTokenParser];
    }

    public function getLastModified(): int
    {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__), RecursiveDirectoryIterator::SKIP_DOTS));

        return max(array_map(
            fn (SplFileInfo $file) => $file->getMTime(),
            array_filter(iterator_to_array($files, false), fn (SplFileInfo $file) => $file->getExtension() === 'php'),
        ) ?: [filemtime(__FILE__)]);
    }
}
