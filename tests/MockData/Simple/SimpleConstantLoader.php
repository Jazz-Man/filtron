<?php

declare(strict_types=1);

namespace Filtron\Tests\MockData\Simple;

use Filtron\Contracts\FieldDataLoaderInterface;

/**
 * Simple mock loader that always returns the same value.
 */
class SimpleConstantLoader implements FieldDataLoaderInterface
{
    public function __construct(private mixed $constantValue)
    {
    }

    public function load(mixed $value, mixed $context): mixed
    {
        return $this->constantValue;
    }

    public function loadBatch(array $values, mixed $context): array
    {
        $results = [];
        foreach (array_keys($values) as $key) {
            $results[$key] = $this->constantValue;
        }
        return $results;
    }
}