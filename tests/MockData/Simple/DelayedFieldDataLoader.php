<?php

declare(strict_types=1);

namespace Filtron\Tests\MockData\Simple;

use Filtron\Contracts\FieldDataLoaderInterface;

/**
 * Mock loader that simulates API delays for unit testing.
 */
class DelayedFieldDataLoader implements FieldDataLoaderInterface
{
    /**
     * @var array<string, mixed>
     */
    private array $dataMap;

    /**
     * @param array<string, mixed> $dataMap
     */
    public function __construct(array $dataMap = [])
    {
        $this->dataMap = $dataMap;
    }

    /**
     * {@inheritDoc}
     */
    public function load(mixed $value, mixed $context): mixed
    {
        // Simulate a small delay
        usleep(1000); // 1ms delay
        
        $key = (string) $value;
        
        return $this->dataMap[$key] ?? null;
    }

    /**
     * {@inheritDoc}
     */
    public function loadBatch(array $values, mixed $context): array
    {
        // Simulate a small delay for batch operation
        usleep(2000); // 2ms delay
        
        $results = [];
        foreach ($values as $index => $value) {
            $key = (string) $value;
            $results[$index] = $this->dataMap[$key] ?? null;
        }

        return $results;
    }
}