<?php

namespace Filtron\Tests\MockData\Realistic;

use Filtron\Contracts\FieldDataLoaderInterface;

// Example: Database Loader (Interface Implementation)
class DatabaseUserLoader implements FieldDataLoaderInterface {
    public function load(mixed $value, mixed $context): mixed {
        // Simulate database query
        return match($value) {
            1 => 'John Doe',
            2 => 'Jane Smith',
            default => null,
        };
    }

    public function loadBatch(array $values, mixed $context): array {
        $results = [];
        foreach ($values as $key => $value) {
            $results[$key] = match($value) {
                1 => 'John Doe',
                2 => 'Jane Smith',
                default => null,
            };
        }
        return $results;
    }
}