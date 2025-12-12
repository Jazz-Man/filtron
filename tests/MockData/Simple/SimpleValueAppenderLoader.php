<?php

declare(strict_types=1);

namespace Filtron\Tests\MockData\Simple;

use Filtron\Contracts\FieldDataLoaderInterface;

/**
 * Simple mock loader that appends a fixed string to the input value.
 */
class SimpleValueAppenderLoader implements FieldDataLoaderInterface
{
    public function __construct(private string $suffix = '_processed')
    {
    }

    public function load(mixed $value, mixed $context): mixed
    {
        return $value . $this->suffix;
    }

    public function loadBatch(array $values, mixed $context): array
    {
        $results = [];
        foreach ($values as $key => $value) {
            $results[$key] = $value . $this->suffix . '_batch';
        }
        return $results;
    }
}