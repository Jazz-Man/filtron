<?php

use Filtron\FieldConfig;
use Filtron\Enums\Type;
use Filtron\Enums\ErrorStrategy;
use Filtron\Tests\MockData\Simple\SimpleValueAppenderLoader;

it('creates FieldConfig with regular field configuration', function () {
    $config = new FieldConfig(
        name: 'user_name',
        field: 'user.profile.name',
        type: Type::String,
        required: true,
        defaultValue: 'Anonymous',
        loader: null,
        identifier: null
    );

    expect($config)->toBeInstanceOf(FieldConfig::class);
    expect($config->name)->toBe('user_name');
    expect($config->field)->toBe('user.profile.name');
    expect($config->type)->toBe(Type::String);
    expect($config->required)->toBeTrue();
    expect($config->defaultValue)->toBe('Anonymous');
    expect($config->loader)->toBeNull();
    expect($config->identifier)->toBeNull();
});

it('creates FieldConfig with external field configuration', function () {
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

    expect($config)->toBeInstanceOf(FieldConfig::class);
    expect($config->name)->toBe('external_price');
    expect($config->field)->toBeNull();
    expect($config->type)->toBe(Type::Float);
    expect($config->required)->toBeFalse();
    expect($config->defaultValue)->toBe(0.0);
    expect($config->loader)->toBe($loader);
    expect($config->identifier)->toBe('product.id');
    expect($config->errorStrategy)->toBe(ErrorStrategy::UseDefault);
});

it('prevents modification of readonly properties', function () {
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
    $this->expectException(Error::class);
    $config->name = 'modified';
});

it('validates name is non-empty string', function () {
    expect(fn() => new FieldConfig(
        name: '',  // Empty string should fail
        field: 'test',
        type: Type::String,
        required: false,
        defaultValue: null,
        loader: null,
        identifier: null
    ))->toThrow(InvalidArgumentException::class);
});

it('validates identifier is required when loader is set', function () {
    $loader = new SimpleValueAppenderLoader();
    
    expect(fn() => new FieldConfig(
        name: 'test_field',
        field: 'test',
        type: Type::String,
        required: false,
        defaultValue: null,
        loader: $loader,
        identifier: null  // Should fail when loader is set
    ))->toThrow(InvalidArgumentException::class);
});

it('allows identifier to be null when loader is not set', function () {
    $config = new FieldConfig(
        name: 'test_field',
        field: 'test',
        type: Type::String,
        required: false,
        defaultValue: null,
        loader: null,  // No loader
        identifier: null  // Should be allowed
    );

    expect($config->identifier)->toBeNull();
});

it('accepts closure loaders', function () {
    $closureLoader = function(mixed $value, mixed $context): string {
        return $value . '_processed';
    };
    
    $config = new FieldConfig(
        name: 'closure_field',
        field: null,
        type: Type::String,
        required: false,
        defaultValue: 'default',
        loader: $closureLoader,
        identifier: 'source.id'
    );

    expect($config->loader)->toBeCallable();
    expect($config->identifier)->toBe('source.id');
});

it('accepts interface loaders', function () {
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

    expect($config->loader)->toBe($loader);
    expect($config->identifier)->toBe('source.id');
});

it('has regular factory method', function () {
    $config = FieldConfig::regular(
        name: 'regular_field',
        field: 'user.name',
        type: Type::String,
        required: true,
        defaultValue: 'Unknown'
    );

    expect($config->name)->toBe('regular_field');
    expect($config->field)->toBe('user.name');
    expect($config->type)->toBe(Type::String);
    expect($config->required)->toBeTrue();
    expect($config->defaultValue)->toBe('Unknown');
    expect($config->loader)->toBeNull();
    expect($config->identifier)->toBeNull();
});

it('has external factory method', function () {
    $loader = new SimpleValueAppenderLoader();
    $config = FieldConfig::external(
        name: 'external_field',
        loader: $loader,
        identifier: 'user.id',
        type: Type::String,
        required: false,
        defaultValue: 'default'
    );

    expect($config->name)->toBe('external_field');
    expect($config->field)->toBeNull();
    expect($config->type)->toBe(Type::String);
    expect($config->required)->toBeFalse();
    expect($config->defaultValue)->toBe('default');
    expect($config->loader)->toBe($loader);
    expect($config->identifier)->toBe('user.id');
});

// Add the static factory methods to the FieldConfig class
// We need to add these methods to the actual class