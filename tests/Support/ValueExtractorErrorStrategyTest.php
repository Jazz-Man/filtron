<?php

use Filtron\Enums\ErrorStrategy;
use Filtron\Enums\Type;
use Filtron\Exceptions\QueryException;
use Filtron\FieldConfig;
use Filtron\Support\FieldDataLoaderContext;
use Filtron\Support\ValueExtractor;

// Test ErrorStrategy handling
it( description: 'applies Throw strategy correctly', closure: function (): void {
    $data = ['id' => 'test_id'];

    $failingLoader = function ( mixed $value, FieldDataLoaderContext $context ): string {
        throw new Exception( 'Loader failed' );
    };

    $config = new FieldConfig(
        name: 'failing_field',
        loader: $failingLoader,
        identifier: 'id',
        errorStrategy: ErrorStrategy::Throw
    );

    expect( static fn () => ValueExtractor::get(
        item: $data,
        path: 'failing_field',
        fieldConfig: $config
    ) )
        ->toThrow( exception: QueryException::class, exceptionMessage: 'Field failing_field failed to load' )
    ;
} );

it( description: 'applies UseDefault strategy correctly', closure: function (): void {
    $data = ['id' => 'test_id'];

    $failingLoader = function ( mixed $value, FieldDataLoaderContext $context ): string {
        throw new Exception( 'Loader failed' );
    };

    $config = new FieldConfig(
        name: 'failing_field',
        defaultValue: 'default_value',
        loader: $failingLoader,
        identifier: 'id',
        errorStrategy: ErrorStrategy::UseDefault
    );

    $result = ValueExtractor::get( item: $data, path: 'failing_field', fieldConfig: $config );
    expect( $result )->toBe( 'default_value' );
} );

it( description: 'applies Skip strategy correctly', closure: function (): void {
    $data = ['id' => 'test_id'];

    $failingLoader = function ( mixed $value, FieldDataLoaderContext $context ): string {
        throw new Exception( 'Loader failed' );
    };

    $config = new FieldConfig(
        name: 'failing_field',
        loader: $failingLoader,
        identifier: 'id',
        errorStrategy: ErrorStrategy::Skip
    );

    $result = ValueExtractor::get( item: $data, path: 'failing_field', fieldConfig: $config );
    expect( $result )->toBeNull();
} );

it( description: 'defaults to Throw for required fields', closure: function (): void {
    $data = ['id' => 'test_id'];

    $failingLoader = function ( mixed $value, FieldDataLoaderContext $context ): string {
        throw new Exception( 'Loader failed' );
    };

    $config = new FieldConfig(
        name: 'failing_field',
        required: true,
        loader: $failingLoader,
        identifier: 'id'
        // No errorStrategy specified, should default to Throw
    );

    expect( static fn () => ValueExtractor::get(
        item: $data,
        path: 'failing_field',
        fieldConfig: $config
    ) )
        ->toThrow( exception: QueryException::class, exceptionMessage: 'Field failing_field failed to load' )
    ;
} );

it( description: 'defaults to UseDefault for non-required fields', closure: function (): void {
    $data = ['id' => 'test_id'];

    $failingLoader = function ( mixed $value, mixed $context ): string {
        throw new Exception( 'Loader failed' );
    };

    $config = new FieldConfig(
        name: 'failing_field',
        required: false,
        defaultValue: 'default_value',
        loader: $failingLoader,
        identifier: 'id'
        // No errorStrategy specified, should default to UseDefault
    );

    $result = ValueExtractor::get( item: $data, path: 'failing_field', fieldConfig: $config );
    expect( $result )->toBe( 'default_value' );
} );

it( description: 'handles type validation errors with error strategy', closure: function (): void {
    $data = ['value' => 'not_an_array'];

    $closureLoader = function ( mixed $value, FieldDataLoaderContext $context ): string {
        return $value; // Returns string 'not_an_array'
    };

    // Test with UseDefault strategy for type validation failure
    $config = new FieldConfig(
        name: 'typed_field',
        type: Type::Array,
        defaultValue: 'default_value',
        loader: $closureLoader, // Will fail validation
        identifier: 'value',
        errorStrategy: ErrorStrategy::UseDefault
    );

    $result = ValueExtractor::get( item: $data, path: 'typed_field', fieldConfig: $config );
    expect( $result )->toBe( 'default_value' );

    // Test with Throw strategy for type validation failure
    $configThrow = new FieldConfig(
        name: 'typed_field',
        type: Type::Array,
        loader: $closureLoader,
        identifier: 'value', // Will fail validation
        errorStrategy: ErrorStrategy::Throw
    );

    expect( static fn () => ValueExtractor::get( item: $data, path: 'typed_field', fieldConfig: $configThrow ) )
        ->toThrow( exception: QueryException::class, exceptionMessage: 'Value is not an array' )
    ;
} );

it( description: 'handles missing identifier field with error strategy', closure: function (): void {
    $data = ['other_field' => 'some_value']; // Missing the identifier field

    $failingLoader = function ( mixed $value, FieldDataLoaderContext $context ): string {
        if ( null === $value ) {
            throw new Exception( 'Identifier value is null' );
        }

        return 'loaded_value';
    };

    $config = new FieldConfig(
        name: 'field_with_missing_identifier',
        defaultValue: 'default_value',
        loader: $failingLoader, // This field doesn't exist in the data, so identifier extraction returns null
        identifier: 'missing_field',
        errorStrategy: ErrorStrategy::UseDefault
    );

    $result = ValueExtractor::get(
        item: $data,
        path: 'field_with_missing_identifier',
        fieldConfig: $config
    );
    expect( $result )->toBe( 'default_value' );
} );
