<?php

declare( strict_types=1 );

namespace Filtron\Tests\MockData\Simple;

use Filtron\Contracts\FieldDataLoaderInterface;
use Filtron\Support\FieldDataLoaderContext;

/**
 * Simple mock loader that multiplies numeric values.
 */
readonly class SimpleMultiplierLoader implements FieldDataLoaderInterface {

    public function __construct( private float $multiplier = 2.0 ) {}

    public function load( mixed $value, FieldDataLoaderContext $context ): mixed {
        return $value * $this->multiplier;
    }

    public function loadBatch( array $values, mixed $context ): array {

        return array_map( fn ( $value ) => $value * $this->multiplier, $values );
    }
}
