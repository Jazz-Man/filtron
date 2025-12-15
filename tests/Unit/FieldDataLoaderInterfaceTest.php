<?php

use Filtron\Contracts\FieldDataLoaderInterface;
use Filtron\Tests\MockData\Simple\MockFieldDataLoader;

it( description: 'defines load method with correct signature', closure: function (): void {
    $loader = new MockFieldDataLoader();

    expect( value: $loader )
        ->toBeInstanceOf( class: FieldDataLoaderInterface::class )
        ->and( value: method_exists( object_or_class: $loader, method: 'load' ) )
        ->toBeTrue()
        ->and( value: method_exists( object_or_class: $loader, method: 'loadBatch' ) )
        ->toBeTrue()
    ;

    // Test load method signature
    $result = $loader->load( value: 'test_value', context: ['field' => 'test'] );
    expect( value: $result )->toBe( expected: 'test_value_loaded' );

    // Test loadBatch method signature
    $batchResult = $loader->loadBatch( values: ['key1' => 'value1', 'key2' => 'value2'], context: ['field' => 'test'] );
    expect( value: $batchResult )
        ->toBeArray()
        ->and( value: $batchResult['key1'] )
        ->toBe( expected: 'value1_batch_loaded' )
        ->and( value: $batchResult['key2'] )
        ->toBe( expected: 'value2_batch_loaded' )
    ;
} );
