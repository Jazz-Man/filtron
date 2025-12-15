<?php

namespace Filtron\Tests\MockData\Simple;

use Exception;
use Filtron\Contracts\FieldDataLoaderInterface;
use Filtron\Support\FieldDataLoaderContext;

// Create a mock implementation to test the interface batch functionality
class SimpleFieldDataLoader implements FieldDataLoaderInterface {

    public function load( mixed $value, FieldDataLoaderContext $context ): mixed {
        if ( 'error' === $value ) {
            throw new Exception( 'Simulated loading error' );
        }

        return $value.'_processed';
    }

    public function loadBatch( array $values, FieldDataLoaderContext $context ): array {
        $results = [];

        foreach ( $values as $key => $value ) {
            if ( 'error' === $value ) {
                $results[$key] = null; // Simulate error handling in batch
            } else {
                $results[$key] = $value.'_batch_processed';
            }
        }

        return $results;
    }
}
