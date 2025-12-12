<?php

declare(strict_types=1);

namespace Filtron\Tests\MockData\Simple;

/**
 * A collection of simple closure loaders for testing purposes.
 *
 * @internal Helper class for creating closure-based loaders in tests.
 */
class ClosureLoaders
{
    /**
     * Creates a simple closure loader that maps values using a predefined map.
     *
     * @param array<string, mixed> $dataMap
     * @return callable(mixed $value, mixed $context): mixed
     */
    public static function createSimpleClosureLoader(array $dataMap = []): callable
    {
        return function (mixed $value, mixed $context) use ($dataMap): mixed {
            $key = (string) $value;
            
            return $dataMap[$key] ?? null;
        };
    }

    /**
     * Creates a closure loader that adds a prefix to values.
     *
     * @param string $prefix
     * @return callable(mixed $value, mixed $context): mixed
     */
    public static function createPrefixedClosureLoader(string $prefix = 'prefixed_'): callable
    {
        return function (mixed $value, mixed $context) use ($prefix): mixed {
            return $prefix . $value;
        };
    }

    /**
     * Creates a closure loader that throws an exception for testing error handling.
     *
     * @param string $message
     * @return callable(mixed $value, mixed $context): mixed
     */
    public static function createExceptionClosureLoader(string $message = 'Test exception'): callable
    {
        return function (mixed $value, mixed $context) use ($message): mixed {
            throw new \Exception($message);
        };
    }
}