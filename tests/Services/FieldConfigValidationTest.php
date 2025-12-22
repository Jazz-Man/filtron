<?php

use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\TypeEnum;
use Filtron\Services\DataValidatorService;

// Test the DataValidatorService's ability to work with FieldConfigCollection
it( 'validates items using DataValidatorService', function (): void {
    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'name', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'age', type: TypeEnum::Int, required: false ),
    ] );

    $validatorService = new DataValidatorService( $fieldConfigs );

    // Valid item
    $validItem = ['name' => 'John', 'age' => 30];
    $errors = $validatorService->validateItem( $validItem );
    expect( $errors )->toBeEmpty();

    // Invalid item
    $invalidItem = ['name' => null, 'age' => 'invalid'];
    $errors = $validatorService->validateItem( $invalidItem );
    expect( $errors['name'] )->not->toBeEmpty()
        ->and( $errors['age'] )->not->toBeEmpty()
    ;
} );

// Test validateOnly functionality using DataValidatorService
it( 'validates items and returns only valid ones', function (): void {
    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'name', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'age', type: TypeEnum::Int, required: false ),
    ] );

    $data = [
        ['name' => 'John', 'age' => 30], // Valid
        ['name' => 'Jane', 'age' => 'invalid'], // Invalid age
        ['name' => null, 'age' => 25], // Invalid name (null, but required)
        ['name' => 'Bob', 'age' => 35], // Valid
    ];

    $validatorService = new DataValidatorService( $fieldConfigs );
    $validItems = [];

    foreach ( $data as $item ) {
        if ( $validatorService->isItemValid( $item ) ) {
            $validItems[] = $item;
        }
    }

    expect( $validItems )
        ->toHaveCount( 2 )
        ->and( $validItems[0]['name'] )
        ->toBe( 'John' )
        ->and( $validItems[1]['name'] )
        ->toBe( 'Bob' )
    ;
} );

// Test validateInvalid functionality using DataValidatorService
it( 'validates items and returns only invalid ones', function (): void {
    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'name', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'age', type: TypeEnum::Int, required: false ),
    ] );

    $data = [
        ['name' => 'John', 'age' => 30], // Valid
        ['name' => 'Jane', 'age' => 'invalid'], // Invalid age
        ['name' => null, 'age' => 25], // Invalid name (null, but required)
        ['name' => 'Bob', 'age' => 35], // Valid
    ];

    $validatorService = new DataValidatorService( $fieldConfigs );
    $invalidItems = [];

    foreach ( $data as $item ) {
        if ( ! $validatorService->isItemValid( $item ) ) {
            $errors = $validatorService->validateItem( $item );
            $itemWithErrors = $item;
            $itemWithErrors['_validation_errors'] = $errors;
            $invalidItems[] = $itemWithErrors;
        }
    }

    expect( $invalidItems )
        ->toHaveCount( 2 )
        ->and( $invalidItems[0]['name'] )
        ->toBe( 'Jane' )
        ->and( $invalidItems[1]['name'] )
        ->toBeNull()
        ->and( $invalidItems[0]['_validation_errors']['age'] )->not->toBeEmpty()
        ->and(
            $invalidItems[1]['_validation_errors']['name']
        )->not->toBeEmpty()
    ;
} );

// Test field-level validation using DataValidatorService
it( 'validates individual fields correctly', function (): void {
    $fieldConfig = new FieldConfigDto(
        name: 'age',
        type: TypeEnum::Int,
        required: true
    );

    $fieldConfigs = new FieldConfigCollection( [$fieldConfig] );
    $validatorService = new DataValidatorService( $fieldConfigs );

    // Valid value
    $errors = $validatorService->validateItem( ['age' => 25] );
    expect( $errors['age'] )->toBeEmpty();

    // Invalid value
    $errors = $validatorService->validateItem( ['age' => 'invalid'] );
    expect( $errors['age'] )->not->toBeEmpty()
        ->and( $errors['age'][0] )
        ->toContain( 'must be of type int' )
    ;

    // Required but null
    $errors = $validatorService->validateItem( ['age' => null] );
    expect( $errors['age'] )->not->toBeEmpty()
        ->and( $errors['age'][0] )
        ->toContain( 'is required' )
    ;
} );

// Test custom validation function in FieldConfigDto
it( 'supports custom validation functions', function (): void {
    $emailValidator = function ( $value ) {
        if ( ! filter_var( $value, FILTER_VALIDATE_EMAIL ) ) {
            return 'Email format is invalid';
        }

        return true;
    };

    $fieldConfig = new FieldConfigDto(
        name: 'email',
        type: TypeEnum::String,
        required: true,
        validator: $emailValidator
    );

    $fieldConfigs = new FieldConfigCollection( [$fieldConfig] );
    $validatorService = new DataValidatorService( $fieldConfigs );

    // Valid email
    $errors = $validatorService->validateItem( ['email' => 'test@example.com'] );
    expect( $errors['email'] )->toBeEmpty();

    // Invalid email
    $errors = $validatorService->validateItem( ['email' => 'invalid-email'] );
    expect( $errors['email'] )->not->toBeEmpty()
        ->and( $errors['email'][0] )
        ->toBe( 'Email format is invalid' )
    ;
} );

// Test nullable fields
it( 'handles nullable fields correctly', function (): void {
    $fieldConfig = new FieldConfigDto(
        name: 'optional_field',
        type: TypeEnum::String,
        required: false,
        isNullable: true
    );

    $fieldConfigs = new FieldConfigCollection( [$fieldConfig] );
    $validatorService = new DataValidatorService( $fieldConfigs );

    // Null value should be valid for nullable field
    $errors = $validatorService->validateItem( ['optional_field' => null] );
    expect( $errors['optional_field'] )->toBeEmpty();

    // Non-null value should also be valid
    $errors = $validatorService->validateItem( ['optional_field' => 'some value'] );
    expect( $errors['optional_field'] )->toBeEmpty();
} );

// Test required but nullable fields
it( 'handles required but nullable fields', function (): void {
    $fieldConfig = new FieldConfigDto(
        name: 'nullable_required_field',
        type: TypeEnum::String,
        required: true,
        isNullable: true
    );

    $fieldConfigs = new FieldConfigCollection( [$fieldConfig] );
    $validatorService = new DataValidatorService( $fieldConfigs );

    // Null value should be valid for required but nullable field
    $errors = $validatorService->validateItem( ['nullable_required_field' => null] );
    expect( $errors['nullable_required_field'] )->toBeEmpty();

    // Non-null value should also be valid
    $errors = $validatorService->validateItem( ['nullable_required_field' => 'some value'] );
    expect( $errors['nullable_required_field'] )->toBeEmpty();
} );

// Test required and non-nullable fields with null value
it( 'rejects null values for required and non-nullable fields', function (): void {
    $fieldConfig = new FieldConfigDto(
        name: 'required_non_nullable_field',
        type: TypeEnum::String,
        required: true,
        isNullable: false
    );

    $fieldConfigs = new FieldConfigCollection( [$fieldConfig] );
    $validatorService = new DataValidatorService( $fieldConfigs );

    // Null value should cause validation error
    $errors = $validatorService->validateItem( ['required_non_nullable_field' => null] );
    expect( $errors['required_non_nullable_field'] )->not->toBeEmpty()
        ->and( $errors['required_non_nullable_field'][0] )
        ->toContain( 'is required and cannot be null' )
    ;
} );
