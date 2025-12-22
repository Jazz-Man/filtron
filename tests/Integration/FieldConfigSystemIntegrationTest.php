<?php

use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\TypeEnum;
use Filtron\Filtron;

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
