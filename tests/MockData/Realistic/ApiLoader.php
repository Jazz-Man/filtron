<?php

declare(strict_types=1);

namespace Filtron\Tests\MockData\Realistic;

use Filtron\Contracts\FieldDataLoaderInterface;

/**
 * Realistic mock loader that simulates an API call with delay.
 */
class ApiLoader implements FieldDataLoaderInterface
{
    private float $delayMs;

    public function __construct(float $delayMs = 10.0) // 10ms delay to simulate API
    {
        $this->delayMs = $delayMs;
    }

    public function load(mixed $value, mixed $context): mixed
    {
        // Simulate API delay
        usleep((int)($this->delayMs * 1000));
        
        // Simulate API response
        return [
            'id' => $value,
            'name' => "Item {$value}",
            'timestamp' => time(),
            'loaded_from_api' => true
        ];
    }

    public function loadBatch(array $values, mixed $context): array
    {
        $results = [];
        
        // Simulate batch API call (still with some delay but more efficient than individual calls)
        usleep((int)($this->delayMs * 500)); // Half the delay per item for batch
        
        foreach ($values as $key => $value) {
            $results[$key] = [
                'id' => $value,
                'name' => "Item {$value}",
                'timestamp' => time(),
                'loaded_from_api' => true,
                'batch_loaded' => true
            ];
        }
        
        return $results;
    }
}