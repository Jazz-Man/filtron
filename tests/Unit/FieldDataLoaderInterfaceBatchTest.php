<?php

use Filtron\Tests\MockData\Simple\SimpleFieldDataLoader;

it( 'supports individual load method', function (): void {
    $loader = new SimpleFieldDataLoader();

    $result = $loader->load( 'test', ['field' => 'name'] );
    expect( $result )->toBe( 'test_processed' );
} );

it( 'supports batch load method', function (): void {
    $loader = new SimpleFieldDataLoader();

    $results = $loader->loadBatch( [
        0 => 'value1',
        1 => 'value2',
        2 => 'error',
    ], ['field' => 'name'] );

    expect( $results )->toBeArray()
        ->toHaveKey( 0, 'value1_batch_processed' )
        ->toHaveKey( 1, 'value2_batch_processed' )
        ->toHaveKey( 2, null )
    ;
} );

it( 'maintains array key mapping in batch loading', function (): void {
    $loader = new SimpleFieldDataLoader();

    $input = [
        'first' => 'alpha',
        'second' => 'beta',
        'third' => 'gamma',
    ];

    $results = $loader->loadBatch( $input, ['field' => 'name'] );

    expect( $results )->toBeArray()
        ->toHaveKeys( ['first', 'second', 'third'] )
        ->toHaveKey( 'first', 'alpha_batch_processed' )
        ->toHaveKey( 'second', 'beta_batch_processed' )
        ->toHaveKey( 'third', 'gamma_batch_processed' )
    ;
} );
