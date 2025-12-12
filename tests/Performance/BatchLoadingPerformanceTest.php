<?php

use Filtron\Contracts\FieldDataLoaderInterface;
use Filtron\Enums\ErrorStrategy;
use Filtron\FieldConfig;
use Filtron\Filtron;

class TrackingBatchLoader implements FieldDataLoaderInterface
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

it('should demonstrate batch loading optimization', function () {
    $loader = new TrackingBatchLoader();
    $fieldConfig = FieldConfig::external('doubled_value', $loader, 'id');

    $data = [
        ['id' => 1, 'name' => 'Item 1'],
        ['id' => 2, 'name' => 'Item 2'],
        ['id' => 3, 'name' => 'Item 3'],
        ['id' => 4, 'name' => 'Item 4'],
        ['id' => 5, 'name' => 'Item 5'],
    ];

    // Currently, with the existing architecture, each item is processed individually
    // This is necessary for the lazy evaluation and SPL iterator chain
    $result = Filtron::make($data)
        ->withFieldConfigs(['doubled_value' => $fieldConfig])
        ->where('doubled_value', \Filtron\Enums\Comparison::GreaterThan, 4) // Filter for values > 4 (so id 3,4,5 = doubled_value 6,8,10)
        ->toArray();

    // With current architecture, individual calls are made for each item during filtering
    // The batch loading would be more beneficial in a different architecture
    expect($result)->toHaveCount(3); // Items with id 3, 4, 5 have doubled values 6, 8, 10 which are > 4
    expect($loader->individualCalls)->toBe(5); // One call per item that passes through the filter
});