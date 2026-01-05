<?php

use Filtron\Core\Filtron;
use Filtron\Data\DataLoader;
use Filtron\Data\FieldConfigCollection;
use Filtron\Data\FieldConfigDto;
use Filtron\Validation\TypeEnum;

test('orderBy method sorts data in ascending order', function (): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add(new FieldConfigDto(name: 'id', type: TypeEnum::Int))
        ->add(new FieldConfigDto(name: 'name', type: TypeEnum::String))
        ->add(new FieldConfigDto(name: 'age', type: TypeEnum::Int))
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'age' => 30],
            ['id' => 2, 'name' => 'Jane', 'age' => 25],
            ['id' => 3, 'name' => 'Bob', 'age' => 35],
            ['id' => 4, 'name' => 'Alice', 'age' => 20],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs
    );

    $result = $collection->orderBy('age', 'ASC')->getPage();

    // Check that the data is sorted by age in ascending order
    expect($result->data)
        ->toHaveCount(4)
        ->and($result->data[0]->age)
        ->toBe(20) // Alice
        ->and($result->data[1]->age)
        ->toBe(25) // Jane
        ->and($result->data[2]->age)
        ->toBe(30) // John
        ->and($result->data[3]->age)
        ->toBe(35); // Bob
});

test('orderBy method sorts data in descending order', function (): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add(new FieldConfigDto(name: 'id', type: TypeEnum::Int))
        ->add(new FieldConfigDto(name: 'name', type: TypeEnum::String))
        ->add(new FieldConfigDto(name: 'age', type: TypeEnum::Int))
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'age' => 30],
            ['id' => 2, 'name' => 'Jane', 'age' => 25],
            ['id' => 3, 'name' => 'Bob', 'age' => 35],
            ['id' => 4, 'name' => 'Alice', 'age' => 20],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs
    );

    $result = $collection->orderBy('age', 'DESC')->getPage();

    // Check that the data is sorted by age in descending order
    expect($result->data)
        ->toHaveCount(4)
        ->and($result->data[0]->age)
        ->toBe(35) // Bob
        ->and($result->data[1]->age)
        ->toBe(30) // John
        ->and($result->data[2]->age)
        ->toBe(25) // Jane
        ->and($result->data[3]->age)
        ->toBe(20); // Alice
});

test('orderBy method works with string fields', function (): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add(new FieldConfigDto(name: 'id', type: TypeEnum::Int))
        ->add(new FieldConfigDto(name: 'name', type: TypeEnum::String))
        ->add(new FieldConfigDto(name: 'age', type: TypeEnum::Int))
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'age' => 30],
            ['id' => 2, 'name' => 'Alice', 'age' => 25],
            ['id' => 3, 'name' => 'Bob', 'age' => 35],
            ['id' => 4, 'name' => 'Jane', 'age' => 20],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs
    );

    $result = $collection->orderBy('name', 'ASC')->getPage();

    // Check that the data is sorted by name in ascending order
    expect($result->data)
        ->toHaveCount(4)
        ->and($result->data[0]->name)
        ->toBe('Alice')
        ->and($result->data[1]->name)
        ->toBe('Bob')
        ->and($result->data[2]->name)
        ->toBe('Jane')
        ->and($result->data[3]->name)
        ->toBe('John');
});

test('orderBy method handles null values correctly', function (): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add(new FieldConfigDto(name: 'id', type: TypeEnum::Int))
        ->add(new FieldConfigDto(name: 'name', type: TypeEnum::String))
        ->add(new FieldConfigDto(name: 'age', type: TypeEnum::Int))
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'age' => 30],
            ['id' => 2, 'name' => 'Jane', 'age' => null], // null age
            ['id' => 3, 'name' => 'Bob', 'age' => 35],
            ['id' => 4, 'name' => 'Alice', 'age' => 20],
            ['id' => 5, 'name' => 'Eve', 'age' => null], // null age
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs
    );

    $result = $collection->orderBy('age', 'ASC')->getPage();

    // Check that null values are sorted last
    expect($result->data)
        ->toHaveCount(5)
        ->and($result->data[0]->age)
        ->toBe(20) // Alice
        ->and($result->data[1]->age)
        ->toBe(30) // John
        ->and($result->data[2]->age)
        ->toBe(35) // Bob
        ->and($result->data[3]->age)
        ->toBeNull() // Jane
        ->and($result->data[4]->age)
        ->toBeNull(); // Eve
});

test('orderBy method works with filtered data', function (): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add(new FieldConfigDto(name: 'id', type: TypeEnum::Int))
        ->add(new FieldConfigDto(name: 'name', type: TypeEnum::String))
        ->add(new FieldConfigDto(name: 'age', type: TypeEnum::Int))
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'age' => 30],
            ['id' => 2, 'name' => 'Jane', 'age' => 25],
            ['id' => 3, 'name' => 'Bob', 'age' => 35],
            ['id' => 4, 'name' => 'Alice', 'age' => 20],
            ['id' => 5, 'name' => 'Eve', 'age' => 40],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs
    );

    // Filter for ages greater than 25, then sort by age in descending order
    $result = $collection
        ->where('age', \Filtron\Filtering\ComparisonEnum::GreaterThan, 25)
        ->orderBy('age', 'DESC')
        ->getPage();

    // Check that the data is filtered and then sorted
    expect($result->data)
        ->toHaveCount(3) // Only 3 records with age > 25
        ->and($result->data[0]->age)
        ->toBe(40) // Eve
        ->and($result->data[1]->age)
        ->toBe(35) // Bob
        ->and($result->data[2]->age)
        ->toBe(30); // John
});

test('orderBy method works with custom extractCallback', function (): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add(new FieldConfigDto(name: 'id', type: TypeEnum::Int))
        ->add(new FieldConfigDto(
            name: 'name',
            type: TypeEnum::String,
            extractCallback: fn($object) => strtoupper($object['name'] ?? '')
        ))
        ->add(new FieldConfigDto(name: 'age', type: TypeEnum::Int))
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'john', 'age' => 30],
            ['id' => 2, 'name' => 'alice', 'age' => 25],
            ['id' => 3, 'name' => 'bob', 'age' => 35],
            ['id' => 4, 'name' => 'jane', 'age' => 20],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs
    );

    $result = $collection->orderBy('name', 'ASC')->getPage();

    // Check that the data is sorted by the transformed name (uppercase)
    expect($result->data)
        ->toHaveCount(4)
        ->and($result->data[0]->name)
        ->toBe('alice') // ALICE in uppercase comes first
        ->and($result->data[1]->name)
        ->toBe('bob')
        ->and($result->data[2]->name)
        ->toBe('jane')
        ->and($result->data[3]->name)
        ->toBe('john');
});