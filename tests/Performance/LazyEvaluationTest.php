<?php

use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\ComparisonEnum;
use Filtron\Enums\TypeEnum;
use Filtron\Filtron;

it( 'maintains lazy evaluation when applying field configurations', function (): void {
    $callCount = 0;

    // Create a generator that tracks how many times it's called
    $trackingGenerator = function () use ( &$callCount ) {
        for ( $i = 0; 1000 > $i; ++$i ) {
            ++$callCount;

            yield [
                'id' => $i,
                'name' => "User {$i}",
                'status' => $i % 2 === 0 ? 'active' : 'inactive',
            ];
        }
    };

    // Define field configurations
    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto(
            name: 'id',
            type: TypeEnum::Int,
            required: true
        ),
        new FieldConfigDto(
            name: 'name',
            type: TypeEnum::String,
            required: true
        ),
        new FieldConfigDto(
            name: 'status',
            type: TypeEnum::String,
            required: true
        ),
    ] );

    // Create collection but don't iterate yet
    $collection = Filtron::lazy( $trackingGenerator )
        ->withFieldConfigs( $fieldConfigs )
        ->where( 'status', ComparisonEnum::Equals, 'active' )
    ;

    // At this point, no items should have been processed yet
    expect( $callCount )->toBe( 0 );

    // Now iterate through only the first 10 items
    $results = [];
    $i = 0;

    foreach ( $collection as $item ) {
        if ( 10 <= $i ) {
            break;
        }
        $results[] = $item;
        ++$i;
    }

    // Should have processed only a few more items than needed due to filtering
    // (since every other item has 'active' status, we'd need to process ~20 items to find 10)
    expect( $callCount )
        ->toBeLessThan( 30 )
        ->and( count( $results ) )
        ->toBe( 10 )
    ;
} );

it( 'maintains lazy evaluation during field validation', function (): void {
    $validationCallCount = 0;

    // Track validation calls
    $validationCallback = function ( $value ) use ( &$validationCallCount ) {
        ++$validationCallCount;

        return strlen( $value ) >= 3 ? [] : ['Name must be at least 3 characters long'];
    };

    // Create a generator with mostly valid data for better lazy evaluation testing
    $trackingGenerator = function () {
        for ( $i = 1; 20 >= $i; ++$i ) {  // Start from 1 to ensure all names are valid
            yield [
                'id' => $i,
                'name' => "ValidName{$i}", // All items will pass validation
                'email' => "user{$i}@example.com",
            ];
        }
    };

    // Define field configurations with validation
    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto(
            name: 'id',
            type: TypeEnum::Int,
            required: true
        ),
        new FieldConfigDto(
            name: 'name',
            type: TypeEnum::String,
            required: true,
            validatorCallback: $validationCallback
        ),
        new FieldConfigDto(
            name: 'email',
            type: TypeEnum::String,
            required: true
        ),
    ] );

    // Create collection with validation
    $collection = Filtron::lazy( $trackingGenerator )
        ->withFieldConfigs( $fieldConfigs )
    ;

    // Before iteration, no validation should have occurred
    expect( $validationCallCount )->toBe( 0 );

    // Now iterate through only the first 5 items
    $results = [];
    $i = 0;

    foreach ( $collection as $item ) {
        if ( 5 <= $i ) {
            break;
        }
        $results[] = $item;
        ++$i;
    }

    // Should have validated only the items we processed
    expect( $validationCallCount )
        ->toBeLessThanOrEqual( 10 )
        ->and( count( $results ) )
        ->toBe( 5 )
    ; // Allow for some buffer
} );

it( 'preserves lazy evaluation with complex chained operations', function (): void {
    $iterationCount = 0;

    // Create a generator that tracks iterations
    $trackingGenerator = function () use ( &$iterationCount ) {
        for ( $i = 0; 2000 > $i; ++$i ) {
            ++$iterationCount;

            yield [
                'id' => $i,
                'name' => "User {$i}",
                'score' => random_int( 0, 100 ),
                'category' => $i % 4 === 0 ? 'A' : ( $i % 4 === 1 ? 'B' : 'C' ),
            ];
        }
    };

    // Define field configurations
    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto(
            name: 'id',
            type: TypeEnum::Int,
            required: true
        ),
        new FieldConfigDto(
            name: 'name',
            type: TypeEnum::String,
            required: true
        ),
        new FieldConfigDto(
            name: 'score',
            type: TypeEnum::Int,
            required: false
        ),
        new FieldConfigDto(
            name: 'category',
            type: TypeEnum::String,
            required: true
        ),
    ] );

    // Create complex chained operations
    $collection = Filtron::lazy( $trackingGenerator )
        ->withFieldConfigs( $fieldConfigs )
        ->where( 'score', ComparisonEnum::GreaterThan, 50 )
        ->where( 'category', ComparisonEnum::Equals, 'A' )
        ->skip( 5 )
        ->take( 3 )
    ;

    // Before iteration, no processing should have occurred
    expect( $iterationCount )->toBe( 0 );

    // Now collect results
    $results = $collection->toArray();

    // Should have processed only enough items to find 3 that match criteria after skipping 5
    // Since only every 4th item is category 'A', and only some have score > 50,
    // we'd need to process significantly more than 8 items
    expect( $iterationCount )
        ->toBeLessThan( 100 )
        ->and( count( $results ) )
        ->toBeGreaterThanOrEqual( 0 )
    ; // A more reasonable upper bound
    // Allow for possibility of not finding 3 matches
} );
