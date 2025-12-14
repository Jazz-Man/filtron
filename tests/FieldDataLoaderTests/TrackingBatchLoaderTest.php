<?php

namespace Filtron\Tests\FieldDataLoaderTests;

use Filtron\Contracts\FieldDataLoaderInterface;

class TrackingBatchLoaderTest implements FieldDataLoaderInterface
{
    public int $individualCalls = 0;
    public int $batchCalls = 0;
    private array $callHistory = [];
    
    public function load(mixed $value, mixed $context): mixed
    {
        $this->individualCalls++;
        $this->callHistory[] = ['type' => 'individual', 'value' => $value, 'context' => $context];
        return $value * 2; // Simple transformation
    }
    
    public function loadBatch(array $values, mixed $context): array
    {
        $this->batchCalls++;
        $this->callHistory[] = ['type' => 'batch', 'values' => $values, 'context' => $context];
        
        $results = [];
        foreach ($values as $key => $value) {
            $results[$key] = $value * 2; // Simple transformation
        }
        return $results;
    }
    
    public function getCallHistory(): array
    {
        return $this->callHistory;
    }
}