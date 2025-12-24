<?php

use Filtron\Enums\ComparisonEnum;
use Filtron\Filtron;

// Test comparison operations with null values
it( 'returns false for comparison operations with null values (except null checks)', static function (): void {
    $collection = Filtron::make( [
        ['id' => 1, 'name' => 'John', 'age' => 25],
        ['id' => 2, 'name' => null, 'age' => 30],
        ['id' => 3, 'name' => 'Bob', 'age' => null],
        ['id' => 4, 'name' => null, 'age' => null],
    ] );

    // Equals with null should return false for non-null values
    $result = $collection->where( 'name', ComparisonEnum::Equals, 'John' )->toArray();
    expect( $result )
        ->toHaveCount( 1 )
        ->and( $result[0]['id'] )
        ->toBe( 1 )
    ;

    // Equals with null should return false when comparing with null values in data
    $result = $collection->where( 'name', ComparisonEnum::Equals, null )->toArray();
    expect( $result )->toHaveCount( 0 );

    // GreaterThan with null should return false
    $result = $collection->where( 'age', ComparisonEnum::GreaterThan, 20 )->toArray();
    expect( $result )
        ->toHaveCount( 2 )
        ->and( $result[0]['id'] )
        ->toBe( 1 )
        ->and( $result[1]['id'] )
        ->toBe( 2 )
    ; // Only items with id 1 and 2 (Bob and John) have non-null ages > 20

    // GreaterThan with null field should return false (item with id 3 won't match)
    $result = $collection->where( 'age', ComparisonEnum::GreaterThan, 20 )->toArray();
    expect( $result )->not->toContain( static fn ( $item ) => 3 === $item['id'] ); // Item with null age

    // LesserThan with null should return false
    $result = $collection->where( 'age', ComparisonEnum::LesserThan, 35 )->toArray();
    expect( $result )
        ->toHaveCount( 2 )
        ->and( $result[0]['id'] )
        ->toBe( 1 )
        ->and( $result[1]['id'] )
        ->toBe( 2 )
    ; // Only items with non-null ages < 35

    // Contains with null should return false
    $result = $collection->where( 'name', ComparisonEnum::Contains, 'Jo' )->toArray();
    expect( $result )
        ->toHaveCount( 1 )
        ->and( $result[0]['id'] )
        ->toBe( 1 )
    ;

    // Contains with null field should return false
    $result = $collection->where( 'name', ComparisonEnum::Contains, 'Bob' )->toArray();
    expect( $result )
        ->toHaveCount( 1 )
        ->and( $result[0]['id'] )
        ->toBe( 3 )
        ->and( $result[0]['name'] )
        ->toBe( 'Bob' )
    ;
} );

// Test null value returns true for IsNotInt, IsNotFloat, IsNotNumeric operations
it( 'returns true for IsNotInt, IsNotFloat, IsNotNumeric operations with null values', static function (): void {
    $collection = Filtron::make( [
        ['id' => 1, 'value' => null],
        ['id' => 2, 'value' => 42],
        ['id' => 3, 'value' => 42.5], // This is considered int by filter_var
        ['id' => 4, 'value' => 'string'],
    ] );

    // Null is not an int
    $result = $collection->where( 'value', ComparisonEnum::IsNotInt )->toArray();
    expect( $result )->toHaveCount( 3 ); // Items with id 1 (null), 3 (42.5 float), and 4 (string)
    $ids = array_column( $result, 'id' );
    expect( $ids )
        ->toContain( 1 )
        ->and( $ids )
        ->toContain( 3 )
        ->and( $ids )
        ->toContain( 4 )
    ; // null
    // 42.5 (float)
    // string

    // Null is not a float
    $result = $collection->where( 'value', ComparisonEnum::IsNotFloat )->toArray();
    expect( $result )->toHaveCount( 2 ); // Items with id 1 (null) and 4 (string)
    $ids = array_column( $result, 'id' );
    expect( $ids )
        ->toContain( 1 )
        ->and( $ids )
        ->toContain( 4 )
    ; // null
    // string

    // Null is not numeric
    $result = $collection->where( 'value', ComparisonEnum::IsNotNumeric )->toArray();
    expect( $result )->toHaveCount( 2 ); // Items with id 1 (null) and 4 (string)
    $ids = array_column( $result, 'id' );
    expect( $ids )
        ->toContain( 1 )
        ->and( $ids )
        ->toContain( 4 )
    ; // null
    // string

    // Only numeric values are NOT not-numeric
    $result = $collection->where( 'value', ComparisonEnum::IsNumeric )->toArray();
    expect( $result )->toHaveCount( 2 ); // Items with id 2 (42 int) and 3 (42.5 float)
    $ids = array_column( $result, 'id' );
    expect( $ids )
        ->toContain( 2 )
        ->and( $ids )
        ->toContain( 3 )
    ; // 42
    // 42.5
} );

// Test null value returns appropriate results for IsNull and IsNotNull operations
it( 'returns appropriate results for IsNull and IsNotNull operations with null values', static function (): void {
    $collection = Filtron::make( [
        ['id' => 1, 'name' => 'John'],
        ['id' => 2, 'name' => null],
        ['id' => 3, 'name' => 'Bob'],
        ['id' => 4, 'name' => null],
    ] );

    // IsNull should return items where the field is null
    $result = $collection->whereNull( 'name' )->toArray();
    expect( $result )
        ->toHaveCount( 2 )
        ->and( $result[0]['id'] )
        ->toBe( 2 )
        ->and( $result[1]['id'] )
        ->toBe( 4 )
    ;

    // IsNotNull should return items where the field is not null
    $result = $collection->whereNotNull( 'name' )->toArray();
    expect( $result )
        ->toHaveCount( 2 )
        ->and( $result[0]['id'] )
        ->toBe( 1 )
        ->and( $result[1]['id'] )
        ->toBe( 3 )
    ;

    // Using the enum directly
    $result = $collection->where( 'name', ComparisonEnum::IsNull )->toArray();
    expect( $result )
        ->toHaveCount( 2 )
        ->and( $result[0]['id'] )
        ->toBe( 2 )
        ->and( $result[1]['id'] )
        ->toBe( 4 )
    ;

    $result = $collection->where( 'name', ComparisonEnum::IsNotNull )->toArray();
    expect( $result )
        ->toHaveCount( 2 )
        ->and( $result[0]['id'] )
        ->toBe( 1 )
        ->and( $result[1]['id'] )
        ->toBe( 3 )
    ;
} );

// Test that null values are sorted last regardless of sort direction
it( 'sorts null values last regardless of sort direction', static function (): void {
    $collection = Filtron::make( [
        ['id' => 1, 'name' => 'John', 'age' => 25],
        ['id' => 2, 'name' => 'Alice', 'age' => null],
        ['id' => 3, 'name' => 'Bob', 'age' => 30],
        ['id' => 4, 'name' => 'Charlie', 'age' => null],
        ['id' => 5, 'name' => 'David', 'age' => 20],
    ] );

    // Sort by age ascending - nulls should be last
    $result = $collection->orderBy( 'age', 'asc' )->toArray();
    expect( $result )
        ->toHaveCount( 5 )
        ->and( $result[0]['id'] )
        ->toBe( 5 )
        ->and( $result[1]['id'] )
        ->toBe( 1 )
        ->and( $result[2]['id'] )
        ->toBe( 3 )
        ->and( $result[3]['id'] )
        ->toBe( 2 )
        ->and( $result[4]['id'] )
        ->toBe( 4 )
    ;
    // David, age 20
    // John, age 25
    // Bob, age 30
    // Alice, age null
    // Charlie, age null

    // Sort by age descending - nulls should still be last
    $collection = Filtron::make( [
        ['id' => 1, 'name' => 'John', 'age' => 25],
        ['id' => 2, 'name' => 'Alice', 'age' => null],
        ['id' => 3, 'name' => 'Bob', 'age' => 30],
        ['id' => 4, 'name' => 'Charlie', 'age' => null],
        ['id' => 5, 'name' => 'David', 'age' => 20],
    ] );

    $result = $collection->orderBy( 'age', 'desc' )->toArray();
    expect( $result )
        ->toHaveCount( 5 )
        ->and( $result[0]['id'] )
        ->toBe( 3 )
        ->and( $result[1]['id'] )
        ->toBe( 1 )
        ->and( $result[2]['id'] )
        ->toBe( 5 )
        ->and( $result[3]['id'] )
        ->toBe( 2 )
        ->and( $result[4]['id'] )
        ->toBe( 4 )
    ;
    // Bob, age 30
    // John, age 25
    // David, age 20
    // Alice, age null
    // Charlie, age null

    // Test with string field
    $collection = Filtron::make( [
        ['id' => 1, 'name' => 'John'],
        ['id' => 2, 'name' => null],
        ['id' => 3, 'name' => 'Bob'],
        ['id' => 4, 'name' => null],
    ] );

    // Sort by name ascending - nulls should be last
    $result = $collection->orderBy( 'name', 'asc' )->toArray();
    expect( $result )
        ->toHaveCount( 4 )
        ->and( $result[0]['name'] )
        ->toBe( 'Bob' )
        ->and( $result[1]['name'] )
        ->toBe( 'John' )
        ->and( $result[2]['name'] )
        ->toBeNull()
        ->and( $result[3]['name'] )
        ->toBeNull()
    ;

    // Sort by name descending - nulls should still be last
    $collection = Filtron::make( [
        ['id' => 1, 'name' => 'John'],
        ['id' => 2, 'name' => null],
        ['id' => 3, 'name' => 'Bob'],
        ['id' => 4, 'name' => null],
    ] );

    $result = $collection->orderBy( 'name', 'desc' )->toArray();
    expect( $result )
        ->toHaveCount( 4 )
        ->and( $result[0]['name'] )
        ->toBe( 'John' )
        ->and( $result[1]['name'] )
        ->toBe( 'Bob' )
        ->and( $result[2]['name'] )
        ->toBeNull()
        ->and( $result[3]['name'] )
        ->toBeNull()
    ;
} );

// Test field validation with null values
it( 'validates fields with null values correctly', static function (): void {
    $collectionWithTypes = Filtron::make( [
        ['id' => 1, 'value' => 42],      // int
        ['id' => 2, 'value' => 42.5],    // float that may be considered int by filter_var
        ['id' => 3, 'value' => '42'],    // string that looks like int
        ['id' => 4, 'value' => null],    // null
        ['id' => 5, 'value' => 'text'],  // string
    ] );

    $result = $collectionWithTypes->where( 'value', ComparisonEnum::IsInt )->toArray();
    // Only item 1 has an actual int (42), item 2 (42.5) is float, item 3 ('42') is string but may be considered int
    // item 4 (null) is not an int, item 5 ('text') is not an int
    expect( $result )->toHaveCount( 2 ); // Items 1 and 3 ('42' string is considered int by filter_var)
    $ids = array_column( $result, 'id' );
    expect( $ids )
        ->toContain( 1 )
        ->and( $ids )
        ->toContain( 3 )
    ; // 42
    // '42' string

    // Check that null is not considered an int
    $result = $collectionWithTypes->where( 'value', ComparisonEnum::IsNotInt )->toArray();
    // Items that are not ints: 2 (42.5 float), 4 (null), 5 ('text' string)
    // Note: 42.5 might be considered an int by filter_var if it's a whole number
    $ids = array_column( $result, 'id' );
    expect( $ids )
        ->toContain( 4 )
        ->and( $ids )
        ->toContain( 5 )
        ->and( $ids )
        ->toContain( 2 )
    ; // null is not an int
    // 'text' is not an int
    // 42.5 is not an int
} );

// Test filtering operations with null values in the data
it( 'filters correctly with null values in the data', static function (): void {
    $collection = Filtron::make( [
        ['id' => 1, 'name' => 'John', 'status' => 'active'],
        ['id' => 2, 'name' => null, 'status' => 'inactive'],
        ['id' => 3, 'name' => 'Bob', 'status' => null],
        ['id' => 4, 'name' => null, 'status' => 'pending'],
        ['id' => 5, 'name' => 'Alice', 'status' => 'active'],
    ] );

    // Filter by non-null name
    $result = $collection->whereNotNull( 'name' )->toArray();
    expect( $result )->toHaveCount( 3 );
    $ids = array_column( $result, 'id' );
    expect( $ids )
        ->toContain( 1 )
        ->and( $ids )
        ->toContain( 3 )
        ->and( $ids )
        ->toContain( 5 )
    ; // John
    // Bob
    // Alice

    // Filter by null name
    $result = $collection->whereNull( 'name' )->toArray();
    expect( $result )->toHaveCount( 2 );
    $ids = array_column( $result, 'id' );
    expect( $ids )
        ->toContain( 2 )
        ->and( $ids )
        ->toContain( 4 )
    ; // null name
    // null name

    // Filter by non-null status
    $result = $collection->whereNotNull( 'status' )->toArray();
    expect( $result )->toHaveCount( 4 );
    $ids = array_column( $result, 'id' );
    expect( $ids )
        ->toContain( 1 )
        ->and( $ids )
        ->toContain( 2 )
        ->and( $ids )
        ->toContain( 4 )
        ->and( $ids )
        ->toContain( 5 )
    ; // active
    // inactive
    // pending
    // active

    // Filter by null status
    $result = $collection->whereNull( 'status' )->toArray();
    expect( $result )
        ->toHaveCount( 1 )
        ->and( $result[0]['id'] )
        ->toBe( 3 )
    ;
    // Bob, status is null

    // Complex filtering with multiple conditions - items where both name and status are not null
    $result = $collection
        ->whereNotNull( 'name' )
        ->whereNotNull( 'status' )
        ->toArray()
    ;
    expect( $result )->toHaveCount( 2 ); // John (id=1) and Alice (id=5) have both non-null name and status
    $ids = array_column( $result, 'id' );
    expect( $ids )
        ->toContain( 1 )
        ->and( $ids )
        ->toContain( 5 )
        ->and( $ids )->not->toContain( 3 )
        ->and( $ids )->not->toContain( 2 )
        ->and( $ids )->not->toContain( 4 ) // John, active
    ;
    // Alice, active
    // Bob has null status
    // Has null name
    // Has null name
} );

// Additional test to verify null handling in different comparison operations
it( 'verifies null handling in various comparison operations', static function (): void {
    $collection = Filtron::make( [
        ['id' => 1, 'value' => 10],
        ['id' => 2, 'value' => null],
        ['id' => 3, 'value' => 20],
        ['id' => 4, 'value' => null],
        ['id' => 5, 'value' => 5],
    ] );

    // GreaterThan - null values should not match
    $result = $collection->where( 'value', ComparisonEnum::GreaterThan, 8 )->toArray();
    expect( $result )->toHaveCount( 2 ); // Items 1 and 3
    $ids = array_column( $result, 'id' );
    expect( $ids )
        ->toContain( 1 )
        ->and( $ids )
        ->toContain( 3 )
        ->and( $ids )->not->toContain( 2 )
        ->and( $ids )->not->toContain( 4 )
    ;

    // LesserThan - null values should not match
    $result = $collection->where( 'value', ComparisonEnum::LesserThan, 15 )->toArray();
    expect( $result )->toHaveCount( 2 ); // Items 1 and 5
    $ids = array_column( $result, 'id' );
    expect( $ids )
        ->toContain( 1 )
        ->and( $ids )
        ->toContain( 5 )
        ->and( $ids )->not->toContain( 2 )
        ->and( $ids )->not->toContain( 4 )
    ;

    // Between - null values should not match
    $result = $collection->whereBetween( 'value', 5, 15 )->toArray();
    expect( $result )->toHaveCount( 2 ); // Items 1 and 5
    $ids = array_column( $result, 'id' );
    expect( $ids )
        ->toContain( 1 )
        ->and( $ids )
        ->toContain( 5 )
        ->and( $ids )->not->toContain( 2 )
        ->and( $ids )->not->toContain( 4 )
    ;

    // In - null values should not match
    $result = $collection->whereIn( 'value', [5, 10, 15] )->toArray();
    expect( $result )->toHaveCount( 2 ); // Items 1 and 5
    $ids = array_column( $result, 'id' );
    expect( $ids )
        ->toContain( 1 )
        ->and( $ids )
        ->toContain( 5 )
        ->and( $ids )->not->toContain( 2 )
        ->and( $ids )->not->toContain( 4 )
    ;

    // IsNumeric - null is not numeric
    $result = $collection->whereNumeric( 'value' )->toArray();
    expect( $result )->toHaveCount( 3 ); // Items 1, 3, and 5
    $ids = array_column( $result, 'id' );
    expect( $ids )
        ->toContain( 1 )
        ->and( $ids )
        ->toContain( 3 )
        ->and( $ids )
        ->toContain( 5 )
        ->and( $ids )->not->toContain( 2 )
        ->and( $ids )->not->toContain( 4 )
    ;

    // IsNotNumeric - null is not numeric (this should return true for null values)
    $collectionExtended = Filtron::make( [
        ['id' => 1, 'value' => 10],
        ['id' => 2, 'value' => null],
        ['id' => 3, 'value' => 'text'],
        ['id' => 4, 'value' => 20.5],
    ] );

    $result = $collectionExtended->whereIsNotNumeric( 'value' )->toArray();
    expect( $result )->toHaveCount( 2 ); // Items 2 (null) and 3 (text)
    $ids = array_column( $result, 'id' );
    expect( $ids )
        ->toContain( 2 )
        ->and( $ids )
        ->toContain( 3 )
        ->and( $ids )->not->toContain( 1 )
        ->and( $ids )->not->toContain( 4 )
    ;
} );
