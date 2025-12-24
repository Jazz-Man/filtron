<?php

declare( strict_types=1 );

use Filtron\Enums\ComparisonEnum;
use Filtron\Enums\GroupRelationEnum;
use Filtron\Filtron;
use Filtron\Support\FilterGroupBuilder;
use Filtron\Tests\DataProviders\ProvidesTestDataTrait;

uses( ProvidesTestDataTrait::class );

test( description: 'FilterGroupBuilder helper methods work correctly', closure: function (): void {
    $collection = $this->getFilterGroupBuilderCollection();

    // Test whereGreaterThan in a group
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereGreaterThan( 'age', 20 );
        $group->whereContains( 'email', 'example' );
    } )
        ->toArray()
    ;

    expect( value: $result )
        ->toHaveCount( count: 1 )
        ->and( value: $result[0]['name'] )
        ->toBe( expected: 'John' )
    ;

    // Test whereStartsWith in a group
    $result = $collection->orGroup( callback: static function ( $group ): void {
        $group->whereStartsWith( 'name', 'J' );
        $group->whereEndsWith( 'name', 'e' );
    } )
        ->toArray()
    ;

    expect( value: $result )
        ->toHaveCount( count: 3 ) // John (starts with J), Jane (ends with e), Alice (ends with e)
        ->and( value: $result[0]['name'] )
        ->toBe( expected: 'John' )
        ->and( value: $result[1]['name'] )
        ->toBe( expected: 'Jane' )
        ->and( value: $result[2]['name'] )
        ->toBe( expected: 'Alice' )
    ;

    // Test whereIsNumeric in a group
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereIsNumeric( 'score' );
        $group->whereGreaterThanOrEqual( 'score', 80 );
    } )
        ->toArray()
    ;

    expect( value: $result )
        ->toHaveCount( count: 2 ) // John and Jane have numeric scores >= 80
        ->and( value: $result[0]['name'] )
        ->toBe( expected: 'John' )
        ->and( value: $result[1]['name'] )
        ->toBe( expected: 'Jane' )
    ;
} );

test( description: 'FilterGroupBuilder whereNotBetween works correctly', closure: function (): void {
    $collection = $this->getComparisonTestCollection();

    // Find records where age is NOT between 20 and 30
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereNotBetween( 'age', 20, 30 );
    } )
        ->toArray()
    ;

    expect( value: $result )
        ->toHaveCount( count: 2 )
        ->and( value: $result[0]['name'] )
        ->toBe( expected: 'Bob' )
        ->and( value: $result[1]['name'] )
        ->toBe( expected: 'Alice' )
    ;
} );

test( description: 'FilterGroupBuilder whereRegexp works correctly', closure: function (): void {
    $collection = $this->getStringOperationCollection();

    // Find records where email matches the pattern for gmail
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereRegexp( 'email', '/gmail\.com$/' );
    } )
        ->toArray()
    ;

    expect( value: $result )
        ->toHaveCount( count: 1 )
        ->and( value: $result[0]['name'] )
        ->toBe( expected: 'Bob' )
    ;
} );

test( description: 'FilterGroupBuilder whereNotRegexp works correctly', closure: static function (): void {
    $collection = Filtron::make( data: [
        ['name' => 'John', 'email' => 'john@example.com'],
        ['name' => 'Jane', 'email' => 'jane@yahoo.com'],
        ['name' => 'Bob', 'email' => 'bob@gmail.com'],
        ['name' => 'Charlie', 'email' => 'charlie@example.com'],
    ] );

    // Find records where email does NOT match the pattern for yahoo
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereNotRegexp( 'email', '/yahoo\.com$/' );
    } )
        ->toArray()
    ;

    expect( value: $result )
        ->toHaveCount( count: 3 )
        ->and( value: $result[0]['name'] )
        ->toBe( expected: 'John' )
        ->and( value: $result[1]['name'] )
        ->toBe( expected: 'Bob' )
        ->and( value: $result[2]['name'] )
        ->toBe( expected: 'Charlie' )
    ;
} );

test( description: 'FilterGroupBuilder whereContains works correctly', closure: static function (): void {
    $collection = Filtron::make( data: [
        ['name' => 'John', 'city' => 'New York'],
        ['name' => 'Jane', 'city' => 'Los Angeles'],
        ['name' => 'Bob', 'city' => 'Yorkshire'],
        ['name' => 'Alice', 'city' => 'California'],
    ] );

    // Find records where city contains 'York'
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereContains( 'city', 'York' );
    } )
        ->toArray()
    ;

    expect( value: $result )
        ->toHaveCount( count: 2 )
        ->and( value: $result[0]['name'] )
        ->toBe( expected: 'John' )
        ->and( value: $result[1]['name'] )
        ->toBe( expected: 'Bob' )
    ;
} );

test( description: 'FilterGroupBuilder whereNotContains works correctly', closure: static function (): void {
    $collection = Filtron::make( data: [
        ['name' => 'John', 'city' => 'New York'],
        ['name' => 'Jane', 'city' => 'Los Angeles'],
        ['name' => 'Bob', 'city' => 'Yorkshire'],
        ['name' => 'Alice', 'city' => 'California'],
    ] );

    // Find records where city does NOT contain 'York'
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereNotContains( 'city', 'York' );
    } )
        ->toArray()
    ;

    expect( value: $result )
        ->toHaveCount( count: 2 )
        ->and( value: $result[0]['name'] )
        ->toBe( expected: 'Jane' )
        ->and( value: $result[1]['name'] )
        ->toBe( expected: 'Alice' )
    ;
} );

test( description: 'FilterGroupBuilder whereStartsWith works correctly', closure: static function (): void {
    $collection = Filtron::make( data: [
        ['name' => 'John', 'email' => 'john@example.com'],
        ['name' => 'Jane', 'email' => 'jane@yahoo.com'],
        ['name' => 'Bob', 'email' => 'bob@gmail.com'],
        ['name' => 'Alice', 'email' => 'alice@example.com'],
    ] );

    // Find records where email starts with 'j'
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereStartsWith( 'email', 'j' );
    } )
        ->toArray()
    ;

    expect( value: $result )
        ->toHaveCount( count: 2 )
        ->and( value: $result[0]['name'] )
        ->toBe( expected: 'John' )
        ->and( value: $result[1]['name'] )
        ->toBe( expected: 'Jane' )
    ;
} );

test( description: 'FilterGroupBuilder whereEndsWith works correctly', closure: static function (): void {
    $collection = Filtron::make( data: [
        ['name' => 'John', 'email' => 'john@example.com'],
        ['name' => 'Jane', 'email' => 'jane@example.org'],  // Ends with .org
        ['name' => 'Bob', 'email' => 'bob@gmail.com'],
        ['name' => 'Alice', 'email' => 'alice@yahoo.co.uk'],  // Ends with .uk
    ] );

    // Find records where email ends with '.com'
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereEndsWith( 'email', '.com' );
    } )
        ->toArray()
    ;

    expect( value: $result )
        ->toHaveCount( count: 2 )
        ->and( value: $result[0]['name'] )
        ->toBe( expected: 'John' )
        ->and( value: $result[1]['name'] )
        ->toBe( expected: 'Bob' )
    ;
} );

test( description: 'FilterGroupBuilder whereIsInt works correctly', closure: static function (): void {
    $collection = Filtron::make( data: [
        ['name' => 'John', 'age' => 25, 'score' => 85.5],
        ['name' => 'Jane', 'age' => 30, 'score' => 92.0],
        ['name' => 'Bob', 'age' => 17, 'score' => 78],
        ['name' => 'Alice', 'age' => '22', 'score' => null],
    ] );

    // Find records where age is an integer (or can be converted to integer)
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereIsInt( 'age' );
    } )
        ->toArray()
    ;

    expect( value: $result )
        ->toHaveCount( count: 4 )
        ->and( value: $result[0]['name'] )
        ->toBe( expected: 'John' )
        ->and( value: $result[1]['name'] )
        ->toBe( expected: 'Jane' )
        ->and( value: $result[2]['name'] )
        ->toBe( expected: 'Bob' )
        ->and( value: $result[3]['name'] )
        ->toBe( expected: 'Alice' )
    ;
} );

test( description: 'FilterGroupBuilder whereIsFloat works correctly', closure: static function (): void {
    $collection = Filtron::make( data: [
        ['name' => 'John', 'age' => 25, 'score' => 85.5],
        ['name' => 'Jane', 'age' => 30, 'score' => 92.0],
        ['name' => 'Bob', 'age' => 17, 'score' => 78],
        ['name' => 'Alice', 'age' => '22', 'score' => 'text'],
    ] );

    // Find records where score is a float (or can be converted to float)
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereIsFloat( 'score' );
    } )
        ->toArray()
    ;

    expect( value: $result )
        ->toHaveCount( count: 3 )
        ->and( value: $result[0]['name'] )
        ->toBe( expected: 'John' )
        ->and( value: $result[1]['name'] )
        ->toBe( expected: 'Jane' )
        ->and( value: $result[2]['name'] )
        ->toBe( expected: 'Bob' )
    ;
} );

test( description: 'FilterGroupBuilder whereIsNumeric works correctly', closure: static function (): void {
    $collection = Filtron::make( data: [
        ['name' => 'John', 'age' => 25, 'score' => 85.5],
        ['name' => 'Jane', 'age' => 30, 'score' => 92.0],
        ['name' => 'Bob', 'age' => 17, 'score' => 78],
        ['name' => 'Alice', 'age' => '22', 'score' => 'text'],
    ] );

    // Find records where age is numeric
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereIsNumeric( 'age' );
    } )
        ->toArray()
    ;

    expect( value: $result )->toHaveCount( count: 4 ); // All ages are numeric (even '22')
} );

test( description: 'FilterGroupBuilder whereIsNotInt works correctly', closure: static function (): void {
    $collection = Filtron::make( data: [
        ['name' => 'John', 'age' => 25, 'score' => 85.5],
        ['name' => 'Jane', 'age' => 30, 'score' => 92.0],
        ['name' => 'Bob', 'age' => 17, 'score' => 78],
        ['name' => 'Alice', 'age' => '22', 'score' => null],
        ['name' => 'David', 'age' => 22.5, 'score' => 80],
    ] );

    // Find records where age is NOT an integer
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereIsNotInt( 'age' );
    } )
        ->toArray()
    ;

    expect( value: $result )
        ->toHaveCount( count: 1 )
        ->and( value: $result[0]['name'] )
        ->toBe( expected: 'David' )
    ;
} );

test( description: 'FilterGroupBuilder whereIsNotFloat works correctly', closure: static function (): void {
    $collection = Filtron::make( data: [
        ['name' => 'John', 'score' => 85.5],
        ['name' => 'Jane', 'score' => 92.0],
        ['name' => 'Bob', 'score' => 78],
        ['name' => 'Alice', 'score' => 'text'],
        ['name' => 'David', 'score' => 22.5],
    ] );

    // Find records where score is NOT a float
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereIsNotFloat( 'score' );
    } )
        ->toArray()
    ;

    expect( value: $result )
        ->toHaveCount( count: 1 )
        ->and( value: $result[0]['name'] )
        ->toBe( expected: 'Alice' )
    ;
} );

test( description: 'FilterGroupBuilder whereIsNotNumeric works correctly', closure: static function (): void {
    $collection = Filtron::make( data: [
        ['name' => 'John', 'age' => 25, 'score' => 85.5],
        ['name' => 'Jane', 'age' => 30, 'score' => 92.0],
        ['name' => 'Bob', 'age' => 17, 'score' => 78],
        ['name' => 'Alice', 'age' => '22', 'score' => 'text'],
        ['name' => 'David', 'age' => null, 'score' => []],
    ] );

    // Find records where age is NOT numeric
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereIsNotNumeric( 'age' );
    } )
        ->toArray()
    ;

    expect( value: $result )
        ->toHaveCount( count: 1 )
        ->and( value: $result[0]['name'] )
        ->toBe( expected: 'David' )
    ;
} );

test( description: 'FilterGroupBuilder whereGreaterThanOrEqual works correctly', closure: static function (): void {
    $collection = Filtron::make( data: [
        ['name' => 'John', 'age' => 25],
        ['name' => 'Jane', 'age' => 30],
        ['name' => 'Bob', 'age' => 17],
        ['name' => 'Alice', 'age' => 30],
    ] );

    // Find records where age is greater than or equal to 30
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereGreaterThanOrEqual( 'age', 30 );
    } )
        ->toArray()
    ;

    expect( value: $result )
        ->toHaveCount( count: 2 )
        ->and( value: $result[0]['name'] )
        ->toBe( expected: 'Jane' )
        ->and( value: $result[1]['name'] )
        ->toBe( expected: 'Alice' )
    ;
} );

test( description: 'FilterGroupBuilder whereLesserThan works correctly', closure: static function (): void {
    $collection = Filtron::make( data: [
        ['name' => 'John', 'age' => 25],
        ['name' => 'Jane', 'age' => 30],
        ['name' => 'Bob', 'age' => 17],
        ['name' => 'Alice', 'age' => 30],
    ] );

    // Find records where age is less than 20
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereLesserThan( 'age', 20 );
    } )
        ->toArray()
    ;

    expect( value: $result )
        ->toHaveCount( count: 1 )
        ->and( value: $result[0]['name'] )
        ->toBe( expected: 'Bob' )
    ;
} );

test( description: 'FilterGroupBuilder whereLesserThanOrEqual works correctly', closure: static function (): void {
    $collection = Filtron::make( data: [
        ['name' => 'John', 'age' => 25],
        ['name' => 'Jane', 'age' => 30],
        ['name' => 'Bob', 'age' => 17],
        ['name' => 'Alice', 'age' => 17],
    ] );

    // Find records where age is less than or equal to 17
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereLesserThanOrEqual( 'age', 17 );
    } )
        ->toArray()
    ;

    expect( value: $result )
        ->toHaveCount( count: 2 )
        ->and( value: $result[0]['name'] )
        ->toBe( expected: 'Bob' )
        ->and( value: $result[1]['name'] )
        ->toBe( expected: 'Alice' )
    ;
} );

test( description: 'FilterGroupBuilder whereNotEquals works correctly', closure: static function (): void {
    $collection = Filtron::make( data: [
        ['name' => 'John', 'age' => 25],
        ['name' => 'Jane', 'age' => 30],
        ['name' => 'Bob', 'age' => 17],
        ['name' => 'Alice', 'age' => 30],
    ] );

    // Find records where age is NOT equal to 30
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereNotEquals( 'age', 30 );
    } )
        ->toArray()
    ;

    expect( value: $result )
        ->toHaveCount( count: 2 )
        ->and( value: $result[0]['name'] )
        ->toBe( expected: 'John' )
        ->and( value: $result[1]['name'] )
        ->toBe( expected: 'Bob' )
    ;
} );

test( description: 'FilterGroupBuilder callback receives FilterGroupBuilder instance', closure: static function (): void {
    $collection = Filtron::make( data: [
        ['name' => 'John', 'age' => 25, 'score' => 85.5],
        ['name' => 'Jane', 'age' => 30, 'score' => 92.0],
        ['name' => 'Bob', 'age' => 17, 'score' => 78],
    ] );

    // Test that the callback receives a FilterGroupBuilder instance
    $collection->andGroup( callback: static function ( $group ) use ( &$receivedType ): void {
        $receivedType = $group;
    } );

    expect( value: $receivedType )->toBeInstanceOf( class: FilterGroupBuilder::class );
} );

test( description: 'All new methods work within group contexts', closure: static function (): void {
    $collection = Filtron::make( data: [
        ['name' => 'John', 'age' => 25, 'email' => 'john@example.com', 'score' => 85.5],
        ['name' => 'Jane', 'age' => 30, 'email' => 'jane@yahoo.com', 'score' => 92.0],
        ['name' => 'Bob', 'age' => 17, 'email' => 'bob@gmail.com', 'score' => 78],
        ['name' => 'Alice', 'age' => 35, 'email' => 'alice@hotmail.com', 'score' => 95.0],
    ] );

    // Test multiple new methods within a single group
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereGreaterThan( 'age', 20 );
        $group->whereContains( 'email', 'example' );
        $group->whereGreaterThanOrEqual( 'score', 80 );
    } )
        ->toArray()
    ;

    expect( value: $result )
        ->toHaveCount( count: 1 )
        ->and( value: $result[0]['name'] )
        ->toBe( expected: 'John' )
    ;

    // Test with OR group using multiple new methods
    $result = $collection->orGroup( callback: static function ( $group ): void {
        $group->whereLesserThan( 'age', 20 );
        $group->whereEndsWith( 'email', 'yahoo.com' );
        $group->whereIsFloat( 'score' );
    } )
        ->toArray()
    ;

    expect( value: $result )->toHaveCount(
        count: 4
    ); // Bob (age < 20), Jane (ends with yahoo.com OR float score), John (float score), Alice (float score)
} );

test( description: 'Complex operations with multiple groups and new methods', closure: static function (): void {
    $collection = Filtron::make( data: [
        ['name' => 'John', 'age' => 25, 'email' => 'john@example.com', 'score' => 85.5, 'active' => true],
        ['name' => 'Jane', 'age' => 30, 'email' => 'jane@yahoo.com', 'score' => 92.0, 'active' => false],
        ['name' => 'Bob', 'age' => 17, 'email' => 'bob@gmail.com', 'score' => 78, 'active' => true],
        ['name' => 'Alice', 'age' => 35, 'email' => 'alice@hotmail.com', 'score' => 95.0, 'active' => false],
    ] );

    // Complex query: (age > 20 AND email contains 'example') OR (age < 20 AND is active)
    // Using separate queries to represent the two conditions
    $result1 = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereGreaterThan( 'age', 20 );
        $group->whereContains( 'email', 'example' );
    } )
        ->toArray()
    ;

    $result2 = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereLesserThan( 'age', 20 );
        $group->where( 'active', ComparisonEnum::Equals, true );
    } )
        ->toArray()
    ;

    // Combine results manually
    $combined = array_merge( $result1, $result2 );

    expect( value: $combined )
        ->toHaveCount( count: 2 ) // John (age > 20 AND email contains example) and Bob (age < 20 AND active)
        ->and( value: $combined[0]['name'] )
        ->toBe( expected: 'John' )
        ->and( value: $combined[1]['name'] )
        ->toBe( expected: 'Bob' )
    ;
} );

test( description: 'FilterGroupBuilder legacy helper methods work correctly', closure: static function (): void {
    $collection = Filtron::make( data: [
        ['name' => 'John', 'age' => 25, 'email' => 'john@example.com', 'score' => 85.5, 'nullable' => null],
        ['name' => 'Jane', 'age' => 30, 'email' => 'jane@yahoo.com', 'score' => 92.0, 'nullable' => 'value'],
        ['name' => 'Bob', 'age' => 17, 'email' => 'bob@gmail.com', 'score' => 78, 'nullable' => null],
        ['name' => 'Alice', 'age' => 35, 'email' => 'alice@hotmail.com', 'score' => 95.0, 'nullable' => 'test'],
    ] );

    // Test whereNull
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereNull( 'nullable' );
    } )
        ->toArray()
    ;
    expect( value: $result )
        ->toHaveCount( count: 2 )
        ->and( value: $result[0]['name'] )
        ->toBe( expected: 'John' )
        ->and( value: $result[1]['name'] )
        ->toBe( expected: 'Bob' )
    ;

    // Test whereNotNull
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereNotNull( 'nullable' );
    } )
        ->toArray()
    ;
    expect( value: $result )
        ->toHaveCount( count: 2 )
        ->and( value: $result[0]['name'] )
        ->toBe( expected: 'Jane' )
        ->and( value: $result[1]['name'] )
        ->toBe( expected: 'Alice' )
    ;

    // Test whereIn
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereIn( 'name', ['John', 'Bob'] );
    } )
        ->toArray()
    ;
    expect( value: $result )
        ->toHaveCount( count: 2 )
        ->and( value: $result[0]['name'] )
        ->toBe( expected: 'John' )
        ->and( value: $result[1]['name'] )
        ->toBe( expected: 'Bob' )
    ;

    // Test whereBetween
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereBetween( 'age', 20, 30 );
    } )
        ->toArray()
    ;
    expect( value: $result )
        ->toHaveCount( count: 2 )
        ->and( value: $result[0]['name'] )
        ->toBe( expected: 'John' )
        ->and( value: $result[1]['name'] )
        ->toBe( expected: 'Jane' )
    ;

    // Test whereInt (alias)
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereInt( 'age' );
    } )
        ->toArray()
    ;
    expect( value: $result )->toHaveCount( count: 4 ); // All ages are integers

    // Test whereFloat (alias)
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereFloat( 'score' );
    } )
        ->toArray()
    ;
    expect( value: $result )->toHaveCount( count: 4 ); // All scores are floats

    // Test whereNumeric (alias)
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereNumeric( 'age' );
    } )
        ->toArray()
    ;
    expect( value: $result )->toHaveCount( count: 4 ); // All ages are numeric
} );

test( description: 'FilterGroupBuilder methods with aliases work correctly', closure: static function (): void {
    $collection = Filtron::make( data: [
        ['name' => 'John', 'age' => 25, 'score' => 85.5],
        ['name' => 'Jane', 'age' => 30, 'score' => 92.0],
        ['name' => 'Bob', 'age' => 17, 'score' => 78],
        ['name' => 'Alice', 'age' => '22', 'score' => null],
    ] );

    // Test whereIsInt vs whereInt (should be equivalent)
    $result1 = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereIsInt( 'age' );
    } )
        ->toArray()
    ;

    $result2 = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereInt( 'age' );
    } )
        ->toArray()
    ;

    expect( value: $result1 )
        ->toHaveCount( count: 4 )
        ->and( value: $result2 )
        ->toHaveCount( count: 4 )
        ->and( value: $result1 )
        ->toBe( expected: $result2 ) // Results should be identical
    ;

    // Test whereIsFloat vs whereFloat (should be equivalent)
    $result1 = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereIsFloat( 'score' );
    } )
        ->toArray()
    ;

    $result2 = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereFloat( 'score' );
    } )
        ->toArray()
    ;

    expect( value: $result1 )
        ->toHaveCount( count: 3 ) // John, Jane, Bob all have numeric scores
        ->and( value: $result2 )
        ->toHaveCount( count: 3 )
        ->and( value: $result1 )
        ->toBe( expected: $result2 ) // Results should be identical
    ;

    // Test whereIsNumeric vs whereNumeric (should be equivalent)
    $result1 = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereIsNumeric( 'age' );
    } )
        ->toArray()
    ;

    $result2 = $collection->andGroup( callback: static function ( $group ): void {
        $group->whereNumeric( 'age' );
    } )
        ->toArray()
    ;

    expect( value: $result1 )
        ->toHaveCount( count: 4 ) // All ages are numeric
        ->and( value: $result2 )
        ->toHaveCount( count: 4 )
        ->and( value: $result1 )
        ->toBe( expected: $result2 ) // Results should be identical
    ;
} );

test( description: 'FilterGroupBuilder methods work with direct where() calls', closure: static function (): void {
    $collection = Filtron::make( data: [
        ['name' => 'John', 'age' => 25, 'score' => 85.5, 'active' => true],
        ['name' => 'Jane', 'age' => 30, 'score' => 92.0, 'active' => false],
        ['name' => 'Bob', 'age' => 17, 'score' => 78, 'active' => true],
        ['name' => 'Alice', 'age' => 35, 'score' => 95.0, 'active' => true],
    ] );

    // Test using direct where() calls with Comparison enum
    $result = $collection->andGroup( callback: static function ( $group ): void {
        $group->where( 'age', ComparisonEnum::GreaterThan, 20 );
        $group->where( 'active', ComparisonEnum::Equals, true );
        $group->where( 'score', ComparisonEnum::GreaterThanOrEqual, 85 );
    } )
        ->toArray()
    ;

    expect( value: $result )
        ->toHaveCount( count: 2 ) // John (age > 20, active, score >= 85) and Alice (age > 20, active, score >= 85)
        ->and( value: $result[0]['name'] )
        ->toBe( expected: 'John' )
        ->and( value: $result[1]['name'] )
        ->toBe( expected: 'Alice' )
    ;
} );

test( description: 'FilterGroupBuilder methods matches, getRelation, getFilters, isEmpty', closure: static function (): void {
    $collection = Filtron::make( data: [
        ['name' => 'John', 'age' => 25],
        ['name' => 'Jane', 'age' => 30],
    ] );

    // Test with AND group
    $collection->andGroup( callback: static function ( $group ): void {
        expect( value: $group )
            ->toBeInstanceOf( class: FilterGroupBuilder::class )
            ->and( value: $group->getRelation() )
            ->toBe( expected: GroupRelationEnum::AND )
            ->and( value: $group->isEmpty() )
            ->toBeTrue()
            ->and( value: $group->getFilters() )
            ->toBeArray()
            ->and( value: $group->getFilters() )
            ->toBeEmpty()
        ;

        // Add a filter
        $group->where( 'age', ComparisonEnum::GreaterThan, 20 );

        expect( value: $group->isEmpty() )
            ->toBeFalse()
            ->and( value: $group->getFilters() )
            ->toHaveCount( count: 1 )
        ;

        // Test matches with the item
        $testItem = ['name' => 'Bob', 'age' => 22];
        expect( value: $group->matches( $testItem ) )->toBeTrue(); // age 22 > 20

        $testItem2 = ['name' => 'Alice', 'age' => 15];
        expect( value: $group->matches( $testItem2 ) )->toBeFalse(); // age 15 is not > 20
    } );

    // Test with OR group
    $collection->orGroup( callback: static function ( $group ): void {
        expect( value: $group->getRelation() )->toBe( expected: GroupRelationEnum::OR );
    } );

    // Test with XOR group
    $collection->xorGroup( callback: static function ( $group ): void {
        expect( value: $group->getRelation() )->toBe( expected: GroupRelationEnum::XOR );
    } );
} );
