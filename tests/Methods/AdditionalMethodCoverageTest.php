<?php

declare( strict_types=1 );

use Filtron\Filtron;

test( 'test pluck method', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 30],
        ['name' => 'Jane', 'age' => 25],
    ] );
    $result = $collection->pluck( 'name' )->toArray();

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 2 )
        ->and( $result )
        ->toBe( ['John', 'Jane'] )
    ;
} );

test( 'test pluck with nested field', function (): void {
    $collection = Filtron::make( [
        ['user' => ['name' => 'John']],
        ['user' => ['name' => 'Jane']],
    ] );
    $result = $collection->pluck( 'user.name' )->toArray();

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 2 )
        ->and( $result )
        ->toBe( ['John', 'Jane'] )
    ;
} );

test( 'test flatten method', function (): void {
    $collection = Filtron::make( [
        [1, 2],
        [3, 4],
    ] );
    $result = $collection->flatten()->toArray();

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 4 )
        ->and( $result )
        ->toBe( [1, 2, 3, 4] )
    ;
    // Simple flatten case
} );

test( 'test flatten with nested arrays', function (): void {
    $collection = Filtron::make( [
        [1, [2, 3]],
        [4, [5, 6]],
    ] );
    $result = $collection->flatten()->toArray();

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 4 )
        ->and( $result[0] )
        ->toBe( 1 )
        ->and( $result[1] )
        ->toBe( [2, 3] )
        ->and( $result[2] )
        ->toBe( 4 )
        ->and( $result[3] )
        ->toBe( [5, 6] )
    ;
} );

test( 'test flatten with depth', function (): void {
    $collection = Filtron::make( [
        [1, [2, [3, 4]]],
        [5, [6, [7, 8]]],
    ] );
    $result = $collection->flatten( 2 )->toArray();

    expect( $result )->toBeArray();
} );

test( 'test select method', function (): void {
    $collection = Filtron::make( [
        ['id' => 1, 'name' => 'John', 'email' => 'john@example.com'],
        ['id' => 2, 'name' => 'Jane', 'email' => 'jane@example.com'],
    ] );
    $result = $collection->select( 'id', 'name' )->toArray();

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 2 )
        ->and( $result[0] )
        ->toBe( ['id' => 1, 'name' => 'John'] )
        ->and( $result[1] )
        ->toBe( ['id' => 2, 'name' => 'Jane'] )
    ;
} );

test( 'test select with nested fields', function (): void {
    $collection = Filtron::make( [
        ['user' => ['id' => 1, 'name' => 'John']],
        ['user' => ['id' => 2, 'name' => 'Jane']],
    ] );
    $result = $collection->select( 'user.id', 'user.name' )->toArray();

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 2 )
        ->and( $result[0] )
        ->toBe( ['user.id' => 1, 'user.name' => 'John'] )
        ->and( $result[1] )
        ->toBe( ['user.id' => 2, 'user.name' => 'Jane'] )
    ;
} );

test( 'test flatten with no depth (should return same)', function (): void {
    $collection = Filtron::make( [1, 2, 3] );
    $result = $collection->flatten( 0 )->toArray();

    expect( $result )->toBe( [1, 2, 3] );
} );
