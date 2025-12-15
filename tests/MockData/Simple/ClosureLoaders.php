<?php

declare( strict_types=1 );

namespace Filtron\Tests\MockData\Simple;

use Exception;
use Filtron\Support\FieldDataLoaderContext;

/**
 * A collection of simple closure loaders for testing purposes.
 *
 * @internal helper class for creating closure-based loaders in tests
 */
final class ClosureLoaders {

    /**
         * Creates a simple closure loader that maps values using a predefined map.
         *
         * @param array<string, mixed> $dataMap
         *
         * @return callable(mixed $value, mixed $context): mixed
         */
    public static function createSimpleClosureLoader( array $dataMap = [] ): callable {
        return static function ( mixed $value, FieldDataLoaderContext $context ) use ( $dataMap ): mixed {
            $key = (string) $value;

            return $dataMap[$key] ?? null;
        };
    }

    /**
     * Creates a closure loader that adds a prefix to values.
     *
     * @return callable(mixed $value, mixed $context): mixed
     */
    public static function createPrefixedClosureLoader( string $prefix = 'prefixed_' ): callable {
        return static fn ( mixed $value, FieldDataLoaderContext $context ): mixed => $prefix.$value;
    }

    /**
     * Creates a closure loader that throws an exception for testing error handling.
     *
     * @return callable(mixed $value, mixed $context): mixed
     */
    public static function createExceptionClosureLoader( string $message = 'Test exception' ): callable {
        return static function ( mixed $value, FieldDataLoaderContext $context ) use ( $message ): mixed {
            throw new Exception( $message );
        };
    }
}
