<?php

use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\ComparisonEnum;
use Filtron\Enums\TypeEnum;
use Filtron\Filtron;
use Filtron\Support\DataLoader;

test( 'DataLoader to Filtron integration works correctly', function (): void {
    $loader = new DataLoader();

    // Define field configurations for validation
    $idConfig = new FieldConfigDto( name: 'id', type: TypeEnum::Int, required: true );
    $nameConfig = new FieldConfigDto( name: 'name', type: TypeEnum::String, required: true );
    $emailConfig = new FieldConfigDto(
        name: 'email',
        type: TypeEnum::String,
        required: true,
        validatorCallback: static fn ( $value ) => str_contains( $value, '@' ) ? true : 'Email must contain @ symbol'
    );

    // Add field configurations to the loader
    $loader
        ->addField( $idConfig, static fn ( $obj ) => $obj['id'] ?? null )
        ->addField( $nameConfig, static fn ( $obj ) => $obj['name'] ?? null )
        ->addField( $emailConfig, static fn ( $obj ) => $obj['email'] ?? null )
    ;

    // Add valid and invalid data
    $validData = [
        ['id' => 1, 'name' => 'John Doe', 'email' => 'john@example.com'],
        ['id' => 2, 'name' => 'Jane Smith', 'email' => 'jane@example.com'],
    ];

    $invalidData = [
        ['id' => 3, 'name' => 'Bob', 'email' => 'invalid-email'], // invalid email
        ['id' => 'invalid', 'name' => 'Alice', 'email' => 'alice@example.com'], // invalid id type
    ];

    // Add data to loader
    foreach ( $validData as $item ) {
        $loader->addData( $item );
    }

    foreach ( $invalidData as $item ) {
        $loader->addData( $item );
    }

    // Should have valid data processed
    $processedData = $loader->getData();
    expect( $processedData )->toHaveCount( 2 ); // Only 2 valid items

    // Should have structured errors for invalid data
    $structuredErrors = $loader->getStructuredErrors();
    expect( $structuredErrors )->toHaveCount( 2 ); // 2 invalid items

    // Validate that the processed data can be used with Filtron
    $collection = Filtron::make( $processedData );

    // Test filtering on the validated data
    $result = $collection
        ->where( 'name', ComparisonEnum::Contains, 'John' )
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 1 )
        ->and( $result[0]['name'] )
        ->toEqual( 'John Doe' )
    ;

    // Test sorting on the validated data
    $sortedResult = $collection
        ->orderBy( 'id', 'desc' )
        ->toArray()
    ;

    expect( $sortedResult[0]['id'] )
        ->toEqual( 2 )
        ->and( $sortedResult[1]['id'] )
        ->toEqual( 1 )
    ;
} );

test( 'DataLoader maintains data format compatibility with Filtron', function (): void {
    $loader = new DataLoader();

    // Define a configuration
    $config = new FieldConfigDto( name: 'value', type: TypeEnum::Int, required: true );

    // Add the configuration
    $loader->addField( $config, static fn ( $obj ) => $obj['value'] ?? null );

    // Add some data
    $testData = [
        ['value' => 10],
        ['value' => 20],
        ['value' => 'invalid'], // This will be filtered out
        ['value' => 30],
    ];

    foreach ( $testData as $item ) {
        $loader->addData( $item );
    }

    // Get processed data
    $processedData = $loader->getData();

    // Verify that the processed data matches expected format for Filtron
    expect( $processedData )
        ->toHaveCount( 3 )
        ->and( $processedData[0] )
        ->toBeArray()
        ->and( $processedData[0] )
        ->toHaveKey( 'value' )
        ->and( $processedData[0]['value'] )
        ->toBeInt()
    ; // 3 valid items

    // Verify it can be processed with Filtron
    $collection = Filtron::make( $processedData );
    $result = $collection->where( 'value', ComparisonEnum::GreaterThan, 15 )->toArray();

    expect( $result )
        ->toHaveCount( 2 )
        ->and( $result[0]['value'] )
        ->toBeGreaterThan( 15 )
    ;
} );

test( 'DataLoader validation prevents invalid data from reaching Filtron', function (): void {
    $loader = new DataLoader();

    // Define strict configuration
    $config = new FieldConfigDto(
        name: 'score',
        type: TypeEnum::Int,
        required: true,
        isNullable: static fn ( $value ) => 0 <= $value && 100 >= $value ? true : 'Score must be between 0 and 100',
        validatorCallback: static fn ( $value ) => 0 <= $value && 100 >= $value ? true : 'Score must be between 0 and 100'
    );

    $loader->addField( $config, static fn ( $obj ) => $obj['score'] ?? null );

    // Mix of valid and invalid data
    $testData = [
        ['score' => 85],
        ['score' => -10],      // Invalid: below range
        ['score' => 150],      // Invalid: above range
        ['score' => 92],
        ['score' => 'abc'],    // Invalid: not an int
    ];

    foreach ( $testData as $item ) {
        $loader->addData( $item );
    }

    // Only valid items should be in the processed data
    $processedData = $loader->getData();
    expect( $processedData )->toHaveCount( 2 );

    // All processed items should have valid scores
    foreach ( $processedData as $item ) {
        expect( $item['score'] )
            ->toBeInt()
            ->and( $item['score'] )
            ->toBeGreaterThanOrEqual( 0 )
            ->and( $item['score'] )
            ->toBeLessThanOrEqual( 100 )
        ;
    }

    // Test that processed data works with Filtron filtering
    $collection = Filtron::make( $processedData );
    $highScores = $collection->where( 'score', ComparisonEnum::GreaterThan, 90 )->toArray();

    expect( $highScores )
        ->toHaveCount( 1 )
        ->and( $highScores[0]['score'] )
        ->toEqual( 92 )
    ;
} );

test( 'DataLoader structured errors provide detailed information for debugging', function (): void {
    $loader = new DataLoader();

    // Define configurations with different validation rules
    $idConfig = new FieldConfigDto( name: 'id', type: TypeEnum::Int, required: true );
    $nameConfig = new FieldConfigDto(
        name: 'name',
        type: TypeEnum::String,
        required: true,
        isNullable: static fn ( $value ) => strlen( $value ) >= 2 ? true : 'Name must be at least 2 characters',
        validatorCallback: static fn ( $value ) => strlen( $value ) >= 2 ? true : 'Name must be at least 2 characters'
    );
    $emailConfig = new FieldConfigDto(
        name: 'email',
        type: TypeEnum::String,
        required: true,
        isNullable: static fn ( $value ) => str_contains( $value, '@' ) ? true : 'Email must contain @ symbol',
        validatorCallback: static fn ( $value ) => str_contains( $value, '@' ) ? true : 'Email must contain @ symbol'
    );

    $loader
        ->addField( $idConfig, static fn ( $obj ) => $obj['id'] ?? null )
        ->addField( $nameConfig, static fn ( $obj ) => $obj['name'] ?? null )
        ->addField( $emailConfig, static fn ( $obj ) => $obj['email'] ?? null )
    ;

    // Add data with various validation issues
    $testData = [
        [
            'id' => 1,
            'name' => 'A',        // Too short name
            'email' => 'test@example.com',
        ],
        [
            'id' => 2,
            'name' => 'Valid Name',
            'email' => 'invalid',    // Invalid email
        ],
        [
            'id' => 'not an int', // Invalid type
            'name' => 'Valid Name',
            'email' => 'valid@example.com',
        ],
    ];

    foreach ( $testData as $item ) {
        $loader->addData( $item );
    }

    // Should have 3 validation errors (one for each item)
    $structuredErrors = $loader->getStructuredErrors();
    expect( $structuredErrors )->toHaveCount( 3 );

    // Check the first error details
    $firstError = $structuredErrors[0];
    expect( $firstError->getOriginalObject() )
        ->toEqual( [
            'id' => 1,
            'name' => 'A',
            'email' => 'test@example.com',
        ] )
        ->and( $firstError->hasFieldError( 'name' ) )
        ->toBeTrue()
        ->and( $firstError->getFieldErrorMessages( 'name' ) )
        ->toContain( 'Name must be at least 2 characters' )
    ;

    // Should have only 0 valid items (since all had errors)
    $processedData = $loader->getData();
    expect( $processedData )->toHaveCount( 0 );

    // The validated data can still be processed with Filtron (even if empty)
    $collection = Filtron::make( $processedData );
    expect( $collection->count() )->toEqual( 0 );
} );
