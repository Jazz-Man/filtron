<?php

use Filtron\Core\Filtron;
use Filtron\Data\DataLoader;
use Filtron\Data\FieldConfigCollection;
use Filtron\Data\FieldConfigDto;
use Filtron\Validation\TypeEnum;

test('whereNotEquals method filters data correctly', function () {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add(new FieldConfigDto(name: 'id', type: TypeEnum::Int))
                 ->add(new FieldConfigDto(name: 'name', type: TypeEnum::String))
                 ->add(new FieldConfigDto(name: 'age', type: TypeEnum::Int));

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'age' => 25],
            ['id' => 2, 'name' => 'Jane', 'age' => 30],
            ['id' => 3, 'name' => 'Bob', 'age' => 25],
            ['id' => 4, 'name' => 'Alice', 'age' => 40],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 10
    );

    // Test filtering by age != 25
    $result = $collection->whereNotEquals('age', 25)->getPage(1);

    expect($result->data)->toHaveCount(2);
    expect($result->data[0]->name)->toBe('Jane');
    expect($result->data[1]->name)->toBe('Alice');
    expect($result->totalItems)->toBe(2);
});

test('whereGreaterThan method filters data correctly', function () {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add(new FieldConfigDto(name: 'id', type: TypeEnum::Int))
                 ->add(new FieldConfigDto(name: 'name', type: TypeEnum::String))
                 ->add(new FieldConfigDto(name: 'age', type: TypeEnum::Int));

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'age' => 25],
            ['id' => 2, 'name' => 'Jane', 'age' => 30],
            ['id' => 3, 'name' => 'Bob', 'age' => 17],
            ['id' => 4, 'name' => 'Alice', 'age' => 40],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 10
    );

    // Test filtering by age > 25
    $result = $collection->whereGreaterThan('age', 25)->getPage(1);

    expect($result->data)->toHaveCount(2);
    expect($result->data[0]->name)->toBe('Jane');
    expect($result->data[1]->name)->toBe('Alice');
    expect($result->totalItems)->toBe(2);
});

test('whereLesserThan method filters data correctly', function () {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add(new FieldConfigDto(name: 'id', type: TypeEnum::Int))
                 ->add(new FieldConfigDto(name: 'name', type: TypeEnum::String))
                 ->add(new FieldConfigDto(name: 'age', type: TypeEnum::Int));

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'age' => 25],
            ['id' => 2, 'name' => 'Jane', 'age' => 30],
            ['id' => 3, 'name' => 'Bob', 'age' => 17],
            ['id' => 4, 'name' => 'Alice', 'age' => 40],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 10
    );

    // Test filtering by age < 30
    $result = $collection->whereLesserThan('age', 30)->getPage(1);

    expect($result->data)->toHaveCount(2);
    expect($result->data[0]->name)->toBe('John');
    expect($result->data[1]->name)->toBe('Bob');
    expect($result->totalItems)->toBe(2);
});