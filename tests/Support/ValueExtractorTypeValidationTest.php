<?php

use Filtron\Support\ValueExtractor;
use Filtron\FieldConfig;
use Filtron\Enums\Type;

// Test type validation functionality
it('validates string type correctly', function () {
    $data = ['id' => 123];
    
    $closureLoader = function(mixed $value, mixed $context): int {
        return $value; // Returns int 123
    };
    
    $config = new FieldConfig(
        name: 'string_field',
        loader: $closureLoader,
        identifier: 'id',
        type: Type::String
    );
    
    $result = ValueExtractor::get($data, 'string_field', null, '.', $config);
    expect($result)->toBe('123'); // Should convert int 123 to string '123'
    expect($result)->toBeString();
});

it('validates int type correctly', function () {
    $data = ['value' => '456'];
    
    $closureLoader = function(mixed $value, mixed $context): string {
        return $value; // Returns string '456'
    };
    
    $config = new FieldConfig(
        name: 'int_field',
        loader: $closureLoader,
        identifier: 'value',
        type: Type::Int
    );
    
    $result = ValueExtractor::get($data, 'int_field', null, '.', $config);
    expect($result)->toBe(456); // Should convert string '456' to int 456
    expect($result)->toBeInt();
});

it('validates float type correctly', function () {
    $data = ['value' => '78.9'];
    
    $closureLoader = function(mixed $value, mixed $context): string {
        return $value; // Returns string '78.9'
    };
    
    $config = new FieldConfig(
        name: 'float_field',
        loader: $closureLoader,
        identifier: 'value',
        type: Type::Float
    );
    
    $result = ValueExtractor::get($data, 'float_field', null, '.', $config);
    expect($result)->toBe(78.9); // Should convert string '78.9' to float 78.9
    expect($result)->toBeFloat();
});

it('validates boolean type correctly', function () {
    $data = ['value' => true];
    
    $closureLoader = function(mixed $value, mixed $context): bool {
        return $value; // Returns bool true
    };
    
    $config = new FieldConfig(
        name: 'bool_field',
        loader: $closureLoader,
        identifier: 'value',
        type: Type::Bool
    );
    
    $result = ValueExtractor::get($data, 'bool_field', null, '.', $config);
    expect($result)->toBeTrue();
    expect($result)->toBeBool();
});

it('handles boolean type validation failure with error strategy', function () {
    $data = ['value' => 'not_a_bool'];

    $closureLoader = function(mixed $value, mixed $context): string {
        return $value; // Returns string 'not_a_bool'
    };

    // Test with UseDefault strategy
    $config = new FieldConfig(
        name: 'bool_field',
        loader: $closureLoader,
        identifier: 'value',
        type: Type::Bool,
        errorStrategy: \Filtron\Enums\ErrorStrategy::UseDefault,
        defaultValue: 'default_value'
    );

    $result = ValueExtractor::get($data, 'bool_field', null, '.', $config);
    expect($result)->toBe('default_value');

    // Test with Throw strategy
    $configThrow = new FieldConfig(
        name: 'bool_field',
        loader: $closureLoader,
        identifier: 'value',
        type: Type::Bool,
        errorStrategy: \Filtron\Enums\ErrorStrategy::Throw
    );

    expect(fn() => ValueExtractor::get($data, 'bool_field', null, '.', $configThrow))
        ->toThrow(\Filtron\Exceptions\QueryException::class, 'Value cannot be coerced to boolean');
});

it('validates array type correctly', function () {
    $data = ['value' => [1, 2, 3]];
    
    $closureLoader = function(mixed $value, mixed $context): array {
        return $value; // Returns array [1, 2, 3]
    };
    
    $config = new FieldConfig(
        name: 'array_field',
        loader: $closureLoader,
        identifier: 'value',
        type: Type::Array
    );
    
    $result = ValueExtractor::get($data, 'array_field', null, '.', $config);
    expect($result)->toBeArray()->toHaveCount(3);
    expect($result[0])->toBe(1);
    expect($result[1])->toBe(2);
    expect($result[2])->toBe(3);
});

it('handles array type validation failure with error strategy', function () {
    $data = ['value' => 'not_an_array'];

    $closureLoader = function(mixed $value, mixed $context): string {
        return $value; // Returns string 'not_an_array'
    };

    // Test with UseDefault strategy
    $config = new FieldConfig(
        name: 'array_field',
        loader: $closureLoader,
        identifier: 'value',
        type: Type::Array,
        errorStrategy: \Filtron\Enums\ErrorStrategy::UseDefault,
        defaultValue: 'default_value'
    );

    $result = ValueExtractor::get($data, 'array_field', null, '.', $config);
    expect($result)->toBe('default_value');

    // Test with Throw strategy
    $configThrow = new FieldConfig(
        name: 'array_field',
        loader: $closureLoader,
        identifier: 'value',
        type: Type::Array,
        errorStrategy: \Filtron\Enums\ErrorStrategy::Throw
    );

    expect(fn() => ValueExtractor::get($data, 'array_field', null, '.', $configThrow))
        ->toThrow(\Filtron\Exceptions\QueryException::class, 'Value is not an array');
});

it('accepts any type when no type specified', function () {
    $data = ['value' => 'any_value'];
    
    $closureLoader = function(mixed $value, mixed $context): string {
        return $value; // Returns string 'any_value'
    };
    
    $config = new FieldConfig(
        name: 'any_field',
        loader: $closureLoader,
        identifier: 'value'
        // No type specified
    );
    
    $result = ValueExtractor::get($data, 'any_field', null, '.', $config);
    expect($result)->toBe('any_value');
});