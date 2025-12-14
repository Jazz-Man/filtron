<?php

namespace Filtron\Tests\MockData\Simple;

use Filtron\Contracts\FieldDataLoaderInterface;

// Create a mock implementation to test the interface
class MockFieldDataLoader implements FieldDataLoaderInterface
{
    public function load(mixed $value, mixed $context): mixed
    {
        return $value . '_loaded';
    }

    public function loadBatch(array $values, mixed $context): array
    {
        $results = [];
        foreach ($values as $key => $value) {
            $results[$key] = $value . '_batch_loaded';
        }
        return $results;
    }
}