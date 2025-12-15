<?php

use Filtron\Contracts\FieldDataLoaderInterface;
use Filtron\FieldConfig;
use Filtron\Support\FieldDataLoaderContext;
use Filtron\Support\ValueExtractor;
use Filtron\Tests\MockData\Simple\BatchLoaderForTest;
use Filtron\Tests\MockData\Simple\FailingBatchLoaderForTest;

it( description: 'detects batch loading capability', closure: function (): void {
    $loader = new BatchLoaderForTest();
    // Test that the loader has the loadBatch method
    expect( method_exists( object_or_class: $loader, method: 'loadBatch' ) )->toBeTrue();
} );

it( description: 'uses individual loading when batch loading not available', closure: function (): void {
    $loader = new class implements FieldDataLoaderInterface {

        public function load( mixed $value, FieldDataLoaderContext $context ): mixed {
            return $value.'_individual';
        }

        public function loadBatch( array $values, FieldDataLoaderContext $context ): array {
            // This implementation doesn't properly support batch, so it throws
            throw new BadMethodCallException( 'Batch not supported' );
        }
    };

    $config = FieldConfig::external( name: 'test_field', loader: $loader, identifier: 'id' );

    $item = ['id' => 123];
    $result = ValueExtractor::get( item: $item, path: 'id', fieldConfig: $config );

    expect( $result )->toBe( '123_individual' );
} );

it( description: 'processes multiple items with batch loading', closure: function (): void {
    $loader = new BatchLoaderForTest();
    $config = FieldConfig::external( name: 'test_field', loader: $loader, identifier: 'id' );

    $items = [
        ['id' => 1],
        ['id' => 2],
        ['id' => 'error'],
        ['id' => 4],
    ];

    $results = ValueExtractor::getBatch( items: $items, field: 'id', fieldConfig: $config );

    expect( $results )
        ->toBeArray()
        ->toHaveCount( 4 )
        ->toHaveKey( key: 0, value: '1_batch' )
        ->toHaveKey( key: 1, value: '2_batch' )
        ->toHaveKey( key: 2, value: null )
        ->toHaveKey( key: 3, value: '4_batch' )
    ;
} );

it( description: 'falls back to individual loading when batch fails', closure: function (): void {
    $loader = new FailingBatchLoaderForTest();
    $config = FieldConfig::external( name: 'test_field', loader: $loader, identifier: 'id' );

    $items = [
        ['id' => 1],
        ['id' => 2],
    ];

    // Should fall back to individual loading when batch fails
    $results = ValueExtractor::getBatch( items: $items, field: 'id', fieldConfig: $config );

    expect( $results )
        ->toBeArray()
        ->toHaveCount( 2 )
        ->toHaveKey( key: 0, value: '1_individual' )
        ->toHaveKey( key: 1, value: '2_individual' )
    ;
} );

it( description: 'processes items without loaders normally', closure: function (): void {
    $items = [
        ['name' => 'John', 'age' => 30],
        ['name' => 'Jane', 'age' => 25],
    ];

    $results = ValueExtractor::getBatch( items: $items, field: 'name');

    expect( $results )
        ->toBeArray()
        ->toHaveCount( 2 )
        ->toHaveKey( key: 0, value: 'John' )
        ->toHaveKey( key: 1, value: 'Jane' )
    ;
} );
