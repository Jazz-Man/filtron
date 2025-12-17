<?php

use Filtron\Dto\FieldConfig;
use Filtron\Enums\Type;

// Test constructor with all possible parameter combinations
it('creates FieldConfig with all parameters', function () {
    $validator = fn($value) => true;
    $config = new FieldConfig(
        name: 'test_field',
        type: Type::String,
        validator: $validator,
        required: true,
        isNullable: false
    );

    expect($config->name)->toBe('test_field')
        ->and($config->type)->toBe(Type::String)
        ->and($config->required)->toBeTrue()
        ->and($config->isNullable)->toBeFalse();
    
    // Test that validator is accessible through the getter
    expect($config->getValidator())->toBe($validator);
});

it('creates FieldConfig with minimal parameters', function () {
    $config = new FieldConfig(name: 'minimal_field');

    expect($config->name)->toBe('minimal_field')
        ->and($config->type)->toBeNull()
        ->and($config->required)->toBeFalse()
        ->and($config->isNullable)->toBeFalse()
        ->and($config->getValidator())->toBeNull();
});

it('creates FieldConfig with some optional parameters', function () {
    $config = new FieldConfig(
        name: 'partial_field',
        type: Type::Int,
        required: true
    );

    expect($config->name)->toBe('partial_field')
        ->and($config->type)->toBe(Type::Int)
        ->and($config->required)->toBeTrue()
        ->and($config->isNullable)->toBeFalse()
        ->and($config->getValidator())->toBeNull();
});

// Test validate() method with various scenarios
it('validates with no type and no validator', function () {
    $config = new FieldConfig(name: 'any_field');

    $result = $config->validate('any_value');

    expect($result)->toBeArray()->toBeEmpty();
});

it('validates with correct type', function () {
    $config = new FieldConfig(name: 'int_field', type: Type::Int);

    $result = $config->validate(42);

    expect($result)->toBeArray()->toBeEmpty();
});

it('fails validation with incorrect type', function () {
    $config = new FieldConfig(name: 'int_field', type: Type::Int);

    $result = $config->validate('not_an_int');

    expect($result)->toBe(['Field \'int_field\' must be of type int.']);
});

it('handles null values correctly when not required and not nullable', function () {
    $config = new FieldConfig(name: 'optional_field', type: Type::Int, required: false, isNullable: false);

    $result = $config->validate(null);

    expect($result)->toBe([]);
});

it('handles null values correctly when not required but nullable', function () {
    $config = new FieldConfig(name: 'nullable_field', type: Type::Int, required: false, isNullable: true);

    $result = $config->validate(null);

    expect($result)->toBe([]);
});

it('handles null values correctly when required but not nullable', function () {
    $config = new FieldConfig(name: 'required_field', type: Type::Int, required: true, isNullable: false);

    $result = $config->validate(null);

    expect($result)->toBe(["Field 'required_field' is required and cannot be null."]);
});

it('handles null values correctly when required and nullable', function () {
    $config = new FieldConfig(name: 'required_nullable_field', type: Type::Int, required: true, isNullable: true);

    $result = $config->validate(null);

    expect($result)->toBe([]);
});

it('validates with custom validator returning true', function () {
    $validator = fn($value) => $value > 10;
    $config = new FieldConfig(name: 'validated_field', validator: $validator);

    $result = $config->validate(15);

    expect($result)->toBe([]);
});

it('fails validation with custom validator returning false', function () {
    $validator = fn($value) => $value > 10;
    $config = new FieldConfig(name: 'validated_field', validator: $validator);

    $result = $config->validate(5);

    expect($result)->toBe(["Field 'validated_field' validation failed."]);
});

it('uses custom error message from validator', function () {
    $validator = fn($value) => $value > 10 ? true : 'Value must be greater than 10';
    $config = new FieldConfig(name: 'validated_field', validator: $validator);

    $result = $config->validate(5);

    expect($result)->toBe(['Value must be greater than 10']);
});

it('runs type validation before custom validator', function () {
    $validator = fn($value) => true;
    $config = new FieldConfig(name: 'typed_validated_field', type: Type::Int, validator: $validator);

    $result = $config->validate('not_an_int');

    expect($result)->toBe(["Field 'typed_validated_field' must be of type int."]);
});

// Test isValid() method
it('returns true for valid values', function () {
    $config = new FieldConfig(name: 'valid_field', type: Type::Int);

    expect($config->isValid(42))->toBeTrue();
});

it('returns false for invalid values', function () {
    $config = new FieldConfig(name: 'invalid_field', type: Type::Int);

    expect($config->isValid('not_an_int'))->toBeFalse();
});

it('returns true for null when nullable', function () {
    $config = new FieldConfig(name: 'nullable_field', type: Type::Int, isNullable: true);

    expect($config->isValid(null))->toBeTrue();
});

it('returns false for null when required and not nullable', function () {
    $config = new FieldConfig(name: 'required_field', type: Type::Int, required: true, isNullable: false);

    expect($config->isValid(null))->toBeFalse();
});

// Test getErrors() method
it('returns empty array for valid values', function () {
    $config = new FieldConfig(name: 'valid_field', type: Type::Int);

    expect($config->getErrors(42))->toBe([]);
});

it('returns errors for invalid values', function () {
    $config = new FieldConfig(name: 'invalid_field', type: Type::Int);

    expect($config->getErrors('not_an_int'))->toBe(["Field 'invalid_field' must be of type int."]);
});

// Test all Type enum cases
it('validates Int type correctly', function () {
    $config = new FieldConfig(name: 'int_field', type: Type::Int);

    // Valid integers
    expect($config->isValid(42))->toBeTrue();
    expect($config->isValid(0))->toBeTrue();
    expect($config->isValid(-5))->toBeTrue();
    expect($config->isValid('123'))->toBeTrue();  // String that can be converted to int

    // Invalid integers
    expect($config->isValid('not_an_int'))->toBeFalse();
    expect($config->isValid(3.14))->toBeFalse();
    expect($config->isValid(true))->toBeFalse();
    expect($config->isValid([]))->toBeFalse();
});

it('validates Float type correctly', function () {
    $config = new FieldConfig(name: 'float_field', type: Type::Float);

    // Valid floats
    expect($config->isValid(3.14))->toBeTrue();
    expect($config->isValid(0.0))->toBeTrue();
    expect($config->isValid(-2.5))->toBeTrue();
    expect($config->isValid('3.14'))->toBeTrue();  // String that can be converted to float

    // Invalid floats
    expect($config->isValid('not_a_float'))->toBeFalse();
    expect($config->isValid(true))->toBeFalse();
    expect($config->isValid([]))->toBeFalse();
});

it('validates String type correctly', function () {
    $config = new FieldConfig(name: 'string_field', type: Type::String);

    // Valid strings
    expect($config->isValid('hello'))->toBeTrue();
    expect($config->isValid(''))->toBeTrue();
    expect($config->isValid(123))->toBeTrue();  // Can be cast to string
    expect($config->isValid(4.56))->toBeTrue();  // Can be cast to string

    // Objects with __toString are valid
    $objWithToString = new class {
        public function __toString() {
            return 'test';
        }
    };
    expect($config->isValid($objWithToString))->toBeTrue();

    // Objects without __toString are not valid
    $objWithoutToString = new stdClass();
    expect($config->isValid($objWithoutToString))->toBeFalse();

    // Booleans are not considered valid strings according to TypeValidator::isString
    expect($config->isValid(true))->toBeFalse();
    expect($config->isValid(false))->toBeFalse();
});

it('validates Bool type correctly', function () {
    $config = new FieldConfig(name: 'bool_field', type: Type::Bool);

    // Valid booleans
    expect($config->isValid(true))->toBeTrue();
    expect($config->isValid(false))->toBeTrue();
    expect($config->isValid('1'))->toBeTrue();      // Recognized as true by FILTER_VALIDATE_BOOLEAN
    expect($config->isValid('true'))->toBeTrue();   // Recognized as true
    expect($config->isValid('on'))->toBeTrue();     // Recognized as true
    expect($config->isValid('yes'))->toBeTrue();    // Recognized as true
    expect($config->isValid('0'))->toBeTrue();      // Recognized as false
    expect($config->isValid('false'))->toBeTrue();  // Recognized as false
    expect($config->isValid('off'))->toBeTrue();    // Recognized as false
    expect($config->isValid('no'))->toBeTrue();     // Recognized as false
    expect($config->isValid(''))->toBeTrue();       // Recognized as false

    // Invalid booleans
    expect($config->isValid('maybe'))->toBeFalse();
    expect($config->isValid('random'))->toBeFalse();
    expect($config->isValid(1))->toBeFalse();       // Integer, not string representation
    expect($config->isValid(0))->toBeFalse();       // Integer, not string representation
});

it('validates Array type correctly', function () {
    $config = new FieldConfig(name: 'array_field', type: Type::Array);

    // Valid arrays
    expect($config->isValid([1, 2, 3]))->toBeTrue();
    expect($config->isValid([]))->toBeTrue();
    expect($config->isValid(['key' => 'value']))->toBeTrue();

    // Invalid arrays
    expect($config->isValid('not_an_array'))->toBeFalse();
    expect($config->isValid(42))->toBeFalse();
    expect($config->isValid(true))->toBeFalse();
    expect($config->isValid(new stdClass()))->toBeFalse();
});

// Test different validator return values
it('handles validator returning true', function () {
    $validator = fn($value) => true;
    $config = new FieldConfig(name: 'field', validator: $validator);

    expect($config->isValid('any_value'))->toBeTrue();
});

it('handles validator returning false', function () {
    $validator = fn($value) => false;
    $config = new FieldConfig(name: 'field', validator: $validator);

    expect($config->isValid('any_value'))->toBeFalse();
    expect($config->getErrors('any_value'))->toBe(["Field 'field' validation failed."]);
});

it('handles validator returning string error message', function () {
    $errorMessage = 'Custom validation error';
    $validator = fn($value) => $errorMessage;
    $config = new FieldConfig(name: 'field', validator: $validator);

    expect($config->isValid('any_value'))->toBeFalse();
    expect($config->getErrors('any_value'))->toBe([$errorMessage]);
});

// Edge cases
it('validates correctly when both type and validator are provided', function () {
    $validator = fn($value) => $value > 0;
    $config = new FieldConfig(name: 'positive_int', type: Type::Int, validator: $validator);

    // Valid: passes both type and custom validation
    expect($config->isValid(5))->toBeTrue();

    // Invalid: fails type validation
    expect($config->isValid('not_an_int'))->toBeFalse();
    expect($config->getErrors('not_an_int'))->toBe(["Field 'positive_int' must be of type int."]);

    // Invalid: passes type but fails custom validation
    expect($config->isValid(-5))->toBeFalse();
    expect($config->getErrors(-5))->toBe(["Field 'positive_int' validation failed."]);
});

it('does not run validator when value is null and field is nullable', function () {
    $validator = fn($value) => throw new Exception('Validator should not run');
    $config = new FieldConfig(name: 'nullable_field', type: Type::Int, isNullable: true, validator: $validator);

    expect($config->isValid(null))->toBeTrue();
});

it('does run validator when value is not null and validator exists', function () {
    $callCount = 0;
    $validator = function ($value) use (&$callCount) {
        $callCount++;
        return $value === 'valid';
    };
    $config = new FieldConfig(name: 'field', validator: $validator);

    // Should call validator
    $config->isValid('valid');
    expect($callCount)->toBe(1);

    // Should call validator again
    $config->isValid('invalid');
    expect($callCount)->toBe(2);
});

it('correctly handles required and nullable combination', function () {
    // When a field is both required and nullable, null is a valid value
    $config = new FieldConfig(name: 'req_nullable', required: true, isNullable: true);

    // Null should be valid when both required and nullable
    expect($config->isValid(null))->toBeTrue();
    expect($config->getErrors(null))->toBe([]);

    // Non-null values should also be valid
    expect($config->isValid('some_value'))->toBeTrue();
});

it('properly handles empty string validation', function () {
    // Empty string should be valid for string type
    $config = new FieldConfig(name: 'str_field', type: Type::String);
    expect($config->isValid(''))->toBeTrue();

    // Empty string should fail for int type
    $config = new FieldConfig(name: 'int_field', type: Type::Int);
    expect($config->isValid(''))->toBeFalse();
});

it('works properly with complex custom validators', function () {
    // Validator that checks if value is a positive even number
    $validator = fn($value) => is_numeric($value) && $value > 0 && $value % 2 === 0;
    $config = new FieldConfig(name: 'even_field', type: Type::Int, validator: $validator);

    expect($config->isValid(4))->toBeTrue();   // Positive even int
    expect($config->isValid(2))->toBeTrue();   // Positive even int
    expect($config->isValid(3))->toBeFalse();  // Positive odd int
    expect($config->isValid(-2))->toBeFalse(); // Negative even int
    expect($config->isValid('text'))->toBeFalse(); // Non-numeric string
});

it('maintains immutability of the FieldConfig object', function () {
    $config = new FieldConfig(name: 'test_field', type: Type::String);
    
    // Properties should remain unchanged after instantiation
    expect($config->name)->toBe('test_field');
    expect($config->type)->toBe(Type::String);
    expect($config->required)->toBeFalse();
    expect($config->isNullable)->toBeFalse();
    expect($config->getValidator())->toBeNull();
});