<?php

declare( strict_types=1 );

namespace Filtron\Tests\MockData\Simple;

use Exception;
use Filtron\Contracts\FieldDataLoaderInterface;

/**
 * Mock loader that always throws an exception for testing error handling.
 */
class ExceptionFieldDataLoader implements FieldDataLoaderInterface {

    private string $exceptionMessage;

    public function __construct( string $exceptionMessage = 'Test exception' ) {
        $this->exceptionMessage = $exceptionMessage;
    }

    /**
     * {@inheritDoc}
     */
    public function load( mixed $value, mixed $context ): mixed {
        throw new Exception( $this->exceptionMessage );
    }

    /**
     * {@inheritDoc}
     */
    public function loadBatch( array $values, mixed $context ): array {
        throw new Exception( $this->exceptionMessage );
    }
}
