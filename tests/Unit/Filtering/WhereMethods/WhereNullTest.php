<?php

use Filtron\Core\Filtron;
use Filtron\Data\DataLoader;
use Filtron\Data\FieldConfigCollection;
use Filtron\Data\FieldConfigDto;
use Filtron\Validation\TypeEnum;

test('whereNull method filters data correctly', function () {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add(new FieldConfigDto(name: 'id', type: TypeEnum::Int))
                 ->add(new FieldConfigDto(name: 'name', type: TypeEnum::String))
                 ->add(new FieldConfigDto(name: 'email', type: TypeEnum::String));

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'email' => 'john@example.com'],
            ['id' => 2, 'name' => 'Jane', 'email' => null],
            ['id' => 3, 'name' => 'Bob', 'email' => 'bob@test.com'],
            ['id' => 4, 'name' => 'Alice', 'email' => null],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 10
    );

    // Test filtering by email is null
    $result = $collection->whereNull('email')->getPage(1);

    expect($result->data)->toHaveCount(2);
    $names = [$result->data[0]->name, $result->data[1]->name];
    expect($names)->toContain('Jane');
    expect($names)->toContain('Alice');
    expect($result->totalItems)->toBe(2);
});

test('whereNotNull method filters data correctly', function () {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add(new FieldConfigDto(name: 'id', type: TypeEnum::Int))
                 ->add(new FieldConfigDto(name: 'name', type: TypeEnum::String))
                 ->add(new FieldConfigDto(name: 'email', type: TypeEnum::String));

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'email' => 'john@example.com'],
            ['id' => 2, 'name' => 'Jane', 'email' => null],
            ['id' => 3, 'name' => 'Bob', 'email' => 'bob@test.com'],
            ['id' => 4, 'name' => 'Alice', 'email' => null],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 10
    );

    // Test filtering by email is not null
    $result = $collection->whereNotNull('email')->getPage(1);

    expect($result->data)->toHaveCount(2);
    $names = [$result->data[0]->name, $result->data[1]->name];
    expect($names)->toContain('John');
    expect($names)->toContain('Bob');
    expect($result->totalItems)->toBe(2);
});