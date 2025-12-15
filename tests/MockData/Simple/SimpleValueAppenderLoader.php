<?php

declare( strict_types=1 );

namespace Filtron\Tests\MockData\Simple;

use Filtron\Contracts\FieldDataLoaderInterface;
use Filtron\Support\FieldDataLoaderContext;

/**
 * Simple mock loader that appends a fixed string to the input value.
 */
readonly class SimpleValueAppenderLoader implements FieldDataLoaderInterface {

    public function __construct( private string $suffix = '_processed' ) {}

    public function load( mixed $value, FieldDataLoaderContext $context ): mixed {
        return $value.$this->suffix;
    }

    public function loadBatch( array $values, mixed $context ): array {

        return array_map( fn ( $value ) => $value.$this->suffix.'_batch', $values );
    }
}
