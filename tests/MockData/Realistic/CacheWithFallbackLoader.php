<?php

declare(strict_types=1);

namespace Filtron\Tests\MockData\Realistic;

use Filtron\Contracts\FieldDataLoaderInterface;

/**
 * Realistic mock loader that simulates cache access with fallback.
 */
class CacheWithFallbackLoader implements FieldDataLoaderInterface
{
    private array $cache;
    private array $fallbackData;

    public function __construct(array $cacheData = [], array $fallbackData = [])
    {
        $this->cache = $cacheData ?: [
            'prod_123' => ['price' => 29.99, 'currency' => 'USD'],
            'prod_456' => ['price' => 49.99, 'currency' => 'USD'],
        ];
        
        $this->fallbackData = $fallbackData ?: [
            'prod_789' => ['price' => 19.99, 'currency' => 'USD'],
        ];
    }

    public function load(mixed $value, mixed $context): mixed
    {
        // Check cache first
        if (isset($this->cache[$value])) {
            usleep(100); // Fast cache access
            return $this->cache[$value];
        }
        
        // Fallback to secondary source
        usleep(1000); // Slower fallback access
        return $this->fallbackData[$value] ?? null;
    }

    public function loadBatch(array $values, mixed $context): array
    {
        $results = [];
        
        foreach ($values as $key => $value) {
            // Check cache first
            if (isset($this->cache[$value])) {
                usleep(100); // Fast cache access
                $results[$key] = $this->cache[$value];
            } else {
                // Fallback to secondary source
                usleep(1000); // Slower fallback access
                $results[$key] = $this->fallbackData[$value] ?? null;
            }
        }
        
        return $results;
    }
}