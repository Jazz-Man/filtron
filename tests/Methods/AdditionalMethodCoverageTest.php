<?php

declare( strict_types=1 );

use Filtron\Filtron;

test( 'test flatten method', function (): void {
    $collection = Filtron::make( [
        [1, 2],
        [3, 4],
        [5, 6],
    ] );

    $result = $collection->flatten()->toArray();

    expect( $result )->toBe( [1, 2, 3, 4, 5, 6] );
} );

test( 'test flatten with nested arrays', function (): void {
    $collection = Filtron::make( [
        [1, [2, 3]],
        [4, [5, 6]],
        [7, 8],
    ] );

    $result = $collection->flatten()->toArray();

    expect( $result )->toBe( [1, [2, 3], 4, [5, 6], 7, 8] );

    // Flatten deeper
    $result = $collection->flatten( 2 )->toArray();
    expect( $result )->toBe( [1, 2, 3, 4, 5, 6, 7, 8] );
} );

test( 'test flatten with depth', function (): void {
    $collection = Filtron::make( [
        [1, [2, [3, 4]]],
        [5, [6, [7, 8]]],
    ] );

    // Flatten to depth 1
    $result = $collection->flatten( 1 )->toArray();
    expect( $result )->toBe( [1, [2, [3, 4]], 5, [6, [7, 8]]] );

    // Flatten to depth 2
    $result = $collection->flatten( 2 )->toArray();
    expect( $result )->toBe( [1, 2, [3, 4], 5, 6, [7, 8]] );

    // Flatten to depth 3 (fully flattened)
    $result = $collection->flatten( 3 )->toArray();
    expect( $result )->toBe( [1, 2, 3, 4, 5, 6, 7, 8] );
} );

test( 'test select method', function (): void {
    $collection = Filtron::make( [
        ['id' => 1, 'name' => 'John', 'email' => 'john@example.com'],
        ['id' => 2, 'name' => 'Jane', 'email' => 'jane@example.com'],
        ['id' => 3, 'name' => 'Bob', 'email' => 'bob@example.com'],
    ] );

    $result = $collection->select( 'id', 'name' )->toArray();

    expect( $result )->toHaveCount( 3 )
        ->and( $result[0] )->toBe( ['id' => 1, 'name' => 'John'] )
        ->and( $result[1] )->toBe( ['id' => 2, 'name' => 'Jane'] )
        ->and( $result[2] )->toBe( ['id' => 3, 'name' => 'Bob'] )
    ;
} );

test( 'test select with nested fields', function (): void {
    $collection = Filtron::make( [
        ['user' => ['id' => 1, 'name' => 'John'], 'email' => 'john@example.com'],
        ['user' => ['id' => 2, 'name' => 'Jane'], 'email' => 'jane@example.com'],
    ] );

    $result = $collection->select( 'user.id', 'user.name' )->toArray();

    expect( $result )->toHaveCount( 2 )
        ->and( $result[0] )->toBe( ['user.id' => 1, 'user.name' => 'John'] )
        ->and( $result[1] )->toBe( ['user.id' => 2, 'user.name' => 'Jane'] )
    ;
} );

test( 'test flatten with no depth (should return same)', function (): void {
    $collection = Filtron::make( [
        [1, [2, 3]],
        [4, [5, 6]],
    ] );

    $result = $collection->flatten( 0 )->toArray();

    // Should return the same structure since depth is 0
    expect( $result )->toBe( [[1, [2, 3]], [4, [5, 6]]] );
} );

test( 'test whereNotIn method', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25],
        ['name' => 'Jane', 'age' => 30],
        ['name' => 'Bob', 'age' => 35],
        ['name' => 'Alice', 'age' => 40],
    ] );

    $result = $collection->whereNotIn( 'name', ['Jane', 'Bob'] )->toArray();

    expect( $result )->toHaveCount( 2 )
        ->and( $result[0]['name'] )->toBe( 'John' )
        ->and( $result[1]['name'] )->toBe( 'Alice' )
    ;
} );

test( 'test whereCallback method', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25],
        ['name' => 'Jane', 'age' => 30],
        ['name' => 'Bob', 'age' => 35],
        ['name' => 'Alice', 'age' => 40],
    ] );

    // Filter using custom callback: age is even number
    $result = $collection->whereCallback( static fn ( $item ) => $item['age'] % 2 === 0 )->toArray();

    expect( $result )->toHaveCount( 2 )
        ->and( $result[0]['name'] )->toBe( 'Jane' ) // age 30 is even
        ->and( $result[1]['name'] )->toBe( 'Alice' ) // age 40 is even
    ;
} );

test( 'test each method', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25],
        ['name' => 'Jane', 'age' => 30],
        ['name' => 'Bob', 'age' => 35],
    ] );

    $collected = [];
    $collection->each( function ( $item ) use ( &$collected ): void {
        $collected[] = $item['name'];
    } );

    expect( $collected )->toBe( ['John', 'Jane', 'Bob'] );
} );

test( 'test each method returns self', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25],
        ['name' => 'Jane', 'age' => 30],
    ] );

    $result = $collection->each( static fn ( $item ) => null );

    expect( $result )->toBeInstanceOf( Filtron::class );
} );

test( 'test lazy factory method', function (): void {
    $lazyCollection = Filtron::lazy( static fn () => yield from [1, 2, 3, 4, 5] );

    $result = $lazyCollection->toArray();

    expect( $result )->toBe( [1, 2, 3, 4, 5] );

    // Test that the lazy collection can be iterated multiple times
    $result2 = $lazyCollection->skip( 2 )->take( 2 )->toArray();

    expect( $result2 )->toBe( [3, 4] );
} );

test( 'test pluck method', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25, 'email' => 'john@example.com'],
        ['name' => 'Jane', 'age' => 30, 'email' => 'jane@example.com'],
        ['name' => 'Bob', 'age' => 35, 'email' => 'bob@example.com'],
    ] );

    $result = $collection->pluck( 'name' )->toArray();

    expect( $result )->toBe( ['John', 'Jane', 'Bob'] );
} );

test( 'test pluck with nested field', function (): void {
    $collection = Filtron::make( [
        ['user' => ['name' => 'John', 'age' => 25]],
        ['user' => ['name' => 'Jane', 'age' => 30]],
        ['user' => ['name' => 'Bob', 'age' => 35]],
    ] );

    $result = $collection->pluck( 'user.name' )->toArray();

    expect( $result )->toBe( ['John', 'Jane', 'Bob'] );
} );

test( 'test whereNull method', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25, 'nullable' => null],
        ['name' => 'Jane', 'age' => 30, 'nullable' => 'value'],
        ['name' => 'Bob', 'age' => 35, 'nullable' => null],
    ] );

    $result = $collection->whereNull( 'nullable' )->toArray();

    expect( $result )->toHaveCount( 2 )
        ->and( $result[0]['name'] )->toBe( 'John' )
        ->and( $result[1]['name'] )->toBe( 'Bob' )
    ;
} );

test( 'test whereNotNull method', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25, 'nullable' => null],
        ['name' => 'Jane', 'age' => 30, 'nullable' => 'value'],
        ['name' => 'Bob', 'age' => 35, 'nullable' => 'another'],
    ] );

    $result = $collection->whereNotNull( 'nullable' )->toArray();

    expect( $result )->toHaveCount( 2 )
        ->and( $result[0]['name'] )->toBe( 'Jane' )
        ->and( $result[1]['name'] )->toBe( 'Bob' )
    ;
} );

test( 'test whereIn method', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25],
        ['name' => 'Jane', 'age' => 30],
        ['name' => 'Bob', 'age' => 35],
        ['name' => 'Alice', 'age' => 40],
    ] );

    $result = $collection->whereIn( 'name', ['John', 'Bob'] )->toArray();

    expect( $result )->toHaveCount( 2 )
        ->and( $result[0]['name'] )->toBe( 'John' )
        ->and( $result[1]['name'] )->toBe( 'Bob' )
    ;
} );

test( 'test orderByDesc method', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25],
        ['name' => 'Jane', 'age' => 30],
        ['name' => 'Bob', 'age' => 35],
        ['name' => 'Alice', 'age' => 20],
    ] );

    $result = $collection->orderByDesc( 'age' )->toArray();

    expect( $result )->toHaveCount( 4 )
        ->and( $result[0]['name'] )->toBe( 'Bob' ) // 35
        ->and( $result[1]['name'] )->toBe( 'Jane' ) // 30
        ->and( $result[2]['name'] )->toBe( 'John' ) // 25
        ->and( $result[3]['name'] )->toBe( 'Alice' ) // 20
    ;
} );