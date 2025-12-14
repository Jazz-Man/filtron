<?php

declare( strict_types=1 );

namespace Filtron\Tests\MockData\Simple;

use Filtron\Contracts\FieldDataLoaderInterface;

/**
 * Simple mock implementation of FieldDataLoaderInterface for unit testing.
 */
class SimpleFieldDataLoader implements FieldDataLoaderInterface {

    /**
         * @var array<string, mixed>
         */
    private array $dataMap;

    /**
     * @param array<string, mixed> $dataMap
     */
    public function __construct( array $dataMap = [] ) {
        $this->dataMap = $dataMap;
    }

    /**
     * {@inheritDoc}
     */
    public function load( mixed $value, mixed $context ): mixed {
        $key = (string) $value;

        return $this->dataMap[$key] ?? null;
    }

    /**
     * {@inheritDoc}
     */
    public function loadBatch( array $values, mixed $context ): array {
        $results = [];

        foreach ( $values as $index => $value ) {
            $key = (string) $value;
            $results[$index] = $this->dataMap[$key] ?? null;
        }

        return $results;
    }
}
