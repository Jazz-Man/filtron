<?php

use Filtron\Enums\ErrorStrategy;
use Filtron\Enums\Type;
use Filtron\FieldConfig;
use Filtron\Tests\MockData\Simple\SimpleValueAppenderLoader;

it( description: 'creates FieldConfig with regular field configuration', closure: function (): void {
    $config = new FieldConfig(
        name: 'user_name',
        field: 'user.profile.name',
        type: Type::String,
        required: true,
        defaultValue: 'Anonymous',
        loader: null,
        identifier: null
    );

    expect( $config )
        ->toBeInstanceOf( FieldConfig::class )
        ->and( $config->name )
        ->toBe( 'user_name' )
        ->and( $config->field )
        ->toBe( 'user.profile.name' )
        ->and( $config->type )
        ->toBe( Type::String )
        ->and( $config->required )
        ->toBeTrue()
        ->and( $config->defaultValue )
        ->toBe( 'Anonymous' )
        ->and( $config->loader )
        ->toBeNull()
        ->and( $config->identifier )
        ->toBeNull()
    ;
} );

it( description: 'creates FieldConfig with external field configuration', closure: function (): void {
    $loader = new SimpleValueAppenderLoader();
    $config = new FieldConfig(
        name: 'external_price',
        field: null,
        type: Type::Float,
        required: false,
        defaultValue: 0.0,
        loader: $loader,
        identifier: 'product.id',
        errorStrategy: ErrorStrategy::UseDefault
    );

    expect( $config )
        ->toBeInstanceOf( FieldConfig::class )
        ->and( $config->name )
        ->toBe( 'external_price' )
        ->and( $config->field )
        ->toBeNull()
        ->and( $config->type )
        ->toBe( Type::Float )
        ->and( $config->required )
        ->toBeFalse()
        ->and( $config->defaultValue )
        ->toBe( 0.0 )
        ->and( $config->loader )
        ->toBe( $loader )
        ->and( $config->identifier )
        ->toBe( 'product.id' )
        ->and( $config->errorStrategy )
        ->toBe( ErrorStrategy::UseDefault )
    ;
} );

it( description: 'prevents modification of readonly properties', closure: function (): void {
    $config = new FieldConfig(
        name: 'test_field',
        field: 'data.test',
        type: Type::String,
        required: true,
        defaultValue: 'default',
        loader: null,
        identifier: null
    );

    // This should cause an error since properties are readonly
    $this->expectException( Error::class );
    $config->name = 'modified';
} );

it( description: 'validates name is non-empty string', closure: function (): void {
    expect( static fn () => new FieldConfig(
        name: '',  // Empty string should fail
        field: 'test',
        type: Type::String,
        required: false,
        defaultValue: null,
        loader: null,
        identifier: null
    ) )->toThrow( InvalidArgumentException::class );
} );

it( description: 'validates identifier is required when loader is set', closure: function (): void {
    $loader = new SimpleValueAppenderLoader();

    expect( static fn () => new FieldConfig(
        name: 'test_field',
        field: 'test',
        type: Type::String,
        required: false,
        defaultValue: null,
        loader: $loader,
        identifier: null  // Should fail when loader is set
    ) )->toThrow( InvalidArgumentException::class );
} );

it( description: 'allows identifier to be null when loader is not set', closure: function (): void {
    $config = new FieldConfig(
        name: 'test_field',
        field: 'test',
        type: Type::String,
        required: false,
        defaultValue: null,
        loader: null,  // No loader
        identifier: null  // Should be allowed
    );

    expect( $config->identifier )->toBeNull();
} );

it( description: 'accepts closure loaders', closure: function (): void {
    $closureLoader = static fn ( mixed $value, mixed $context ): string => $value.'_processed';

    $config = new FieldConfig(
        name: 'closure_field',
        field: null,
        type: Type::String,
        required: false,
        defaultValue: 'default',
        loader: $closureLoader,
        identifier: 'source.id'
    );

    expect( $config->loader )
        ->toBeCallable()
        ->and( $config->identifier )
        ->toBe( 'source.id' )
    ;
} );

it( description: 'accepts interface loaders', closure: function (): void {
    $loader = new SimpleValueAppenderLoader();

    $config = new FieldConfig(
        name: 'interface_field',
        field: null,
        type: Type::String,
        required: false,
        defaultValue: 'default',
        loader: $loader,
        identifier: 'source.id'
    );

    expect( $config->loader )
        ->toBe( $loader )
        ->and( $config->identifier )
        ->toBe( 'source.id' )
    ;
} );

it( description: 'has regular factory method', closure: function (): void {
    $config = FieldConfig::regular(
        name: 'regular_field',
        field: 'user.name',
        required: true,
        defaultValue: 'Unknown'
    );

    expect( $config->name )
        ->toBe( 'regular_field' )
        ->and( $config->field )
        ->toBe( 'user.name' )
        ->and( $config->type )
        ->toBe( Type::String )
        ->and( $config->required )
        ->toBeTrue()
        ->and( $config->defaultValue )
        ->toBe( 'Unknown' )
        ->and( $config->loader )
        ->toBeNull()
        ->and( $config->identifier )
        ->toBeNull()
    ;
} );

it( description: 'has external factory method', closure: function (): void {
    $loader = new SimpleValueAppenderLoader();
    $config = FieldConfig::external(
        name: 'external_field',
        loader: $loader,
        identifier: 'user.id',
        defaultValue: 'default'
    );

    expect( $config->name )
        ->toBe( 'external_field' )
        ->and( $config->field )
        ->toBeNull()
        ->and( $config->type )
        ->toBe( Type::String )
        ->and( $config->required )
        ->toBeFalse()
        ->and( $config->defaultValue )
        ->toBe( 'default' )
        ->and( $config->loader )
        ->toBe( $loader )
        ->and( $config->identifier )
        ->toBe( 'user.id' )
    ;
} );

// Add the static factory methods to the FieldConfig class
// We need to add these methods to the actual class
