<?php

use Filtron\Enums\ErrorStrategy;
use Filtron\Enums\Type;
use Filtron\Exceptions\QueryException;
use Filtron\FieldConfig;
use Filtron\Support\FieldDataLoaderContext;
use Filtron\Support\ValueExtractor;

$closureLoader = function ( mixed $value, FieldDataLoaderContext $context ): int {
    return $value; // Returns int 123
};

// Test type validation functionality
it( description: 'validates string type correctly', closure: function () use ( $closureLoader ): void {
    $data = ['id' => 123];

    $config = new FieldConfig(
        name: 'string_field',
        type: Type::String,
        loader: $closureLoader,
        identifier: 'id'
    );

    $result = ValueExtractor::get( item: $data, path: 'string_field', fieldConfig: $config );
    expect( value: $result )
        ->toBe( expected: '123' )
        ->and( value: $result )
        ->toBeString()
    ; // Should convert int 123 to string '123'
} );

it( description: 'validates int type correctly', closure: function () use ( $closureLoader ): void {
    $data = ['value' => '456'];

    $config = new FieldConfig(
        name: 'int_field',
        type: Type::Int,
        loader: $closureLoader,
        identifier: 'value'
    );

    $result = ValueExtractor::get( item: $data, path: 'int_field', fieldConfig: $config );
    expect( value: $result )
        ->toBe( expected: 456 )
        ->and( value: $result )
        ->toBeInt()
    ; // Should convert string '456' to int 456
} );

it( description: 'validates float type correctly', closure: function () use ( $closureLoader ): void {
    $data = ['value' => '78.9'];

    $config = new FieldConfig(
        name: 'float_field',
        type: Type::Float,
        loader: $closureLoader,
        identifier: 'value'
    );

    $result = ValueExtractor::get( item: $data, path: 'float_field', fieldConfig: $config );
    expect( value: $result )
        ->toBe( expected: 78.9 )
        ->and( value: $result )
        ->toBeFloat()
    ; // Should convert string '78.9' to float 78.9
} );

it( description: 'validates boolean type correctly', closure: function () use ( $closureLoader ): void {
    $data = ['value' => true];

    $config = new FieldConfig(
        name: 'bool_field',
        type: Type::Bool,
        loader: $closureLoader,
        identifier: 'value'
    );

    $result = ValueExtractor::get( item: $data, path: 'bool_field', fieldConfig: $config );
    expect( value: $result )
        ->toBeTrue()
        ->and( value: $result )
        ->toBeBool()
    ;
} );

it( description: 'handles boolean type validation failure with error strategy', closure: function () use (
    $closureLoader
): void {
    $data = ['value' => 'not_a_bool'];

    // Test with UseDefault strategy
    $config = new FieldConfig(
        name: 'bool_field',
        type: Type::Bool,
        defaultValue: 'default_value',
        loader: $closureLoader,
        identifier: 'value',
        errorStrategy: ErrorStrategy::UseDefault
    );

    $result = ValueExtractor::get( item: $data, path: 'bool_field', fieldConfig: $config );
    expect( value: $result )->toBe( expected: 'default_value' );

    // Test with Throw strategy
    $configThrow = new FieldConfig(
        name: 'bool_field',
        type: Type::Bool,
        loader: $closureLoader,
        identifier: 'value',
        errorStrategy: ErrorStrategy::Throw
    );

    expect( value: static fn () => ValueExtractor::get( item: $data, path: 'bool_field', fieldConfig: $configThrow ) )
        ->toThrow(
            exception: QueryException::class,
            exceptionMessage: 'Value cannot be coerced to boolean'
        )
    ;
} );

it( description: 'validates array type correctly', closure: function () use ( $closureLoader ): void {
    $data = ['value' => [1, 2, 3]];

    $config = new FieldConfig(
        name: 'array_field',
        type: Type::Array,
        loader: $closureLoader,
        identifier: 'value'
    );

    $result = ValueExtractor::get( item: $data, path: 'array_field', fieldConfig: $config );
    expect( value: $result )
        ->toBeArray()
        ->toHaveCount( count: 3 )
        ->and( value: $result[0] )
        ->toBe( expected: 1 )
        ->and( value: $result[1] )
        ->toBe( expected: 2 )
        ->and( value: $result[2] )
        ->toBe( expected: 3 )
    ;
} );

it( description: 'handles array type validation failure with error strategy', closure: function () use ( $closureLoader ): void {
    $data = ['value' => 'not_an_array'];

    // Test with UseDefault strategy
    $config = new FieldConfig(
        name: 'array_field',
        type: Type::Array,
        defaultValue: 'default_value',
        loader: $closureLoader,
        identifier: 'value',
        errorStrategy: ErrorStrategy::UseDefault
    );

    $result = ValueExtractor::get( item: $data, path: 'array_field', fieldConfig: $config );
    expect( value: $result )->toBe( expected: 'default_value' );

    // Test with Throw strategy
    $configThrow = new FieldConfig(
        name: 'array_field',
        type: Type::Array,
        loader: $closureLoader,
        identifier: 'value',
        errorStrategy: ErrorStrategy::Throw
    );

    expect( value: static fn () => ValueExtractor::get( item: $data, path: 'array_field', fieldConfig: $configThrow ) )
        ->toThrow( exception: QueryException::class, exceptionMessage: 'Value is not an array' )
    ;
} );

it( description: 'accepts any type when no type specified', closure: function () use ( $closureLoader ): void {
    $data = ['value' => 'any_value'];

    $config = new FieldConfig(
        name: 'any_field',
        loader: $closureLoader,
        identifier: 'value'
        // No type specified
    );

    $result = ValueExtractor::get( item: $data, path: 'any_field', fieldConfig: $config );
    expect( value: $result )->toBe( expected: 'any_value' );
} );
