<?php

declare( strict_types=1 );

namespace Filtron\Tests\MockData\Simple;

use Exception;
use Filtron\Contracts\FieldDataLoaderInterface;

/**
 * Simple mock loader that throws an exception for testing error handling.
 */
class SimpleFailingLoader implements FieldDataLoaderInterface {

    public function __construct( private string $errorMessage = 'Simulated loader failure' ) {}

    public function load( mixed $value, mixed $context ): mixed {
        throw new Exception( $this->errorMessage );
    }

    public function loadBatch( array $values, mixed $context ): array {
        throw new Exception( $this->errorMessage );
    }
}
