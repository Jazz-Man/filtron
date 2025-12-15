<?php

namespace Filtron\Tests\MockData\Simple;

use Filtron\Contracts\FieldDataLoaderInterface;
use Filtron\Support\FieldDataLoaderContext;

// Mock loader for testing
class MockLoader implements FieldDataLoaderInterface {

    public function load( mixed $value, FieldDataLoaderContext $context ): mixed {
        return $value.'_loaded';
    }

    public function loadBatch( array $values, FieldDataLoaderContext $context ): array {
        return array_map( static fn ( $value ) => $value.'_batch_loaded', $values );
    }
}
