<?php

use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\TypeEnum;
use Filtron\Services\DataValidatorService;

beforeEach( function (): void {
    // Common setup for tests
    $this->validFieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'name', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'age', type: TypeEnum::Int, required: true ),
        new FieldConfigDto( name: 'email', type: TypeEnum::String, required: false ),
        new FieldConfigDto( name: 'active', type: TypeEnum::Bool, required: false ),
    ] );

    $this->validatorService = new DataValidatorService( $this->validFieldConfigs );
} );

it( 'can be instantiated with FieldConfigCollection', function (): void {
    expect( $this->validatorService )
        ->toBeInstanceOf( DataValidatorService::class )
        ->and( $this->validatorService->getFieldConfigs() )
        ->toBeInstanceOf( FieldConfigCollection::class )
    ;
} );

it( 'validates a single item correctly', function (): void {
    $validItem = [
        'name' => 'John Doe',
        'age' => 30,
        'email' => 'john@example.com',
        'active' => true,
    ];

    $errors = $this->validatorService->validateItem( $validItem );

    expect( $errors )->toBeEmpty();
} );

it( 'returns errors for invalid item', function (): void {
    $invalidItem = [
        'name' => [], // Should be string (arrays are not valid strings)
        'age' => 'thirty', // Should be int
        'email' => [], // Should be string (arrays are not valid strings)
        'active' => 'not_bool', // Should be bool
    ];

    $errors = $this->validatorService->validateItem( $invalidItem );

    expect( $errors )
        ->toHaveKey( 'name' )
        ->toHaveKey( 'age' )
        ->toHaveKey( 'email' )
        ->toHaveKey( 'active' )
        ->and( $errors['name'] )
        ->toContain( "Field 'name' must be of type string." )
        ->and( $errors['age'] )
        ->toContain( "Field 'age' must be of type int." )
        ->and( $errors['email'] )
        ->toContain( "Field 'email' must be of type string." )
        ->and( $errors['active'] )
        ->toContain( "Field 'active' must be of type bool." )
    ;
} );

it( 'handles missing required fields', function (): void {
    $itemWithoutRequired = [
        'email' => 'john@example.com',
        'active' => true,
        // Missing 'name' and 'age' which are required
    ];

    $errors = $this->validatorService->validateItem( $itemWithoutRequired );

    expect( $errors )
        ->toHaveKey( 'name' )
        ->toHaveKey( 'age' )
        ->and( $errors['name'] )
        ->toContain( "Field 'name' is required and cannot be null." )
        ->and( $errors['age'] )
        ->toContain( "Field 'age' is required and cannot be null." )
    ;
} );

it( 'handles nullable fields correctly', function (): void {
    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'name', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'age', type: TypeEnum::Int, required: false, isNullable: true ),
    ] );

    $validatorService = new DataValidatorService( $fieldConfigs );

    $itemWithNullAge = [
        'name' => 'John Doe',
        'age' => null,
    ];

    $errors = $validatorService->validateItem( $itemWithNullAge );

    expect( $errors )->toBeEmpty();
} );

it( 'validates collection of items correctly', function (): void {
    $validItems = [
        [
            'name' => 'John Doe',
            'age' => 30,
            'email' => 'john@example.com',
            'active' => true,
        ],
        [
            'name' => 'Jane Smith',
            'age' => 25,
            'email' => 'jane@example.com',
            'active' => false,
        ],
    ];

    $errors = $this->validatorService->validateCollection( $validItems );

    expect( $errors )
        ->toBeArray()
        ->toHaveLength( 2 )
        ->and( $errors[0] )
        ->toBeEmpty()
        ->and( $errors[1] )
        ->toBeEmpty()
    ;
} );

it( 'returns errors for invalid items in collection', function (): void {
    $mixedItems = [
        [ // Valid item
            'name' => 'John Doe',
            'age' => 30,
            'email' => 'john@example.com',
            'active' => true,
        ],
        [ // Invalid item
            'name' => 123, // Wrong type
            'age' => 'thirty', // Wrong type
        ],
        [ // Another valid item
            'name' => 'Jane Smith',
            'age' => 25,
            'email' => 'jane@example.com',
            'active' => false,
        ],
    ];

    $errors = $this->validatorService->validateCollection( $mixedItems );

    expect( $errors )
        ->toBeArray()
        ->toHaveLength( 3 )
        ->and( $errors[0] )
        ->toBeEmpty()
        ->and( $errors[1] )->not->toBeEmpty()
        ->and( $errors[2] )
        ->toBeEmpty()
    ;

    // Valid item
    // Invalid item
    // Valid item
} );

it( 'returns only valid items from collection', function (): void {
    $mixedItems = [
        [ // Valid item
            'name' => 'John Doe',
            'age' => 30,
            'email' => 'john@example.com',
            'active' => true,
        ],
        [ // Invalid item
            'name' => 123, // Wrong type
            'age' => 'thirty', // Wrong type
        ],
        [ // Another valid item
            'name' => 'Jane Smith',
            'age' => 25,
            'email' => 'jane@example.com',
            'active' => false,
        ],
    ];

    $validItems = $this->validatorService->getValidItems( $mixedItems );

    expect( $validItems )
        ->toBeArray()
        ->toHaveLength( 2 )
        ->and( $validItems[0]['name'] )
        ->toBe( 'John Doe' )
        ->and( $validItems[1]['name'] )
        ->toBe( 'Jane Smith' )
    ;
} );

it( 'returns only invalid items with their errors', function (): void {
    $mixedItems = [
        [ // Valid item
            'name' => 'John Doe',
            'age' => 30,
            'email' => 'john@example.com',
            'active' => true,
        ],
        [ // Invalid item
            'name' => [], // Wrong type (array instead of string)
            'age' => 'thirty', // Wrong type
        ],
        [ // Another valid item
            'name' => 'Jane Smith',
            'age' => 25,
            'email' => 'jane@example.com',
            'active' => false,
        ],
    ];

    $invalidItemsWithErrors = $this->validatorService->getInvalidItemsWithErrors( $mixedItems );

    expect( $invalidItemsWithErrors )
        ->toBeArray()
        ->toHaveCount( 1 )
        ->and( $invalidItemsWithErrors )
        ->toHaveKey( 1 )
        ->and( $invalidItemsWithErrors[1] )
        ->toHaveKey( 'name' )
        ->and( $invalidItemsWithErrors[1] )
        ->toHaveKey( 'age' )
    ; // Only one invalid item

    // Index 1 is invalid
} );

it( 'checks if individual item is valid', function (): void {
    $validItem = [
        'name' => 'John Doe',
        'age' => 30,
        'email' => 'john@example.com',
        'active' => true,
    ];

    $invalidItem = [
        'name' => 123, // Wrong type
        'age' => 'thirty', // Wrong type
    ];

    expect( $this->validatorService->isItemValid( $validItem ) )
        ->toBeTrue()
        ->and( $this->validatorService->isItemValid( $invalidItem ) )
        ->toBeFalse()
    ;
} );

it( 'allows updating field configurations', function (): void {
    $newFieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'title', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'salary', type: TypeEnum::Float, required: false ),
    ] );

    $this->validatorService->setFieldConfigs( $newFieldConfigs );

    expect( $this->validatorService->getFieldConfigs() )->toBe( $newFieldConfigs );
} );

it( 'validates with updated field configurations', function (): void {
    $newFieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'title', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'salary', type: TypeEnum::Float, required: false ),
    ] );

    $this->validatorService->setFieldConfigs( $newFieldConfigs );

    $validItem = [
        'title' => 'Software Engineer',
        'salary' => 75000.00,
    ];

    $errors = $this->validatorService->validateItem( $validItem );

    expect( $errors )->toBeEmpty();
} );

it( 'returns errors when validating with updated field configurations', function (): void {
    $newFieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'title', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'salary', type: TypeEnum::Float, required: false ),
    ] );

    $this->validatorService->setFieldConfigs( $newFieldConfigs );

    $invalidItem = [
        'title' => [], // Should be string (array instead of string)
        'salary' => 'not_a_float', // Should be float
    ];

    $errors = $this->validatorService->validateItem( $invalidItem );

    expect( $errors )
        ->toHaveKey( 'title' )
        ->toHaveKey( 'salary' )
        ->and( $errors['title'] )
        ->toContain( "Field 'title' must be of type string." )
        ->and( $errors['salary'] )
        ->toContain( "Field 'salary' must be of type float." )
    ;
} );

it( 'handles empty collection gracefully', function (): void {
    $emptyCollection = [];

    $errors = $this->validatorService->validateCollection( $emptyCollection );
    $validItems = $this->validatorService->getValidItems( $emptyCollection );
    $invalidItemsWithErrors = $this->validatorService->getInvalidItemsWithErrors( $emptyCollection );

    expect( $errors )
        ->toBeEmpty()
        ->and( $validItems )
        ->toBeEmpty()
        ->and( $invalidItemsWithErrors )
        ->toBeEmpty()
    ;
} );

it( 'handles items with missing optional fields', function (): void {
    $itemWithMissingOptional = [
        'name' => 'John Doe',
        'age' => 30,
        // Missing 'email' and 'active' which are optional
    ];

    $errors = $this->validatorService->validateItem( $itemWithMissingOptional );

    expect( $errors )->toBeEmpty();
} );

it( 'handles items with extra fields not in config', function (): void {
    $itemWithExtraFields = [
        'name' => 'John Doe',
        'age' => 30,
        'email' => 'john@example.com',
        'active' => true,
        'extra_field' => 'should_be_ignored',
        'another_extra' => 123,
    ];

    $errors = $this->validatorService->validateItem( $itemWithExtraFields );

    expect( $errors )->toBeEmpty();
} );

it( 'works with custom validators', function (): void {
    $customValidator = static fn ( $value ) => 'invalid' !== $value ? true : 'Value cannot be "invalid"';

    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'status', type: TypeEnum::String, required: true, validator: $customValidator ),
    ] );

    $validatorService = new DataValidatorService( $fieldConfigs );

    // Valid item
    $validItem = ['status' => 'active'];
    expect( $validatorService->isItemValid( $validItem ) )->toBeTrue();

    // Invalid item
    $invalidItem = ['status' => 'invalid'];
    expect( $validatorService->isItemValid( $invalidItem ) )->toBeFalse();

    $errors = $validatorService->validateItem( $invalidItem );
    expect( $errors['status'] )->toContain( 'Value cannot be "invalid"' );
} );

it( 'handles null values for non-required fields', function (): void {
    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'name', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'description', type: TypeEnum::String, required: false ),
    ] );

    $validatorService = new DataValidatorService( $fieldConfigs );

    $itemWithNullDescription = [
        'name' => 'Test Item',
        'description' => null,
    ];

    $errors = $validatorService->validateItem( $itemWithNullDescription );

    expect( $errors )->toBeEmpty();
} );

it( 'handles deeply nested field configurations', function (): void {
    // Though the service doesn't handle nested fields directly, it validates them as plain strings
    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'user.name.first', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'user.name.last', type: TypeEnum::String, required: true ),
    ] );

    $validatorService = new DataValidatorService( $fieldConfigs );

    $validItem = [
        'user.name.first' => 'John',
        'user.name.last' => 'Doe',
    ];

    $errors = $validatorService->validateItem( $validItem );

    expect( $errors )->toBeEmpty();

    $invalidItem = [
        'user.name.first' => [], // Should be string (array instead of string)
        'user.name.last' => 'Doe',
    ];

    $errors = $validatorService->validateItem( $invalidItem );

    expect( $errors )->toHaveKey( 'user.name.first' );
} );
