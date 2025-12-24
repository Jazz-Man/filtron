<?php

declare( strict_types=1 );

use Filtron\Filtron;

test( description: 'whereNotBetween excludes items within range', closure: static function (): void {
    $collection = Filtron::make( [
        ['age' => 15],
        ['age' => 25],
        ['age' => 35],
    ] );

    $result = $collection->whereNotBetween( field: 'age', min: 20, max: 30 )
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 2 )
        ->and( $result[0]['age'] )
        ->toBe( 15 )
        ->and( $result[1]['age'] )
        ->toBe( 35 )
    ;
} );

test( description: 'whereRegexp matches regular expression', closure: static function (): void {
    $collection = Filtron::make( [
        ['name' => 'John'],
        ['name' => 'Jane'],
        ['name' => 'Bob'],
    ] );

    $result = $collection->whereRegexp( field: 'name', pattern: '/^J/' )
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 2 )
        ->and( $result[0]['name'] )
        ->toBe( 'John' )
        ->and( $result[1]['name'] )
        ->toBe( 'Jane' )
    ;
} );

test( description: 'whereNotRegexp excludes matches', closure: static function (): void {
    $collection = Filtron::make( [
        ['name' => 'John'],
        ['name' => 'Bob'],
        ['name' => 'Alice'],
    ] );

    $result = $collection->whereNotRegexp( field: 'name', pattern: '/^A/' )
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 2 )
        ->and( $result[0]['name'] )
        ->toBe( 'John' )
        ->and( $result[1]['name'] )
        ->toBe( 'Bob' )
    ;
} );

test( description: 'whereContains matches substring', closure: static function (): void {
    $collection = Filtron::make( [
        ['email' => 'john@example.com'],
        ['email' => 'jane@yahoo.com'],
        ['email' => 'bob@gmail.com'],
    ] );

    $result = $collection->whereContains( field: 'email', substring: '@example.com' )
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 1 )
        ->and( $result[0]['email'] )
        ->toBe( 'john@example.com' )
    ;
} );

test( description: 'whereNotContains excludes matches', closure: static function (): void {
    $collection = Filtron::make( [
        ['email' => 'john@example.com'],
        ['email' => 'jane@yahoo.com'],
        ['email' => 'bob@gmail.com'],
    ] );

    $result = $collection->whereNotContains( field: 'email', substring: '@example.com' )
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 2 )
        ->and( $result[0]['email'] )
        ->toBe( 'jane@yahoo.com' )
        ->and( $result[1]['email'] )
        ->toBe( 'bob@gmail.com' )
    ;
} );

test( description: 'whereStartsWith matches beginning of string', closure: static function (): void {
    $collection = Filtron::make( [
        ['name' => 'John'],
        ['name' => 'Jane'],
        ['name' => 'Bob'],
    ] );

    $result = $collection->whereStartsWith( field: 'name', substring: 'J' )
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 2 )
        ->and( $result[0]['name'] )
        ->toBe( 'John' )
        ->and( $result[1]['name'] )
        ->toBe( 'Jane' )
    ;
} );

test( description: 'whereEndsWith matches end of string', closure: static function (): void {
    $collection = Filtron::make( [
        ['name' => 'John'],
        ['name' => 'Jane'],
        ['name' => 'Bob'],
    ] );

    $result = $collection->whereEndsWith( field: 'name', substring: 'n' )
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 1 )
        ->and( $result[0]['name'] )
        ->toBe( 'John' )
    ;
} );

test( description: 'whereIsInt filters integer values', closure: static function (): void {
    $collection = Filtron::make( [
        ['value' => 123],
        ['value' => 45.6],
        ['value' => 'string'],
        ['value' => true],
        ['value' => null],
    ] );

    $result = $collection->whereIsInt( 'value' )
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 1 )
        ->and( $result[0]['value'] )
        ->toBe( 123 )
    ;
} );

test( description: 'whereIsFloat filters float values', closure: static function (): void {
    $collection = Filtron::make( [
        ['value' => 123],
        ['value' => 45.6],
        ['value' => '45.6'],  // This passes FILTER_VALIDATE_FLOAT but is string
        ['value' => 'string'],
        ['value' => true],
        ['value' => null],
    ] );

    $result = $collection->whereIsFloat( 'value' )
        ->toArray()
    ;

    // 123, 45.6, and '45.6' pass filter_var check and are not booleans
    expect( $result )
        ->toHaveCount( 3 )
        ->and( $result[0]['value'] )
        ->toBe( 123 )
        ->and( $result[1]['value'] )
        ->toBe( 45.6 )
        ->and( $result[2]['value'] )
        ->toBe( '45.6' )
    ;
} );

test( description: 'whereIsNumeric filters numeric values', closure: static function (): void {
    $collection = Filtron::make( [
        ['value' => 123],
        ['value' => 45.6],
        ['value' => '123'],
        ['value' => '45.6'],
        ['value' => 'string'],
        ['value' => true],
    ] );

    $result = $collection->whereIsNumeric( 'value' )
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 4 )
        ->and( $result[0]['value'] )
        ->toBe( 123 )
        ->and( $result[1]['value'] )
        ->toBe( 45.6 )
        ->and( $result[2]['value'] )
        ->toBe( '123' )
        ->and( $result[3]['value'] )
        ->toBe( '45.6' )
    ;
} );

test( description: 'whereIsNotInt filters non-integer values', closure: static function (): void {
    $collection = Filtron::make( [
        ['value' => 123],
        ['value' => 45.6],
        ['value' => 'string'],
        ['value' => true],
        ['value' => null],
    ] );

    $result = $collection->whereIsNotInt( 'value' )
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 4 )
        ->and( $result[0]['value'] )
        ->toBe( 45.6 )
        ->and( $result[1]['value'] )
        ->toBe( 'string' )
        ->and( $result[2]['value'] )
        ->toBe( true )
        ->and( $result[3]['value'] )
        ->toBe( null )
    ;
} );

test( description: 'whereIsNotFloat filters non-float values', closure: static function (): void {
    $collection = Filtron::make( [
        ['value' => 123],
        ['value' => 45.6],
        ['value' => '45.6'],  // This passes FILTER_VALIDATE_FLOAT but is string
        ['value' => 'string'],
        ['value' => true],
        ['value' => null],
    ] );

    $result = $collection->whereIsNotFloat( 'value' )
        ->toArray()
    ;

    // 123, 45.6 and '45.6' are considered floats
    // Non-floats: 'string', true (passes filter_var but is bool), and null = 3 total
    expect( $result )
        ->toHaveCount( 3 )
        ->and( $result[0]['value'] )
        ->toBe( 'string' )
        ->and( $result[1]['value'] )
        ->toBeTrue()
        ->and( $result[2]['value'] )
        ->toBeNull()
    ;
} );

test( description: 'whereIsNotNumeric filters non-numeric values', closure: static function (): void {
    $collection = Filtron::make( [
        ['value' => 123],
        ['value' => 45.6],
        ['value' => '123'],
        ['value' => '45.6'],
        ['value' => 'string'],
        ['value' => true],
    ] );

    $result = $collection->whereIsNotNumeric( 'value' )
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 2 )
        ->and( $result[0]['value'] )
        ->toBe( 'string' )
        ->and( $result[1]['value'] )
        ->toBeTrue()
    ;
} );

test( description: 'whereGreaterThan filters values greater than', closure: static function (): void {
    $collection = Filtron::make( [
        ['age' => 18],
        ['age' => 25],
        ['age' => 30],
    ] );

    $result = $collection->whereGreaterThan( field: 'age', value: 20 )
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 2 )
        ->and( $result[0]['age'] )
        ->toBe( 25 )
        ->and( $result[1]['age'] )
        ->toBe( 30 )
    ;
} );

test( description: 'whereGreaterThanOrEqual filters values greater than or equal', closure: static function (): void {
    $collection = Filtron::make( [
        ['age' => 18],
        ['age' => 20],
        ['age' => 25],
        ['age' => 30],
    ] );

    $result = $collection->whereGreaterThanOrEqual( field: 'age', value: 20 )
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 3 )
        ->and( $result[0]['age'] )
        ->toBe( 20 )
        ->and( $result[1]['age'] )
        ->toBe( 25 )
        ->and( $result[2]['age'] )
        ->toBe( 30 )
    ;
} );

test( description: 'whereLesserThan filters values lesser than', closure: static function (): void {
    $collection = Filtron::make( [
        ['age' => 18],
        ['age' => 25],
        ['age' => 30],
    ] );

    $result = $collection->whereLesserThan( field: 'age', value: 25 )
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 1 )
        ->and( $result[0]['age'] )
        ->toBe( 18 )
    ;
} );

test( description: 'whereLesserThanOrEqual filters values lesser than or equal', closure: static function (): void {
    $collection = Filtron::make( [
        ['age' => 18],
        ['age' => 20],
        ['age' => 25],
        ['age' => 30],
    ] );

    $result = $collection->whereLesserThanOrEqual( field: 'age', value: 20 )
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 2 )
        ->and( $result[0]['age'] )
        ->toBe( 18 )
        ->and( $result[1]['age'] )
        ->toBe( 20 )
    ;
} );

test( description: 'whereNotEquals filters values not equal', closure: static function (): void {
    $collection = Filtron::make( [
        ['name' => 'John'],
        ['name' => 'Jane'],
        ['name' => 'Bob'],
    ] );

    $result = $collection->whereNotEquals( field: 'name', value: 'John' )
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 2 )
        ->and( $result[0]['name'] )
        ->toBe( 'Jane' )
        ->and( $result[1]['name'] )
        ->toBe( 'Bob' )
    ;
} );
