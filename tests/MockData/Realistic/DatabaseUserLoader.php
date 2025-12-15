<?php

namespace Filtron\Tests\MockData\Realistic;

use Filtron\Contracts\FieldDataLoaderInterface;
use Filtron\Support\FieldDataLoaderContext;

// Example: Database Loader (Interface Implementation)
class DatabaseUserLoader implements FieldDataLoaderInterface {

    public function load( mixed $value, FieldDataLoaderContext $context ): mixed {
        // Simulate database query
        return match ( $value ) {
            1 => 'John Doe',
            2 => 'Jane Smith',
            default => null,
        };
    }

    public function loadBatch( array $values, FieldDataLoaderContext $context ): array {
        return array_map( static fn ( $value ) => match ( $value ) {
            1 => 'John Doe',
            2 => 'Jane Smith',
            default => null,
        }, $values );
    }
}
