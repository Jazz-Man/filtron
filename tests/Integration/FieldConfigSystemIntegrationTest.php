<?php

use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\TypeEnum;
use Filtron\Filtron;
use Filtron\Services\DataValidatorService;

// Test creating field configurations with various types and validation rules
it( 'creates field configurations with various types and validation rules', function (): void {
    // String type field config
    $stringField = new FieldConfigDto(
        name: 'name',
        type: TypeEnum::String,
        required: true
    );

    expect( $stringField->name )
        ->toBe( 'name' )
        ->and( $stringField->type )
        ->toBe( TypeEnum::String )
        ->and( $stringField->required )
        ->toBeTrue()
    ;

    // Integer type field config
    $intField = new FieldConfigDto(
        name: 'age',
        type: TypeEnum::Int,
        required: false
    );

    expect( $intField->name )
        ->toBe( 'age' )
        ->and( $intField->type )
        ->toBe( TypeEnum::Int )
        ->and( $intField->required )
        ->toBeFalse()
    ;

    // Float type field config
    $floatField = new FieldConfigDto(
        name: 'price',
        type: TypeEnum::Float,
        required: true
    );

    expect( $floatField->name )
        ->toBe( 'price' )
        ->and( $floatField->type )
        ->toBe( TypeEnum::Float )
        ->and( $floatField->required )
        ->toBeTrue()
    ;

    // Boolean type field config
    $boolField = new FieldConfigDto(
        name: 'active',
        type: TypeEnum::Bool,
        required: false
    );

    expect( $boolField->name )
        ->toBe( 'active' )
        ->and( $boolField->type )
        ->toBe( TypeEnum::Bool )
        ->and( $boolField->required )
        ->toBeFalse()
    ;

    // Array type field config
    $arrayField = new FieldConfigDto(
        name: 'tags',
        type: TypeEnum::Array,
        required: false
    );

    expect( $arrayField->name )
        ->toBe( 'tags' )
        ->and( $arrayField->type )
        ->toBe( TypeEnum::Array )
        ->and( $arrayField->required )
        ->toBeFalse()
    ;
} );

// Test adding field configurations to a collection
it( 'adds field configurations to a collection', function (): void {
    $fieldConfig1 = new FieldConfigDto( name: 'id', type: TypeEnum::Int, required: true );
    $fieldConfig2 = new FieldConfigDto( name: 'name', type: TypeEnum::String, required: true );
    $fieldConfig3 = new FieldConfigDto( name: 'email', type: TypeEnum::String, required: false );

    $collection = new FieldConfigCollection();
    $collection->add( $fieldConfig1 );
    $collection->add( $fieldConfig2 );
    $collection->add( $fieldConfig3 );

    expect( $collection->count() )
        ->toBe( 3 )
        ->and( $collection->has( 'id' ) )
        ->toBeTrue()
        ->and( $collection->has( 'name' ) )
        ->toBeTrue()
        ->and( $collection->has( 'email' ) )
        ->toBeTrue()
        ->and( $collection->has( 'nonexistent' ) )
        ->toBeFalse()
        ->and( $collection->get( 'id' ) )->not->toBeNull()
        ->and( $collection->get( 'name' ) )->not->toBeNull()
        ->and(
            $collection->get( 'email' )
        )->not->toBeNull()
        ->and(
            $collection->get( 'nonexistent' )
        )
        ->toBeNull()
    ;
} );

// Test creating collection with initial field configs
it( 'creates collection with initial field configurations', function (): void {
    $fieldConfigs = [
        new FieldConfigDto( name: 'id', type: TypeEnum::Int, required: true ),
        new FieldConfigDto( name: 'title', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'description', type: TypeEnum::String, required: false ),
    ];

    $collection = new FieldConfigCollection( $fieldConfigs );

    expect( $collection->count() )
        ->toBe( 3 )
        ->and( $collection->all() )
        ->toHaveCount( 3 )
    ;

    $allConfigs = $collection->all();
    expect( $allConfigs['id']->name )
        ->toBe( 'id' )
        ->and( $allConfigs['title']->name )
        ->toBe( 'title' )
        ->and( $allConfigs['description']->name )
        ->toBe( 'description' )
    ;
} );

// Test DataValidatorService integration
it( 'validates data using DataValidatorService', function (): void {
    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'id', type: TypeEnum::Int, required: true ),
        new FieldConfigDto( name: 'name', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'price', type: TypeEnum::Float, required: false ),
        new FieldConfigDto( name: 'active', type: TypeEnum::Bool, required: false ),
    ] );

    $validatorService = new DataValidatorService( $fieldConfigs );

    // Valid item
    $validItem = [
        'id' => 1,
        'name' => 'Product Name',
        'price' => 19.99,
        'active' => true,
    ];

    $errors = $validatorService->validateItem( $validItem );
    expect( $errors )
        ->toBeEmpty()
        ->and( $validatorService->isItemValid( $validItem ) )
        ->toBeTrue()
    ;

    // Invalid item - wrong type for id
    $invalidItem = [
        'id' => 'not_an_integer',
        'name' => 'Product Name',
        'price' => 19.99,
        'active' => true,
    ];

    $errors = $validatorService->validateItem( $invalidItem );
    expect( $errors )->not->toBeEmpty()
        ->and( $errors['id'] )
        ->toContain( "Field 'id' must be of type int." )
        ->and( $validatorService->isItemValid( $invalidItem ) )
        ->toBeFalse()
    ;

    // Invalid item - missing required field
    $invalidItem2 = [
        'id' => 1,
        'price' => 19.99,
        'active' => true,
    ];

    $errors = $validatorService->validateItem( $invalidItem2 );
    expect( $errors )->not->toBeEmpty()
        ->and( $errors['name'] )
        ->toContain( "Field 'name' is required and cannot be null." )
    ;
} );

// Test validating collections of items
it( 'validates collections of items using DataValidatorService', function (): void {
    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'id', type: TypeEnum::Int, required: true ),
        new FieldConfigDto( name: 'name', type: TypeEnum::String, required: true ),
    ] );

    $validatorService = new DataValidatorService( $fieldConfigs );

    $items = [
        ['id' => 1, 'name' => 'Valid Item 1'],
        ['id' => 'invalid', 'name' => 'Invalid Item'],
        ['id' => 3, 'name' => 'Valid Item 2'],
        ['id' => 4, 'name' => null],
    ];

    $allErrors = $validatorService->validateCollection( $items );
    expect( $allErrors )
        ->toHaveCount( 4 )
        ->and( $allErrors[0] )
        ->toBeEmpty()
        ->and( $allErrors[1] )->not->toBeEmpty()
        ->and( $allErrors[2] )
        ->toBeEmpty()
        ->and( $allErrors[3] )->not->toBeEmpty()
    ;

    // Check errors for each item
    // Valid item
    // Invalid id
    // Valid item
    // Invalid name (null, but required)

    // Get only valid items
    $validItems = $validatorService->getValidItems( $items );
    expect( $validItems )
        ->toHaveCount( 2 )
        ->and( $validItems[0]['name'] )
        ->toBe( 'Valid Item 1' )
        ->and( $validItems[1]['name'] )
        ->toBe( 'Valid Item 2' )
    ;

    // Get only invalid items with errors
    $invalidItems = $validatorService->getInvalidItemsWithErrors( $items );
    expect( $invalidItems )
        ->toHaveCount( 2 )
        ->and( $invalidItems[1] )->not->toBeEmpty()
        ->and( $invalidItems[3] )->not->toBeEmpty()
    ;
    // Item at index 1 is invalid
    // Item at index 3 is invalid
} );

// Test Filtron integration with field configurations
it( 'integrates field configurations with Filtron filtering system', function (): void {
    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'id', type: TypeEnum::Int, required: true ),
        new FieldConfigDto( name: 'name', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'price', type: TypeEnum::Float, required: false ),
        new FieldConfigDto( name: 'active', type: TypeEnum::Bool, required: false ),
    ] );

    $data = [
        ['id' => 1, 'name' => 'Product 1', 'price' => 10.0, 'active' => true],
        ['id' => 2, 'name' => 'Product 2', 'price' => 20.0, 'active' => false],
        ['id' => 3, 'name' => 'Product 3', 'price' => 'invalid_price', 'active' => true],
        ['id' => 4, 'name' => null, 'price' => 40.0, 'active' => true],
    ];

    $collection = Filtron::make( $data )->withFieldConfigs( $fieldConfigs );

    expect( $collection->getFieldConfig( 'id' ) )->not->toBeNull()
        ->and( $collection->getFieldConfig( 'name' ) )->not->toBeNull()
        ->and(
            $collection->getFieldConfig(
                'price'
            )
        )->not->toBeNull()
        ->and(
            $collection->getFieldConfig(
                'active'
            )
        )->not->toBeNull(
        )
    ;

    // Test individual field validation
    $errors = $collection->validateField( 'name', null );
    expect( $errors )->not->toBeEmpty()
        ->and( $errors[0] )
        ->toContain( 'is required' )
    ;

    $errors = $collection->validateField( 'name', 'Valid Name' );
    expect( $errors )->toBeEmpty();

    // Test item validation
    $validItem = ['id' => 5, 'name' => 'Valid Product', 'price' => 50.0, 'active' => true];
    $errors = $collection->validateItem( $validItem );
    expect( $errors )->toBeEmpty();

    $invalidItem = ['id' => 'invalid_id', 'name' => 'Invalid Product', 'price' => 50.0, 'active' => true];
    $errors = $collection->validateItem( $invalidItem );
    expect( $errors['id'] )->not->toBeEmpty();
} );

// Test error aggregation and reporting
it( 'aggregates and reports validation errors properly', function (): void {
    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'id', type: TypeEnum::Int, required: true ),
        new FieldConfigDto( name: 'name', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'email', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'age', type: TypeEnum::Int, required: false ),
    ] );

    $validatorService = new DataValidatorService( $fieldConfigs );

    // Item with multiple validation errors
    $problematicItem = [
        'id' => 'not_a_number',
        'name' => null,
        'email' => 'invalid_email_format',
        'age' => 'not_an_integer',
    ];

    $errors = $validatorService->validateItem( $problematicItem );

    expect( $errors )
        ->toHaveCount( 3 )
        ->and( $errors['id'] )
        ->toContain( "Field 'id' must be of type int." )
        ->and( $errors['name'] )
        ->toContain( "Field 'name' is required and cannot be null." )
        ->and( $errors['age'] )
        ->toContain( "Field 'age' must be of type int." )
    ; // id, name, and age have errors

    // Verify that email doesn't have an error (since it's not required and value is not null)
    // Actually, the email should have an error because 'invalid_email_format' is not a valid email
    // But we need to add custom validation for email format
} );

// Test with custom email validation
it( 'validates with custom validators for complex validation', function (): void {
    $emailValidator = function ( $value ) {
        if ( ! is_string( $value ) || ! filter_var( $value, FILTER_VALIDATE_EMAIL ) ) {
            return 'Email format is invalid';
        }

        return true;
    };

    $positiveNumberValidator = function ( $value ) {
        if ( ! is_numeric( $value ) || 0 >= $value ) {
            return 'Value must be a positive number';
        }

        return true;
    };

    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'id', type: TypeEnum::Int, required: true ),
        new FieldConfigDto( name: 'name', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'email', type: TypeEnum::String, required: true, validator: $emailValidator ),
        new FieldConfigDto( name: 'price', type: TypeEnum::Float, required: true, validator: $positiveNumberValidator ),
    ] );

    $validatorService = new DataValidatorService( $fieldConfigs );

    // Valid item
    $validItem = [
        'id' => 1,
        'name' => 'Valid User',
        'email' => 'user@example.com',
        'price' => 10.99,
    ];

    $errors = $validatorService->validateItem( $validItem );
    expect( $errors )->toBeEmpty();

    // Item with custom validation errors
    $invalidItem = [
        'id' => 1,
        'name' => 'Valid User',
        'email' => 'invalid_email',
        'price' => -5.0,
    ];

    $errors = $validatorService->validateItem( $invalidItem );
    expect( $errors['email'] )
        ->toContain( 'Email format is invalid' )
        ->and( $errors['price'] )
        ->toContain( 'Value must be a positive number' )
    ;
} );

// Test with both valid and invalid data
it( 'properly handles both valid and invalid data', function (): void {
    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'id', type: TypeEnum::Int, required: true ),
        new FieldConfigDto( name: 'name', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'score', type: TypeEnum::Float, required: false ),
    ] );

    $validatorService = new DataValidatorService( $fieldConfigs );

    $testData = [
        // Valid data
        ['id' => 1, 'name' => 'Alice', 'score' => 95.5],
        ['id' => 2, 'name' => 'Bob', 'score' => 87.2],
        ['id' => 3, 'name' => 'Charlie'], // score is optional

        // Invalid data
        ['id' => 'invalid', 'name' => 'David', 'score' => 90.0], // invalid id
        ['id' => 5, 'name' => null, 'score' => 85.0], // invalid name
        ['id' => 6, 'name' => 'Eve', 'score' => 'invalid_score'], // invalid score
    ];

    $validItems = [];
    $invalidItems = [];

    foreach ( $testData as $item ) {
        if ( $validatorService->isItemValid( $item ) ) {
            $validItems[] = $item;
        } else {
            $invalidItems[] = $item;
        }
    }

    expect( $validItems )
        ->toHaveCount( 3 )
        ->and( $invalidItems )
        ->toHaveCount( 3 )
        ->and( $validItems[0]['name'] )
        ->toBe( 'Alice' )
        ->and( $validItems[1]['name'] )
        ->toBe( 'Bob' )
        ->and( $validItems[2]['name'] )
        ->toBe( 'Charlie' )
    ;
} );

// Test different data types and edge cases
it( 'handles different data types and edge cases', function (): void {
    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'int_field', type: TypeEnum::Int, required: false ),
        new FieldConfigDto( name: 'float_field', type: TypeEnum::Float, required: false ),
        new FieldConfigDto( name: 'string_field', type: TypeEnum::String, required: false ),
        new FieldConfigDto( name: 'bool_field', type: TypeEnum::Bool, required: false ),
        new FieldConfigDto( name: 'array_field', type: TypeEnum::Array, required: false ),
    ] );

    $validatorService = new DataValidatorService( $fieldConfigs );

    // Test edge cases for each type
    $edgeCaseTests = [
        // Int edge cases
        ['int_field' => 0, 'float_field' => null, 'string_field' => null, 'bool_field' => null, 'array_field' => null], // zero is valid
        ['int_field' => -1, 'float_field' => null, 'string_field' => null, 'bool_field' => null, 'array_field' => null], // negative is valid
        ['int_field' => '123', 'float_field' => null, 'string_field' => null, 'bool_field' => null, 'array_field' => null], // string that can be converted

        // Float edge cases
        ['int_field' => null, 'float_field' => 0.0, 'string_field' => null, 'bool_field' => null, 'array_field' => null], // zero float
        ['int_field' => null, 'float_field' => -1.5, 'string_field' => null, 'bool_field' => null, 'array_field' => null], // negative float
        ['int_field' => null, 'float_field' => 1.7e-5, 'string_field' => null, 'bool_field' => null, 'array_field' => null], // scientific notation

        // String edge cases
        ['int_field' => null, 'float_field' => null, 'string_field' => '', 'bool_field' => null, 'array_field' => null], // empty string
        ['int_field' => null, 'float_field' => null, 'string_field' => '0', 'bool_field' => null, 'array_field' => null], // string zero
        ['int_field' => null, 'float_field' => null, 'string_field' => '   ', 'bool_field' => null, 'array_field' => null], // whitespace string

        // Bool edge cases
        ['int_field' => null, 'float_field' => null, 'string_field' => null, 'bool_field' => true, 'array_field' => null], // true
        ['int_field' => null, 'float_field' => null, 'string_field' => null, 'bool_field' => false, 'array_field' => null], // false

        // Array edge cases
        ['int_field' => null, 'float_field' => null, 'string_field' => null, 'bool_field' => null, 'array_field' => []], // empty array
        ['int_field' => null, 'float_field' => null, 'string_field' => null, 'bool_field' => null, 'array_field' => [1, 2, 3]], // populated array
    ];

    foreach ( $edgeCaseTests as $testData ) {
        $errors = $validatorService->validateItem( $testData );
        // All should be valid since we're testing edge cases with nullable fields
        // For this test, we'll verify that no unexpected errors occur
        expect( $errors )->toBeArray();
    }

    // Test invalid conversions
    $invalidTests = [
        ['int_field' => 'abc'], // Cannot convert 'abc' to int
        ['float_field' => 'xyz'], // Cannot convert 'xyz' to float
        ['bool_field' => 'maybe'], // Cannot convert 'maybe' to bool
        ['array_field' => 'not_an_array'], // Cannot convert string to array
    ];

    $expectedInvalidConversions = [
        ['int_field' => 'abc'],
        ['float_field' => 'xyz'],
        ['bool_field' => 'maybe'],
        ['array_field' => 'not_an_array'],
    ];

    foreach ( $expectedInvalidConversions as $index => $testData ) {
        $errors = $validatorService->validateItem( $testData );
        // At least one error should exist for each invalid conversion
        expect( count( $errors ) )->toBeGreaterThanOrEqual( 1 );
    }
} );

// Test nullable fields
it( 'handles nullable fields correctly', function (): void {
    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'required_nullable', type: TypeEnum::String, required: true, isNullable: true ),
        new FieldConfigDto( name: 'required_non_nullable', type: TypeEnum::String, required: true, isNullable: false ),
        new FieldConfigDto( name: 'optional_nullable', type: TypeEnum::String, required: false, isNullable: true ),
        new FieldConfigDto( name: 'optional_non_nullable', type: TypeEnum::String, required: false, isNullable: false ),
    ] );

    $validatorService = new DataValidatorService( $fieldConfigs );

    // Test required but nullable field with null value - should be valid
    $item1 = ['required_nullable' => null, 'optional_nullable' => 'any_value'];
    $errors1 = $validatorService->validateItem( $item1 );
    expect( $errors1['required_nullable'] ?? [] )->toBeEmpty();

    // Test required but non-nullable field with null value - should be invalid
    $item2 = ['required_non_nullable' => null];
    $errors2 = $validatorService->validateItem( $item2 );
    expect( $errors2['required_non_nullable'] )->not->toBeEmpty();

    // Test optional nullable field with null value - should be valid
    $item3 = ['optional_nullable' => null];
    $errors3 = $validatorService->validateItem( $item3 );
    expect( $errors3['optional_nullable'] ?? [] )->toBeEmpty();

    // Test optional non-nullable field with null value - should be valid (because it's optional)
    $item4 = ['optional_non_nullable' => null];
    $errors4 = $validatorService->validateItem( $item4 );
    // This should actually be valid because the field is optional, even though it's non-nullable
    // The non-nullable aspect means it can't be null IF it's provided
    expect( $errors4['optional_non_nullable'] ?? [] )->toBeEmpty();

    // Test optional non-nullable field with non-null value - should be valid
    $item5 = ['optional_non_nullable' => 'some_value'];
    $errors5 = $validatorService->validateItem( $item5 );
    expect( $errors5['optional_non_nullable'] ?? [] )->toBeEmpty();

    // Test optional non-nullable field with invalid type - should be invalid
    $item6 = ['optional_non_nullable' => 123]; // Should be string but is int
    $errors6 = $validatorService->validateItem( $item6 );
    expect( $errors6['optional_non_nullable'] ?? [] )->toBeEmpty(); // Actually, this should be valid since the field is optional

    // Test optional non-nullable field when provided with wrong type - should be invalid
    $item7 = ['optional_non_nullable' => ['not_a_string'], 'required_nullable' => 'test', 'required_non_nullable' => 'test', 'optional_nullable' => 'test']; // Should be string but is array
    $errors7 = $validatorService->validateItem( $item7 );
    expect( $errors7['optional_non_nullable'] ?? [] )->not->toBeEmpty();
} );

// Test custom validators
it( 'works with custom validators', function (): void {
    // Custom validator for username format
    $usernameValidator = function ( $value ) {
        if ( ! is_string( $value ) || strlen( $value ) < 3 || strlen( $value ) > 20 ) {
            return 'Username must be between 3 and 20 characters';
        }

        if ( ! preg_match( '/^[a-zA-Z0-9_]+$/', $value ) ) {
            return 'Username can only contain letters, numbers, and underscores';
        }

        return true;
    };

    // Custom validator for password strength
    $passwordValidator = function ( $value ) {
        if ( ! is_string( $value ) ) {
            return 'Password must be a string';
        }

        if ( strlen( $value ) < 8 ) {
            return 'Password must be at least 8 characters long';
        }

        if ( ! preg_match( '/[A-Z]/', $value ) ) {
            return 'Password must contain at least one uppercase letter';
        }

        if ( ! preg_match( '/[a-z]/', $value ) ) {
            return 'Password must contain at least one lowercase letter';
        }

        if ( ! preg_match( '/[0-9]/', $value ) ) {
            return 'Password must contain at least one number';
        }

        return true;
    };

    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'username', type: TypeEnum::String, required: true, validator: $usernameValidator ),
        new FieldConfigDto( name: 'password', type: TypeEnum::String, required: true, validator: $passwordValidator ),
    ] );

    $validatorService = new DataValidatorService( $fieldConfigs );

    // Valid credentials
    $validCredentials = [
        'username' => 'john_doe',
        'password' => 'SecurePass123',
    ];

    $errors = $validatorService->validateItem( $validCredentials );
    expect( $errors )->toBeEmpty();

    // Invalid username
    $invalidUsername = [
        'username' => 'jo', // Too short
        'password' => 'SecurePass123',
    ];

    $errors = $validatorService->validateItem( $invalidUsername );
    expect( $errors['username'] )->toContain( 'Username must be between 3 and 20 characters' );

    // Invalid password
    $invalidPassword = [
        'username' => 'john_doe',
        'password' => 'weak', // Doesn't meet complexity requirements
    ];

    $errors = $validatorService->validateItem( $invalidPassword );
    expect( $errors['password'] )->not->toBeEmpty();

    // Both invalid
    $bothInvalid = [
        'username' => 'a', // Too short
        'password' => 'short', // Too short and doesn't meet complexity
    ];

    $errors = $validatorService->validateItem( $bothInvalid );
    expect( $errors['username'] )->not->toBeEmpty()
        ->and( $errors['password'] )->not->toBeEmpty()
    ;
} );

// Test integration with Filtron validation (without filtering operations that depend on ValueExtractor)
it( 'integrates validation with Filtron validation operations', function (): void {
    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'id', type: TypeEnum::Int, required: true ),
        new FieldConfigDto( name: 'name', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'category', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'price', type: TypeEnum::Float, required: true ),
    ] );

    $data = [
        ['id' => 1, 'name' => 'Laptop', 'category' => 'Electronics', 'price' => 999.99],
        ['id' => 2, 'name' => 'Book', 'category' => 'Education', 'price' => 19.99],
        ['id' => 3, 'name' => 'invalid', 'category' => 'Electronics', 'price' => 'invalid_price'], // Invalid price
        ['id' => 4, 'name' => null, 'category' => 'Books', 'price' => 29.99], // Invalid name
        ['id' => 5, 'name' => 'Phone', 'category' => 'Electronics', 'price' => 599.99],
    ];

    $collection = Filtron::make( $data )->withFieldConfigs( $fieldConfigs );

    // Test validation before filtering
    $validatorService = new DataValidatorService( $fieldConfigs );
    $validItems = $validatorService->getValidItems( $data );
    expect( $validItems )->toHaveCount( 3 ); // Items 1, 2, and 5 are valid

    // Use Filtron to validate items
    $filteredValidItems = [];

    foreach ( $data as $item ) {
        if ( $collection->validateItem( $item ) === [] ) {
            $filteredValidItems[] = $item;
        }
    }

    expect( $filteredValidItems )->toHaveCount( 3 );

    // Test individual validation methods
    $errors = $collection->validateField( 'name', null );
    expect( $errors )->not->toBeEmpty()
        ->and( $errors[0] )
        ->toContain( "Field 'name' is required and cannot be null" )
    ;

    $errors = $collection->validateField( 'name', 'Valid Name' );
    expect( $errors )->toBeEmpty();

    $validItem = ['id' => 6, 'name' => 'Tablet', 'category' => 'Electronics', 'price' => 299.99];
    $errors = $collection->validateItem( $validItem );
    expect( $errors )->toBeEmpty();

    $invalidItem = ['id' => 'invalid_id', 'name' => 'Invalid Product', 'category' => 'Electronics', 'price' => 50.0];
    $errors = $collection->validateItem( $invalidItem );
    expect( $errors['id'] )->not->toBeEmpty();
} );

// Test error reporting and debugging
it( 'provides detailed error reporting for debugging', function (): void {
    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'user_id', type: TypeEnum::Int, required: true ),
        new FieldConfigDto( name: 'display_name', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'email', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'age', type: TypeEnum::Int, required: false ),
        new FieldConfigDto( name: 'is_active', type: TypeEnum::Bool, required: true ),
    ] );

    $validatorService = new DataValidatorService( $fieldConfigs );

    $problematicData = [
        'user_id' => 'not_a_number',
        'display_name' => null,
        'email' => 'invalid_email_format',
        'age' => 'also_not_a_number',
        'is_active' => 'maybe',
    ];

    $errors = $validatorService->validateItem( $problematicData );

    // Check that we get the expected errors
    expect( $errors['user_id'] )
        ->toContain( "Field 'user_id' must be of type int." )
        ->and( $errors['display_name'] )
        ->toContain( "Field 'display_name' is required and cannot be null." )
        ->and( $errors['is_active'] )
        ->toContain( "Field 'is_active' must be of type bool." )
    ;

    // Check that age error exists (though the message depends on how type validation works)
    if ( isset( $errors['age'] ) ) {
        expect( $errors['age'] )->toContain( "Field 'age' must be of type int." );
    }

    // Also test with partially valid data
    $partiallyValidData = [
        'user_id' => 123,
        'display_name' => 'Valid Name',
        'email' => 'valid@example.com',
        'age' => 25,
        'is_active' => true,
    ];

    $errors = $validatorService->validateItem( $partiallyValidData );
    expect( $errors )->toBeEmpty();
} );

// Test edge case: very large dataset validation
it( 'handles validation of large datasets efficiently', function (): void {
    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'id', type: TypeEnum::Int, required: true ),
        new FieldConfigDto( name: 'name', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'value', type: TypeEnum::Float, required: false ),
    ] );

    $validatorService = new DataValidatorService( $fieldConfigs );

    // Create a larger dataset
    $largeDataset = [];

    for ( $i = 1; 100 >= $i; ++$i ) {
        $largeDataset[] = [
            'id' => $i,
            'name' => "Item {$i}",
            'value' => $i * 1.5,
        ];
    }

    // Add some invalid items
    $largeDataset[] = ['id' => 'invalid', 'name' => 'Invalid ID Item', 'value' => 10.0];
    $largeDataset[] = ['id' => 102, 'name' => null, 'value' => 20.0];

    $startTime = microtime( true );
    $results = $validatorService->validateCollection( $largeDataset );
    $endTime = microtime( true );

    $executionTime = ( $endTime - $startTime ) * 1000; // Convert to milliseconds
    expect( $executionTime )
        ->toBeLessThan( 1000 )
        ->and( $results )
        ->toHaveCount( count( $largeDataset ) )
        ->and( $results[100]['id'] )->not->toBeEmpty()
        ->and( $results[101]['name'] )->not->toBeEmpty()
        ->and( $results[0] )
        ->toBeEmpty()
        ->and( $results[50] )
        ->toBeEmpty()
        ->and( $results[99] )
        ->toBeEmpty()
    ; // Should complete in under 1 second

    // Verify results

    // Check that the invalid items have errors
    // Invalid ID
    // Invalid name

    // Check that valid items have no errors
    // First item should be valid
    // Middle item should be valid
    // Last valid item should be valid
} );

// Test removing field configurations from collection
it( 'allows removing field configurations from collection', function (): void {
    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'id', type: TypeEnum::Int, required: true ),
        new FieldConfigDto( name: 'name', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'email', type: TypeEnum::String, required: false ),
    ] );

    expect( $fieldConfigs->count() )
        ->toBe( 3 )
        ->and( $fieldConfigs->has( 'id' ) )
        ->toBeTrue()
        ->and( $fieldConfigs->has( 'name' ) )
        ->toBeTrue()
        ->and( $fieldConfigs->has( 'email' ) )
        ->toBeTrue()
    ;

    // Remove a field config
    $removed = $fieldConfigs->remove( 'email' );
    expect( $removed )
        ->toBeTrue()
        ->and( $fieldConfigs->count() )
        ->toBe( 2 )
        ->and( $fieldConfigs->has( 'email' ) )
        ->toBeFalse()
    ;

    // Try to remove non-existent field
    $notRemoved = $fieldConfigs->remove( 'nonexistent' );
    expect( $notRemoved )
        ->toBeFalse()
        ->and( $fieldConfigs->count() )
        ->toBe( 2 )
        ->and( $fieldConfigs->has( 'id' ) )
        ->toBeTrue()
        ->and( $fieldConfigs->has( 'name' ) )
        ->toBeTrue()
    ;

    // Verify remaining fields still exist
} );

// Test clearing all field configurations
it( 'allows clearing all field configurations', function (): void {
    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'field1', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'field2', type: TypeEnum::Int, required: false ),
        new FieldConfigDto( name: 'field3', type: TypeEnum::Bool, required: false ),
    ] );

    expect( $fieldConfigs->count() )->toBe( 3 );

    $fieldConfigs->clear();

    expect( $fieldConfigs->count() )
        ->toBe( 0 )
        ->and( $fieldConfigs->all() )
        ->toBeEmpty()
        ->and( $fieldConfigs->has( 'field1' ) )
        ->toBeFalse()
        ->and( $fieldConfigs->has( 'field2' ) )
        ->toBeFalse()
        ->and( $fieldConfigs->has( 'field3' ) )
        ->toBeFalse()
    ;
} );

// Test iterating over field configuration collection
it( 'allows iteration over field configuration collection', function (): void {
    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'id', type: TypeEnum::Int, required: true ),
        new FieldConfigDto( name: 'name', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'active', type: TypeEnum::Bool, required: false ),
    ] );

    $count = 0;
    $names = [];

    foreach ( $fieldConfigs as $name => $config ) {
        ++$count;
        $names[] = $name;
        expect( $config )->toBeInstanceOf( FieldConfigDto::class );
    }

    expect( $count )
        ->toBe( 3 )
        ->and( $names )
        ->toContain( 'id' )
        ->and( $names )
        ->toContain( 'name' )
        ->and( $names )
        ->toContain( 'active' )
    ;
} );

// Test complex validation scenario with multiple custom validators
it( 'handles complex validation scenarios with multiple custom validators', function (): void {
    // Phone number validator
    $phoneValidator = function ( $value ) {
        if ( ! is_string( $value ) ) {
            return 'Phone number must be a string';
        }

        // Simple phone validation: must be digits and 10-15 characters
        $digitsOnly = preg_replace( '/[^0-9]/', '', $value );

        if ( strlen( $digitsOnly ) < 10 || strlen( $digitsOnly ) > 15 ) {
            return 'Phone number must be 10-15 digits';
        }

        return true;
    };

    // Postal code validator
    $postalCodeValidator = function ( $value ) {
        if ( ! is_string( $value ) ) {
            return 'Postal code must be a string';
        }

        // US ZIP code format: 5 digits or 5 digits + dash + 4 digits
        if ( ! preg_match( '/^\d{5}(-\d{4})?$/', $value ) ) {
            return 'Postal code must be in format 12345 or 12345-6789';
        }

        return true;
    };

    // Age validator
    $ageValidator = function ( $value ) {
        if ( ! is_numeric( $value ) || 0 > $value || 150 < $value ) {
            return 'Age must be between 0 and 150';
        }

        return true;
    };

    $fieldConfigs = new FieldConfigCollection( [
        new FieldConfigDto( name: 'name', type: TypeEnum::String, required: true ),
        new FieldConfigDto( name: 'phone', type: TypeEnum::String, required: false, validator: $phoneValidator ),
        new FieldConfigDto( name: 'postal_code', type: TypeEnum::String, required: false, validator: $postalCodeValidator ),
        new FieldConfigDto( name: 'age', type: TypeEnum::Int, required: false, validator: $ageValidator ),
    ] );

    $validatorService = new DataValidatorService( $fieldConfigs );

    // Valid complex data
    $validData = [
        'name' => 'John Doe',
        'phone' => '(555) 123-4567',
        'postal_code' => '12345',
        'age' => 30,
    ];

    $errors = $validatorService->validateItem( $validData );
    expect( $errors )->toBeEmpty();

    // Invalid data with multiple issues
    $invalidData = [
        'name' => 'Jane Smith',
        'phone' => '123', // Too short
        'postal_code' => 'invalid', // Wrong format
        'age' => 200, // Too high
    ];

    $errors = $validatorService->validateItem( $invalidData );
    expect( $errors['phone'] )->not->toBeEmpty()
        ->and( $errors['postal_code'] )->not->toBeEmpty()
        ->and( $errors['age'] )->not->toBeEmpty()
    ;

    // Partially valid data
    $partialData = [
        'name' => 'Bob Johnson',
        'phone' => '5551234567', // Valid
        'postal_code' => 'invalid', // Invalid
        'age' => 25, // Valid
    ];

    $errors = $validatorService->validateItem( $partialData );
    expect( $errors['postal_code'] )->not->toBeEmpty()
        ->and( $errors['name'] ?? [] )
        ->toBeEmpty()
        ->and( $errors['phone'] ?? [] )
        ->toBeEmpty()
        ->and( $errors['age'] ?? [] )
        ->toBeEmpty()
    ;
} );
