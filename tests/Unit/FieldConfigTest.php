<?php

use Filtron\FieldConfig;
use Filtron\Enums\Type;
use Filtron\Contracts\FieldDataLoaderInterface;

it('creates a FieldConfig instance with readonly properties', function () {
    $config = new FieldConfig(
        name: 'test_field',
        field: 'data.test',
        type: Type::String,
        required: true,
        defaultValue: 'default',
        loader: null,
        identifier: null
    );

    expect($config)->toBeInstanceOf(FieldConfig::class);
    expect($config->name)->toBe('test_field');
    expect($config->field)->toBe('data.test');
    expect($config->type)->toBe(Type::String);
    expect($config->required)->toBe(true);
    expect($config->defaultValue)->toBe('default');
    expect($config->loader)->toBeNull();
    expect($config->identifier)->toBeNull();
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