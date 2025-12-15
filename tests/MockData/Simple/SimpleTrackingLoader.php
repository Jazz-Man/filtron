<?php

declare( strict_types=1 );

namespace Filtron\Tests\MockData\Simple;

use Filtron\Contracts\FieldDataLoaderInterface;
use Filtron\Support\FieldDataLoaderContext;

/**
 * Simple mock loader that tracks how many times it's been called and appends a suffix.
 */
class SimpleTrackingLoader implements FieldDataLoaderInterface {

    private int $callCount = 0;

    public function __construct( private readonly string $suffix = '_tracked' ) {}

    public function load( mixed $value, FieldDataLoaderContext $context ): mixed {
        ++$this->callCount;

        return $value.$this->suffix.'_'.$this->callCount;
    }

    public function loadBatch( array $values, FieldDataLoaderContext $context ): array {
        $results = [];

        foreach ( $values as $key => $value ) {
            ++$this->callCount;
            $results[$key] = $value.$this->suffix.'_batch_'.$this->callCount;
        }

        return $results;
    }

    public function getCallCount(): int {
        return $this->callCount;
    }

    public function resetCallCount(): void {
        $this->callCount = 0;
    }
}
