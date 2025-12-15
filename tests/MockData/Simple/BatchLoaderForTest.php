<?php

namespace Filtron\Tests\MockData\Simple;

use Filtron\Contracts\FieldDataLoaderInterface;
use Filtron\Support\FieldDataLoaderContext;

class BatchLoaderForTest implements FieldDataLoaderInterface {

    public function load( mixed $value, FieldDataLoaderContext $context ): mixed {
        return $value.'_individual';
    }

    public function loadBatch( array $values, FieldDataLoaderContext $context ): array {
        $results = [];

        foreach ( $values as $key => $value ) {
            if ( 'error' === $value ) {
                $results[$key] = null;
            } else {
                $results[$key] = $value.'_batch';
            }
        }

        return $results;
    }
}
