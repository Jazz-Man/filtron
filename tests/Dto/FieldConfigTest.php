<?php

use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\TypeEnum;

// Test constructor with all possible parameter combinations
it( 'creates FieldConfig with all parameters', function (): void {
    $validator = static fn ( $value ) => true;
    $config = new FieldConfigDto(
        name: 'test_field',
        type: TypeEnum::String,
        required: true,
        isNullable: false,
        validator: $validator
    );

    expect( $config->name )
        ->toBe( 'test_field' )
        ->and( $config->type )
        ->toBe( TypeEnum::String )
        ->and( $config->required )
        ->toBeTrue()
        ->and( $config->isNullable )
        ->toBeFalse()
        ->and( $config->getValidator() )
        ->toBe( $validator )
    ;

    // Test that validator is accessible through the getter
} );

it( 'creates FieldConfig with minimal parameters', function (): void {
    $config = new FieldConfigDto( name: 'minimal_field' );

    expect( $config->name )->toBe( 'minimal_field' )
        ->and( $config->type )->toBeNull()
        ->and( $config->required )->toBeFalse()
        ->and( $config->isNullable )->toBeFalse()
        ->and( $config->getValidator() )->toBeNull()
    ;
} );

it( 'creates FieldConfig with some optional parameters', function (): void {
    $config = new FieldConfigDto(
        name: 'partial_field',
        type: TypeEnum::Int,
        required: true
    );

    expect( $config->name )->toBe( 'partial_field' )
        ->and( $config->type )->toBe( TypeEnum::Int )
        ->and( $config->required )->toBeTrue()
        ->and( $config->isNullable )->toBeFalse()
        ->and( $config->getValidator() )->toBeNull()
    ;
} );

// Test validate() method with various scenarios
it( 'validates with no type and no validator', function (): void {
    $config = new FieldConfigDto( name: 'any_field' );

    $result = $config->validate( 'any_value' );

    expect( $result )->toBeArray()->toBeEmpty();
} );

it( 'validates with correct type', function (): void {
    $config = new FieldConfigDto( name: 'int_field', type: TypeEnum::Int );

    $result = $config->validate( 42 );

    expect( $result )->toBeArray()->toBeEmpty();
} );

it( 'fails validation with incorrect type', function (): void {
    $config = new FieldConfigDto( name: 'int_field', type: TypeEnum::Int );

    $result = $config->validate( 'not_an_int' );

    expect( $result )->toBe( ['Field \'int_field\' must be of type int.'] );
} );

it( 'handles null values correctly when not required and not nullable', function (): void {
    $config = new FieldConfigDto( name: 'optional_field', type: TypeEnum::Int, required: false, isNullable: false );

    $result = $config->validate( null );

    expect( $result )->toBe( [] );
} );

it( 'handles null values correctly when not required but nullable', function (): void {
    $config = new FieldConfigDto( name: 'nullable_field', type: TypeEnum::Int, required: false, isNullable: true );

    $result = $config->validate( null );

    expect( $result )->toBe( [] );
} );

it( 'handles null values correctly when required but not nullable', function (): void {
    $config = new FieldConfigDto( name: 'required_field', type: TypeEnum::Int, required: true, isNullable: false );

    $result = $config->validate( null );

    expect( $result )->toBe( ["Field 'required_field' is required and cannot be null."] );
} );

it( 'handles null values correctly when required and nullable', function (): void {
    $config = new FieldConfigDto( name: 'required_nullable_field', type: TypeEnum::Int, required: true, isNullable: true );

    $result = $config->validate( null );

    expect( $result )->toBe( [] );
} );

it( 'validates with custom validator returning true', function (): void {
    $validator = static fn ( $value ) => 10 < $value;
    $config = new FieldConfigDto( name: 'validated_field', validator: $validator );

    $result = $config->validate( 15 );

    expect( $result )->toBe( [] );
} );

it( 'fails validation with custom validator returning false', function (): void {
    $validator = static fn ( $value ) => 10 < $value;
    $config = new FieldConfigDto( name: 'validated_field', validator: $validator );

    $result = $config->validate( 5 );

    expect( $result )->toBe( ["Field 'validated_field' validation failed."] );
} );

it( 'uses custom error message from validator', function (): void {
    $validator = static fn ( $value ) => 10 < $value ? true : 'Value must be greater than 10';
    $config = new FieldConfigDto( name: 'validated_field', validator: $validator );

    $result = $config->validate( 5 );

    expect( $result )->toBe( ['Value must be greater than 10'] );
} );

it( 'runs type validation before custom validator', function (): void {
    $validator = static fn ( $value ) => true;
    $config = new FieldConfigDto( name: 'typed_validated_field', type: TypeEnum::Int, validator: $validator );

    $result = $config->validate( 'not_an_int' );

    expect( $result )->toBe( ["Field 'typed_validated_field' must be of type int."] );
} );

// Test isValid() method
it( 'returns true for valid values', function (): void {
    $config = new FieldConfigDto( name: 'valid_field', type: TypeEnum::Int );

    expect( $config->isValid( 42 ) )->toBeTrue();
} );

it( 'returns false for invalid values', function (): void {
    $config = new FieldConfigDto( name: 'invalid_field', type: TypeEnum::Int );

    expect( $config->isValid( 'not_an_int' ) )->toBeFalse();
} );

it( 'returns true for null when nullable', function (): void {
    $config = new FieldConfigDto( name: 'nullable_field', type: TypeEnum::Int, isNullable: true );

    expect( $config->isValid( null ) )->toBeTrue();
} );

it( 'returns false for null when required and not nullable', function (): void {
    $config = new FieldConfigDto( name: 'required_field', type: TypeEnum::Int, required: true, isNullable: false );

    expect( $config->isValid( null ) )->toBeFalse();
} );

// Test getErrors() method
it( 'returns empty array for valid values', function (): void {
    $config = new FieldConfigDto( name: 'valid_field', type: TypeEnum::Int );

    expect( $config->getErrors( 42 ) )->toBe( [] );
} );

it( 'returns errors for invalid values', function (): void {
    $config = new FieldConfigDto( name: 'invalid_field', type: TypeEnum::Int );

    expect( $config->getErrors( 'not_an_int' ) )->toBe( ["Field 'invalid_field' must be of type int."] );
} );

// Test all Type enum cases
it( 'validates Int type correctly', function (): void {
    $config = new FieldConfigDto( name: 'int_field', type: TypeEnum::Int );

    // Valid integers
    expect( $config->isValid( 42 ) )
        ->toBeTrue()
        ->and( $config->isValid( 0 ) )
        ->toBeTrue()
        ->and( $config->isValid( -5 ) )
        ->toBeTrue()
        ->and( $config->isValid( '123' ) )
        ->toBeTrue()
        ->and( $config->isValid( 'not_an_int' ) )
        ->toBeFalse()
        ->and( $config->isValid( 3.14 ) )
        ->toBeFalse()
        ->and( $config->isValid( true ) )
        ->toBeFalse()
        ->and( $config->isValid( [] ) )
        ->toBeFalse()
    ;
    // String that can be converted to int

    // Invalid integers
} );

it( 'validates Float type correctly', function (): void {
    $config = new FieldConfigDto( name: 'float_field', type: TypeEnum::Float );

    // Valid floats
    expect( $config->isValid( 3.14 ) )
        ->toBeTrue()
        ->and( $config->isValid( 0.0 ) )
        ->toBeTrue()
        ->and( $config->isValid( -2.5 ) )
        ->toBeTrue()
        ->and( $config->isValid( '3.14' ) )
        ->toBeTrue()
        ->and( $config->isValid( 'not_a_float' ) )
        ->toBeFalse()
        ->and( $config->isValid( true ) )
        ->toBeFalse()
        ->and( $config->isValid( [] ) )
        ->toBeFalse()
    ;
    // String that can be converted to float

    // Invalid floats
} );

it( 'validates String type correctly', function (): void {
    $config = new FieldConfigDto( name: 'string_field', type: TypeEnum::String );

    // Valid strings
    expect( $config->isValid( 'hello' ) )
        ->toBeTrue()
        ->and( $config->isValid( '' ) )
        ->toBeTrue()
        ->and( $config->isValid( 123 ) )
        ->toBeTrue()
        ->and( $config->isValid( 4.56 ) )
        ->toBeTrue()
    ;
    // Can be cast to string
    // Can be cast to string

    // Objects with __toString are valid
    $objWithToString = new class {

        public function __toString() {
            return 'test';
        }
    };
    expect( $config->isValid( $objWithToString ) )->toBeTrue();

    // Objects without __toString are not valid
    $objWithoutToString = new stdClass();
    expect( $config->isValid( $objWithoutToString ) )
        ->toBeFalse()
        ->and( $config->isValid( true ) )
        ->toBeFalse()
        ->and( $config->isValid( false ) )
        ->toBeFalse()
    ;

    // Booleans are not considered valid strings according to TypeValidator::isString
} );

it( 'validates Bool type correctly', function (): void {
    $config = new FieldConfigDto( name: 'bool_field', type: TypeEnum::Bool );

    // Valid booleans
    expect( $config->isValid( true ) )
        ->toBeTrue()
        ->and( $config->isValid( false ) )
        ->toBeTrue()
        ->and( $config->isValid( '1' ) )
        ->toBeTrue()
        ->and( $config->isValid( 'true' ) )
        ->toBeTrue()
        ->and( $config->isValid( 'on' ) )
        ->toBeTrue()
        ->and( $config->isValid( 'yes' ) )
        ->toBeTrue()
        ->and( $config->isValid( '0' ) )
        ->toBeTrue()
        ->and( $config->isValid( 'false' ) )
        ->toBeTrue()
        ->and( $config->isValid( 'off' ) )
        ->toBeTrue()
        ->and( $config->isValid( 'no' ) )
        ->toBeTrue()
        ->and( $config->isValid( '' ) )
        ->toBeTrue()
        ->and( $config->isValid( 'maybe' ) )
        ->toBeFalse()
        ->and( $config->isValid( 'random' ) )
        ->toBeFalse()
        ->and( $config->isValid( 1 ) )
        ->toBeFalse()
        ->and( $config->isValid( 0 ) )
        ->toBeFalse()
    ;
    // Recognized as true by FILTER_VALIDATE_BOOLEAN
    // Recognized as true
    // Recognized as true
    // Recognized as true
    // Recognized as false
    // Recognized as false
    // Recognized as false
    // Recognized as false
    // Recognized as false

    // Invalid booleans
    // Integer, not string representation
    // Integer, not string representation
} );

it( 'validates Array type correctly', function (): void {
    $config = new FieldConfigDto( name: 'array_field', type: TypeEnum::Array );

    // Valid arrays
    expect( $config->isValid( [1, 2, 3] ) )
        ->toBeTrue()
        ->and( $config->isValid( [] ) )
        ->toBeTrue()
        ->and( $config->isValid( ['key' => 'value'] ) )
        ->toBeTrue()
        ->and( $config->isValid( 'not_an_array' ) )
        ->toBeFalse()
        ->and( $config->isValid( 42 ) )
        ->toBeFalse()
        ->and( $config->isValid( true ) )
        ->toBeFalse()
        ->and( $config->isValid( new stdClass() ) )
        ->toBeFalse()
    ;

    // Invalid arrays
} );

// Test different validator return values
it( 'handles validator returning true', function (): void {
    $validator = static fn ( $value ) => true;
    $config = new FieldConfigDto( name: 'field', validator: $validator );

    expect( $config->isValid( 'any_value' ) )->toBeTrue();
} );

it( 'handles validator returning false', function (): void {
    $validator = static fn ( $value ) => false;
    $config = new FieldConfigDto( name: 'field', validator: $validator );

    expect( $config->isValid( 'any_value' ) )
        ->toBeFalse()
        ->and( $config->getErrors( 'any_value' ) )
        ->toBe( ["Field 'field' validation failed."] )
    ;
} );

it( 'handles validator returning string error message', function (): void {
    $errorMessage = 'Custom validation error';
    $validator = static fn ( $value ) => $errorMessage;
    $config = new FieldConfigDto( name: 'field', validator: $validator );

    expect( $config->isValid( 'any_value' ) )
        ->toBeFalse()
        ->and( $config->getErrors( 'any_value' ) )
        ->toBe( [$errorMessage] )
    ;
} );

// Edge cases
it( 'validates correctly when both type and validator are provided', function (): void {
    $validator = static fn ( $value ) => 0 < $value;
    $config = new FieldConfigDto( name: 'positive_int', type: TypeEnum::Int, validator: $validator );

    // Valid: passes both type and custom validation
    expect( $config->isValid( 5 ) )
        ->toBeTrue()
        ->and( $config->isValid( 'not_an_int' ) )
        ->toBeFalse()
        ->and( $config->getErrors( 'not_an_int' ) )
        ->toBe( ["Field 'positive_int' must be of type int."] )
        ->and( $config->isValid( -5 ) )
        ->toBeFalse()
        ->and( $config->getErrors( -5 ) )
        ->toBe( ["Field 'positive_int' validation failed."] )
    ;

    // Invalid: fails type validation

    // Invalid: passes type but fails custom validation
} );

it( 'does not run validator when value is null and field is nullable', function (): void {
    $validator = static fn ( $value ) => throw new Exception( 'Validator should not run' );
    $config = new FieldConfigDto( name: 'nullable_field', type: TypeEnum::Int, isNullable: true, validator: $validator );

    expect( $config->isValid( null ) )->toBeTrue();
} );

it( 'does run validator when value is not null and validator exists', function (): void {
    $callCount = 0;
    $validator = function ( $value ) use ( &$callCount ) {
        ++$callCount;

        return 'valid' === $value;
    };
    $config = new FieldConfigDto( name: 'field', validator: $validator );

    // Should call validator
    $config->isValid( 'valid' );
    expect( $callCount )->toBe( 1 );

    // Should call validator again
    $config->isValid( 'invalid' );
    expect( $callCount )->toBe( 2 );
} );

it( 'correctly handles required and nullable combination', function (): void {
    // When a field is both required and nullable, null is a valid value
    $config = new FieldConfigDto( name: 'req_nullable', required: true, isNullable: true );

    // Null should be valid when both required and nullable
    expect( $config->isValid( null ) )
        ->toBeTrue()
        ->and( $config->getErrors( null ) )
        ->toBe( [] )
        ->and( $config->isValid( 'some_value' ) )
        ->toBeTrue()
    ;

    // Non-null values should also be valid
} );

it( 'properly handles empty string validation', function (): void {
    // Empty string should be valid for string type
    $config = new FieldConfigDto( name: 'str_field', type: TypeEnum::String );
    expect( $config->isValid( '' ) )->toBeTrue();

    // Empty string should fail for int type
    $config = new FieldConfigDto( name: 'int_field', type: TypeEnum::Int );
    expect( $config->isValid( '' ) )->toBeFalse();
} );

it( 'works properly with complex custom validators', function (): void {
    // Validator that checks if value is a positive even number
    $validator = static fn ( $value ) => is_numeric( $value ) && 0 < $value && $value % 2 === 0;
    $config = new FieldConfigDto( name: 'even_field', type: TypeEnum::Int, validator: $validator );

    expect( $config->isValid( 4 ) )
        ->toBeTrue()
        ->and( $config->isValid( 2 ) )
        ->toBeTrue()
        ->and( $config->isValid( 3 ) )
        ->toBeFalse()
        ->and( $config->isValid( -2 ) )
        ->toBeFalse()
        ->and( $config->isValid( 'text' ) )
        ->toBeFalse()
    ;   // Positive even int
    // Positive even int
    // Positive odd int
    // Negative even int
    // Non-numeric string
} );

it( 'maintains immutability of the FieldConfig object', function (): void {
    $config = new FieldConfigDto( name: 'test_field', type: TypeEnum::String );

    // Properties should remain unchanged after instantiation
    expect( $config->name )
        ->toBe( 'test_field' )
        ->and( $config->type )
        ->toBe( TypeEnum::String )
        ->and( $config->required )
        ->toBeFalse()
        ->and( $config->isNullable )
        ->toBeFalse()
        ->and( $config->getValidator() )
        ->toBeNull()
    ;
} );
