<?php

declare( strict_types=1 );

use Filtron\Filtron;
use Filtron\Tests\DataProviders\ProvidesTestDataTrait;

uses( ProvidesTestDataTrait::class );

test( 'test flatten method', function (): void {
    $collection = $this->getNestedArraysCollection();

    $result = $collection->flatten()->toArray();

    expect( $result )->toBe( [1, 2, 3, 4, 5, 6] );
} );

test( 'test flatten with nested arrays', function (): void {
    $collection = $this->getDeepNestedArraysCollection(); // Using a simple nested structure for this test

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
    $collection = $this->getNamesAgesCollection()->take( 3 ); // Take only first 3 items

    $result = $collection->select( 'name', 'age' )->toArray();

    expect( $result )->toHaveCount( 3 )
        ->and( $result[0] )->toBe( ['name' => 'John', 'age' => 25] )
        ->and( $result[1] )->toBe( ['name' => 'Jane', 'age' => 30] )
        ->and( $result[2] )->toBe( ['name' => 'Bob', 'age' => 17] )
    ;
} );

test( 'test select with nested fields', function (): void {
    $collection = $this->getNestedCollection()->take( 2 );

    $result = $collection->select( 'user.name', 'user.age' )->toArray();

    expect( $result )->toHaveCount( 2 )
        ->and( $result[0] )->toBe( ['user.name' => 'John', 'user.age' => 25] )
        ->and( $result[1] )->toBe( ['user.name' => 'Jane', 'user.age' => 30] )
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
    $collection = $this->getNamesAgesCollection();

    $result = $collection->whereNotIn( 'name', ['Jane', 'Bob'] )->toArray();

    expect( $result )->toHaveCount( 2 )
        ->and( $result[0]['name'] )->toBe( 'John' )
        ->and( $result[1]['name'] )->toBe( 'Alice' )
    ;
} );

test( 'test whereCallback method', function (): void {
    $collection = $this->getNamesAgesCollection();

    // Filter using custom callback: age is even number
    $result = $collection->whereCallback( static fn ( $item ) => $item['age'] % 2 === 0 )->toArray();

    expect( $result )->toHaveCount( 1 )
        ->and( $result[0]['name'] )->toBe( 'Jane' ) // age 30 is even
    ;
} );

test( 'test each method', function (): void {
    $collection = $this->getNamesAgesCollection()->take( 3 ); // Take only first 3 items

    $collected = [];
    $collection->each( function ( $item ) use ( &$collected ): void {
        $collected[] = $item['name'];
    } );

    expect( $collected )->toBe( ['John', 'Jane', 'Bob'] );
} );

test( 'test each method returns self', function (): void {
    $collection = $this->getNamesAgesCollection()->take( 2 ); // Take only first 2 items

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
    $collection = $this->getNamesAgesCollection()->take( 3 ); // Take only first 3 items

    $result = $collection->pluck( 'name' )->toArray();

    expect( $result )->toBe( ['John', 'Jane', 'Bob'] );
} );

test( 'test pluck with nested field', function (): void {
    $collection = $this->getNestedCollection()->take( 3 );

    $result = $collection->pluck( 'user.name' )->toArray();

    expect( $result )->toBe( ['John', 'Jane', 'Bob'] );
} );

test( 'test whereNull method', function (): void {
    $collection = $this->getNullCollection();

    $result = $collection->whereNull( 'nullable' )->toArray();

    expect( $result )->toHaveCount( 2 )
        ->and( $result[0]['name'] )->toBe( 'John' )
        ->and( $result[1]['name'] )->toBe( 'Bob' )
    ;
} );

test( 'test whereNotNull method', function (): void {
    $collection = $this->getNullCollection();

    $result = $collection->whereNotNull( 'nullable' )->toArray();

    expect( $result )->toHaveCount( 2 )
        ->and( $result[0]['name'] )->toBe( 'Jane' )
        ->and( $result[1]['name'] )->toBe( 'Alice' )
    ;
} );

test( 'test whereIn method', function (): void {
    $collection = $this->getNamesAgesCollection();

    $result = $collection->whereIn( 'name', ['John', 'Bob'] )->toArray();

    expect( $result )->toHaveCount( 2 )
        ->and( $result[0]['name'] )->toBe( 'John' )
        ->and( $result[1]['name'] )->toBe( 'Bob' )
    ;
} );

test( 'test orderBy method with desc direction', function (): void {
    $collection = $this->getNamesAgesCollection();

    $result = $collection->orderBy( 'age', 'desc' )->toArray();

    expect( $result )->toHaveCount( 4 )
        ->and( $result[0]['name'] )->toBe( 'Alice' ) // 35
        ->and( $result[1]['name'] )->toBe( 'Jane' ) // 30
        ->and( $result[2]['name'] )->toBe( 'John' ) // 25
        ->and( $result[3]['name'] )->toBe( 'Bob' ) // 17
    ;
} );
