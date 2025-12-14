<?php

namespace Filtron\Tests\MockData\Simple;

use Exception;
use Filtron\Contracts\FieldDataLoaderInterface;

// Create a mock implementation to test the interface batch functionality
class SimpleFieldDataLoader implements FieldDataLoaderInterface
{
    public function load(mixed $value, mixed $context): mixed
    {
        if ($value === 'error') {
            throw new Exception('Simulated loading error');
        }

        return $value . '_processed';
    }

    public function loadBatch(array $values, mixed $context): array
    {
        $results = [];
        foreach ($values as $key => $value) {
            if ($value === 'error') {
                $results[$key] = null; // Simulate error handling in batch
            } else {
                $results[$key] = $value . '_batch_processed';
            }
        }
        return $results;
    }
}