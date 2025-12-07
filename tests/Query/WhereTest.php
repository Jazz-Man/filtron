<?php

declare( strict_types=1 );

use Filtron\Filtron;

test( 'whereNotBetween excludes items within range', function (): void {
    $collection = Filtron::make( [
        ['age' => 15],
        ['age' => 25],
        ['age' => 35],
    ] );

    $result = $collection->whereNotBetween( 'age', 20, 30 )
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

test( 'whereRegexp matches regular expression', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John'],
        ['name' => 'Jane'],
        ['name' => 'Bob'],
    ] );

    $result = $collection->whereRegexp( 'name', '/^J/' )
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

test( 'whereNotRegexp excludes matches', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John'],
        ['name' => 'Bob'],
        ['name' => 'Alice'],
    ] );

    $result = $collection->whereNotRegexp( 'name', '/^A/' )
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

test( 'whereContains matches substring', function (): void {
    $collection = Filtron::make( [
        ['email' => 'john@example.com'],
        ['email' => 'jane@yahoo.com'],
        ['email' => 'bob@gmail.com'],
    ] );

    $result = $collection->whereContains( 'email', '@example.com' )
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 1 )
        ->and( $result[0]['email'] )
        ->toBe( 'john@example.com' )
    ;
} );

test( 'whereNotContains excludes matches', function (): void {
    $collection = Filtron::make( [
        ['email' => 'john@example.com'],
        ['email' => 'jane@yahoo.com'],
        ['email' => 'bob@gmail.com'],
    ] );

    $result = $collection->whereNotContains( 'email', '@example.com' )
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

test( 'whereStartsWith matches beginning of string', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John'],
        ['name' => 'Jane'],
        ['name' => 'Bob'],
    ] );

    $result = $collection->whereStartsWith( 'name', 'J' )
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

test( 'whereEndsWith matches end of string', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John'],
        ['name' => 'Jane'],
        ['name' => 'Bob'],
    ] );

    $result = $collection->whereEndsWith( 'name', 'n' )
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 1 )
        ->and( $result[0]['name'] )
        ->toBe( 'John' )
    ;
} );

test( 'whereIsInt filters integer values', function (): void {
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

test( 'whereIsFloat filters float values', function (): void {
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

test( 'whereIsNumeric filters numeric values', function (): void {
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

test( 'whereIsNotInt filters non-integer values', function (): void {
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

test( 'whereIsNotFloat filters non-float values', function (): void {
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
        ->toBe( true )
        ->and( $result[2]['value'] )
        ->toBe( null )
    ;
} );

test( 'whereIsNotNumeric filters non-numeric values', function (): void {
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

test( 'whereGreaterThan filters values greater than', function (): void {
    $collection = Filtron::make( [
        ['age' => 18],
        ['age' => 25],
        ['age' => 30],
    ] );

    $result = $collection->whereGreaterThan( 'age', 20 )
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

test( 'whereGreaterThanOrEqual filters values greater than or equal', function (): void {
    $collection = Filtron::make( [
        ['age' => 18],
        ['age' => 20],
        ['age' => 25],
        ['age' => 30],
    ] );

    $result = $collection->whereGreaterThanOrEqual( 'age', 20 )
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

test( 'whereLesserThan filters values lesser than', function (): void {
    $collection = Filtron::make( [
        ['age' => 18],
        ['age' => 25],
        ['age' => 30],
    ] );

    $result = $collection->whereLesserThan( 'age', 25 )
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 1 )
        ->and( $result[0]['age'] )
        ->toBe( 18 )
    ;
} );

test( 'whereLesserThanOrEqual filters values lesser than or equal', function (): void {
    $collection = Filtron::make( [
        ['age' => 18],
        ['age' => 20],
        ['age' => 25],
        ['age' => 30],
    ] );

    $result = $collection->whereLesserThanOrEqual( 'age', 20 )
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

test( 'whereNotEquals filters values not equal', function (): void {
    $collection = Filtron::make( [
        ['name' => 'John'],
        ['name' => 'Jane'],
        ['name' => 'Bob'],
    ] );

    $result = $collection->whereNotEquals( 'name', 'John' )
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
