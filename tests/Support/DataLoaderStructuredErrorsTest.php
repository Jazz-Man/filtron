<?php

use Filtron\Support\DataLoader;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\TypeEnum;
use Filtron\Dto\ValidationResult;
use Filtron\Dto\ValidationError;
use Filtron\Dto\ErrorStack;

test('DataLoader supports structured error handling', function () {
    $loader = new DataLoader();
    
    // Create a field config with validation
    $fieldConfig = new FieldConfigDto(
        name: 'email',
        type: TypeEnum::String,
        required: true,
        validator: fn($value) => str_contains($value, '@') ? true : 'Email must contain @ symbol'
    );
    
    $loader->addField($fieldConfig, fn($obj) => $obj['email'] ?? null);
    
    // Add data with validation error
    $invalidData = ['email' => 'invalid-email'];
    $loader->addData($invalidData);
    
    // Test that validation fails
    expect($loader->validate())->toBeFalse();
    expect($loader->validateStructured())->toBeFalse();
    
    // Test that we get structured errors
    $structuredErrors = $loader->getStructuredErrors();
    expect($structuredErrors)->toBeArray();
    expect($structuredErrors)->toHaveCount(1);
    
    $validationError = $structuredErrors[0];
    expect($validationError)->toBeInstanceOf(ValidationError::class);
    expect($validationError->getOriginalObject())->toEqual($invalidData);
    expect($validationError->getFieldErrors())->toHaveKey('email');
    expect($validationError->getFieldErrorMessages('email'))->toContain('Email must contain @ symbol');
    expect($validationError->hasFieldError('email'))->toBeTrue();
    expect($validationError->hasFieldError('nonexistent'))->toBeFalse();
    
    // Test backward compatibility
    $oldErrors = $loader->getErrors();
    expect($oldErrors)->toBeArray();
    expect($oldErrors)->toHaveCount(1);
    expect($oldErrors[0])->toHaveKey('email');
    expect($oldErrors[0]['email'])->toContain('Email must contain @ symbol');
});

test('DataLoader returns no structured errors for valid data', function () {
    $loader = new DataLoader();
    
    $fieldConfig = new FieldConfigDto(
        name: 'email',
        type: TypeEnum::String,
        required: true,
        validator: fn($value) => str_contains($value, '@') ? true : 'Email must contain @ symbol'
    );
    
    $loader->addField($fieldConfig, fn($obj) => $obj['email'] ?? null);
    
    // Add valid data
    $validData = ['email' => 'valid@example.com'];
    $loader->addData($validData);
    
    // Test that validation passes
    expect($loader->validate())->toBeTrue();
    expect($loader->validateStructured())->toBeTrue();
    
    // Test that we get no structured errors
    $structuredErrors = $loader->getStructuredErrors();
    expect($structuredErrors)->toBeArray();
    expect($structuredErrors)->toHaveCount(0);
    
    // Test error stack is empty
    expect($loader->getFirstStructuredError())->toBeNull();
});

test('DataLoader handles multiple validation errors', function () {
    $loader = new DataLoader();
    
    $emailConfig = new FieldConfigDto(
        name: 'email',
        type: TypeEnum::String,
        required: true,
        validator: fn($value) => str_contains($value, '@') ? true : 'Email must contain @ symbol'
    );
    
    $ageConfig = new FieldConfigDto(
        name: 'age',
        type: TypeEnum::Int,
        validator: fn($value) => $value >= 18 ? true : 'Age must be 18 or older'
    );
    
    $loader->addField($emailConfig, fn($obj) => $obj['email'] ?? null);
    $loader->addField($ageConfig, fn($obj) => $obj['age'] ?? null);
    
    // Add data with multiple validation errors
    $invalidData = ['email' => 'invalid-email', 'age' => 15];
    $loader->addData($invalidData);
    
    // Test structured errors
    $structuredErrors = $loader->getStructuredErrors();
    expect($structuredErrors)->toHaveCount(1);
    
    $validationError = $structuredErrors[0];
    expect($validationError->getFieldErrors())->toHaveKeys(['email', 'age']);
    expect($validationError->getFieldErrorMessages('email'))->toContain('Email must contain @ symbol');
    expect($validationError->getFieldErrorMessages('age'))->toContain('Age must be 18 or older');
    expect($validationError->count())->toBe(2);
});

test('DataLoader maintains backward compatibility with old error format', function () {
    $loader = new DataLoader();
    
    $fieldConfig = new FieldConfigDto(
        name: 'email',
        type: TypeEnum::String,
        required: true,
        validator: fn($value) => str_contains($value, '@') ? true : 'Email must contain @ symbol'
    );
    
    $loader->addField($fieldConfig, fn($obj) => $obj['email'] ?? null);
    
    // Add data with validation error
    $invalidData = ['email' => 'invalid-email'];
    $loader->addData($invalidData);
    
    // Test both old and new error methods return same errors
    $oldErrors = $loader->getErrors();
    $structuredErrors = $loader->getStructuredErrors();
    
    expect($oldErrors)->toHaveCount(1);
    expect($structuredErrors)->toHaveCount(1);
    
    // Check that the structured error can be converted back to the old format
    expect($oldErrors[0])->toEqual($structuredErrors[0]->getFieldErrors());
});

test('DataLoader getFirstStructuredError returns first error correctly', function () {
    $loader = new DataLoader();
    
    $fieldConfig = new FieldConfigDto(
        name: 'email',
        type: TypeEnum::String,
        required: true,
        validator: fn($value) => str_contains($value, '@') ? true : 'Email must contain @ symbol'
    );
    
    $loader->addField($fieldConfig, fn($obj) => $obj['email'] ?? null);
    
    // Add data with validation error
    $invalidData = ['email' => 'invalid-email'];
    $loader->addData($invalidData);
    
    // Test getFirstStructuredError
    $firstStructuredError = $loader->getFirstStructuredError();
    expect($firstStructuredError)->toBeInstanceOf(ValidationError::class);
    expect($firstStructuredError->getOriginalObject())->toEqual($invalidData);
    expect($firstStructuredError->getFieldErrorMessages('email'))->toContain('Email must contain @ symbol');
    
    // Test getFirstError still works for backward compatibility
    $firstError = $loader->getFirstError();
    expect($firstError)->toBeArray();
    expect($firstError)->toHaveKey('email');
    expect($firstError['email'])->toContain('Email must contain @ symbol');
});

test('DataLoader clear method clears structured errors', function () {
    $loader = new DataLoader();
    
    $fieldConfig = new FieldConfigDto(
        name: 'email',
        type: TypeEnum::String,
        required: true,
        validator: fn($value) => str_contains($value, '@') ? true : 'Email must contain @ symbol'
    );
    
    $loader->addField($fieldConfig, fn($obj) => $obj['email'] ?? null);
    
    // Add data with validation error
    $invalidData = ['email' => 'invalid-email'];
    $loader->addData($invalidData);
    
    // Verify errors exist
    expect($loader->validate())->toBeFalse();
    expect($loader->validateStructured())->toBeFalse();
    expect($loader->getStructuredErrors())->toHaveCount(1);
    
    // Clear errors
    $loader->clear();
    
    // Verify errors are cleared
    expect($loader->validate())->toBeTrue();
    expect($loader->validateStructured())->toBeTrue();
    expect($loader->getStructuredErrors())->toHaveCount(0);
    expect($loader->getFirstStructuredError())->toBeNull();
});

test('FieldConfigDto validateWithResult returns structured result', function () {
    $fieldConfig = new FieldConfigDto(
        name: 'email',
        type: TypeEnum::String,
        required: true,
        validator: fn($value) => str_contains($value, '@') ? true : 'Email must contain @ symbol'
    );
    
    // Test valid value
    $validResult = $fieldConfig->validateWithResult('test@example.com');
    expect($validResult)->toBeInstanceOf(ValidationResult::class);
    expect($validResult->isValid())->toBeTrue();
    expect($validResult->getErrors())->toBeEmpty();
    
    // Test invalid value
    $invalidResult = $fieldConfig->validateWithResult('invalid-email');
    expect($invalidResult)->toBeInstanceOf(ValidationResult::class);
    expect($invalidResult->isValid())->toBeFalse();
    expect($invalidResult->getErrors())->toContain('Email must contain @ symbol');
});

test('FieldConfigDto validateWithResult and validate return consistent errors', function () {
    $fieldConfig = new FieldConfigDto(
        name: 'email',
        type: TypeEnum::String,
        required: true,
        validator: fn($value) => str_contains($value, '@') ? true : 'Email must contain @ symbol'
    );
    
    $testValue = 'invalid-email';
    
    $arrayErrors = $fieldConfig->validate($testValue);
    $structuredErrors = $fieldConfig->validateWithResult($testValue);
    
    expect($arrayErrors)->toEqual($structuredErrors->getErrors());
});

test('ErrorStack properly manages validation errors', function () {
    $errorStack = new ErrorStack();
    
    // Initially empty
    expect($errorStack->isEmpty())->toBeTrue();
    expect($errorStack->hasErrors())->toBeFalse();
    expect($errorStack->getErrors())->toBeEmpty();
    
    // Add an error
    $validationError = new ValidationError(['id' => 1], ['field' => ['error message']]);
    $errorStack->addError($validationError);
    
    expect($errorStack->isEmpty())->toBeFalse();
    expect($errorStack->hasErrors())->toBeTrue();
    expect($errorStack->getErrors())->toHaveCount(1);
    expect($errorStack->getFirstError())->toEqual($validationError);
    
    // Add multiple errors
    $errorStack->addErrors([
        new ValidationError(['id' => 2], ['field2' => ['error2']]),
        new ValidationError(['id' => 3], ['field3' => ['error3']])
    ]);
    
    expect($errorStack->getErrors())->toHaveCount(3);
    expect($errorStack->count())->toBe(3); // 1 + 1 + 1 errors
    
    // Clear errors
    $errorStack->clear();
    expect($errorStack->isEmpty())->toBeTrue();
    expect($errorStack->getErrors())->toBeEmpty();
});

test('ValidationError provides proper access to error details', function () {
    $originalObject = ['email' => 'invalid', 'age' => 15];
    $fieldErrors = [
        'email' => ['Email must contain @ symbol'],
        'age' => ['Age must be 18 or older', 'Age must be numeric']
    ];
    
    $validationError = new ValidationError($originalObject, $fieldErrors);
    
    expect($validationError->getOriginalObject())->toEqual($originalObject);
    expect($validationError->getFieldErrors())->toEqual($fieldErrors);
    expect($validationError->getErrorMessages())->toHaveCount(3);
    expect($validationError->count())->toBe(3);
    expect($validationError->hasFieldError('email'))->toBeTrue();
    expect($validationError->hasFieldError('nonexistent'))->toBeFalse();
    expect($validationError->getFieldErrorMessages('email'))->toEqual(['Email must contain @ symbol']);
    expect($validationError->getFieldErrorMessages('nonexistent'))->toBeEmpty();
});