<?php

namespace Filtron\Tests\MockData\Simple;

use Exception;
use Filtron\Contracts\FieldDataLoaderInterface;
use Filtron\Support\FieldDataLoaderContext;

class FailingBatchLoaderForTest implements FieldDataLoaderInterface {

    public function load( mixed $value, FieldDataLoaderContext $context ): mixed {
        return $value.'_individual';
    }

    public function loadBatch( array $values, FieldDataLoaderContext $context ): array {
        throw new Exception( 'Batch loading failed' );
    }
}
