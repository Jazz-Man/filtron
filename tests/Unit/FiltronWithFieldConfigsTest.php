<?php

use Filtron\Filtron;
use Filtron\FieldConfig;
use Filtron\Enums\Type;
use Filtron\Exceptions\QueryException;

it('adds withFieldConfigs method to Filtron', function () {
    $data = [
        ['id' => 1, 'name' => 'Product A'],
        ['id' => 2, 'name' => 'Product B'],
    ];
    
    $configs = [
        'name' => new FieldConfig(name: 'name', field: 'name', type: Type::String),
    ];
    
    $result = Filtron::make($data)->withFieldConfigs($configs);
    
    expect($result)->toBeInstanceOf(Filtron::class);
});

it('validates all configs are FieldConfig instances', function () {
    $data = [
        ['id' => 1, 'name' => 'Product A'],
    ];
    
    $configs = [
        'name' => new FieldConfig(name: 'name', field: 'name', type: Type::String),
        'invalid' => 'not_a_field_config', // This should cause an error
    ];
    
    expect(fn() => Filtron::make($data)->withFieldConfigs($configs))
        ->toThrow(QueryException::class, 'must be FieldConfig instances');
});

it('returns new Filtron instance with configs', function () {
    $data = [
        ['id' => 1, 'name' => 'Product A'],
    ];
    
    $configs = [
        'name' => new FieldConfig(name: 'name', field: 'name', type: Type::String),
    ];
    
    $filtron = Filtron::make($data);
    $result = $filtron->withFieldConfigs($configs);
    
    expect($result)->not->toBe($filtron); // Should be a new instance
    expect($result)->toBeInstanceOf(Filtron::class);
});

it('stores configs for later use', function () {
    $data = [
        ['id' => 1, 'name' => 'Product A'],
    ];
    
    $configs = [
        'name' => new FieldConfig(name: 'name', field: 'name', type: Type::String),
    ];
    
    $result = Filtron::make($data)->withFieldConfigs($configs)->toArray();
    
    // This should not throw an error and should work with the configs
    expect($result)->toBeArray()->toHaveCount(1);
    expect($result[0])->toBe(['id' => 1, 'name' => 'Product A']);
});