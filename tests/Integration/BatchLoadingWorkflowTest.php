<?php

use Filtron\Contracts\FieldDataLoaderInterface;
use Filtron\Enums\ErrorStrategy;
use Filtron\Enums\Type;
use Filtron\FieldConfig;
use Filtron\Support\ValueExtractor;

// Comprehensive test for batch loading functionality
it( description: 'demonstrates complete batch loading workflow', closure: function (): void {
    // Create a loader that tracks calls to demonstrate batch vs individual loading
    $loader = new class implements FieldDataLoaderInterface {

        public int $individualCalls = 0;
        public int $batchCalls = 0;
        public array $collectedIds = [];

        public function load( mixed $value, mixed $context ): mixed {
            ++$this->individualCalls;

            return $value * 10; // Transform: 1 -> 10, 2 -> 20, etc.
        }

        public function loadBatch( array $values, mixed $context ): array {
            ++$this->batchCalls;
            $this->collectedIds = array_values( $values ); // Store the collected values

            // Same transformation as individual
            return array_map( static fn ( $value ) => $value * 10, $values );
        }
    };

    // Create field config with the tracking loader
    $fieldConfig = FieldConfig::external(
        name: 'computed_value',
        loader: $loader,
        identifier: 'id',
        type: Type::Int,
        required: false
    );

    // Test data
    $data = [
        ['id' => 1, 'name' => 'Item 1'],
        ['id' => 2, 'name' => 'Item 2'],
        ['id' => 3, 'name' => 'Item 3'],
        ['id' => 4, 'name' => 'Item 4'],
        ['id' => 5, 'name' => 'Item 5'],
    ];

    // Use the new getBatch method to process multiple items at once
    $results = ValueExtractor::getBatch( items: $data, field: 'id', fieldConfig: $fieldConfig );

    // Verify batch processing worked
    expect( $results )
        ->toBeArray()
        ->toHaveCount( 5 )
        ->and( $results )
        ->sequence(
            static fn ( $exp ) => $exp->toBe( 10 ),   // id=1 -> 10
            static fn ( $exp ) => $exp->toBe( 20 ),   // id=2 -> 20
            static fn ( $exp ) => $exp->toBe( 30 ),   // id=3 -> 30
            static fn ( $exp ) => $exp->toBe( 40 ),   // id=4 -> 40
            static fn ( $exp ) => $exp->toBe( 50 )    // id=5 -> 50
        )
        ->and( $loader->batchCalls )
        ->toBe( 1 )
        ->and( $loader->individualCalls )
        ->toBe( 0 )
        ->and( $loader->collectedIds )
        ->toBeArray()
        ->toHaveCount( 5 )
    ;

    // Verify batch was used instead of individual calls
    // No individual calls when batch succeeds
} );

// Test error handling in batch context
it( description: 'handles errors properly in batch loading', closure: function (): void {
    $loader = new class implements FieldDataLoaderInterface {

        public function load( mixed $value, mixed $context ): mixed {
            if ( 'error' === $value ) {
                throw new Exception( 'Individual load failed' );
            }

            return $value.'_processed';
        }

        public function loadBatch( array $values, mixed $context ): array {
            $results = [];

            foreach ( $values as $key => $value ) {
                if ( 'error' === $value ) {
                    throw new Exception( 'Batch load failed' );
                }
                $results[$key] = $value.'_batch_processed';
            }

            return $results;
        }
    };

    $fieldConfig = FieldConfig::external(
        name: 'test_field',
        loader: $loader,
        identifier: 'id',
        defaultValue: 'default_value',
        errorStrategy: ErrorStrategy::UseDefault
    );

    $data = [
        ['id' => 1, 'name' => 'Item 1'],
        ['id' => 'error', 'name' => 'Error Item'],
        ['id' => 3, 'name' => 'Item 3'],
    ];

    // When batch fails, it should fall back to individual processing
    $results = ValueExtractor::getBatch( items: $data, field: 'id', fieldConfig: $fieldConfig );

    // After batch failure, it falls back to individual processing
    // Individual processing will handle the error according to error strategy
    expect( $results )->toBeArray()->toHaveCount( 3 );
    // Since the batch fails completely, it falls back to individual processing
    // and each item gets processed with its own error handling
} );
