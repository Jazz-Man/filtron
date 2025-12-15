<?php

use Filtron\Contracts\FieldDataLoaderInterface;
use Filtron\Enums\Type;
use Filtron\FieldConfig;
use Filtron\Support\FieldDataLoaderContext;
use Filtron\Support\ValueExtractor;

// Test for batch loading detection logic (Task 6.1)
it( description: 'detects batch loading capability in loaders', closure: function (): void {
    $batchLoader = new class implements FieldDataLoaderInterface {

        public function load( mixed $value, mixed $context ): mixed {
            return $value.'_loaded';
        }

        public function loadBatch( array $values, mixed $context ): array {
            return array_map( callback: static fn ( $v ) => $v.'_batch_loaded', array: $values );
        }
    };

    // Check if batch loader has the method
    expect( method_exists( object_or_class: $batchLoader, method: 'loadBatch' ) )
        ->toBeTrue()
        ->and( $batchLoader instanceof FieldDataLoaderInterface )
        ->toBeTrue()
    ;

    // The ValueExtractor should handle both cases appropriately
    $item = ['id' => 123];
    $config = FieldConfig::external( name: 'test', loader: $batchLoader, identifier: 'id' );

    $result = ValueExtractor::get( item: $item, path: 'id', default: null, separator: '.', fieldConfig: $config );
    expect( $result )->toBe( '123_loaded' ); // Uses individual load
} );

// Test for identifier collection within generator flow (Task 6.2)
it( description: 'collects identifiers for batch processing', closure: function (): void {
    $loader = new class implements FieldDataLoaderInterface {

        public int $batchCallCount = 0;
        public array $lastBatchValues = [];

        public function load( mixed $value, FieldDataLoaderContext $context ): mixed {
            return $value.'_individual';
        }

        public function loadBatch( array $values, FieldDataLoaderContext $context ): array {
            ++$this->batchCallCount;
            $this->lastBatchValues = $values;

            return array_map( callback: static fn ( $value ) => $value.'_batch', array: $values );
        }
    };

    $config = FieldConfig::external(
        name: 'batch_field',
        loader: $loader,
        identifier: 'id'
    );

    // Test the batch processing with multiple items
    $items = [
        ['id' => 1, 'name' => 'Item 1'],
        ['id' => 2, 'name' => 'Item 2'],
        ['id' => 3, 'name' => 'Item 3'],
    ];

    $results = ValueExtractor::getBatch(
        items: $items,
        field: 'id',
        fieldConfig: $config
    );

    expect( $results )
        ->toBeArray()
        ->toHaveCount( 3 )
        ->toHaveKey( key: 0, value: '1_batch' )
        ->toHaveKey( key: 1, value: '2_batch' )
        ->toHaveKey( key: 2, value: '3_batch' )
        ->and( $loader->batchCallCount )
        ->toBe( 1 )
        ->and( $loader->lastBatchValues )
        ->toBeArray()
        ->toHaveCount( 3 )
        ->toHaveKey( key: 0, value: 1 )
        ->toHaveKey( key: 1, value: 2 )
        ->toHaveKey( key: 2, value: 3 )
    ;
} );

// Test for batch loading results and failures handling (Task 6.3)
it( description: 'handles batch loading results and failures properly', closure: function (): void {
    $loader = new class implements FieldDataLoaderInterface {

        public function load( mixed $value, FieldDataLoaderContext $context ): mixed {
            return $value.'_fallback';
        }

        public function loadBatch( array $values, FieldDataLoaderContext $context ): array {
            $results = [];

            foreach ( $values as $key => $value ) {
                if ( 'error_item' === $value ) {
                    throw new Exception( 'Batch processing error' );
                }
                $results[$key] = $value.'_processed';
            }

            return $results;
        }
    };

    $config = FieldConfig::external(
        name: 'test_field',
        loader: $loader,
        identifier: 'id'
    );

    $items = [
        ['id' => 1, 'name' => 'Item 1'],
        ['id' => 'error_item', 'name' => 'Error Item'],
        ['id' => 3, 'name' => 'Item 3'],
    ];

    // When batch fails, it should fall back to individual processing
    $results = ValueExtractor::getBatch( items: $items, field: 'id', fieldConfig: $config );

    // Should have fallen back to individual processing due to batch error
    expect( $results )
        ->toBeArray()
        ->toHaveCount( 3 )
        ->toHaveKey( key: 0, value: '1_fallback' )  // Individual processing after batch failure
        ->toHaveKey( key: 1, value: 'error_item_fallback' )
        ->toHaveKey( key: 2, value: '3_fallback' )
    ;
} );

// Test batch loading performance improvement (Task 6.4)
it( description: 'demonstrates batch loading performance benefits', closure: function (): void {
    $loader = new class implements FieldDataLoaderInterface {

        public int $individualCalls = 0;
        public int $batchCalls = 0;

        public function load( mixed $value, FieldDataLoaderContext $context ): mixed {
            ++$this->individualCalls;
            usleep( 100 ); // Simulate some processing time

            return $value * 2;
        }

        public function loadBatch( array $values, FieldDataLoaderContext $context ): array {
            ++$this->batchCalls;
            usleep( 200 ); // Simulate batch processing (more efficient than individual calls)

            return array_map( callback: static fn ( $v ) => $v * 2, array: $values );
        }
    };

    $config = FieldConfig::external(
        name: 'doubled_value',
        loader: $loader,
        identifier: 'id',
        type: Type::Int
    );

    $items = [];

    for ( $i = 1; 5 >= $i; ++$i ) {
        $items[] = ['id' => $i, 'name' => "Item {$i}"];
    }

    // Process with batch loading
    $results = ValueExtractor::getBatch(
        items: $items,
        field: 'id',
        fieldConfig: $config
    );

    // Verify results
    expect( $results )
        ->toBeArray()
        ->toHaveCount( 5 )
    ;

    for ( $i = 0; 5 > $i; ++$i ) {
        expect( $results[$i] )->toBe( ( $i + 1 ) * 2 );
    }

    // Should have made 1 batch call instead of 5 individual calls
    expect( $loader->batchCalls )
        ->toBe( 1 )
        ->and( $loader->individualCalls )
        ->toBe( 0 )
    ;
    // No individual calls when batch succeeds
} );
