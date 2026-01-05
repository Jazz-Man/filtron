<?php

use Filtron\Core\Filtron;
use Filtron\Data\DataLoader;
use Filtron\Data\FieldConfigCollection;
use Filtron\Data\FieldConfigDto;
use Filtron\Validation\TypeEnum;

test( 'whereIsInt method filters data correctly', function(): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add( new FieldConfigDto( name: 'id', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'name', type: TypeEnum::String ) )
        ->add( new FieldConfigDto( name: 'value', type: TypeEnum::String ) ) // Using String to allow different types in test
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'value' => 25],
            ['id' => 2, 'name' => 'Jane', 'value' => 30.5],
            ['id' => 3, 'name' => 'Bob', 'value' => 'string'],
            ['id' => 4, 'name' => 'Alice', 'value' => 40],
            ['id' => 5, 'name' => 'Charlie', 'value' => 35.7],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 10
    );

    // Test filtering by value is integer
    $result = $collection->whereIsInt( 'value' )->getPage( 1 );

    expect( $result->data )->toHaveCount( 2 );
    $names = [$result->data[0]->name, $result->data[1]->name];
    expect( $names )
        ->toContain( 'John' )
        ->and( $names )
        ->toContain( 'Alice' )
        ->and( $result->totalItems )
        ->toBe( 2 )
    ;     // value 25 is int
    // value 40 is int
} );

test( 'whereIsFloat method filters data correctly', function(): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add( new FieldConfigDto( name: 'id', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'name', type: TypeEnum::String ) )
        ->add( new FieldConfigDto( name: 'value', type: TypeEnum::String ) ) // Using String to allow different types in test
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'value' => 25],
            ['id' => 2, 'name' => 'Jane', 'value' => 30.5],
            ['id' => 3, 'name' => 'Bob', 'value' => 'string'],
            ['id' => 4, 'name' => 'Alice', 'value' => 40],
            ['id' => 5, 'name' => 'Charlie', 'value' => 35.7],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 10
    );

    // Test filtering by value is float (includes integers that can be represented as floats)
    $result = $collection->whereIsFloat( 'value' )->getPage( 1 );

    expect( $result->data )->toHaveCount( 4 );
    $names = [$result->data[0]->name, $result->data[1]->name, $result->data[2]->name, $result->data[3]->name];
    expect( $names )
        ->toContain( 'John' )
        ->and( $names )
        ->toContain( 'Jane' )
        ->and( $names )
        ->toContain( 'Alice' )
        ->and( $names )
        ->toContain( 'Charlie' )
        ->and( $result->totalItems )
        ->toBe( 4 )
    ;     // value 25 is int but can be represented as float
    // value 30.5 is float
    // value 40 is int but can be represented as float
    // value 35.7 is float
} );

test( 'whereIsNumeric method filters data correctly', function(): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add( new FieldConfigDto( name: 'id', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'name', type: TypeEnum::String ) )
        ->add( new FieldConfigDto( name: 'value', type: TypeEnum::String ) ) // Using String to allow different types in test
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'value' => 25],
            ['id' => 2, 'name' => 'Jane', 'value' => 30.5],
            ['id' => 3, 'name' => 'Bob', 'value' => 'string'],
            ['id' => 4, 'name' => 'Alice', 'value' => '40'],
            ['id' => 5, 'name' => 'Charlie', 'value' => 35.7],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 10
    );

    // Test filtering by value is numeric (int or float or numeric string)
    $result = $collection->whereIsNumeric( 'value' )->getPage( 1 );

    expect( $result->data )->toHaveCount( 4 );
    $names = [$result->data[0]->name, $result->data[1]->name, $result->data[2]->name, $result->data[3]->name];
    expect( $names )
        ->toContain( 'John' )
        ->and( $names )
        ->toContain( 'Jane' )
        ->and( $names )
        ->toContain( 'Alice' )
        ->and( $names )
        ->toContain( 'Charlie' )
        ->and( $result->totalItems )
        ->toBe( 4 )
    ;     // value 25 is int (numeric)
    // value 30.5 is float (numeric)
    // value '40' is numeric string
    // value 35.7 is float (numeric)
} );
