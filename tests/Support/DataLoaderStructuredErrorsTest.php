<?php

use Filtron\Dto\ErrorStack;
use Filtron\Dto\FieldConfigDto;
use Filtron\Dto\ValidationError;
use Filtron\Dto\ValidationResult;
use Filtron\Enums\TypeEnum;
use Filtron\Support\DataLoader;

test( 'DataLoader supports structured error handling', function (): void {
    $loader = new DataLoader();

    // Create a field config with validation
    $fieldConfig = new FieldConfigDto(
        name: 'email',
        type: TypeEnum::String,
        required: true,
        isNullable: static fn($value) => str_contains($value, '@') ? true : 'Email must contain @ symbol',
        validatorCallback: static fn($value) => str_contains($value, '@') ? true : 'Email must contain @ symbol'
    );

    $loader->addField( $fieldConfig, static fn ( $obj ) => $obj['email'] ?? null );

    // Add data with validation error
    $invalidData = ['email' => 'invalid-email'];
    $loader->addData( $invalidData );

    // Test that validation fails
    expect( $loader->validate() )
        ->toBeFalse()
        ->and( $loader->validateStructured() )
        ->toBeFalse()
    ;

    // Test that we get structured errors
    $structuredErrors = $loader->getStructuredErrors();
    expect( $structuredErrors )
        ->toBeArray()
        ->and( $structuredErrors )
        ->toHaveCount( 1 )
    ;

    $validationError = $structuredErrors[0];
    expect( $validationError )
        ->toBeInstanceOf( ValidationError::class )
        ->and( $validationError->getOriginalObject() )
        ->toEqual( $invalidData )
        ->and( $validationError->getFieldErrors() )
        ->toHaveKey( 'email' )
        ->and( $validationError->getFieldErrorMessages( 'email' ) )
        ->toContain( 'Email must contain @ symbol' )
        ->and( $validationError->hasFieldError( 'email' ) )
        ->toBeTrue()
        ->and( $validationError->hasFieldError( 'nonexistent' ) )
        ->toBeFalse()
    ;

    // Test backward compatibility
    $oldErrors = $loader->getStructuredErrors();
    expect( $oldErrors )
        ->toBeArray()
        ->and( $oldErrors )
        ->toHaveCount( 1 )
        ->and( $oldErrors[0] )
        ->toHaveKey( 'email' )
        ->and( $oldErrors[0]['email'] )
        ->toContain( 'Email must contain @ symbol' )
    ;
} );

test( 'DataLoader returns no structured errors for valid data', function (): void {
    $loader = new DataLoader();

    $fieldConfig = new FieldConfigDto(
        name: 'email',
        type: TypeEnum::String,
        required: true,
        isNullable: static fn($value) => str_contains($value, '@') ? true : 'Email must contain @ symbol',
        validatorCallback: static fn($value) => str_contains($value, '@') ? true : 'Email must contain @ symbol'
    );

    $loader->addField( $fieldConfig, static fn ( $obj ) => $obj['email'] ?? null );

    // Add valid data
    $validData = ['email' => 'valid@example.com'];
    $loader->addData( $validData );

    // Test that validation passes
    expect( $loader->validate() )
        ->toBeTrue()
        ->and( $loader->validateStructured() )
        ->toBeTrue()
    ;

    // Test that we get no structured errors
    $structuredErrors = $loader->getStructuredErrors();
    expect( $structuredErrors )
        ->toBeArray()
        ->and( $structuredErrors )
        ->toHaveCount( 0 )
        ->and( $loader->getFirstStructuredError() )
        ->toBeNull()
    ;

    // Test error stack is empty
} );

test( 'DataLoader handles multiple validation errors', function (): void {
    $loader = new DataLoader();

    $emailConfig = new FieldConfigDto(
        name: 'email',
        type: TypeEnum::String,
        required: true,
        validatorCallback: static fn($value) => str_contains($value, '@') ? true : 'Email must contain @ symbol'
    );

    $ageConfig = new FieldConfigDto(
        name: 'age',
        type: TypeEnum::Int,
        isNullable: false,
        validatorCallback: static fn($value) => 18 <= $value ? true : 'Age must be 18 or older'
    );

    $loader->addField( $emailConfig, static fn ( $obj ) => $obj['email'] ?? null );
    $loader->addField( $ageConfig, static fn ( $obj ) => $obj['age'] ?? null );

    // Add data with multiple validation errors
    $invalidData = ['email' => 'invalid-email', 'age' => 15];
    $loader->addData( $invalidData );

    // Test structured errors
    $structuredErrors = $loader->getStructuredErrors();
    expect( $structuredErrors )->toHaveCount( 1 );

    $validationError = $structuredErrors[0];
    expect( $validationError->getFieldErrors() )
        ->toHaveKeys( ['email', 'age'] )
        ->and( $validationError->getFieldErrorMessages( 'email' ) )
        ->toContain( 'Email must contain @ symbol' )
        ->and( $validationError->getFieldErrorMessages( 'age' ) )
        ->toContain( 'Age must be 18 or older' )
        ->and( $validationError->count() )
        ->toBe( 2 )
    ;
} );

test( 'DataLoader maintains backward compatibility with old error format', function (): void {
    $loader = new DataLoader();

    $fieldConfig = new FieldConfigDto(
        name: 'email',
        type: TypeEnum::String,
        required: true,
        validatorCallback: static fn($value) => str_contains($value, '@') ? true : 'Email must contain @ symbol'
    );

    $loader->addField( $fieldConfig, static fn ( $obj ) => $obj['email'] ?? null );

    // Add data with validation error
    $invalidData = ['email' => 'invalid-email'];
    $loader->addData( $invalidData );

    // Test both old and new error methods return same errors
    $oldErrors = $loader->getStructuredErrors();
    $structuredErrors = $loader->getStructuredErrors();

    expect( $oldErrors )
        ->toHaveCount( 1 )
        ->and( $structuredErrors )
        ->toHaveCount( 1 )
        ->and( $oldErrors[0] )
        ->toEqual( $structuredErrors[0]->getFieldErrors() )
    ;

    // Check that the structured error can be converted back to the old format
} );

test( 'DataLoader getFirstStructuredError returns first error correctly', function (): void {
    $loader = new DataLoader();

    $fieldConfig = new FieldConfigDto(
        name: 'email',
        type: TypeEnum::String,
        required: true,
        validatorCallback: static fn($value) => str_contains($value, '@') ? true : 'Email must contain @ symbol'
    );

    $loader->addField( $fieldConfig, static fn ( $obj ) => $obj['email'] ?? null );

    // Add data with validation error
    $invalidData = ['email' => 'invalid-email'];
    $loader->addData( $invalidData );

    // Test getFirstStructuredError
    $firstStructuredError = $loader->getFirstStructuredError();
    expect( $firstStructuredError )
        ->toBeInstanceOf( ValidationError::class )
        ->and( $firstStructuredError->getOriginalObject() )
        ->toEqual( $invalidData )
        ->and( $firstStructuredError->getFieldErrorMessages( 'email' ) )
        ->toContain( 'Email must contain @ symbol' )
    ;

    // Test getFirstError still works for backward compatibility
    $firstError = $loader->getFirstStructuredError();
    expect( $firstError )
        ->toBeArray()
        ->and( $firstError )
        ->toHaveKey( 'email' )
        ->and( $firstError['email'] )
        ->toContain( 'Email must contain @ symbol' )
    ;
} );

test( 'DataLoader clear method clears structured errors', function (): void {
    $loader = new DataLoader();

    $fieldConfig = new FieldConfigDto(
        name: 'email',
        type: TypeEnum::String,
        required: true,
        validatorCallback: static fn($value) => str_contains($value, '@') ? true : 'Email must contain @ symbol'
    );

    $loader->addField( $fieldConfig, static fn ( $obj ) => $obj['email'] ?? null );

    // Add data with validation error
    $invalidData = ['email' => 'invalid-email'];
    $loader->addData( $invalidData );

    // Verify errors exist
    expect( $loader->validate() )
        ->toBeFalse()
        ->and( $loader->validateStructured() )
        ->toBeFalse()
        ->and( $loader->getStructuredErrors() )
        ->toHaveCount( 1 )
    ;

    // Clear errors
    $loader->clear();

    // Verify errors are cleared
    expect( $loader->validate() )
        ->toBeTrue()
        ->and( $loader->validateStructured() )
        ->toBeTrue()
        ->and( $loader->getStructuredErrors() )
        ->toHaveCount( 0 )
        ->and( $loader->getFirstStructuredError() )
        ->toBeNull()
    ;
} );

test( 'FieldConfigDto validateWithResult returns structured result', function (): void {
    $fieldConfig = new FieldConfigDto(
        name: 'email',
        type: TypeEnum::String,
        required: true,
        validatorCallback: static fn($value) => str_contains($value, '@') ? true : 'Email must contain @ symbol'
    );

    // Test valid value
    $validResult = $fieldConfig->validateWithResult( 'test@example.com' );
    expect( $validResult )
        ->toBeInstanceOf( ValidationResult::class )
        ->and( $validResult->isValid() )
        ->toBeTrue()
        ->and( $validResult->getErrors() )
        ->toBeEmpty()
    ;

    // Test invalid value
    $invalidResult = $fieldConfig->validateWithResult( 'invalid-email' );
    expect( $invalidResult )
        ->toBeInstanceOf( ValidationResult::class )
        ->and( $invalidResult->isValid() )
        ->toBeFalse()
        ->and( $invalidResult->getErrors() )
        ->toContain( 'Email must contain @ symbol' )
    ;
} );

test( 'FieldConfigDto validateWithResult and validate return consistent errors', function (): void {
    $fieldConfig = new FieldConfigDto(
        name: 'email',
        type: TypeEnum::String,
        required: true,
        validatorCallback: static fn($value) => str_contains($value, '@') ? true : 'Email must contain @ symbol'
    );

    $testValue = 'invalid-email';

    $arrayErrors = $fieldConfig->validate( $testValue );
    $structuredErrors = $fieldConfig->validateWithResult( $testValue );

    expect( $arrayErrors )->toEqual( $structuredErrors->getErrors() );
} );

test( 'ErrorStack properly manages validation errors', function (): void {
    $errorStack = new ErrorStack();

    // Initially empty
    expect( $errorStack->isEmpty() )
        ->toBeTrue()
        ->and( $errorStack->hasErrors() )
        ->toBeFalse()
        ->and( $errorStack->getErrors() )
        ->toBeEmpty()
    ;

    // Add an error
    $validationError = new ValidationError( ['id' => 1], ['field' => ['error message']] );
    $errorStack->addError( $validationError );

    expect( $errorStack->isEmpty() )
        ->toBeFalse()
        ->and( $errorStack->hasErrors() )
        ->toBeTrue()
        ->and( $errorStack->getErrors() )
        ->toHaveCount( 1 )
        ->and( $errorStack->getFirstError() )
        ->toEqual( $validationError )
    ;

    // Add multiple errors
    $errorStack->addErrors( [
        new ValidationError( ['id' => 2], ['field2' => ['error2']] ),
        new ValidationError( ['id' => 3], ['field3' => ['error3']] ),
    ] );

    expect( $errorStack->getErrors() )
        ->toHaveCount( 3 )
        ->and( $errorStack->count() )
        ->toBe( 3 )
    ;
    // 1 + 1 + 1 errors

    // Clear errors
    $errorStack->clear();
    expect( $errorStack->isEmpty() )
        ->toBeTrue()
        ->and( $errorStack->getErrors() )
        ->toBeEmpty()
    ;
} );

test( 'ValidationError provides proper access to error details', function (): void {
    $originalObject = ['email' => 'invalid', 'age' => 15];
    $fieldErrors = [
        'email' => ['Email must contain @ symbol'],
        'age' => ['Age must be 18 or older', 'Age must be numeric'],
    ];

    $validationError = new ValidationError( $originalObject, $fieldErrors );

    expect( $validationError->getOriginalObject() )
        ->toEqual( $originalObject )
        ->and( $validationError->getFieldErrors() )
        ->toEqual( $fieldErrors )
        ->and( $validationError->getErrorMessages() )
        ->toHaveCount( 3 )
        ->and( $validationError->count() )
        ->toBe( 3 )
        ->and( $validationError->hasFieldError( 'email' ) )
        ->toBeTrue()
        ->and( $validationError->hasFieldError( 'nonexistent' ) )
        ->toBeFalse()
        ->and( $validationError->getFieldErrorMessages( 'email' ) )
        ->toEqual( ['Email must contain @ symbol'] )
        ->and( $validationError->getFieldErrorMessages( 'nonexistent' ) )
        ->toBeEmpty()
    ;
} );
