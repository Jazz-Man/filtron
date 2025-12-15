<?php

declare( strict_types=1 );

use Filtron\Filtron;
use Filtron\Tests\DataProviders\ProvidesTestDataTrait;

uses( ProvidesTestDataTrait::class );

test( description: 'test map method', closure: function (): void {
    $collection = $this->getSimpleNamesCollection();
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

test( description: 'test flatMap method', closure: function (): void {
    $collection = $this->getNestedItemsCollection();
    $result = $collection->flatMap( static fn ( $item ) => $item['items'] )->toArray();

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 4 )
        ->and( $result )
        ->toBe( [1, 2, 3, 4] )
    ;
} );

test( description: 'test skip method', closure: function (): void {
    $collection = $this->getNumericArrayCollection();
    $result = $collection->skip( 2 )->toArray();

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 3 )
        ->and( $result )
        ->toBe( [3, 4, 5] )
    ;
} );

test( description: 'test take method', closure: function (): void {
    $collection = $this->getNumericArrayCollection();
    $result = $collection->take( 3 )->toArray();

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 3 )
        ->and( $result )
        ->toBe( [1, 2, 3] )
    ;
} );

test( description: 'test offset method', closure: function (): void {
    $collection = $this->getNumericArrayCollection();
    $result = $collection->offset( 2 )->toArray();

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 3 )
        ->and( $result )
        ->toBe( [3, 4, 5] )
    ;
} );

test( description: 'test limit method', closure: function (): void {
    $collection = $this->getNumericArrayCollection();
    $result = $collection->limit( 3 )->toArray();

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 3 )
        ->and( $result )
        ->toBe( [1, 2, 3] )
    ;
} );

test( description: 'test toJson method', closure: function (): void {
    $collection = $this->getSimpleNamesCollection();
    $json = $collection->toJson();

    expect( $json )
        ->toBeString()
        ->and( json_decode( json: $json, associative: true ) )
        ->toBeArray()
        ->toHaveLength( 2 )
    ;
} );

test( description: 'test count method', closure: function (): void {
    $collection = $this->getNumericArrayCollection();

    expect( $collection->count() )->toBe( 5 );
} );

test( description: 'test isEmpty method', closure: function (): void {
    $collection = $this->getEmptyCollection();

    expect( $collection->isEmpty() )->toBeTrue();
} );

test( description: 'test isNotEmpty method', closure: function (): void {
    $collection = $this->getSingleItemCollection();

    expect( $collection->isNotEmpty() )->toBeTrue();
} );

test( description: 'test resolveIterator with different types', closure: function (): void {
    // Test with array
    $collection = $this->getSmallArrayCollection();
    expect( $collection->count() )->toBe( 3 );

    // Test with lazy closure
    $lazyCollection = Filtron::lazy( static fn () => [1, 2, 3] );
    expect( $lazyCollection->count() )->toBe( 3 );
} );

test( description: 'test toArray method', closure: function (): void {
    $collection = $this->getSimpleNamesCollection();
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
