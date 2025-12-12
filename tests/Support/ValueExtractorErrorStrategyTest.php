<?php

use Filtron\Support\ValueExtractor;
use Filtron\FieldConfig;
use Filtron\Enums\ErrorStrategy;

// Test ErrorStrategy handling
it('applies Throw strategy correctly', function () {
    $data = ['id' => 'test_id'];
    
    $failingLoader = function(mixed $value, mixed $context): string {
        throw new Exception('Loader failed');
    };
    
    $config = new FieldConfig(
        name: 'failing_field',
        loader: $failingLoader,
        identifier: 'id',
        errorStrategy: ErrorStrategy::Throw
    );
    
    expect(fn() => ValueExtractor::get($data, 'failing_field', null, '.', $config))
        ->toThrow(\Filtron\Exceptions\QueryException::class, 'Field failing_field failed to load');
});

it('applies UseDefault strategy correctly', function () {
    $data = ['id' => 'test_id'];
    
    $failingLoader = function(mixed $value, mixed $context): string {
        throw new Exception('Loader failed');
    };
    
    $config = new FieldConfig(
        name: 'failing_field',
        loader: $failingLoader,
        identifier: 'id',
        errorStrategy: ErrorStrategy::UseDefault,
        defaultValue: 'default_value'
    );
    
    $result = ValueExtractor::get($data, 'failing_field', null, '.', $config);
    expect($result)->toBe('default_value');
});

it('applies Skip strategy correctly', function () {
    $data = ['id' => 'test_id'];
    
    $failingLoader = function(mixed $value, mixed $context): string {
        throw new Exception('Loader failed');
    };
    
    $config = new FieldConfig(
        name: 'failing_field',
        loader: $failingLoader,
        identifier: 'id',
        errorStrategy: ErrorStrategy::Skip
    );
    
    $result = ValueExtractor::get($data, 'failing_field', null, '.', $config);
    expect($result)->toBeNull();
});

it('defaults to Throw for required fields', function () {
    $data = ['id' => 'test_id'];
    
    $failingLoader = function(mixed $value, mixed $context): string {
        throw new Exception('Loader failed');
    };
    
    $config = new FieldConfig(
        name: 'failing_field',
        loader: $failingLoader,
        identifier: 'id',
        required: true
        // No errorStrategy specified, should default to Throw
    );
    
    expect(fn() => ValueExtractor::get($data, 'failing_field', null, '.', $config))
        ->toThrow(\Filtron\Exceptions\QueryException::class, 'Field failing_field failed to load');
});

it('defaults to UseDefault for non-required fields', function () {
    $data = ['id' => 'test_id'];
    
    $failingLoader = function(mixed $value, mixed $context): string {
        throw new Exception('Loader failed');
    };
    
    $config = new FieldConfig(
        name: 'failing_field',
        loader: $failingLoader,
        identifier: 'id',
        required: false,
        defaultValue: 'default_value'
        // No errorStrategy specified, should default to UseDefault
    );
    
    $result = ValueExtractor::get($data, 'failing_field', null, '.', $config);
    expect($result)->toBe('default_value');
});

it('handles type validation errors with error strategy', function () {
    $data = ['value' => 'not_an_array'];
    
    $closureLoader = function(mixed $value, mixed $context): string {
        return $value; // Returns string 'not_an_array'
    };
    
    // Test with UseDefault strategy for type validation failure
    $config = new FieldConfig(
        name: 'typed_field',
        loader: $closureLoader,
        identifier: 'value',
        type: \Filtron\Enums\Type::Array, // Will fail validation
        errorStrategy: ErrorStrategy::UseDefault,
        defaultValue: 'default_value'
    );
    
    $result = ValueExtractor::get($data, 'typed_field', null, '.', $config);
    expect($result)->toBe('default_value');
    
    // Test with Throw strategy for type validation failure
    $configThrow = new FieldConfig(
        name: 'typed_field',
        loader: $closureLoader,
        identifier: 'value',
        type: \Filtron\Enums\Type::Array, // Will fail validation
        errorStrategy: ErrorStrategy::Throw
    );
    
    expect(fn() => ValueExtractor::get($data, 'typed_field', null, '.', $configThrow))
        ->toThrow(\Filtron\Exceptions\QueryException::class, 'Value is not an array');
});

it('handles missing identifier field with error strategy', function () {
    $data = ['other_field' => 'some_value']; // Missing the identifier field

    $failingLoader = function(mixed $value, mixed $context): string {
        if ($value === null) {
            throw new Exception('Identifier value is null');
        }
        return 'loaded_value';
    };

    $config = new FieldConfig(
        name: 'field_with_missing_identifier',
        loader: $failingLoader,
        identifier: 'missing_field', // This field doesn't exist in the data, so identifier extraction returns null
        errorStrategy: ErrorStrategy::UseDefault,
        defaultValue: 'default_value'
    );

    $result = ValueExtractor::get($data, 'field_with_missing_identifier', null, '.', $config);
    expect($result)->toBe('default_value');
});