<?php

declare( strict_types=1 );

use Filtron\Filtron;

test( 'FilterGroupBuilder helper methods work correctly', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25, 'email' => 'john@example.com', 'score' => 85.5],
        ['name' => 'Jane', 'age' => 30, 'email' => 'jane@yahoo.com', 'score' => 92.0],
        ['name' => 'Bob', 'age' => 17, 'email' => 'bob@gmail.com', 'score' => 78],
    ] );

    // Test whereGreaterThan in a group
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereGreaterThan( 'age', 20 );
        $group->whereContains( 'email', 'example' );
    } )->toArray();

    expect( $result )->toHaveCount( 1 )
        ->and( $result[0]['name'] )->toBe( 'John' )
    ;

    // Test whereStartsWith in a group
    $result = $collection->orGroup( function ( $group ): void {
        $group->whereStartsWith( 'name', 'J' );
        $group->whereEndsWith( 'name', 'b' );
    } )->toArray();

    expect( $result )->toHaveCount( 3 ) // John, Jane and Bob should match
        ->and( $result[0]['name'] )->toBe( 'John' )
        ->and( $result[1]['name'] )->toBe( 'Jane' )
        ->and( $result[2]['name'] )->toBe( 'Bob' )
    ;

    // Test whereIsNumeric in a group
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereIsNumeric( 'score' );
        $group->whereGreaterThanOrEqual( 'score', 80 );
    } )->toArray();

    expect( $result )->toHaveCount( 2 ) // John and Jane have numeric scores >= 80
        ->and( $result[0]['name'] )->toBe( 'John' )
        ->and( $result[1]['name'] )->toBe( 'Jane' )
    ;
} );
