<?php

declare( strict_types=1 );

use Filtron\Enums\Comparison;
use Filtron\Enums\GroupRelation;
use Filtron\Filtron;
use Filtron\Support\FilterGroupBuilder;

test( 'FilterGroupBuilder helper methods work correctly', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25, 'email' => 'john@example.com', 'score' => 85.5],
        ['name' => 'Jane', 'age' => 30, 'email' => 'jane@yahoo.com', 'score' => 92.0],
        ['name' => 'Bob', 'age' => 17, 'email' => 'bob@gmail.com', 'score' => 78],
        ['name' => 'Alice', 'age' => 22, 'email' => 'alice@hotmail.com', 'score' => null],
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
        $group->whereEndsWith( 'name', 'e' );
    } )->toArray();

    expect( $result )->toHaveCount( 3 ) // John (starts with J), Jane (ends with e), Alice (ends with e)
        ->and( $result[0]['name'] )->toBe( 'John' )
        ->and( $result[1]['name'] )->toBe( 'Jane' )
        ->and( $result[2]['name'] )->toBe( 'Alice' )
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

test( 'FilterGroupBuilder whereNotBetween works correctly', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25, 'score' => 85.5],
        ['name' => 'Jane', 'age' => 30, 'score' => 92.0],
        ['name' => 'Bob', 'age' => 17, 'score' => 78],
        ['name' => 'Alice', 'age' => 35, 'score' => 95.0],
    ] );

    // Find records where age is NOT between 20 and 30
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereNotBetween( 'age', 20, 30 );
    } )->toArray();

    expect( $result )->toHaveCount( 2 )
        ->and( $result[0]['name'] )->toBe( 'Bob' )
        ->and( $result[1]['name'] )->toBe( 'Alice' )
    ;
} );

test( 'FilterGroupBuilder whereRegexp works correctly', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'email' => 'john@example.com'],
        ['name' => 'Jane', 'email' => 'jane@yahoo.com'],
        ['name' => 'Bob', 'email' => 'bob@gmail.com'],
        ['name' => 'Charlie', 'email' => 'charlie@outlook.com'],
    ] );

    // Find records where email matches the pattern for gmail
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereRegexp( 'email', '/gmail\.com$/' );
    } )->toArray();

    expect( $result )->toHaveCount( 1 )
        ->and( $result[0]['name'] )->toBe( 'Bob' )
    ;
} );

test( 'FilterGroupBuilder whereNotRegexp works correctly', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'email' => 'john@example.com'],
        ['name' => 'Jane', 'email' => 'jane@yahoo.com'],
        ['name' => 'Bob', 'email' => 'bob@gmail.com'],
        ['name' => 'Charlie', 'email' => 'charlie@example.com'],
    ] );

    // Find records where email does NOT match the pattern for yahoo
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereNotRegexp( 'email', '/yahoo\.com$/' );
    } )->toArray();

    expect( $result )->toHaveCount( 3 )
        ->and( $result[0]['name'] )->toBe( 'John' )
        ->and( $result[1]['name'] )->toBe( 'Bob' )
        ->and( $result[2]['name'] )->toBe( 'Charlie' )
    ;
} );

test( 'FilterGroupBuilder whereContains works correctly', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'city' => 'New York'],
        ['name' => 'Jane', 'city' => 'Los Angeles'],
        ['name' => 'Bob', 'city' => 'Yorkshire'],
        ['name' => 'Alice', 'city' => 'California'],
    ] );

    // Find records where city contains 'York'
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereContains( 'city', 'York' );
    } )->toArray();

    expect( $result )->toHaveCount( 2 )
        ->and( $result[0]['name'] )->toBe( 'John' )
        ->and( $result[1]['name'] )->toBe( 'Bob' )
    ;
} );

test( 'FilterGroupBuilder whereNotContains works correctly', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'city' => 'New York'],
        ['name' => 'Jane', 'city' => 'Los Angeles'],
        ['name' => 'Bob', 'city' => 'Yorkshire'],
        ['name' => 'Alice', 'city' => 'California'],
    ] );

    // Find records where city does NOT contain 'York'
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereNotContains( 'city', 'York' );
    } )->toArray();

    expect( $result )->toHaveCount( 2 )
        ->and( $result[0]['name'] )->toBe( 'Jane' )
        ->and( $result[1]['name'] )->toBe( 'Alice' )
    ;
} );

test( 'FilterGroupBuilder whereStartsWith works correctly', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'email' => 'john@example.com'],
        ['name' => 'Jane', 'email' => 'jane@yahoo.com'],
        ['name' => 'Bob', 'email' => 'bob@gmail.com'],
        ['name' => 'Alice', 'email' => 'alice@example.com'],
    ] );

    // Find records where email starts with 'j'
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereStartsWith( 'email', 'j' );
    } )->toArray();

    expect( $result )->toHaveCount( 2 )
        ->and( $result[0]['name'] )->toBe( 'John' )
        ->and( $result[1]['name'] )->toBe( 'Jane' )
    ;
} );

test( 'FilterGroupBuilder whereEndsWith works correctly', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'email' => 'john@example.com'],
        ['name' => 'Jane', 'email' => 'jane@example.org'],  // Ends with .org
        ['name' => 'Bob', 'email' => 'bob@gmail.com'],
        ['name' => 'Alice', 'email' => 'alice@yahoo.co.uk'],  // Ends with .uk
    ] );

    // Find records where email ends with '.com'
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereEndsWith( 'email', '.com' );
    } )->toArray();

    expect( $result )->toHaveCount( 2 )
        ->and( $result[0]['name'] )->toBe( 'John' )
        ->and( $result[1]['name'] )->toBe( 'Bob' )
    ;
} );

test( 'FilterGroupBuilder whereIsInt works correctly', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25, 'score' => 85.5],
        ['name' => 'Jane', 'age' => 30, 'score' => 92.0],
        ['name' => 'Bob', 'age' => 17, 'score' => 78],
        ['name' => 'Alice', 'age' => '22', 'score' => null],
    ] );

    // Find records where age is an integer (or can be converted to integer)
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereIsInt( 'age' );
    } )->toArray();

    expect( $result )->toHaveCount( 4 )
        ->and( $result[0]['name'] )->toBe( 'John' )
        ->and( $result[1]['name'] )->toBe( 'Jane' )
        ->and( $result[2]['name'] )->toBe( 'Bob' )
        ->and( $result[3]['name'] )->toBe( 'Alice' )
    ;
} );

test( 'FilterGroupBuilder whereIsFloat works correctly', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25, 'score' => 85.5],
        ['name' => 'Jane', 'age' => 30, 'score' => 92.0],
        ['name' => 'Bob', 'age' => 17, 'score' => 78],
        ['name' => 'Alice', 'age' => '22', 'score' => 'text'],
    ] );

    // Find records where score is a float (or can be converted to float)
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereIsFloat( 'score' );
    } )->toArray();

    expect( $result )->toHaveCount( 3 )
        ->and( $result[0]['name'] )->toBe( 'John' )
        ->and( $result[1]['name'] )->toBe( 'Jane' )
        ->and( $result[2]['name'] )->toBe( 'Bob' )
    ;
} );

test( 'FilterGroupBuilder whereIsNumeric works correctly', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25, 'score' => 85.5],
        ['name' => 'Jane', 'age' => 30, 'score' => 92.0],
        ['name' => 'Bob', 'age' => 17, 'score' => 78],
        ['name' => 'Alice', 'age' => '22', 'score' => 'text'],
    ] );

    // Find records where age is numeric
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereIsNumeric( 'age' );
    } )->toArray();

    expect( $result )->toHaveCount( 4 ); // All ages are numeric (even '22')
} );

test( 'FilterGroupBuilder whereIsNotInt works correctly', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25, 'score' => 85.5],
        ['name' => 'Jane', 'age' => 30, 'score' => 92.0],
        ['name' => 'Bob', 'age' => 17, 'score' => 78],
        ['name' => 'Alice', 'age' => '22', 'score' => null],
        ['name' => 'David', 'age' => 22.5, 'score' => 80],
    ] );

    // Find records where age is NOT an integer
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereIsNotInt( 'age' );
    } )->toArray();

    expect( $result )->toHaveCount( 1 )
        ->and( $result[0]['name'] )->toBe( 'David' )
    ;
} );

test( 'FilterGroupBuilder whereIsNotFloat works correctly', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'score' => 85.5],
        ['name' => 'Jane', 'score' => 92.0],
        ['name' => 'Bob', 'score' => 78],
        ['name' => 'Alice', 'score' => 'text'],
        ['name' => 'David', 'score' => 22.5],
    ] );

    // Find records where score is NOT a float
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereIsNotFloat( 'score' );
    } )->toArray();

    expect( $result )->toHaveCount( 1 )
        ->and( $result[0]['name'] )->toBe( 'Alice' )
    ;
} );

test( 'FilterGroupBuilder whereIsNotNumeric works correctly', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25, 'score' => 85.5],
        ['name' => 'Jane', 'age' => 30, 'score' => 92.0],
        ['name' => 'Bob', 'age' => 17, 'score' => 78],
        ['name' => 'Alice', 'age' => '22', 'score' => 'text'],
        ['name' => 'David', 'age' => null, 'score' => []],
    ] );

    // Find records where age is NOT numeric
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereIsNotNumeric( 'age' );
    } )->toArray();

    expect( $result )->toHaveCount( 1 )
        ->and( $result[0]['name'] )->toBe( 'David' )
    ;
} );

test( 'FilterGroupBuilder whereGreaterThanOrEqual works correctly', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25],
        ['name' => 'Jane', 'age' => 30],
        ['name' => 'Bob', 'age' => 17],
        ['name' => 'Alice', 'age' => 30],
    ] );

    // Find records where age is greater than or equal to 30
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereGreaterThanOrEqual( 'age', 30 );
    } )->toArray();

    expect( $result )->toHaveCount( 2 )
        ->and( $result[0]['name'] )->toBe( 'Jane' )
        ->and( $result[1]['name'] )->toBe( 'Alice' )
    ;
} );

test( 'FilterGroupBuilder whereLesserThan works correctly', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25],
        ['name' => 'Jane', 'age' => 30],
        ['name' => 'Bob', 'age' => 17],
        ['name' => 'Alice', 'age' => 30],
    ] );

    // Find records where age is less than 20
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereLesserThan( 'age', 20 );
    } )->toArray();

    expect( $result )->toHaveCount( 1 )
        ->and( $result[0]['name'] )->toBe( 'Bob' )
    ;
} );

test( 'FilterGroupBuilder whereLesserThanOrEqual works correctly', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25],
        ['name' => 'Jane', 'age' => 30],
        ['name' => 'Bob', 'age' => 17],
        ['name' => 'Alice', 'age' => 17],
    ] );

    // Find records where age is less than or equal to 17
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereLesserThanOrEqual( 'age', 17 );
    } )->toArray();

    expect( $result )->toHaveCount( 2 )
        ->and( $result[0]['name'] )->toBe( 'Bob' )
        ->and( $result[1]['name'] )->toBe( 'Alice' )
    ;
} );

test( 'FilterGroupBuilder whereNotEquals works correctly', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25],
        ['name' => 'Jane', 'age' => 30],
        ['name' => 'Bob', 'age' => 17],
        ['name' => 'Alice', 'age' => 30],
    ] );

    // Find records where age is NOT equal to 30
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereNotEquals( 'age', 30 );
    } )->toArray();

    expect( $result )->toHaveCount( 2 )
        ->and( $result[0]['name'] )->toBe( 'John' )
        ->and( $result[1]['name'] )->toBe( 'Bob' )
    ;
} );

test( 'FilterGroupBuilder callback receives FilterGroupBuilder instance', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25, 'score' => 85.5],
        ['name' => 'Jane', 'age' => 30, 'score' => 92.0],
        ['name' => 'Bob', 'age' => 17, 'score' => 78],
    ] );

    // Test that the callback receives a FilterGroupBuilder instance
    $collection->andGroup( function ( $group ) use ( &$receivedType ): void {
        $receivedType = $group;
    } );

    expect( $receivedType )->toBeInstanceOf( FilterGroupBuilder::class );
} );

test( 'All new methods work within group contexts', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25, 'email' => 'john@example.com', 'score' => 85.5],
        ['name' => 'Jane', 'age' => 30, 'email' => 'jane@yahoo.com', 'score' => 92.0],
        ['name' => 'Bob', 'age' => 17, 'email' => 'bob@gmail.com', 'score' => 78],
        ['name' => 'Alice', 'age' => 35, 'email' => 'alice@hotmail.com', 'score' => 95.0],
    ] );

    // Test multiple new methods within a single group
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereGreaterThan( 'age', 20 );
        $group->whereContains( 'email', 'example' );
        $group->whereGreaterThanOrEqual( 'score', 80 );
    } )->toArray();

    expect( $result )->toHaveCount( 1 )
        ->and( $result[0]['name'] )->toBe( 'John' )
    ;

    // Test with OR group using multiple new methods
    $result = $collection->orGroup( function ( $group ): void {
        $group->whereLesserThan( 'age', 20 );
        $group->whereEndsWith( 'email', 'yahoo.com' );
        $group->whereIsFloat( 'score' );
    } )->toArray();

    expect( $result )->toHaveCount( 4 ); // Bob (age < 20), Jane (ends with yahoo.com OR float score), John (float score), Alice (float score)
} );

test( 'Complex operations with multiple groups and new methods', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25, 'email' => 'john@example.com', 'score' => 85.5, 'active' => true],
        ['name' => 'Jane', 'age' => 30, 'email' => 'jane@yahoo.com', 'score' => 92.0, 'active' => false],
        ['name' => 'Bob', 'age' => 17, 'email' => 'bob@gmail.com', 'score' => 78, 'active' => true],
        ['name' => 'Alice', 'age' => 35, 'email' => 'alice@hotmail.com', 'score' => 95.0, 'active' => false],
    ] );

    // Complex query: (age > 20 AND email contains 'example') OR (age < 20 AND is active)
    // Using separate queries to represent the two conditions
    $result1 = $collection->andGroup( function ( $group ): void {
        $group->whereGreaterThan( 'age', 20 );
        $group->whereContains( 'email', 'example' );
    } )->toArray();

    $result2 = $collection->andGroup( function ( $group ): void {
        $group->whereLesserThan( 'age', 20 );
        $group->where( 'active', Comparison::Equals, true );
    } )->toArray();

    // Combine results manually
    $combined = array_merge( $result1, $result2 );

    expect( $combined )->toHaveCount( 2 ) // John (age > 20 AND email contains example) and Bob (age < 20 AND active)
        ->and( $combined[0]['name'] )->toBe( 'John' )
        ->and( $combined[1]['name'] )->toBe( 'Bob' )
    ;
} );

test( 'FilterGroupBuilder legacy helper methods work correctly', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25, 'email' => 'john@example.com', 'score' => 85.5, 'nullable' => null],
        ['name' => 'Jane', 'age' => 30, 'email' => 'jane@yahoo.com', 'score' => 92.0, 'nullable' => 'value'],
        ['name' => 'Bob', 'age' => 17, 'email' => 'bob@gmail.com', 'score' => 78, 'nullable' => null],
        ['name' => 'Alice', 'age' => 35, 'email' => 'alice@hotmail.com', 'score' => 95.0, 'nullable' => 'test'],
    ] );

    // Test whereNull
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereNull( 'nullable' );
    } )->toArray();
    expect( $result )->toHaveCount( 2 )
        ->and( $result[0]['name'] )->toBe( 'John' )
        ->and( $result[1]['name'] )->toBe( 'Bob' )
    ;

    // Test whereNotNull
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereNotNull( 'nullable' );
    } )->toArray();
    expect( $result )->toHaveCount( 2 )
        ->and( $result[0]['name'] )->toBe( 'Jane' )
        ->and( $result[1]['name'] )->toBe( 'Alice' )
    ;

    // Test whereIn
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereIn( 'name', ['John', 'Bob'] );
    } )->toArray();
    expect( $result )->toHaveCount( 2 )
        ->and( $result[0]['name'] )->toBe( 'John' )
        ->and( $result[1]['name'] )->toBe( 'Bob' )
    ;

    // Test whereBetween
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereBetween( 'age', 20, 30 );
    } )->toArray();
    expect( $result )->toHaveCount( 2 )
        ->and( $result[0]['name'] )->toBe( 'John' )
        ->and( $result[1]['name'] )->toBe( 'Jane' )
    ;

    // Test whereInt (alias)
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereInt( 'age' );
    } )->toArray();
    expect( $result )->toHaveCount( 4 ); // All ages are integers

    // Test whereFloat (alias)
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereFloat( 'score' );
    } )->toArray();
    expect( $result )->toHaveCount( 4 ); // All scores are floats

    // Test whereNumeric (alias)
    $result = $collection->andGroup( function ( $group ): void {
        $group->whereNumeric( 'age' );
    } )->toArray();
    expect( $result )->toHaveCount( 4 ); // All ages are numeric
} );

test( 'FilterGroupBuilder methods with aliases work correctly', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25, 'score' => 85.5],
        ['name' => 'Jane', 'age' => 30, 'score' => 92.0],
        ['name' => 'Bob', 'age' => 17, 'score' => 78],
        ['name' => 'Alice', 'age' => '22', 'score' => null],
    ] );

    // Test whereIsInt vs whereInt (should be equivalent)
    $result1 = $collection->andGroup( function ( $group ): void {
        $group->whereIsInt( 'age' );
    } )->toArray();

    $result2 = $collection->andGroup( function ( $group ): void {
        $group->whereInt( 'age' );
    } )->toArray();

    expect( $result1 )->toHaveCount( 4 )
        ->and( $result2 )->toHaveCount( 4 )
        ->and( $result1 )->toBe( $result2 ) // Results should be identical
    ;

    // Test whereIsFloat vs whereFloat (should be equivalent)
    $result1 = $collection->andGroup( function ( $group ): void {
        $group->whereIsFloat( 'score' );
    } )->toArray();

    $result2 = $collection->andGroup( function ( $group ): void {
        $group->whereFloat( 'score' );
    } )->toArray();

    expect( $result1 )->toHaveCount( 3 ) // John, Jane, Bob all have numeric scores
        ->and( $result2 )->toHaveCount( 3 )
        ->and( $result1 )->toBe( $result2 ) // Results should be identical
    ;

    // Test whereIsNumeric vs whereNumeric (should be equivalent)
    $result1 = $collection->andGroup( function ( $group ): void {
        $group->whereIsNumeric( 'age' );
    } )->toArray();

    $result2 = $collection->andGroup( function ( $group ): void {
        $group->whereNumeric( 'age' );
    } )->toArray();

    expect( $result1 )->toHaveCount( 4 ) // All ages are numeric
        ->and( $result2 )->toHaveCount( 4 )
        ->and( $result1 )->toBe( $result2 ) // Results should be identical
    ;
} );

test( 'FilterGroupBuilder methods work with direct where() calls', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25, 'score' => 85.5, 'active' => true],
        ['name' => 'Jane', 'age' => 30, 'score' => 92.0, 'active' => false],
        ['name' => 'Bob', 'age' => 17, 'score' => 78, 'active' => true],
        ['name' => 'Alice', 'age' => 35, 'score' => 95.0, 'active' => true],
    ] );

    // Test using direct where() calls with Comparison enum
    $result = $collection->andGroup( function ( $group ): void {
        $group->where( 'age', Comparison::GreaterThan, 20 );
        $group->where( 'active', Comparison::Equals, true );
        $group->where( 'score', Comparison::GreaterThanOrEqual, 85 );
    } )->toArray();

    expect( $result )->toHaveCount( 2 ) // John (age > 20, active, score >= 85) and Alice (age > 20, active, score >= 85)
        ->and( $result[0]['name'] )->toBe( 'John' )
        ->and( $result[1]['name'] )->toBe( 'Alice' )
    ;
} );

test( 'FilterGroupBuilder methods matches, getRelation, getFilters, isEmpty', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John', 'age' => 25],
        ['name' => 'Jane', 'age' => 30],
    ] );

    // Test with AND group
    $collection->andGroup( function ( $group ): void {
        expect( $group )->toBeInstanceOf( FilterGroupBuilder::class )
            ->and( $group->getRelation() )->toBe( GroupRelation::AND )
            ->and( $group->isEmpty() )->toBeTrue()
            ->and( $group->getFilters() )->toBeArray()
            ->and( $group->getFilters() )->toBeEmpty()
        ;

        // Add a filter
        $group->where( 'age', Comparison::GreaterThan, 20 );

        expect( $group->isEmpty() )->toBeFalse()
            ->and( $group->getFilters() )->toHaveCount( 1 )
        ;

        // Test matches with the item
        $testItem = ['name' => 'Bob', 'age' => 22];
        expect( $group->matches( $testItem ) )->toBeTrue(); // age 22 > 20

        $testItem2 = ['name' => 'Alice', 'age' => 15];
        expect( $group->matches( $testItem2 ) )->toBeFalse(); // age 15 is not > 20
    } );

    // Test with OR group
    $collection->orGroup( function ( $group ): void {
        expect( $group->getRelation() )->toBe( GroupRelation::OR );
    } );

    // Test with XOR group
    $collection->xorGroup( function ( $group ): void {
        expect( $group->getRelation() )->toBe( GroupRelation::XOR );
    } );
} );
