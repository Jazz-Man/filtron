<?php

namespace Filtron\Tests\MockData\Simple;

use Filtron\Contracts\FieldDataLoaderInterface;
use Filtron\Support\FieldDataLoaderContext;

// Create a mock implementation to test the interface
class MockFieldDataLoader implements FieldDataLoaderInterface {

    public function load( mixed $value, FieldDataLoaderContext $context ): mixed {
        return $value.'_loaded';
    }

    public function loadBatch( array $values, FieldDataLoaderContext $context ): array {
        return array_map( static fn ( $value ) => $value.'_batch_loaded', $values );
    }
}
