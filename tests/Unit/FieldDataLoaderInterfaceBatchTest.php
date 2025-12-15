<?php

use Filtron\Enums\Type;
use Filtron\FieldConfig;
use Filtron\Support\FieldDataLoaderContext;
use Filtron\Tests\MockData\Simple\SimpleFieldDataLoader;

beforeEach( closure: function (): void {
    $this->fieldConfig = new FieldConfig(
        name: 'test_field',
        field: 'test',
        type: Type::String,
        required: true
    );
} );

it( description: 'supports individual load method', closure: function (): void {
    $loader = new SimpleFieldDataLoader();
    $context = new FieldDataLoaderContext( item: ['test' => 'value'], fieldConfig: $this->fieldConfig );

    $result = $loader->load( value: 'test', context: $context );
    expect( value: $result )->toBe( expected: 'test_processed' );
} );

it( description: 'supports batch load method', closure: function (): void {
    $loader = new SimpleFieldDataLoader();
    $context = new FieldDataLoaderContext( item: [], fieldConfig: $this->fieldConfig );

    $results = $loader->loadBatch( values: [
        0 => 'value1',
        1 => 'value2',
        2 => 'error',
    ], context: $context );

    expect( value: $results )->toBeArray()
        ->toHaveKey( key: 0, value: 'value1_batch_processed' )
        ->toHaveKey( key: 1, value: 'value2_batch_processed' )
        ->toHaveKey( key: 2, value: null )
    ;
} );

it( description: 'maintains array key mapping in batch loading', closure: function (): void {
    $loader = new SimpleFieldDataLoader();
    $context = new FieldDataLoaderContext( item: [], fieldConfig: $this->fieldConfig );

    $input = [
        'first' => 'alpha',
        'second' => 'beta',
        'third' => 'gamma',
    ];

    $results = $loader->loadBatch( values: $input, context: $context );

    expect( value: $results )->toBeArray()
        ->toHaveKeys( keys: ['first', 'second', 'third'] )
        ->toHaveKey( key: 'first', value: 'alpha_batch_processed' )
        ->toHaveKey( key: 'second', value: 'beta_batch_processed' )
        ->toHaveKey( key: 'third', value: 'gamma_batch_processed' )
    ;
} );
