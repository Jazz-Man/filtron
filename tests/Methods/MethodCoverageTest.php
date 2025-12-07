<?php

declare( strict_types=1 );

use Filtron\Filtron;

test( 'test map method', function (): void {
    $collection = Filtron::make( [['name' => 'John'], ['name' => 'Jane']] );
    $result = $collection->map( static fn ( $item ) => strtoupper( $item['name'] ) )->toArray();

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 2 )
        ->and( $result[0] )
        ->toBe( 'JOHN' )
        ->and( $result[1] )
        ->toBe( 'JANE' )
    ;
} );

test( 'test flatMap method', function (): void {
    $collection = Filtron::make( [
        ['items' => [1, 2]],
        ['items' => [3, 4]],
    ] );
    $result = $collection->flatMap( static fn ( $item ) => $item['items'] )->toArray();

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 4 )
        ->and( $result )
        ->toBe( [1, 2, 3, 4] )
    ;
} );

test( 'test skip method', function (): void {
    $collection = Filtron::make( [1, 2, 3, 4, 5] );
    $result = $collection->skip( 2 )->toArray();

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 3 )
        ->and( $result )
        ->toBe( [3, 4, 5] )
    ;
} );

test( 'test take method', function (): void {
    $collection = Filtron::make( [1, 2, 3, 4, 5] );
    $result = $collection->take( 3 )->toArray();

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 3 )
        ->and( $result )
        ->toBe( [1, 2, 3] )
    ;
} );

test( 'test offset method', function (): void {
    $collection = Filtron::make( [1, 2, 3, 4, 5] );
    $result = $collection->offset( 2 )->toArray();

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 3 )
        ->and( $result )
        ->toBe( [3, 4, 5] )
    ;
} );

test( 'test limit method', function (): void {
    $collection = Filtron::make( [1, 2, 3, 4, 5] );
    $result = $collection->limit( 3 )->toArray();

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 3 )
        ->and( $result )
        ->toBe( [1, 2, 3] )
    ;
} );

test( 'test toJson method', function (): void {
    $collection = Filtron::make( [['name' => 'John'], ['name' => 'Jane']] );
    $json = $collection->toJson();

    expect( $json )
        ->toBeString()
        ->and( json_decode( $json, true ) )
        ->toBeArray()
        ->toHaveLength( 2 )
    ;
} );

test( 'test count method', function (): void {
    $collection = Filtron::make( [1, 2, 3] );

    expect( $collection->count() )->toBe( 3 );
} );

test( 'test isEmpty method', function (): void {
    $collection = Filtron::make( [] );

    expect( $collection->isEmpty() )->toBeTrue();
} );

test( 'test isNotEmpty method', function (): void {
    $collection = Filtron::make( [1] );

    expect( $collection->isNotEmpty() )->toBeTrue();
} );

test( 'test resolveIterator with different types', function (): void {
    // Test with array
    $collection = Filtron::make( [1, 2, 3] );
    expect( $collection->count() )->toBe( 3 );

    // Test with lazy closure
    $lazyCollection = Filtron::lazy( static fn () => [1, 2, 3] );
    expect( $lazyCollection->count() )->toBe( 3 );
} );

test( 'test toArray method', function (): void {
    $collection = Filtron::make( [['name' => 'John'], ['name' => 'Jane']] );
    $array = $collection->toArray();

    expect( $array )
        ->toBeArray()
        ->toHaveLength( 2 )
        ->and( $array[0]['name'] )
        ->toBe( 'John' )
        ->and( $array[1]['name'] )
        ->toBe( 'Jane' )
    ;
} );
