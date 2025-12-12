<?php

declare(strict_types=1);

namespace Filtron\Tests\MockData\Simple;

use Filtron\Contracts\FieldDataLoaderInterface;

/**
 * Simple mock loader that multiplies numeric values.
 */
class SimpleMultiplierLoader implements FieldDataLoaderInterface
{
    public function __construct(private float $multiplier = 2.0)
    {
    }

    public function load(mixed $value, mixed $context): mixed
    {
        return $value * $this->multiplier;
    }

    public function loadBatch(array $values, mixed $context): array
    {
        $results = [];
        foreach ($values as $key => $value) {
            $results[$key] = $value * $this->multiplier;
        }
        return $results;
    }
}