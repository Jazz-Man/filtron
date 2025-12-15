<?php

namespace Filtron\Tests\FieldDataLoaderTests;

use Filtron\Contracts\FieldDataLoaderInterface;
use Filtron\Support\FieldDataLoaderContext;

class TrackingBatchLoaderTest implements FieldDataLoaderInterface {

    public int $individualCalls = 0;
    public int $batchCalls = 0;
    private array $callHistory = [];

    public function load( mixed $value, FieldDataLoaderContext $context ): mixed {
        ++$this->individualCalls;
        $this->callHistory[] = ['type' => 'individual', 'value' => $value, 'context' => $context];

        return $value * 2; // Simple transformation
    }

    public function loadBatch( array $values, FieldDataLoaderContext $context ): array {
        ++$this->batchCalls;
        $this->callHistory[] = ['type' => 'batch', 'values' => $values, 'context' => $context];

        // Simple transformation
        return array_map( static fn ( $value ) => $value * 2, $values );
    }

    public function getCallHistory(): array {
        return $this->callHistory;
    }
}
