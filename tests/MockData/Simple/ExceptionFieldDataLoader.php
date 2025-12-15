<?php

declare( strict_types=1 );

namespace Filtron\Tests\MockData\Simple;

use Exception;
use Filtron\Contracts\FieldDataLoaderInterface;
use Filtron\Support\FieldDataLoaderContext;

/**
 * Mock loader that always throws an exception for testing error handling.
 */
readonly class ExceptionFieldDataLoader implements FieldDataLoaderInterface {

    public function __construct( private string $exceptionMessage = 'Test exception' ) {}

    /**
     * {@inheritDoc}
     */
    public function load( mixed $value, FieldDataLoaderContext $context ): mixed {
        throw new Exception( $this->exceptionMessage );
    }

    /**
     * {@inheritDoc}
     */
    public function loadBatch( array $values, FieldDataLoaderContext $context ): array {
        throw new Exception( $this->exceptionMessage );
    }
}
