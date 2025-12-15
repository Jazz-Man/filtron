<?php

declare( strict_types=1 );

namespace Filtron\Tests\MockData\Realistic;

use Filtron\Contracts\FieldDataLoaderInterface;
use Filtron\Support\FieldDataLoaderContext;

/**
 * Realistic mock loader that simulates database access.
 */
class DatabaseLoader implements FieldDataLoaderInterface {

    private array $database;

    public function __construct( array $initialData = [] ) {
        $this->database = $initialData ?: [
            1 => ['name' => 'John Doe', 'email' => 'john@example.com', 'role' => 'admin'],
            2 => ['name' => 'Jane Smith', 'email' => 'jane@example.com', 'role' => 'user'],
            3 => ['name' => 'Bob Johnson', 'email' => 'bob@example.com', 'role' => 'user'],
        ];
    }

    public function load( mixed $value, FieldDataLoaderContext $context ): mixed {
        // Simulate database query time
        usleep( 1000 ); // 1ms delay

        return $this->database[$value] ?? null;
    }

    public function loadBatch( array $values, FieldDataLoaderContext $context ): array {
        $results = [];

        // Simulate more efficient batch database query
        usleep( 2000 ); // 2ms for batch (vs 1ms * count for individual)

        foreach ( $values as $key => $value ) {
            $results[$key] = $this->database[$value] ?? null;
        }

        return $results;
    }
}
