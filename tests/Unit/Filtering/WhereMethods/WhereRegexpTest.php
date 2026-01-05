<?php

use Filtron\Core\Filtron;
use Filtron\Data\DataLoader;
use Filtron\Data\FieldConfigCollection;
use Filtron\Data\FieldConfigDto;
use Filtron\Validation\TypeEnum;

test('whereRegexp method filters data correctly', function () {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add(new FieldConfigDto(name: 'id', type: TypeEnum::Int))
                 ->add(new FieldConfigDto(name: 'name', type: TypeEnum::String))
                 ->add(new FieldConfigDto(name: 'email', type: TypeEnum::String));

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'email' => 'john@example.com'],
            ['id' => 2, 'name' => 'Jane', 'email' => 'jane@gmail.com'],
            ['id' => 3, 'name' => 'Bob', 'email' => 'bob@test.com'],
            ['id' => 4, 'name' => 'Alice', 'email' => 'alice@yahoo.com'],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 10
    );

    // Test filtering by email matching gmail pattern
    $result = $collection->whereRegexp('email', '/@gmail\.com$/')->getPage(1);

    expect($result->data)->toHaveCount(1);
    expect($result->data[0]->name)->toBe('Jane');
    expect($result->totalItems)->toBe(1);
});

test('whereNotRegexp method filters data correctly', function () {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add(new FieldConfigDto(name: 'id', type: TypeEnum::Int))
                 ->add(new FieldConfigDto(name: 'name', type: TypeEnum::String))
                 ->add(new FieldConfigDto(name: 'email', type: TypeEnum::String));

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'email' => 'john@example.com'],
            ['id' => 2, 'name' => 'Jane', 'email' => 'jane@gmail.com'],
            ['id' => 3, 'name' => 'Bob', 'email' => 'bob@test.com'],
            ['id' => 4, 'name' => 'Alice', 'email' => 'alice@yahoo.com'],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 10
    );

    // Test filtering by email NOT matching gmail pattern
    $result = $collection->whereNotRegexp('email', '/@gmail\.com$/')->getPage(1);

    expect($result->data)->toHaveCount(3);
    $names = [$result->data[0]->name, $result->data[1]->name, $result->data[2]->name];
    expect($names)->toContain('John');
    expect($names)->toContain('Bob');
    expect($names)->toContain('Alice');
    expect($result->totalItems)->toBe(3);
});